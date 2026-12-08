<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin SER Platform')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-200 flex flex-col shrink-0">
        <div class="p-6 border-b border-slate-800">
            <h1 class="text-lg font-bold text-white tracking-tight">SER Admin Panel</h1>
            <p class="text-xs text-slate-400 mt-0.5">Speech Emotion Recognition</p>
        </div>

        <nav class="flex-1 p-4 space-y-1.5 text-sm">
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

        <div class="p-4 border-t border-slate-800">
            <div class="mb-3 px-2">
                <p class="text-xs text-slate-400">Masuk sebagai</p>
                <p class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="w-full rounded-xl bg-red-600/90 px-4 py-2 text-xs font-semibold text-white hover:bg-red-600 transition">
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-8 overflow-y-auto">
        <div class="max-w-6xl mx-auto">
            @if (session('success'))
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</body>
</html>
