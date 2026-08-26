<?php

namespace Database\Seeders;

use App\Enums\MeterType;
use App\Enums\RoomStatus;
use App\Models\BillingCycle;
use App\Models\BillingDraft;
use App\Models\Invoice;
use App\Models\PaymentSubmission;
use App\Models\Property;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingDraftService;
use App\Services\InvoiceService;
use App\Services\MeterReadingService;
use App\Services\MoveInService;
use App\Services\PromptPayQrService;
use App\Services\PublicInvoiceTokenService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoRentalScenarioSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'owner@example.test'],
            ['name' => 'เจ้าของหอ Demo', 'password' => Hash::make('password')]
        );

        $property = Property::query()->updateOrCreate(
            ['code' => 'DEMO-ROOMRENT'],
            [
                'name' => 'Roomrent Demo',
                'address' => '123 ถนนสุขุมวิท กรุงเทพฯ',
                'phone' => '0812345678',
                'email' => 'owner@example.test',
                'active' => true,
            ]
        );

        $rooms = collect(['101', '102', '103'])->mapWithKeys(function (string $roomNumber) use ($property): array {
            $room = Room::query()->updateOrCreate(
                ['property_id' => $property->id, 'room_number' => $roomNumber],
                [
                    'room_type' => 'STANDARD',
                    'description' => 'ห้องตัวอย่างสำหรับทดสอบระบบ',
                    'default_monthly_rate' => '4500.00',
                    'default_daily_rate' => '500.00',
                    'default_deposit' => '8000.00',
                    'default_electricity_rate' => '8.00',
                    'default_water_rate' => '18.00',
                    'status' => RoomStatus::Vacant,
                    'active' => true,
                ]
            );

            return [$roomNumber => $room->fresh()];
        });

        $tenant = Tenant::query()->updateOrCreate(
            ['phone' => '0891010101'],
            [
                'prefix' => 'คุณ',
                'first_name' => 'สมชาย',
                'last_name' => 'ใจดี',
                'nickname' => 'ชัย',
                'email' => 'tenant@example.test',
                'address' => 'กรุงเทพฯ',
                'emergency_contact' => 'สมหญิง 0892020202',
                'notes' => 'ผู้เช่า demo สำหรับทดสอบ LINE/Public Bill/Slip',
            ]
        );

        $room101 = $rooms->get('101')->fresh();
        $contract = $room101->activeContract()->first();

        if (! $contract) {
            $contract = app(MoveInService::class)->moveIn([
                'room_id' => $room101->id,
                'tenant_id' => $tenant->id,
                'has_occupants' => true,
                'occupant_count' => 1,
                'occupants' => [
                    ['relationship' => 'SPOUSE', 'notes' => 'คู่สมรส demo'],
                ],
                'rental_type' => 'MONTHLY',
                'start_date' => '2026-09-01',
                'monthly_rate' => '4500.00',
                'deposit_required' => '8000.00',
                'deposit_received' => '8000.00',
                'deposit_received_date' => '2026-09-01',
                'deposit_reference' => 'DEMO-DEPOSIT-101',
                'electricity_rate' => '8.00',
                'water_rate' => '18.00',
                'due_day' => 5,
                'grace_period_days' => 3,
                'prorate_method' => 'FIXED_30',
                'initial_electricity_reading' => '1500.00',
                'initial_water_reading' => '220.00',
                'contract_notes' => 'สัญญา demo ห้อง 101',
            ]);
        }

        foreach (['102', '103'] as $vacantRoom) {
            if (! $rooms->get($vacantRoom)->activeContract()->exists()) {
                $rooms->get($vacantRoom)->update(['status' => RoomStatus::Vacant]);
            }
        }

        $cycle = BillingCycle::query()
            ->where('property_id', $property->id)
            ->whereDate('period_start', '2026-09-01')
            ->whereDate('period_end', '2026-09-30')
            ->first();

        if (! $cycle) {
            $cycle = BillingCycle::query()->create([
                'property_id' => $property->id,
                'period_start' => '2026-09-01',
                'period_end' => '2026-09-30',
                'cycle_name' => 'กันยายน 2569',
                'meter_due_date' => '2026-09-30',
                'invoice_issue_date' => '2026-09-30',
                'payment_due_date' => '2026-10-05',
                'status' => 'DRAFT',
            ]);
        }

        app(MeterReadingService::class)->record($contract->fresh(), $cycle, MeterType::Electricity, [
            'reading_date' => '2026-09-30',
            'current_reading' => '1620.00',
        ]);

        app(MeterReadingService::class)->record($contract->fresh(), $cycle, MeterType::Water, [
            'reading_date' => '2026-09-30',
            'current_reading' => '229.00',
        ]);

        app(BillingDraftService::class)->generateForCycle($cycle->fresh());
        $draft = BillingDraft::query()
            ->where('billing_cycle_id', $cycle->id)
            ->where('contract_id', $contract->id)
            ->firstOrFail();

        $invoice = Invoice::query()
            ->where('billing_cycle_id', $cycle->id)
            ->where('contract_id', $contract->id)
            ->where('status', '!=', 'VOID')
            ->first();

        if (! $invoice) {
            $invoice = app(InvoiceService::class)->issueFromDraft($draft);
        }

        app(PublicInvoiceTokenService::class)->activeTokenFor($invoice);

        Setting::query()->updateOrCreate(
            ['group' => 'PROMPTPAY', 'key' => 'identifier'],
            ['value' => '0653965561', 'type' => 'string']
        );

        Setting::query()->updateOrCreate(
            ['group' => 'LINE', 'key' => 'enable_invoice_notification'],
            ['value' => '1', 'type' => 'boolean']
        );

        $slipPath = 'payment-slips/demo-room-101-slip.txt';
        Storage::disk('local')->put($slipPath, 'MOCK PROMPTPAY QR REF DEMO-SLIP-101 AMOUNT 5622.00');

        PaymentSubmission::query()->updateOrCreate(
            [
                'invoice_id' => $invoice->id,
                'transaction_reference' => 'DEMO-SLIP-101',
            ],
            [
                'tenant_id' => $invoice->tenant_id,
                'submitted_amount' => '5622.00',
                'slip_path' => $slipPath,
                'file_hash' => hash('sha256', 'DEMO-SLIP-101'),
                'qr_payload' => app(PromptPayQrService::class)->payload('0653965561', '5622.00', 'DEMO-SLIP-101'),
                'detected_amount' => '5622.00',
                'verification_provider' => 'MANUAL_MOCK_QR',
                'verification_status' => 'PENDING',
                'verification_message' => 'Mock QR พร้อมให้เจ้าของตรวจสอบ',
                'raw_response' => [
                    'receiver' => '0066653965561',
                    'amount' => '5622.00',
                    'reference' => 'DEMO-SLIP-101',
                    'mode' => 'mock',
                ],
                'submitted_at' => now(),
            ]
        );
    }
}
