<?php

use App\Http\Controllers\BatchMeterController;
use App\Http\Controllers\BillingCycleController;
use App\Http\Controllers\BillingReviewController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LineWebhookController;
use App\Http\Controllers\MaintenanceRequestController;
use App\Http\Controllers\MeterPhotoController;
use App\Http\Controllers\MoveInController;
use App\Http\Controllers\MoveOutController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentVerificationController;
use App\Http\Controllers\PublicBillController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantLineLinkController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

Route::resource('rooms', RoomController::class);
Route::resource('tenants', TenantController::class);
Route::post('tenants/{tenant}/line-link-token', [TenantLineLinkController::class, 'store'])->name('tenants.line-link-token.store');
Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index');
Route::get('contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
Route::post('contracts/{contract}/renew', [ContractController::class, 'renew'])->name('contracts.renew');

Route::get('move-ins/create', [MoveInController::class, 'create'])->name('move-ins.create');
Route::post('move-ins', [MoveInController::class, 'store'])->name('move-ins.store');
Route::get('move-outs/{contract}/create', [MoveOutController::class, 'create'])->name('move-outs.create');
Route::post('move-outs/{contract}', [MoveOutController::class, 'store'])->name('move-outs.store');
Route::get('move-out-settlements/{moveOutSettlement}', [MoveOutController::class, 'show'])->name('move-outs.show');
Route::post('move-out-settlements/{moveOutSettlement}/cleaning-complete', [MoveOutController::class, 'cleaningComplete'])->name('move-outs.cleaning-complete');

Route::get('meters/batch', [BatchMeterController::class, 'index'])->name('meters.batch');
Route::post('meters/batch', [BatchMeterController::class, 'store'])->name('meters.batch.store');
Route::get('meter-readings/{meterReading}/photo', [MeterPhotoController::class, 'show'])->name('meter-readings.photo');

Route::resource('billing-cycles', BillingCycleController::class)->only(['index', 'create', 'store', 'show']);
Route::get('billing/review/{billingCycle}', [BillingReviewController::class, 'show'])->name('billing.review.show');
Route::post('billing/review/{billingCycle}/generate', [BillingReviewController::class, 'generate'])->name('billing.review.generate');
Route::post('billing-drafts/{billingDraft}/recalculate', [BillingReviewController::class, 'recalculate'])->name('billing-drafts.recalculate');
Route::post('billing-drafts/{billingDraft}/items', [BillingReviewController::class, 'addItem'])->name('billing-drafts.items.store');
Route::delete('billing-draft-items/{billingDraftItem}', [BillingReviewController::class, 'removeItem'])->name('billing-draft-items.destroy');
Route::post('billing/confirm', [BillingReviewController::class, 'confirm'])->name('billing.confirm');

Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');

Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
Route::get('payments/verify', [PaymentVerificationController::class, 'index'])->name('payments.verify');
Route::post('payments/verify/{paymentSubmission}', [PaymentVerificationController::class, 'update'])->name('payments.verify.update');
Route::get('receipts/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
Route::get('receipts/{receipt}/pdf', [ReceiptController::class, 'pdf'])->name('receipts.pdf');

Route::get('maintenance', [MaintenanceRequestController::class, 'index'])->name('maintenance.index');
Route::post('maintenance', [MaintenanceRequestController::class, 'store'])->name('maintenance.store');
Route::patch('maintenance/{maintenanceRequest}', [MaintenanceRequestController::class, 'update'])->name('maintenance.update');
Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
Route::post('settings/line', [SettingController::class, 'updateLine'])->name('settings.line.update');
Route::post('settings/line/owner-user', [SettingController::class, 'setOwnerUser'])->name('settings.line.owner-user');
Route::post('settings/line/test', [SettingController::class, 'testLine'])->name('settings.line.test');
Route::post('settings/promptpay', [SettingController::class, 'updatePromptPay'])->name('settings.promptpay.update');
Route::get('search', SearchController::class)->name('search');

Route::get('pay/{token}', [PublicBillController::class, 'show'])->name('public.bill.show');
Route::get('pay/{token}/promptpay-qr.png', [PublicBillController::class, 'promptPayQr'])->name('public.bill.promptpay-qr');
Route::post('pay/{token}/slip', [PublicBillController::class, 'uploadSlip'])->name('public.bill.slip');
Route::get('webhooks/line', [LineWebhookController::class, 'status'])->name('webhooks.line.status');
Route::post('webhooks/line', LineWebhookController::class)->name('webhooks.line');
