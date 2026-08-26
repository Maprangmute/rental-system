<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\MeterType;
use App\Enums\RoomStatus;
use App\Models\BillingCycle;
use App\Models\BillingDraft;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\BillingDraftService;
use App\Services\InvoiceService;
use App\Services\MeterReadingService;
use App\Services\MoveInService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class Phase2MonthlyBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_normal_monthly_bill_generates_issued_invoice_with_meter_items(): void
    {
        [$contract, $cycle] = $this->activeMonthlyContract();
        $this->recordSeptemberMeters($contract, $cycle);

        app(BillingDraftService::class)->generateForCycle($cycle);
        $draft = BillingDraft::query()->with('items')->firstOrFail();

        $invoice = app(InvoiceService::class)->issueFromDraft($draft);

        $this->assertSame('4500.00', $draft->rent_amount);
        $this->assertSame('960.00', $draft->electricity_amount);
        $this->assertSame('162.00', $draft->water_amount);
        $this->assertSame('5622.00', $invoice->total);
        $this->assertSame('5622.00', $invoice->outstanding_amount);
        $this->assertSame(InvoiceStatus::Issued, $invoice->status);
        $this->assertDatabaseHas('invoice_items', ['invoice_id' => $invoice->id, 'type' => 'RENT', 'amount' => '4500.00']);
        $this->assertDatabaseHas('invoice_items', ['invoice_id' => $invoice->id, 'type' => 'ELECTRICITY', 'quantity' => '120.00', 'amount' => '960.00']);
        $this->assertDatabaseHas('invoice_items', ['invoice_id' => $invoice->id, 'type' => 'WATER', 'quantity' => '9.00', 'amount' => '162.00']);
    }

    public function test_billing_uses_contract_rate_snapshot_not_current_room_defaults(): void
    {
        [$contract, $cycle] = $this->activeMonthlyContract(electricityRate: '8.00', waterRate: '18.00');
        $contract->room->update(['default_electricity_rate' => '10.00', 'default_water_rate' => '20.00']);
        $this->recordSeptemberMeters($contract, $cycle);

        app(BillingDraftService::class)->generateForCycle($cycle);

        $this->assertDatabaseHas('billing_draft_items', ['type' => 'ELECTRICITY', 'unit_price' => '8.00', 'amount' => '960.00']);
        $this->assertDatabaseHas('billing_draft_items', ['type' => 'WATER', 'unit_price' => '18.00', 'amount' => '162.00']);
    }

    public function test_meter_validation_rejects_lower_current_reading_unless_reset(): void
    {
        $this->expectException(ValidationException::class);

        [$contract, $cycle] = $this->activeMonthlyContract();

        app(MeterReadingService::class)->record($contract, $cycle, MeterType::Electricity, [
            'current_reading' => '1490.00',
        ]);
    }

    public function test_duplicate_draft_and_invoice_generation_is_idempotent(): void
    {
        [$contract, $cycle] = $this->activeMonthlyContract();
        $this->recordSeptemberMeters($contract, $cycle);

        app(BillingDraftService::class)->generateForCycle($cycle);
        app(BillingDraftService::class)->generateForCycle($cycle);

        $this->assertSame(1, BillingDraft::query()->count());

        $draft = BillingDraft::query()->firstOrFail();
        app(InvoiceService::class)->issueFromDraft($draft);
        $draft->refresh()->update(['status' => 'READY']);
        app(InvoiceService::class)->issueFromDraft($draft);

        $this->assertSame(1, Invoice::query()->where('status', '!=', 'VOID')->count());
    }

    public function test_fixed_30_prorate_uses_inclusive_chargeable_days(): void
    {
        [$contract, $cycle] = $this->activeMonthlyContract(startDate: '2026-09-21');
        $this->recordSeptemberMeters($contract, $cycle, electricCurrent: '1500.00', waterCurrent: '220.00');

        app(BillingDraftService::class)->generateForCycle($cycle);

        // Inclusive convention: Sep 21 through Sep 30 = 10 chargeable days. 4500 / 30 * 10 = 1500.
        $this->assertDatabaseHas('billing_drafts', ['contract_id' => $contract->id, 'rent_amount' => '1500.00']);
    }

    public function test_due_day_31_uses_last_valid_day_of_next_month(): void
    {
        [$contract, $cycle] = $this->activeMonthlyContract(startDate: '2026-01-01', periodStart: '2026-01-01', periodEnd: '2026-01-31', dueDay: 31);
        $this->recordMeters($contract, $cycle, '1501.00', '221.00');

        app(BillingDraftService::class)->generateForCycle($cycle);
        $invoice = app(InvoiceService::class)->issueFromDraft(BillingDraft::query()->firstOrFail());

        $this->assertSame('2026-02-28', $invoice->due_date->format('Y-m-d'));
    }

    public function test_calendar_days_prorate_handles_leap_year_february(): void
    {
        [$contract, $cycle] = $this->activeMonthlyContract(
            startDate: '2028-02-20',
            periodStart: '2028-02-01',
            periodEnd: '2028-02-29',
            prorateMethod: 'CALENDAR_DAYS',
        );
        $this->recordMeters($contract, $cycle, '1500.00', '220.00');

        app(BillingDraftService::class)->generateForCycle($cycle);

        // Inclusive convention: Feb 20 through Feb 29 in leap year = 10 days. 4500 / 29 * 10 = 1551.72.
        $this->assertDatabaseHas('billing_drafts', ['contract_id' => $contract->id, 'rent_amount' => '1551.72']);
    }

    public function test_issued_invoice_financial_update_is_locked(): void
    {
        [$contract, $cycle] = $this->activeMonthlyContract();
        $this->recordSeptemberMeters($contract, $cycle);
        app(BillingDraftService::class)->generateForCycle($cycle);
        $invoice = app(InvoiceService::class)->issueFromDraft(BillingDraft::query()->firstOrFail());

        $this->expectException(LogicException::class);

        $invoice->update(['total' => '1.00']);
    }

    public function test_issued_invoice_can_be_voided_with_reason_without_deleting_items(): void
    {
        [$contract, $cycle] = $this->activeMonthlyContract();
        $this->recordSeptemberMeters($contract, $cycle);
        app(BillingDraftService::class)->generateForCycle($cycle);
        $invoice = app(InvoiceService::class)->issueFromDraft(BillingDraft::query()->firstOrFail());

        app(InvoiceService::class)->void($invoice, 'Wrong meter reading');

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'VOID', 'void_reason' => 'Wrong meter reading']);
        $this->assertSame(3, $invoice->items()->count());
    }

    public function test_invoice_pdf_route_generates_download(): void
    {
        [$contract, $cycle] = $this->activeMonthlyContract();
        $this->recordSeptemberMeters($contract, $cycle);
        app(BillingDraftService::class)->generateForCycle($cycle);
        $invoice = app(InvoiceService::class)->issueFromDraft(BillingDraft::query()->firstOrFail());

        $response = $this->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    private function activeMonthlyContract(
        string $startDate = '2026-09-01',
        string $periodStart = '2026-09-01',
        string $periodEnd = '2026-09-30',
        string $electricityRate = '8.00',
        string $waterRate = '18.00',
        int $dueDay = 5,
        string $prorateMethod = 'FIXED_30',
    ): array {
        $property = Property::query()->create(['name' => 'Main Property']);
        $room = Room::query()->create([
            'property_id' => $property->id,
            'room_number' => '101',
            'room_type' => 'STANDARD',
            'default_monthly_rate' => '4500.00',
            'default_daily_rate' => '500.00',
            'default_deposit' => '8000.00',
            'default_electricity_rate' => '10.00',
            'default_water_rate' => '20.00',
            'status' => RoomStatus::Vacant,
        ]);
        $tenant = Tenant::query()->create(['first_name' => 'Somchai', 'last_name' => 'Jaidee', 'phone' => '0812345678']);

        $contract = app(MoveInService::class)->moveIn([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'rental_type' => 'MONTHLY',
            'start_date' => $startDate,
            'monthly_rate' => '4500.00',
            'daily_rate' => '500.00',
            'deposit_required' => '8000.00',
            'deposit_received' => '8000.00',
            'electricity_rate' => $electricityRate,
            'water_rate' => $waterRate,
            'due_day' => $dueDay,
            'grace_period_days' => 3,
            'prorate_method' => $prorateMethod,
            'initial_electricity_reading' => '1500.00',
            'initial_water_reading' => '220.00',
        ]);

        $cycle = BillingCycle::query()->create([
            'property_id' => $property->id,
            'cycle_name' => 'September 2026',
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'status' => 'DRAFT',
        ]);

        return [$contract->refresh(), $cycle];
    }

    private function recordSeptemberMeters(Contract $contract, BillingCycle $cycle, string $electricCurrent = '1620.00', string $waterCurrent = '229.00'): void
    {
        $this->recordMeters($contract, $cycle, $electricCurrent, $waterCurrent);
    }

    private function recordMeters(Contract $contract, BillingCycle $cycle, string $electricCurrent, string $waterCurrent): void
    {
        app(MeterReadingService::class)->record($contract, $cycle, MeterType::Electricity, [
            'current_reading' => $electricCurrent,
        ]);

        app(MeterReadingService::class)->record($contract, $cycle, MeterType::Water, [
            'current_reading' => $waterCurrent,
        ]);
    }
}
