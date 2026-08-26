@extends('layouts.app')

@section('title', 'รับผู้เช่าเข้าห้อง')
@section('subtitle', 'สร้างผู้เช่า สัญญา บัญชีเงินประกัน และมิเตอร์เริ่มต้นในรายการเดียว')

@section('content')
    @php
        $oldOccupants = collect(old('occupants', []))->filter(fn ($occupant) => filled($occupant['relationship'] ?? null));
        $hasOccupants = old('has_occupants', $oldOccupants->isNotEmpty() ? '1' : '0');
        $occupantCount = (int) old('occupant_count', max(1, $oldOccupants->count()));
        $oldRentalType = old('rental_type', 'MONTHLY');
        $oldDailyUtilityMode = old('daily_utility_mode', 'FIXED_PACKAGE');
    @endphp

    <form method="POST" action="{{ route('move-ins.store') }}" class="space-y-5" x-data="{
        rentalType: @js($oldRentalType),
        dailyUtilityMode: @js($oldDailyUtilityMode),
        hasOccupants: @js($hasOccupants),
        occupantCount: @js($occupantCount),
    }">
        @csrf

        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">ห้อง</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                <label class="block lg:col-span-2">
                    <span class="text-sm font-medium text-zinc-700">ห้องว่าง</span>
                    <select name="room_id" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required>
                        <option value="">เลือกห้อง</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected(old('room_id', request('room_id')) == $room->id)>
                                {{ $room->room_number }} · {{ $room->property->name ?? 'ทรัพย์สิน' }} · รายเดือน {{ number_format($room->default_monthly_rate, 2) }}
                            </option>
                        @endforeach
                    </select>
                </label>
            </div>
        </section>

        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">ผู้เช่า</h2>
            <label class="block">
                <span class="text-sm font-medium text-zinc-700">ผู้เช่าที่มีอยู่</span>
                <select name="tenant_id" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
                    <option value="">สร้างผู้เช่าใหม่ด้านล่าง</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected(old('tenant_id') == $tenant->id)>{{ $tenant->full_name }} · {{ $tenant->phone }}</option>
                    @endforeach
                </select>
            </label>

            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                <label class="block"><span class="text-sm font-medium text-zinc-700">ชื่อ</span><input name="tenant[first_name]" value="{{ old('tenant.first_name') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">นามสกุล</span><input name="tenant[last_name]" value="{{ old('tenant.last_name') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">เบอร์โทร</span><input name="tenant[phone]" value="{{ old('tenant.phone') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">อีเมล</span><input type="email" name="tenant[email]" value="{{ old('tenant.email') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">เลขบัตรประชาชน</span><input name="tenant[citizen_id]" value="{{ old('tenant.citizen_id') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">พาสปอร์ต</span><input name="tenant[passport]" value="{{ old('tenant.passport') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
            </div>
        </section>

        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">ผู้อาศัยร่วม</h2>
            <div class="flex flex-wrap gap-3">
                <label class="flex min-h-12 cursor-pointer items-center gap-2 rounded-md border bg-white px-4 py-3 text-sm font-semibold text-zinc-700" :class="hasOccupants === '0' ? 'border-zinc-950 ring-2 ring-zinc-950/10' : 'border-zinc-300'">
                    <input type="radio" name="has_occupants" value="0" x-model="hasOccupants">
                    ไม่มีผู้อาศัยร่วม
                </label>
                <label class="flex min-h-12 cursor-pointer items-center gap-2 rounded-md border bg-white px-4 py-3 text-sm font-semibold text-zinc-700" :class="hasOccupants === '1' ? 'border-zinc-950 ring-2 ring-zinc-950/10' : 'border-zinc-300'">
                    <input type="radio" name="has_occupants" value="1" x-model="hasOccupants">
                    มีผู้อาศัยร่วม
                </label>
            </div>

            <div class="mt-4 grid gap-4 lg:grid-cols-3" x-show="hasOccupants === '1'" x-cloak>
                <label class="block">
                    <span class="text-sm font-medium text-zinc-700">จำนวนผู้อาศัยร่วม</span>
                    <input type="number" min="1" max="6" name="occupant_count" x-model.number="occupantCount" value="{{ old('occupant_count', $occupantCount) }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
                </label>
            </div>

            <div class="mt-4 grid gap-4 lg:grid-cols-3" x-show="hasOccupants === '1'" x-cloak>
                @for ($i = 0; $i < 6; $i++)
                    <label class="block" x-show="occupantCount >= {{ $i + 1 }}">
                        <span class="text-sm font-medium text-zinc-700">คนที่ {{ $i + 1 }} เป็นใคร</span>
                        <select name="occupants[{{ $i }}][relationship]" class="mt-1 w-full rounded-md border-zinc-300 text-sm">
                            <option value="">เลือกสถานะ</option>
                            @foreach ($relationships as $relationship)
                                <option value="{{ $relationship->value }}" @selected(old("occupants.$i.relationship") === $relationship->value)>{{ \App\Support\ThaiLabel::enum($relationship) }}</option>
                            @endforeach
                        </select>
                    </label>
                @endfor
            </div>
        </section>

        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">ข้อมูลสัญญาและอัตราค่าเช่า</h2>
            <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:max-w-xl">
                @foreach ($rentalTypes as $type)
                    <label class="flex cursor-pointer items-center justify-between rounded-md border bg-white px-4 py-3 text-sm font-semibold text-zinc-700" :class="rentalType === '{{ $type->value }}' ? 'border-zinc-950 ring-2 ring-zinc-950/10' : 'border-zinc-300'">
                        <span>{{ \App\Support\ThaiLabel::enum($type) }}</span>
                        <input type="radio" name="rental_type" value="{{ $type->value }}" x-model="rentalType" @checked(old('rental_type', 'MONTHLY') === $type->value)>
                    </label>
                @endforeach
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <label class="block"><span class="text-sm font-medium text-zinc-700">วันที่เริ่มสัญญา</span><x-thai-date-input name="start_date" :value="old('start_date', now()->toDateString())" required /></label>
                <label class="block" x-show="rentalType === 'DAILY'" x-cloak><span class="text-sm font-medium text-zinc-700">วันที่เช็คเอาต์ / สิ้นสุด</span><x-thai-date-input name="expected_end_date" :value="old('expected_end_date')" x-bind:required="rentalType === 'DAILY'" /></label>
                <label class="block" x-show="rentalType === 'MONTHLY'" x-cloak><span class="text-sm font-medium text-zinc-700">ค่าเช่ารายเดือน</span><input type="number" step="0.01" min="0" name="monthly_rate" value="{{ old('monthly_rate') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" :required="rentalType === 'MONTHLY'"></label>
                <label class="block" x-show="rentalType === 'DAILY'" x-cloak><span class="text-sm font-medium text-zinc-700">ค่าเช่ารายวัน</span><input type="number" step="0.01" min="0" name="daily_rate" value="{{ old('daily_rate') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" :required="rentalType === 'DAILY'"></label>
                <div class="lg:col-span-3" x-show="rentalType === 'DAILY'" x-cloak>
                    <div class="mb-2 text-sm font-medium text-zinc-700">รูปแบบค่าน้ำไฟรายวัน</div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($dailyUtilityModes as $mode)
                            <label class="flex cursor-pointer items-center justify-between rounded-md border bg-white px-4 py-3 text-sm font-semibold text-zinc-700" :class="dailyUtilityMode === '{{ $mode->value }}' ? 'border-zinc-950 ring-2 ring-zinc-950/10' : 'border-zinc-300'">
                                <span>{{ \App\Support\ThaiLabel::enum($mode) }}</span>
                                <input type="radio" name="daily_utility_mode" value="{{ $mode->value }}" x-model="dailyUtilityMode" @checked(old('daily_utility_mode', 'FIXED_PACKAGE') === $mode->value)>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="contents" x-show="rentalType === 'MONTHLY'" x-cloak>
                    <label class="block"><span class="text-sm font-medium text-zinc-700">วันครบกำหนดชำระ</span><input type="number" min="1" max="31" name="due_day" value="{{ old('due_day', 1) }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                    <label class="block"><span class="text-sm font-medium text-zinc-700">ระยะผ่อนผัน</span><input type="number" min="0" max="31" name="grace_period_days" value="{{ old('grace_period_days', 0) }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                    <label class="block"><span class="text-sm font-medium text-zinc-700">วิธีคิดค่าเช่าเฉลี่ย</span><select name="prorate_method" class="mt-1 w-full rounded-md border-zinc-300 text-sm">@foreach ($prorateMethods as $method)<option value="{{ $method->value }}" @selected(old('prorate_method', 'FIXED_30') === $method->value)>{{ \App\Support\ThaiLabel::enum($method) }}</option>@endforeach</select></label>
                </div>
            </div>
        </section>

        <section class="rounded-md border border-zinc-200 bg-white p-5">
            <h2 class="mb-4 font-semibold">เงินประกันและมิเตอร์เริ่มต้น</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                <label class="block"><span class="text-sm font-medium text-zinc-700">เงินประกันที่ต้องเก็บ</span><input type="number" step="0.01" min="0" name="deposit_required" value="{{ old('deposit_required', '0.00') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" required></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">เงินประกันที่รับแล้ว</span><input type="number" step="0.01" min="0" name="deposit_received" value="{{ old('deposit_received', '0.00') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">วันที่รับเงินประกัน</span><x-thai-date-input name="deposit_received_date" :value="old('deposit_received_date', now()->toDateString())" /></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">เลขอ้างอิง</span><input name="deposit_reference" value="{{ old('deposit_reference') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                <div class="contents" x-show="rentalType === 'MONTHLY' || dailyUtilityMode === 'DAILY_PLUS_UTILITIES'" x-cloak>
                    <label class="block"><span class="text-sm font-medium text-zinc-700">ค่าไฟต่อหน่วย</span><input type="number" step="0.01" min="0" name="electricity_rate" value="{{ old('electricity_rate', '0.00') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" :required="rentalType === 'MONTHLY' || dailyUtilityMode === 'DAILY_PLUS_UTILITIES'"></label>
                    <label class="block"><span class="text-sm font-medium text-zinc-700">ค่าน้ำต่อหน่วย</span><input type="number" step="0.01" min="0" name="water_rate" value="{{ old('water_rate', '0.00') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" :required="rentalType === 'MONTHLY' || dailyUtilityMode === 'DAILY_PLUS_UTILITIES'"></label>
                    <label class="block"><span class="text-sm font-medium text-zinc-700">มิเตอร์ไฟเริ่มต้น</span><input type="number" step="0.01" min="0" name="initial_electricity_reading" value="{{ old('initial_electricity_reading', '0.00') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" :required="rentalType === 'MONTHLY' || dailyUtilityMode === 'DAILY_PLUS_UTILITIES'"></label>
                    <label class="block"><span class="text-sm font-medium text-zinc-700">มิเตอร์น้ำเริ่มต้น</span><input type="number" step="0.01" min="0" name="initial_water_reading" value="{{ old('initial_water_reading', '0.00') }}" class="mt-1 w-full rounded-md border-zinc-300 text-sm" :required="rentalType === 'MONTHLY' || dailyUtilityMode === 'DAILY_PLUS_UTILITIES'"></label>
                </div>
            </div>
        </section>

        <div class="sticky bottom-0 flex justify-end gap-2 border-t border-zinc-200 bg-zinc-50/95 py-4">
            <a href="{{ route('dashboard') }}" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-semibold text-zinc-700">ยกเลิก</a>
            <button class="rounded-md bg-zinc-950 px-4 py-2 text-sm font-semibold text-white">สร้างสัญญาและย้ายเข้าห้อง</button>
        </div>
    </form>
@endsection
