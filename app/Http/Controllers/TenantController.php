<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(): View
    {
        $tenants = Tenant::query()
            ->withCount('contracts')
            ->orderBy('first_name')
            ->paginate(20);

        return view('tenants.index', compact('tenants'));
    }

    public function create(): View
    {
        return view('tenants.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = Tenant::query()->create($this->validateTenant($request));

        return redirect()->route('tenants.show', $tenant)->with('status', 'เพิ่มผู้เช่าเรียบร้อย');
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load(['contracts.room']);

        return view('tenants.show', compact('tenant'));
    }

    public function edit(Tenant $tenant): View
    {
        return view('tenants.edit', compact('tenant'));
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $tenant->update($this->validateTenant($request));

        return redirect()->route('tenants.show', $tenant)->with('status', 'แก้ไขผู้เช่าเรียบร้อย');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $tenant->delete();

        return redirect()->route('tenants.index')->with('status', 'เก็บผู้เช่าเข้าคลังเรียบร้อย');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTenant(Request $request): array
    {
        return $request->validate([
            'prefix' => ['nullable', 'string', 'max:30'],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'citizen_id' => ['nullable', 'string', 'max:30'],
            'passport' => ['nullable', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'line_user_id' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string'],
            'emergency_contact' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
