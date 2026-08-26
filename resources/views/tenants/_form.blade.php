@csrf
<div class="grid gap-4 lg:grid-cols-2">
    <label class="block">
        <span class="text-sm font-medium text-zinc-700">คำนำหน้า</span>
        <input name="prefix" value="{{ old('prefix', $tenant->prefix ?? '') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium text-zinc-700">ชื่อเล่น</span>
        <input name="nickname" value="{{ old('nickname', $tenant->nickname ?? '') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium text-zinc-700">ชื่อ</span>
        <input name="first_name" value="{{ old('first_name', $tenant->first_name ?? '') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required>
    </label>
    <label class="block">
        <span class="text-sm font-medium text-zinc-700">นามสกุล</span>
        <input name="last_name" value="{{ old('last_name', $tenant->last_name ?? '') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required>
    </label>
    <label class="block">
        <span class="text-sm font-medium text-zinc-700">เบอร์โทร</span>
        <input name="phone" value="{{ old('phone', $tenant->phone ?? '') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required>
    </label>
    <label class="block">
        <span class="text-sm font-medium text-zinc-700">อีเมล</span>
        <input type="email" name="email" value="{{ old('email', $tenant->email ?? '') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium text-zinc-700">เลขบัตรประชาชน</span>
        <input name="citizen_id" value="{{ old('citizen_id', $tenant->citizen_id ?? '') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
    </label>
    <label class="block">
        <span class="text-sm font-medium text-zinc-700">พาสปอร์ต</span>
        <input name="passport" value="{{ old('passport', $tenant->passport ?? '') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
    </label>
</div>
<label class="mt-4 block">
    <span class="text-sm font-medium text-zinc-700">ที่อยู่</span>
    <textarea name="address" rows="3" class="mt-1 w-full rounded-md border-zinc-300 text-sm">{{ old('address', $tenant->address ?? '') }}</textarea>
</label>
<label class="mt-4 block">
    <span class="text-sm font-medium text-zinc-700">ผู้ติดต่อฉุกเฉิน</span>
    <textarea name="emergency_contact" rows="2" class="mt-1 w-full rounded-md border-zinc-300 text-sm">{{ old('emergency_contact', $tenant->emergency_contact ?? '') }}</textarea>
</label>
<label class="mt-4 block">
    <span class="text-sm font-medium text-zinc-700">หมายเหตุ</span>
    <textarea name="notes" rows="3" class="mt-1 w-full rounded-md border-zinc-300 text-sm">{{ old('notes', $tenant->notes ?? '') }}</textarea>
</label>
<div class="sticky bottom-0 mt-6 flex justify-end gap-2 border-t border-zinc-200 bg-white/95 py-4">
    <a href="{{ route('tenants.index') }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold text-zinc-700">ยกเลิก</a>
    <button class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">บันทึกผู้เช่า</button>
</div>
