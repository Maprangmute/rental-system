<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Tenant;
use App\Services\PromptPayQrService;
use App\Services\SlipVerificationService;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PromptPayQrSlipTest extends TestCase
{
    use RefreshDatabase;

    public function test_promptpay_payload_generates_valid_qr_and_slip_reader_extracts_amount_reference_and_receiver(): void
    {
        Setting::query()->create(['group' => 'PROMPTPAY', 'key' => 'identifier', 'value' => '0812345678', 'type' => 'string']);
        $invoice = $this->invoice();
        $payload = app(PromptPayQrService::class)->payload('0812345678', '5622.00', 'TESTREF101');
        $file = $this->qrFile($payload, 'promptpay-slip.png');

        $submission = app(SlipVerificationService::class)->storeSubmission($invoice, $file, '5622.00');

        $this->assertSame('LOCAL_QR', $submission->verification_provider);
        $this->assertSame('VERIFIED', $submission->verification_status->value);
        $this->assertSame('5622.00', $submission->detected_amount);
        $this->assertSame('TESTREF101', $submission->transaction_reference);
        $this->assertStringContainsString('0066812345678', $submission->qr_payload);
    }

    public function test_duplicate_qr_slip_is_not_accepted_twice(): void
    {
        Setting::query()->create(['group' => 'PROMPTPAY', 'key' => 'identifier', 'value' => '0703366589', 'type' => 'string']);
        $invoice = $this->invoice();
        $payload = app(PromptPayQrService::class)->payload('0703366589', '5622.00', 'DUPREF101');

        app(SlipVerificationService::class)->storeSubmission($invoice, $this->qrFile($payload, 'slip-a.png'), '5622.00');
        $duplicate = app(SlipVerificationService::class)->storeSubmission($invoice, $this->qrFile($payload, 'slip-b.png'), '5622.00');

        $this->assertSame('DUPLICATE', $duplicate->verification_status->value);
        $this->assertSame('Slip นี้เคยถูกส่งแล้ว', $duplicate->verification_message);
    }

    public function test_kbank_account_identifier_is_not_converted_to_thai_mobile_promptpay_format(): void
    {
        $payload = app(PromptPayQrService::class)->payload('0441699743', '5622.00', 'KBANK101');
        $parsed = app(PromptPayQrService::class)->parsePayload($payload);

        $this->assertSame('0441699743', $parsed['receiver']);
        $this->assertSame('5622.00', $parsed['amount']);
        $this->assertTrue($parsed['crc_valid']);
    }

    public function test_bank_slip_qr_payload_is_stored_as_pending_manual_review_with_reference(): void
    {
        $invoice = $this->invoice();
        $payload = '0046000600000101030140225202608265jxMRAJ2LxEBdk6et5102TH9104F8E2';

        $submission = app(SlipVerificationService::class)->storeSubmission($invoice, $this->qrFile($payload, 'bank-slip.png'), null);

        $this->assertSame('LOCAL_QR_BANK_SLIP', $submission->verification_provider);
        $this->assertSame('PENDING', $submission->verification_status->value);
        $this->assertSame('202608265jxMRAJ2LxEBdk6et', $submission->transaction_reference);
        $this->assertNull($submission->detected_amount);
    }

    private function invoice(): Invoice
    {
        $property = Property::query()->create(['name' => 'PromptPay Test']);
        $room = Room::query()->create([
            'property_id' => $property->id,
            'room_number' => '101',
            'room_type' => 'STANDARD',
            'default_monthly_rate' => '4500.00',
            'default_daily_rate' => '500.00',
            'default_deposit' => '8000.00',
            'default_electricity_rate' => '8.00',
            'default_water_rate' => '18.00',
            'status' => 'OCCUPIED',
        ]);
        $tenant = Tenant::query()->create(['first_name' => 'Somchai', 'last_name' => 'Jaidee', 'phone' => '0812345678']);
        $contract = Contract::query()->create([
            'contract_number' => 'CTR-TEST-001',
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'rental_type' => 'MONTHLY',
            'start_date' => '2026-09-01',
            'monthly_rate' => '4500.00',
            'deposit_required' => '8000.00',
            'electricity_rate' => '8.00',
            'water_rate' => '18.00',
            'due_day' => 5,
            'grace_period_days' => 3,
            'prorate_method' => 'FIXED_30',
            'status' => 'ACTIVE',
        ]);

        return Invoice::query()->create([
            'invoice_number' => 'INV-TEST-001',
            'contract_id' => $contract->id,
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'period_start' => '2026-09-01',
            'period_end' => '2026-09-30',
            'issue_date' => '2026-09-30',
            'due_date' => '2026-10-05',
            'subtotal' => '5622.00',
            'discount' => '0.00',
            'total' => '5622.00',
            'paid_amount' => '0.00',
            'outstanding_amount' => '5622.00',
            'status' => 'ISSUED',
            'issued_at' => now(),
            'locked_at' => now(),
        ]);
    }

    private function qrFile(string $payload, string $name): UploadedFile
    {
        $dataUri = (new QRCode(new QROptions([
            'eccLevel' => EccLevel::M,
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 8,
        ])))->render($payload);

        $path = sys_get_temp_dir().'/'.$name;
        file_put_contents($path, base64_decode(substr($dataUri, strpos($dataUri, ',') + 1)));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }
}
