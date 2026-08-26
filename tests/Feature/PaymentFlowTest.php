<?php

namespace Tests\Feature;

use App\Enums\MeterType;
use App\Enums\RoomStatus;
use App\Models\BillingCycle;
use App\Models\BillingDraft;
use App\Models\Invoice;
use App\Models\PaymentSubmission;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\BillingDraftService;
use App\Services\InvoiceService;
use App\Services\MeterReadingService;
use App\Services\MoveInService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_and_full_payment_update_invoice_and_issue_receipts(): void
    {
        $invoice = $this->issuedInvoice();

        app(PaymentService::class)->createAndAllocate($invoice, [
            'amount' => '3000.00',
            'payment_date' => '2026-10-05',
            'payment_method' => 'CASH',
        ]);

        $invoice->refresh();
        $this->assertSame('3000.00', $invoice->paid_amount);
        $this->assertSame('2622.00', $invoice->outstanding_amount);
        $this->assertSame('PARTIALLY_PAID', $invoice->status->value);

        app(PaymentService::class)->createAndAllocate($invoice, [
            'amount' => '2622.00',
            'payment_date' => '2026-10-06',
            'payment_method' => 'BANK_TRANSFER',
        ]);

        $invoice->refresh();
        $this->assertSame('5622.00', $invoice->paid_amount);
        $this->assertSame('0.00', $invoice->outstanding_amount);
        $this->assertSame('PAID', $invoice->status->value);
        $this->assertDatabaseCount('receipts', 2);
    }

    public function test_overpayment_keeps_unallocated_balance(): void
    {
        $invoice = $this->issuedInvoice();

        $payment = app(PaymentService::class)->createAndAllocate($invoice, [
            'amount' => '6000.00',
            'payment_date' => '2026-10-05',
            'payment_method' => 'PROMPTPAY',
        ]);

        $this->assertSame('5622.00', $payment->allocated_amount);
        $this->assertSame('378.00', $payment->unallocated_amount);
        $this->assertSame('PAID', $invoice->refresh()->status->value);
    }

    public function test_public_token_invalid_and_valid_access(): void
    {
        $this->withoutVite();
        $invoice = $this->issuedInvoice();
        $token = $invoice->publicTokens()->firstOrFail();

        $this->get('/pay/not-a-real-token')->assertNotFound();
        $this->get(route('public.bill.show', $token->token))->assertOk()->assertSee($invoice->invoice_number);

        $token->update(['revoked_at' => now()]);
        $this->get(route('public.bill.show', $token->token))->assertNotFound();
    }

    public function test_duplicate_slip_is_marked_duplicate_and_does_not_create_payment(): void
    {
        Storage::fake('local');
        $invoice = $this->issuedInvoice();
        $token = $invoice->publicTokens()->firstOrFail();

        $content = 'same slip content';
        $fileOne = UploadedFile::fake()->createWithContent('slip.jpg', $content);
        $fileTwo = UploadedFile::fake()->createWithContent('slip.jpg', $content);

        $this->post(route('public.bill.slip', $token->token), ['slip' => $fileOne, 'submitted_amount' => '5622.00'])->assertRedirect();
        $this->post(route('public.bill.slip', $token->token), ['slip' => $fileTwo, 'submitted_amount' => '5622.00'])->assertRedirect();

        $this->assertSame(2, PaymentSubmission::query()->count());
        $this->assertDatabaseHas('payment_submissions', ['verification_status' => 'DUPLICATE']);
        $this->assertDatabaseCount('payments', 0);
    }

    private function issuedInvoice(): Invoice
    {
        $property = Property::query()->create(['name' => 'อาคารหลัก']);
        $room = Room::query()->create([
            'property_id' => $property->id,
            'room_number' => '101',
            'room_type' => 'STANDARD',
            'default_monthly_rate' => '4500.00',
            'default_daily_rate' => '500.00',
            'default_deposit' => '8000.00',
            'default_electricity_rate' => '8.00',
            'default_water_rate' => '18.00',
            'status' => RoomStatus::Vacant,
        ]);
        $tenant = Tenant::query()->create(['prefix' => 'นาย', 'first_name' => 'A', 'last_name' => 'Test', 'phone' => '0800000000']);
        $contract = app(MoveInService::class)->moveIn([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'rental_type' => 'MONTHLY',
            'start_date' => '2026-09-01',
            'monthly_rate' => '4500.00',
            'daily_rate' => '500.00',
            'deposit_required' => '8000.00',
            'deposit_received' => '8000.00',
            'electricity_rate' => '8.00',
            'water_rate' => '18.00',
            'due_day' => 5,
            'grace_period_days' => 0,
            'prorate_method' => 'FIXED_30',
            'initial_electricity_reading' => '1500.00',
            'initial_water_reading' => '220.00',
        ]);
        $cycle = BillingCycle::query()->create([
            'property_id' => $property->id,
            'cycle_name' => 'กันยายน 2026',
            'period_start' => '2026-09-01',
            'period_end' => '2026-09-30',
            'status' => 'DRAFT',
        ]);
        app(MeterReadingService::class)->record($contract, $cycle, MeterType::Electricity, ['current_reading' => '1620.00']);
        app(MeterReadingService::class)->record($contract, $cycle, MeterType::Water, ['current_reading' => '229.00']);
        app(BillingDraftService::class)->generateForCycle($cycle);

        return app(InvoiceService::class)->issueFromDraft(BillingDraft::query()->firstOrFail());
    }
}
