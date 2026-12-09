<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin SER Platform')</title>
    <link rel="icon" type="image/svg+xml" href="/icon.svg?v=2">
    <link rel="shortcut icon" href="/icon.svg?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-screen h-dvh overflow-hidden bg-slate-50 text-slate-800 flex flex-col md:flex-row">
    <!-- Topbar Mobile (Terkunci di atas pada layar HP) -->
    <header class="z-20 flex shrink-0 items-center justify-between bg-slate-900 px-4 py-3 text-white shadow md:hidden">
        <div>
            <span class="block text-sm font-bold leading-tight">SER Admin Panel</span>
            <span class="block text-[11px] text-slate-400">Speech Emotion Recognition</span>
        </div>
        <button id="open-sidebar-btn" type="button" aria-label="Buka Menu"
            class="cursor-pointer touch-manipulation rounded-lg border border-slate-700 p-2.5 text-slate-200 hover:bg-slate-800 active:bg-slate-700">
            <svg class="h-5 w-5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </header>

    <!-- Backdrop Mobile -->
    <div id="sidebar-backdrop"
         class="fixed inset-0 z-30 hidden cursor-pointer touch-manipulation bg-slate-900/60 md:hidden"></div>

    <!-- Sidebar (Terkunci setinggi layar penuh, tombol Logout tetap di bawah) -->
    <aside id="admin-sidebar"
           class="shadow-lg fixed inset-y-0 left-0 z-40 flex h-full w-64 -translate-x-full flex-col bg-slate-900 text-slate-200 transition-transform duration-200 ease-in-out md:static md:h-full md:translate-x-0 md:shrink-0">
        <div class="flex shrink-0 items-center justify-between border-b border-slate-800 p-6">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-white">SER Admin Panel</h1>
                <p class="mt-0.5 text-xs text-slate-400">Speech Emotion Recognition</p>
            </div>
            <button id="close-sidebar-btn" type="button" aria-label="Tutup Menu"
                class="cursor-pointer rounded-lg p-1 text-slate-400 hover:bg-slate-800 hover:text-white md:hidden">
                <svg class="h-5 w-5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <nav class="min-h-0 flex-1 space-y-1.5 overflow-y-auto p-4 text-sm">
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-3 rounded-xl px-4 py-2.5 font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                Dashboard
            </a>
            <a href="{{ route('admin.models.index') }}"
               class="flex items-center gap-3 rounded-xl px-4 py-2.5 font-medium transition {{ request()->routeIs('admin.models.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                Manajemen Model AI
            </a>
            <a href="{{ route('admin.histories.single') }}"
               class="flex items-center gap-3 rounded-xl px-4 py-2.5 font-medium transition {{ request()->routeIs('admin.histories.single*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                Riwayat Audio Tunggal
            </a>
            <a href="{{ route('admin.histories.batch') }}"
               class="flex items-center gap-3 rounded-xl px-4 py-2.5 font-medium transition {{ request()->routeIs('admin.histories.batch*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                Riwayat Analisis Batch
            </a>
        </nav>

        <div class="shrink-0 border-t border-slate-800 p-4">
            <div class="mb-3 px-2">
                <p class="text-xs text-slate-400">Masuk sebagai</p>
                <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="w-full cursor-pointer rounded-xl bg-red-600/90 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-600">
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content (Satu-satunya area yang di-scroll) -->
    <main class="min-h-0 min-w-0 flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
        <div class="mx-auto max-w-6xl">
            @if (session('success'))
                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-700 sm:mb-6 sm:text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 sm:mb-6 sm:text-sm">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openBtn = document.getElementById('open-sidebar-btn');
            const closeBtn = document.getElementById('close-sidebar-btn');

            function toggleAdminSidebar() {
                sidebar.classList.toggle('-translate-x-full');
                backdrop.classList.toggle('hidden');
            }

            if (openBtn) openBtn.addEventListener('click', toggleAdminSidebar);
            if (closeBtn) closeBtn.addEventListener('click', toggleAdminSidebar);
            if (backdrop) backdrop.addEventListener('click', toggleAdminSidebar);
        });
    </script>
</body>
</html>
