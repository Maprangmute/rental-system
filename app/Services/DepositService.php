<?php

namespace App\Services;

use App\Enums\DepositStatus;
use App\Enums\DepositTransactionType;
use App\Models\Deposit;

class DepositService
{
    public function __construct(private readonly UtilityCalculationService $utilityCalculation) {}

    public function receive(Deposit $deposit, string $amount, string $transactionDate, ?string $reference = null, ?string $notes = null): void
    {
        $this->record($deposit, DepositTransactionType::Received, $amount, $transactionDate, $reference, $notes);

        $received = $this->received($deposit->refresh());

        $deposit->update([
            'status' => bccomp($received, $deposit->required_amount, 2) >= 0
                ? DepositStatus::Held
                : DepositStatus::Partial,
        ]);
    }

    public function deduct(Deposit $deposit, string $amount, string $transactionDate, ?string $reference = null, ?string $notes = null): void
    {
        $this->record($deposit, DepositTransactionType::Deduction, $amount, $transactionDate, $reference, $notes);
    }

    public function refund(Deposit $deposit, string $amount, string $transactionDate, ?string $reference = null, ?string $notes = null): void
    {
        $this->record($deposit, DepositTransactionType::Refund, $amount, $transactionDate, $reference, $notes);

        if (bccomp($this->remaining($deposit->refresh()), '0.00', 2) === 0) {
            $deposit->update(['status' => DepositStatus::Refunded]);
        }
    }

    public function received(Deposit $deposit): string
    {
        return $this->sum($deposit, DepositTransactionType::Received);
    }

    public function deducted(Deposit $deposit): string
    {
        return $this->sum($deposit, DepositTransactionType::Deduction);
    }

    public function refunded(Deposit $deposit): string
    {
        return $this->sum($deposit, DepositTransactionType::Refund);
    }

    public function remaining(Deposit $deposit): string
    {
        return $this->utilityCalculation->money(bcsub(
            bcsub($this->received($deposit), $this->deducted($deposit), 2),
            $this->refunded($deposit),
            2
        ));
    }

    private function sum(Deposit $deposit, DepositTransactionType $type): string
    {
        $amounts = $deposit->transactions()
            ->where('type', $type->value)
            ->pluck('amount');

        $total = '0.00';

        foreach ($amounts as $amount) {
            $total = bcadd($total, (string) $amount, 2);
        }

        return $this->utilityCalculation->money($total);
    }

    private function record(Deposit $deposit, DepositTransactionType $type, string $amount, string $transactionDate, ?string $reference = null, ?string $notes = null): void
    {
        if (bccomp($amount, '0', 2) <= 0) {
            return;
        }

        $deposit->transactions()->create([
            'type' => $type,
            'amount' => $amount,
            'transaction_date' => $transactionDate,
            'reference' => $reference,
            'notes' => $notes,
        ]);
    }
}
