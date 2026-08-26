<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\DepositStatus;
use App\Enums\MeterType;
use App\Enums\MoveOutSettlementStatus;
use App\Enums\RoomStatus;
use App\Models\Contract;
use App\Models\MoveOutSettlement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MoveOutSettlementService
{
    public function __construct(
        private readonly UtilityCalculationService $utilityCalculation,
        private readonly DepositService $depositService,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function confirm(Contract $contract, array $data): MoveOutSettlement
    {
        return DB::transaction(function () use ($contract, $data): MoveOutSettlement {
            $contract = Contract::query()->with(['room', 'tenant', 'deposit.transactions', 'meterReadings', 'invoices'])->lockForUpdate()->findOrFail($contract->id);

            if ($contract->status !== ContractStatus::Active) {
                throw ValidationException::withMessages(['contract_id' => 'ปิดสัญญาได้เฉพาะสัญญาที่ใช้งานอยู่']);
            }

            $electricPrevious = $this->previousReading($contract, MeterType::Electricity);
            $waterPrevious = $this->previousReading($contract, MeterType::Water);
            $electricCurrent = (string) ($data['final_electricity_current'] ?? $electricPrevious);
            $waterCurrent = (string) ($data['final_water_current'] ?? $waterPrevious);

            if (bccomp($electricCurrent, $electricPrevious, 2) < 0 || bccomp($waterCurrent, $waterPrevious, 2) < 0) {
                throw ValidationException::withMessages(['meter' => 'เลขมิเตอร์สุดท้ายต้องไม่น้อยกว่าเลขก่อนหน้า']);
            }

            $electric = $this->utilityCalculation->calculate($electricPrevious, $electricCurrent, $contract->electricity_rate);
            $water = $this->utilityCalculation->calculate($waterPrevious, $waterCurrent, $contract->water_rate);
            $damageAmount = $this->createDamageItems($contract, $data['damage_items'] ?? []);
            $outstandingAmount = $this->outstanding($contract);
            $depositRemaining = $contract->deposit ? $this->depositService->remaining($contract->deposit) : '0.00';
            $totalDeduction = $this->utilityCalculation->money(bcadd(bcadd($electric['amount'], $water['amount'], 2), bcadd($damageAmount, $outstandingAmount, 2), 2));

            if (bccomp($depositRemaining, $totalDeduction, 2) >= 0) {
                $refundAmount = $this->utilityCalculation->money(bcsub($depositRemaining, $totalDeduction, 2));
                $tenantPayAmount = '0.00';
            } else {
                $refundAmount = '0.00';
                $tenantPayAmount = $this->utilityCalculation->money(bcsub($totalDeduction, $depositRemaining, 2));
            }

            $settlement = MoveOutSettlement::query()->updateOrCreate(
                ['contract_id' => $contract->id],
                [
                    'tenant_id' => $contract->tenant_id,
                    'room_id' => $contract->room_id,
                    'move_out_date' => $data['move_out_date'],
                    'final_electricity_previous' => $electricPrevious,
                    'final_electricity_current' => $electricCurrent,
                    'final_electricity_amount' => $electric['amount'],
                    'final_water_previous' => $waterPrevious,
                    'final_water_current' => $waterCurrent,
                    'final_water_amount' => $water['amount'],
                    'damage_amount' => $damageAmount,
                    'outstanding_amount' => $outstandingAmount,
                    'deposit_remaining_before' => $depositRemaining,
                    'total_deduction' => $totalDeduction,
                    'refund_amount' => $refundAmount,
                    'tenant_pay_amount' => $tenantPayAmount,
                    'status' => MoveOutSettlementStatus::Confirmed,
                    'confirmed_at' => now(),
                    'confirmed_by' => auth()->id(),
                    'notes' => $data['notes'] ?? null,
                ]
            );

            if ($contract->deposit) {
                $deductAmount = bccomp($depositRemaining, $totalDeduction, 2) >= 0 ? $totalDeduction : $depositRemaining;
                $this->depositService->deduct($contract->deposit, $deductAmount, $data['move_out_date'], $settlement->id, 'Move-out settlement deduction');
                $this->depositService->refund($contract->deposit, $refundAmount, $data['move_out_date'], $settlement->id, 'Move-out settlement refund');
                $contract->deposit->refresh()->update(['status' => DepositStatus::Closed]);
            }

            $contract->update([
                'status' => ContractStatus::Completed,
                'actual_end_date' => $data['move_out_date'],
            ]);
            $contract->room->update(['status' => RoomStatus::Cleaning]);

            $this->auditLog->log('move_out_settlement_confirmed', $settlement, null, $settlement->toArray());

            return $settlement->fresh(['contract', 'tenant', 'room']);
        });
    }

    public function markCleaningComplete(MoveOutSettlement $settlement): void
    {
        DB::transaction(function () use ($settlement): void {
            $settlement->room()->lockForUpdate()->firstOrFail()->update([
                'status' => RoomStatus::Vacant,
                'cleaned_at' => now(),
            ]);
        });
    }

    private function previousReading(Contract $contract, MeterType $type): string
    {
        return (string) ($contract->meterReadings()
            ->where('meter_type', $type->value)
            ->latest('reading_date')
            ->latest('id')
            ->value('current_reading') ?? '0.00');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function createDamageItems(Contract $contract, array $items): string
    {
        $total = '0.00';

        foreach ($items as $item) {
            if (blank($item['description'] ?? null)) {
                continue;
            }

            $quantity = (string) ($item['quantity'] ?? '1');
            $unitPrice = (string) ($item['unit_price'] ?? '0');
            $amount = $this->utilityCalculation->money(bcmul($quantity, $unitPrice, 2));
            $total = bcadd($total, $amount, 2);

            $contract->damageItems()->create([
                'description' => $item['description'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'amount' => $amount,
                'notes' => $item['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);
        }

        return $this->utilityCalculation->money($total);
    }

    private function outstanding(Contract $contract): string
    {
        $total = '0.00';

        foreach ($contract->invoices()->where('outstanding_amount', '>', 0)->pluck('outstanding_amount') as $amount) {
            $total = bcadd($total, (string) $amount, 2);
        }

        return $this->utilityCalculation->money($total);
    }
}
