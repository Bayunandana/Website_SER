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
<body class="h-screen h-dvh overflow-hidden bg-slate-50 text-slate-900 flex flex-col md:flex-row">
    @php
        $defaultHeaderTitle = match (true) {
            request()->routeIs('admin.dashboard') => 'Dashboard Ringkasan',
            request()->routeIs('admin.models.index') => 'Manajemen Model AI',
            request()->routeIs('admin.models.create') => 'Tambah Model AI Baru',
            request()->routeIs('admin.models.edit') => 'Edit Model AI',
            request()->routeIs('admin.histories.single*') => 'Riwayat Audio Tunggal',
            request()->routeIs('admin.histories.batch.show') => 'Detail Evaluasi Batch',
            request()->routeIs('admin.histories.batch*') => 'Riwayat Analisis Batch',
            default => 'Admin Panel',
        };

        $defaultHeaderSubtitle = match (true) {
            request()->routeIs('admin.dashboard') => 'Pantau ketersediaan model AI dan aktivitas pengenalan emosi suara',
            request()->routeIs('admin.models.index') => 'Kelola berkas model .keras / .h5 (single & multi-fold ensemble)',
            request()->routeIs('admin.models.create') => 'Unggah berkas bobot model dan tentukan label kelas emosi',
            request()->routeIs('admin.models.edit') => 'Perbarui konfigurasi model atau tambah berkas fold',
            request()->routeIs('admin.histories.single*') => 'Log seluruh pengujian audio unggahan maupun rekaman mikrofon',
            request()->routeIs('admin.histories.batch.show') => 'Rincian metrik dan hasil prediksi per berkas audio',
            request()->routeIs('admin.histories.batch*') => 'Rekap metrik evaluasi dataset secara massal',
            default => 'Speech Emotion Recognition Platform',
        };
    @endphp

    <!-- Backdrop Mobile -->
    <div id="sidebar-backdrop"
         class="fixed inset-0 z-30 hidden cursor-pointer touch-manipulation bg-slate-900/40 backdrop-blur-sm md:hidden"></div>

    <!-- Sidebar -->
    <aside id="admin-sidebar"
           class="shadow-lg fixed inset-y-0 left-0 z-40 flex h-full w-64 -translate-x-full flex-col border-r border-slate-200 bg-white text-slate-700 transition-transform duration-200 ease-in-out md:static md:h-full md:translate-x-0 md:shrink-0">
        <!-- Brand Header (Tinggi h-16 sejajar dengan Header Konten) -->
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 px-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M2 13a2 2 0 0 0 2-2V7a2 2 0 0 1 4 0v13a2 2 0 0 0 4 0V4a2 2 0 0 1 4 0v13a2 2 0 0 0 4 0v-4a2 2 0 0 1 2-2"/>
                    </svg>
                </span>
                <div>
                    <span class="block text-sm font-bold leading-tight text-slate-900">SER Admin</span>
                    <span class="block text-[11px] text-slate-500">Speech Emotion Panel</span>
                </div>
            </a>

            <button id="close-sidebar-btn" type="button" aria-label="Tutup Menu"
                class="cursor-pointer rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 md:hidden">
                <svg class="h-5 w-5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Menu Navigasi -->
        <nav class="min-h-0 flex-1 space-y-1.5 overflow-y-auto p-3.5 text-sm">
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 font-semibold text-indigo-700' : 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="h-4 w-4 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('admin.models.index') }}"
               class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.models.*') ? 'bg-indigo-50 font-semibold text-indigo-700' : 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="h-4 w-4 shrink-0 {{ request()->routeIs('admin.models.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2M15 20v2M2 15h2M2 9h2M20 15h2M20 9h2M9 2v2M9 20v2"/>
                </svg>
                <span>Manajemen Model AI</span>
            </a>

            <a href="{{ route('admin.histories.single') }}"
               class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.histories.single*') ? 'bg-indigo-50 font-semibold text-indigo-700' : 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="h-4 w-4 shrink-0 {{ request()->routeIs('admin.histories.single*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/>
                </svg>
                <span>Riwayat Audio Tunggal</span>
            </a>

            <a href="{{ route('admin.histories.batch') }}"
               class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.histories.batch*') ? 'bg-indigo-50 font-semibold text-indigo-700' : 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="h-4 w-4 shrink-0 {{ request()->routeIs('admin.histories.batch*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/>
                </svg>
                <span>Riwayat Analisis Batch</span>
            </a>
        </nav>

        <!-- Footer Profil & Tombol Ikon Logout -->
        <div class="shrink-0 border-t border-slate-200/80 bg-slate-50/70 p-3.5">
            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2.5 shadow-sm">
                <div class="min-w-0">
                    <p class="text-[11px] text-slate-400">Administrator</p>
                    <p class="truncate text-xs font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Logout" aria-label="Logout"
                        class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-red-50 text-red-600 transition hover:bg-red-100 hover:text-red-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Kolom Kanan: Header Konten + Area Scroll -->
    <div class="flex min-h-0 min-w-0 flex-1 flex-col">
        <!-- Header Setiap Konten (Sticky, Tinggi h-16 sejajar dengan Sidebar) -->
        <header class="shadow-md relative z-20 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <!-- Tombol Hamburger Mobile -->
                <button id="open-sidebar-btn" type="button" aria-label="Buka Menu"
                    class="inline-flex h-9 w-9 shrink-0 cursor-pointer touch-manipulation items-center justify-center rounded-xl border border-slate-200 text-slate-700 transition hover:bg-slate-100 active:bg-slate-200 md:hidden">
                    <svg class="h-5 w-5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Slot Ikon Tambahan Kiri (misal tombol Kembali) -->
                @yield('header-leading')

                <!-- Judul & Subjudul Konten -->
                <div class="min-w-0">
                    <h1 class="truncate text-base font-bold leading-tight text-slate-900 sm:text-lg">
                        @yield('header-title', $defaultHeaderTitle)
                    </h1>
                    <p class="hidden truncate text-xs text-slate-500 sm:block">
                        @yield('header-subtitle', $defaultHeaderSubtitle)
                    </p>
                </div>
            </div>

            <!-- Aksi Kanan Header -->
            <div class="flex shrink-0 items-center gap-2">
                @yield('header-actions')

                <!-- Tautan Cepat ke Frontend Next.js -->
                <a id="frontend-link-btn"
                   href="http://localhost:3000"
                   target="_blank"
                   rel="noopener noreferrer"
                   title="Buka Website Frontend"
                   aria-label="Buka Website Frontend"
                   class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                    </svg>
                </a>
            </div>
        </header>

        <!-- Main Content (Area Scroll) -->
        <main class="min-h-0 min-w-0 flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
            <div class="mx-auto max-w-6xl">
                @if (session('success'))
                    <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-700 sm:mb-6 sm:text-sm">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 sm:mb-6 sm:text-sm">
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
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openBtn = document.getElementById('open-sidebar-btn');
            const closeBtn = document.getElementById('close-sidebar-btn');
            const frontendBtn = document.getElementById('frontend-link-btn');

            function toggleAdminSidebar() {
                sidebar.classList.toggle('-translate-x-full');
                backdrop.classList.toggle('hidden');
            }

            if (openBtn) openBtn.addEventListener('click', toggleAdminSidebar);
            if (closeBtn) closeBtn.addEventListener('click', toggleAdminSidebar);
            if (backdrop) backdrop.addEventListener('click', toggleAdminSidebar);

            // Otomatis sesuaikan link Frontend saat diakses dari HP via IP Wi-Fi
            if (frontendBtn && window.location.hostname) {
                frontendBtn.href = `http://${window.location.hostname}:3000`;
            }
        });
    </script>
</body>
</html>
