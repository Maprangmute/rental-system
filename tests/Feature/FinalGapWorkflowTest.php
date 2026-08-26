<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\MeterType;
use App\Enums\RoomStatus;
use App\Jobs\SendLineNotificationJob;
use App\Models\BillingCycle;
use App\Models\BillingDraft;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MaintenanceRequest;
use App\Models\Property;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantLineLinkToken;
use App\Services\BillingDraftService;
use App\Services\InvoiceService;
use App\Services\MeterReadingService;
use App\Services\MoveInService;
use App\Services\PromptPayQrService;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FinalGapWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_complete_move_out_settlement_and_return_room_to_vacant(): void
    {
        $contract = $this->activeContract();

        $response = $this->post(route('move-outs.store', $contract), [
            'move_out_date' => '2026-09-30',
            'final_electricity_current' => '1600.00',
            'final_water_current' => '225.00',
            'damage_items' => [
                ['description' => 'ประตูเสีย', 'quantity' => '1', 'unit_price' => '1500.00'],
            ],
        ]);

        $settlement = $contract->refresh()->moveOutSettlement()->firstOrFail();

        $response->assertRedirect(route('move-outs.show', $settlement));
        $this->assertSame(ContractStatus::Completed, $contract->refresh()->status);
        $this->assertSame(RoomStatus::Cleaning, $contract->room->refresh()->status);
        $this->assertSame('2390.00', $settlement->total_deduction);
        $this->assertSame('5610.00', $settlement->refund_amount);

        $this->post(route('move-outs.cleaning-complete', $settlement))->assertRedirect(route('rooms.show', $contract->room));
        $this->assertSame(RoomStatus::Vacant, $contract->room->refresh()->status);
    }

    public function test_maintenance_request_can_be_created_and_updated(): void
    {
        $property = Property::query()->create(['name' => 'Main Property']);
        $room = Room::query()->create([
            'property_id' => $property->id,
            'room_number' => 'M01',
            'room_type' => 'STANDARD',
            'default_monthly_rate' => '4500.00',
            'default_daily_rate' => '500.00',
            'default_deposit' => '8000.00',
            'default_electricity_rate' => '8.00',
            'default_water_rate' => '18.00',
            'status' => RoomStatus::Vacant,
        ]);

        $this->post(route('maintenance.store'), [
            'room_id' => $room->id,
            'category' => 'แอร์',
            'description' => 'แอร์ไม่เย็น',
            'reported_date' => '2026-09-01',
            'estimated_cost' => '800.00',
        ])->assertRedirect();

        $this->assertDatabaseHas('maintenance_requests', ['room_id' => $room->id, 'status' => 'OPEN']);

        $request = MaintenanceRequest::query()->firstOrFail();
        $this->patch(route('maintenance.update', $request), [
            'status' => 'COMPLETED',
            'actual_cost' => '750.00',
        ])->assertRedirect();

        $this->assertDatabaseHas('maintenance_requests', ['id' => $request->id, 'status' => 'COMPLETED', 'actual_cost' => '750.00']);
    }

    public function test_settings_line_test_queues_notification_without_requiring_config(): void
    {
        Queue::fake();

        $this->post(route('settings.line.test'))->assertRedirect();

        $this->assertDatabaseHas('notification_logs', ['event' => 'line_test', 'status' => 'PENDING']);
        Queue::assertPushed(SendLineNotificationJob::class);
    }

    public function test_line_webhook_links_tenant_with_signed_token_message(): void
    {
        config(['services.line.channel_secret' => 'secret']);

        $tenant = Tenant::query()->create(['first_name' => 'Line', 'last_name' => 'Tenant', 'phone' => '0800000000']);
        $token = TenantLineLinkToken::query()->create([
            'tenant_id' => $tenant->id,
            'token' => 'ABC12345',
            'expires_at' => now()->addHour(),
        ]);
        $payload = json_encode([
            'events' => [[
                'source' => ['userId' => 'U123'],
                'message' => ['text' => 'LINK ABC12345'],
            ]],
        ], JSON_THROW_ON_ERROR);

        $signature = base64_encode(hash_hmac('sha256', $payload, 'secret', true));

        $this->withHeader('X-Line-Signature', $signature)
            ->postJson(route('webhooks.line'), json_decode($payload, true, 512, JSON_THROW_ON_ERROR))
            ->assertOk();

        $this->assertSame('U123', $tenant->refresh()->line_user_id);
        $this->assertNotNull($token->refresh()->used_at);
    }

    public function test_line_webhook_receives_slip_image_reads_qr_and_replies_with_status(): void
    {
        config([
            'services.line.channel_secret' => 'secret',
            'services.line.channel_access_token' => 'token',
        ]);

        Setting::query()->create(['group' => 'PROMPTPAY', 'key' => 'identifier', 'value' => '0441699743', 'type' => 'string']);
        $contract = $this->activeContract();
        $contract->tenant->update(['line_user_id' => 'U-TENANT']);
        $invoice = $this->issuedInvoice($contract);
        $payload = app(PromptPayQrService::class)->payload('0441699743', $invoice->outstanding_amount, 'LINEQR101');
        $image = $this->qrImage($payload);

        Http::fake([
            'https://api-data.line.me/v2/bot/message/LINE-MSG-1/content' => Http::response($image, 200, ['Content-Type' => 'image/png']),
            'https://api.line.me/v2/bot/message/reply' => Http::response(['sentMessages' => []], 200),
        ]);

        $body = [
            'events' => [[
                'type' => 'message',
                'replyToken' => 'reply-token',
                'source' => ['userId' => 'U-TENANT'],
                'message' => ['id' => 'LINE-MSG-1', 'type' => 'image'],
            ]],
        ];
        $json = json_encode($body, JSON_THROW_ON_ERROR);
        $signature = base64_encode(hash_hmac('sha256', $json, 'secret', true));

        $this->withHeader('X-Line-Signature', $signature)
            ->postJson(route('webhooks.line'), $body)
            ->assertOk();

        $this->assertDatabaseHas('payment_submissions', [
            'invoice_id' => $invoice->id,
            'verification_provider' => 'LOCAL_QR',
            'verification_status' => 'VERIFIED',
            'detected_amount' => '5622.00',
            'transaction_reference' => 'LINEQR101',
        ]);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.line.me/v2/bot/message/reply'
            && str_contains($request['messages'][0]['text'], 'ยอดตรงกับบิลแล้ว')
        );
    }

    private function activeContract(): Contract
    {
        $property = Property::query()->create(['name' => 'Main Property']);
        $tenant = Tenant::query()->create(['first_name' => 'Somchai', 'last_name' => 'Jaidee', 'phone' => '0812345678']);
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

        return app(MoveInService::class)->moveIn([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'rental_type' => 'MONTHLY',
            'start_date' => '2026-09-01',
            'monthly_rate' => '4500.00',
            'deposit_required' => '8000.00',
            'deposit_received' => '8000.00',
            'deposit_received_date' => '2026-09-01',
            'electricity_rate' => '8.00',
            'water_rate' => '18.00',
            'due_day' => 5,
            'grace_period_days' => 3,
            'prorate_method' => 'FIXED_30',
            'initial_electricity_reading' => '1500.00',
            'initial_water_reading' => '220.00',
        ]);
    }

    private function issuedInvoice(Contract $contract): Invoice
    {
        $cycle = BillingCycle::query()->create([
            'property_id' => $contract->room->property_id,
            'cycle_name' => 'September 2026',
            'period_start' => '2026-09-01',
            'period_end' => '2026-09-30',
            'status' => 'DRAFT',
        ]);

        app(MeterReadingService::class)->record($contract, $cycle, MeterType::Electricity, [
            'current_reading' => '1620.00',
        ]);
        app(MeterReadingService::class)->record($contract, $cycle, MeterType::Water, [
            'current_reading' => '229.00',
        ]);

        app(BillingDraftService::class)->generateForCycle($cycle);

        return app(InvoiceService::class)->issueFromDraft(BillingDraft::query()->firstOrFail());
    }

    private function qrImage(string $payload): string
    {
        $dataUri = (new QRCode(new QROptions([
            'eccLevel' => EccLevel::M,
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 8,
        ])))->render($payload);

        return base64_decode(substr($dataUri, strpos($dataUri, ',') + 1));
    }
}
