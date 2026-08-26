<?php

namespace App\Services;

use App\Enums\BillingItemType;
use App\Models\BillingDraft;

class BillingCalculationService
{
    public function __construct(private readonly UtilityCalculationService $utilityCalculation) {}

    public function recalculate(BillingDraft $draft): BillingDraft
    {
        $draft->load('items');

        $rent = '0.00';
        $electricity = '0.00';
        $water = '0.00';
        $additional = '0.00';
        $discount = '0.00';

        foreach ($draft->items as $item) {
            $amount = (string) $item->amount;

            match ($item->type) {
                BillingItemType::Rent => $rent = bcadd($rent, $amount, 2),
                BillingItemType::Electricity => $electricity = bcadd($electricity, $amount, 2),
                BillingItemType::Water => $water = bcadd($water, $amount, 2),
                BillingItemType::Discount => $discount = bcadd($discount, $amount, 2),
                default => $additional = bcadd($additional, $amount, 2),
            };
        }

        $subtotal = bcadd(bcadd(bcadd($rent, $electricity, 2), $water, 2), $additional, 2);
        $total = bcsub(bcadd($subtotal, (string) $draft->previous_balance, 2), $discount, 2);

        $draft->update([
            'rent_amount' => $this->utilityCalculation->money($rent),
            'electricity_amount' => $this->utilityCalculation->money($electricity),
            'water_amount' => $this->utilityCalculation->money($water),
            'additional_amount' => $this->utilityCalculation->money($additional),
            'discount_amount' => $this->utilityCalculation->money($discount),
            'subtotal' => $this->utilityCalculation->money($subtotal),
            'total' => $this->utilityCalculation->money($total),
        ]);

        return $draft->refresh();
    }
}
