<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoicePublicToken;
use Illuminate\Support\Str;

class PublicInvoiceTokenService
{
    public function activeTokenFor(Invoice $invoice): InvoicePublicToken
    {
        $existing = $invoice->publicTokens()
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->first();

        if ($existing) {
            return $existing;
        }

        return $invoice->publicTokens()->create([
            'token' => Str::random(64),
        ]);
    }
}
