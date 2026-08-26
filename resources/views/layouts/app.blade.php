<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'ระบบบริหารห้องเช่า') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-zinc-50 text-zinc-950 antialiased">
    <div class="min-h-screen lg:flex">
        <aside class="border-b border-zinc-200 bg-white lg:fixed lg:inset-y-0 lg:w-64 lg:border-b-0 lg:border-r">
            <div class="flex h-16 items-center px-5 text-lg font-semibold">ระบบห้องเช่า</div>
            <nav class="flex gap-1 overflow-x-auto px-3 pb-3 text-sm lg:block lg:space-y-1 lg:overflow-visible">
                @foreach ([
                    ['แดชบอร์ด', route('dashboard')],
                    ['ห้องพัก', route('rooms.index')],
                    ['ผู้เช่า', route('tenants.index')],
                    ['สัญญา', route('contracts.index')],
                    ['ย้ายเข้า', route('move-ins.create')],
                    ['มิเตอร์', route('meters.batch')],
                    ['วางบิล', route('billing-cycles.index')],
                    ['รับชำระ', route('payments.index')],
                    ['ซ่อมบำรุง', route('maintenance.index')],
                    ['รายงาน', route('reports.index')],
                    ['รายจ่าย', route('expenses.index')],
                    ['ตั้งค่า', route('settings.index')],
                ] as [$label, $url])
                    <a href="{{ $url }}" class="block rounded-md px-3 py-2 font-medium text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950">{{ $label }}</a>
                @endforeach
                <form action="{{ route('search') }}" method="GET" class="px-0 py-2 lg:px-3">
                    <input name="q" value="{{ request('q') }}" placeholder="ค้นหา..." class="w-48 rounded-md border-zinc-300 text-sm lg:w-full">
                </form>
            </nav>
        </aside>

        <main class="flex-1 lg:pl-64">
            <header class="sticky top-0 z-10 border-b border-zinc-200 bg-white/90 px-4 py-4 backdrop-blur lg:px-8">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h1 class="text-xl font-semibold">@yield('title', 'แดชบอร์ด')</h1>
                        @hasSection('subtitle')
                            <p class="mt-1 text-sm text-zinc-500">@yield('subtitle')</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">@yield('actions')</div>
                </div>
            </header>

            <div class="px-4 py-6 lg:px-8">
                @if (session('status'))
                    <div class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <div class="font-semibold">กรุณาตรวจสอบข้อมูลที่กรอก</div>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
