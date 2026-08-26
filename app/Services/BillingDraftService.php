<?php

namespace App\Services;

use App\Enums\BillingCycleStatus;
use App\Enums\BillingDraftStatus;
use App\Enums\BillingItemType;
use App\Enums\ContractStatus;
use App\Enums\MeterAnomalyType;
use App\Enums\MeterType;
use App\Enums\RentalType;
use App\Models\BillingCycle;
use App\Models\BillingDraft;
use App\Models\BillingDraftItem;
use App\Models\Contract;
use App\Models\MeterReading;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BillingDraftService
{
    public function __construct(
        private readonly RentCalculationService $rentCalculation,
        private readonly BillingCalculationService $billingCalculation,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @return Collection<int, BillingDraft>
     */
    public function generateForCycle(BillingCycle $cycle): Collection
    {
        return DB::transaction(function () use ($cycle): Collection {
            $contracts = $this->eligibleContracts($cycle)->get();
            $drafts = collect();

            foreach ($contracts as $contract) {
                $drafts->push($this->generateForContract($cycle, $contract));
            }

            $cycle->update(['status' => BillingCycleStatus::Review]);

            return $drafts;
        });
    }

    public function generateForContract(BillingCycle $cycle, Contract $contract): BillingDraft
    {
        $draft = BillingDraft::query()->firstOrCreate(
            [
                'billing_cycle_id' => $cycle->id,
                'contract_id' => $contract->id,
            ],
            [
                'room_id' => $contract->room_id,
                'tenant_id' => $contract->tenant_id,
                'status' => BillingDraftStatus::Draft,
                'previous_balance' => '0.00',
                'created_by' => auth()->id(),
            ]
        );

        $draft->items()->whereIn('type', [
            BillingItemType::Rent->value,
            BillingItemType::Electricity->value,
            BillingItemType::Water->value,
        ])->delete();

        $this->upsertSystemItem($draft, BillingItemType::Rent, 'ค่าเช่าห้อง', '1.00', 'month', $this->rentCalculation->calculateMonthly($contract, $cycle), null, null, 10);

        $warnings = [];
        $anomalyCount = 0;

        foreach ([MeterType::Electricity, MeterType::Water] as $type) {
            $reading = $this->cycleReading($contract, $cycle, $type);

            if (! $reading) {
                $warnings[] = 'Missing '.$type->value.' Reading';
                $anomalyCount++;

                continue;
            }

            if ($reading->anomaly_status && $reading->anomaly_status !== MeterAnomalyType::Normal->value) {
                $warnings[] = $reading->anomaly_message ?: $reading->anomaly_status;
                $anomalyCount++;
            }

            $label = $type === MeterType::Electricity ? 'ค่าไฟ' : 'ค่าน้ำ';
            $this->upsertSystemItem(
                $draft,
                $type === MeterType::Electricity ? BillingItemType::Electricity : BillingItemType::Water,
                "{$label} {$reading->usage} หน่วย x {$reading->rate} บาท",
                $reading->usage,
                'unit',
                $reading->amount,
                MeterReading::class,
                $reading->id,
                $type === MeterType::Electricity ? 20 : 30
            );
        }

        $draft->update([
            'status' => empty($warnings) ? BillingDraftStatus::Ready : BillingDraftStatus::NeedsReview,
            'anomaly_count' => $anomalyCount,
            'warning_message' => empty($warnings) ? null : implode('; ', array_unique($warnings)),
        ]);

        $this->billingCalculation->recalculate($draft);
        $this->auditLog->log('billing_draft_generated', $draft, null, $draft->fresh()->toArray());

        return $draft->fresh(['items', 'room', 'tenant', 'contract']);
    }

    public function recalculate(BillingDraft $draft): BillingDraft
    {
        $draft = $this->generateForContract($draft->billingCycle, $draft->contract);
        $this->auditLog->log('billing_draft_recalculated', $draft, null, $draft->toArray());

        return $draft;
    }

    public function addManualItem(BillingDraft $draft, array $data): BillingDraftItem
    {
        $item = $draft->items()->create([
            'type' => $data['type'],
            'description' => $data['description'],
            'quantity' => $data['quantity'],
            'unit' => $data['unit'] ?? null,
            'unit_price' => $data['unit_price'],
            'amount' => bcmul((string) $data['quantity'], (string) $data['unit_price'], 2),
            'sort_order' => $data['sort_order'] ?? 100,
        ]);

        $this->billingCalculation->recalculate($draft);
        $this->auditLog->log('billing_draft_item_added', $item, null, $item->toArray());

        return $item;
    }

    public function eligibleContracts(BillingCycle $cycle)
    {
        return Contract::query()
            ->with(['room.property', 'tenant'])
            ->where('status', ContractStatus::Active->value)
            ->where('rental_type', RentalType::Monthly->value)
            ->whereHas('room', fn ($query) => $query->where('property_id', $cycle->property_id))
            ->whereDate('start_date', '<=', $cycle->period_end)
            ->where(function ($query) use ($cycle): void {
                $query->whereNull('actual_end_date')
                    ->orWhereDate('actual_end_date', '>=', $cycle->period_start);
            })
            ->orderBy('room_id');
    }

    private function cycleReading(Contract $contract, BillingCycle $cycle, MeterType $type): ?MeterReading
    {
        return $contract->meterReadings()
            ->where('billing_cycle_id', $cycle->id)
            ->where('meter_type', $type->value)
            ->first();
    }

    private function upsertSystemItem(BillingDraft $draft, BillingItemType $type, string $description, string $quantity, ?string $unit, string $amount, ?string $sourceType, ?int $sourceId, int $sortOrder): void
    {
        $draft->items()->updateOrCreate(
            [
                'type' => $type->value,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ],
            [
                'description' => $description,
                'quantity' => $quantity,
                'unit' => $unit,
                'unit_price' => bccomp($quantity, '0', 2) === 0 ? '0.00' : bcdiv($amount, $quantity, 2),
                'amount' => $amount,
                'sort_order' => $sortOrder,
            ]
        );
    }
}
