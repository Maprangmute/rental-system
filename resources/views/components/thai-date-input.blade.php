@props([
    'name',
    'value' => '',
    'required' => false,
])

@php
    $id = $attributes->get('id') ?? 'thai-date-'.str_replace(['[', ']', '.'], '-', $name);
@endphp

<div x-data="thaiDateField(@js($value))" x-init="init()" class="relative" @click.outside="closePicker()">
    <input type="hidden" name="{{ $name }}" x-model="gregorian">
    <div class="relative">
        <input
            id="{{ $id }}"
            type="text"
            x-model="display"
            @focus="openPicker()"
            @click="openPicker()"
            @input.debounce.200ms="syncFromDisplay()"
            @blur="normalizeDisplay()"
            @keydown.escape.prevent="closePicker()"
            placeholder="วว/ดด/พ.ศ."
            inputmode="numeric"
            autocomplete="off"
            @if ($required) required @endif
            {{ $attributes->except(['id'])->merge(['class' => 'mt-1 w-full rounded-md border-zinc-300 pr-11 text-sm']) }}
        >
        <button type="button" class="absolute inset-y-0 right-0 mt-1 flex w-11 items-center justify-center rounded-r-md text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900" @click="openPicker()" aria-label="เลือกวันที่">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M8 2v4M16 2v4M3 10h18" />
                <rect width="18" height="18" x="3" y="4" rx="2" />
            </svg>
        </button>
    </div>
    <div x-show="pickerOpen" x-cloak class="absolute z-30 mt-2 w-80 rounded-md border border-zinc-200 bg-white p-3 shadow-lg">
        <div class="mb-3 flex items-center justify-between">
            <button type="button" class="rounded-md border border-zinc-300 px-3 py-1.5 text-sm font-semibold hover:bg-zinc-50" @click="previousMonth()">ก่อนหน้า</button>
            <div class="text-sm font-semibold" x-text="`${monthNames[viewMonth]} ${viewYear + 543}`"></div>
            <button type="button" class="rounded-md border border-zinc-300 px-3 py-1.5 text-sm font-semibold hover:bg-zinc-50" @click="nextMonth()">ถัดไป</button>
        </div>
        <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-zinc-500">
            <div>อา</div>
            <div>จ</div>
            <div>อ</div>
            <div>พ</div>
            <div>พฤ</div>
            <div>ศ</div>
            <div>ส</div>
        </div>
        <div class="mt-1 grid grid-cols-7 gap-1">
            <template x-for="(day, index) in days()" :key="index">
                <button
                    type="button"
                    class="flex aspect-square items-center justify-center rounded-md text-sm font-medium"
                    :class="{
                        'text-transparent pointer-events-none': !day,
                        'bg-zinc-950 text-white': isSelected(day),
                        'text-zinc-700 hover:bg-zinc-100': day && !isSelected(day),
                    }"
                    x-text="day || '0'"
                    @click="selectDay(day)"
                ></button>
            </template>
        </div>
    </div>
    <div class="mt-1 text-xs text-zinc-500">ตัวอย่าง 01/09/2569</div>
</div>
