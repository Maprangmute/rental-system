@csrf
<div class="grid gap-4 lg:grid-cols-2">
    @if ($properties->isNotEmpty())
        <label class="block">
            <span class="text-sm font-medium text-zinc-700">ทรัพย์สิน</span>
            <select name="property_id" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
                @foreach ($properties as $property)
                    <option value="{{ $property->id }}" @selected(old('property_id', $room->property_id ?? '') == $property->id)>{{ $property->name }}</option>
                @endforeach
            </select>
        </label>
    @else
        <label class="block">
            <span class="text-sm font-medium text-zinc-700">ชื่อทรัพย์สิน</span>
            <input name="property_name" value="{{ old('property_name') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required>
        </label>
    @endif

    <label class="block">
        <span class="text-sm font-medium text-zinc-700">เลขห้อง</span>
        <input name="room_number" value="{{ old('room_number', $room->room_number ?? '') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required>
    </label>

    <label class="block">
        <span class="text-sm font-medium text-zinc-700">ประเภทห้อง</span>
        <input name="room_type" value="{{ old('room_type', $room->room_type ?? 'STANDARD') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required>
    </label>

    <label class="block">
        <span class="text-sm font-medium text-zinc-700">สถานะห้อง</span>
        <select name="status" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', isset($room) ? $room->status->value : 'VACANT') === $status->value)>{{ \App\Support\ThaiLabel::enum($status) }}</option>
            @endforeach
        </select>
    </label>

    @foreach ([
        'default_monthly_rate' => 'ค่าเช่ารายเดือนเริ่มต้น',
        'default_daily_rate' => 'ค่าเช่ารายวันเริ่มต้น',
        'default_deposit' => 'เงินประกันเริ่มต้น',
        'default_electricity_rate' => 'ค่าไฟต่อหน่วยเริ่มต้น',
        'default_water_rate' => 'ค่าน้ำต่อหน่วยเริ่มต้น',
    ] as $field => $label)
        <label class="block">
            <span class="text-sm font-medium text-zinc-700">{{ $label }}</span>
            <input type="number" step="0.01" min="0" name="{{ $field }}" value="{{ old($field, $room->{$field} ?? '0.00') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required>
        </label>
    @endforeach
</div>

<label class="mt-4 block">
    <span class="text-sm font-medium text-zinc-700">หมายเหตุ</span>
    <textarea name="notes" rows="3" class="mt-1 w-full rounded-md border-zinc-300 text-sm">{{ old('notes', $room->notes ?? '') }}</textarea>
</label>

<div class="sticky bottom-0 mt-6 flex justify-end gap-2 border-t border-zinc-200 bg-white/95 py-4">
    <a href="{{ route('rooms.index') }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-semibold text-zinc-700">ยกเลิก</a>
    <button class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-semibold text-white">บันทึกห้อง</button>
</div>
