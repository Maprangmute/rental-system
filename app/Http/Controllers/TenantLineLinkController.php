<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\TenantLineLinkToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class TenantLineLinkController extends Controller
{
    public function store(Tenant $tenant): RedirectResponse
    {
        $token = TenantLineLinkToken::query()->create([
            'tenant_id' => $tenant->id,
            'token' => Str::upper(Str::random(8)),
            'expires_at' => now()->addHours(24),
        ]);

        return back()->with('status', 'สร้างรหัสผูก LINE แล้ว: LINK '.$token->token);
    }
}
