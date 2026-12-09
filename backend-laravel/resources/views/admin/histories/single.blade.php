@extends('layouts.admin')

@section('title', 'Riwayat Pengenalan Emosi Tunggal')

@section('content')
@php
    $selectedEmotion = request('emotion', '');
@endphp

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="text-xl font-bold text-slate-800 sm:text-2xl">Riwayat Pengenalan Emosi (Audio Tunggal)</h2>
        <p class="text-xs text-slate-500 sm:text-sm">Log seluruh pengujian audio unggahan maupun rekaman mikrofon pengguna.</p>
    </div>

    <!-- Custom Dropdown Filter Emosi -->
    <form id="emotion-filter-form" method="GET" class="relative w-full sm:w-56">
        <input type="hidden" name="emotion" id="emotion-filter-input" value="{{ $selectedEmotion }}">

        <button
            type="button"
            id="emotion-dropdown-btn"
            aria-haspopup="listbox"
            aria-expanded="false"
            class="flex w-full cursor-pointer touch-manipulation items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-left text-sm font-medium shadow-sm transition focus:outline-none focus:ring-2 focus:ring-indigo-500 {{ $selectedEmotion !== '' ? 'border-indigo-300 bg-indigo-50/50 text-indigo-700 hover:bg-indigo-50' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}"
        >
            <span class="flex min-w-0 items-center gap-2">
                <svg class="h-4 w-4 shrink-0 {{ $selectedEmotion !== '' ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                </svg>
                <span class="truncate">{{ $selectedEmotion !== '' ? $selectedEmotion : 'Semua Emosi' }}</span>
            </span>

            <svg id="emotion-dropdown-chevron" class="h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <div
            id="emotion-dropdown-menu"
            role="listbox"
            class="hidden absolute right-0 z-30 mt-2 max-h-64 w-full min-w-[210px] space-y-1 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl"
        >
            <div class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                Filter Kelas Emosi
            </div>

            <!-- Opsi Semua Emosi -->
            <button
                type="button"
                data-emotion=""
                class="emotion-option flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl px-3 py-2 text-left text-sm transition {{ $selectedEmotion === '' ? 'bg-indigo-50 font-semibold text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}"
            >
                <span class="truncate">Semua Emosi</span>
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-lg border {{ $selectedEmotion === '' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white' }}">
                    @if ($selectedEmotion === '')
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                        </svg>
                    @endif
                </span>
            </button>

            <!-- Daftar Kelas Emosi -->
            @foreach ($emotions as $emotion)
                @php $isSelected = $selectedEmotion === $emotion; @endphp
                <button
                    type="button"
                    data-emotion="{{ $emotion }}"
                    class="emotion-option flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl px-3 py-2 text-left text-sm transition {{ $isSelected ? 'bg-indigo-50 font-semibold text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}"
                >
                    <span class="truncate">{{ $emotion }}</span>
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-lg border {{ $isSelected ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white' }}">
                        @if ($isSelected)
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                            </svg>
                        @endif
                    </span>
                </button>
            @endforeach
        </div>
    </form>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500 whitespace-nowrap">
                <tr>
                    <th class="px-4 py-3.5 sm:px-5">Waktu</th>
                    <th class="px-4 py-3.5 sm:px-5">File &amp; Pemutar Audio</th>
                    <th class="px-4 py-3.5 sm:px-5">Model &amp; Fold</th>
                    <th class="px-4 py-3.5 sm:px-5">Emosi Terdeteksi</th>
                    <th class="px-4 py-3.5 sm:px-5">Distribusi Probabilitas</th>
                    <th class="px-4 py-3.5 text-right sm:px-5">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($histories as $item)
                    <tr class="align-top hover:bg-slate-50/70">
                        <td class="px-4 py-4 text-xs text-slate-500 whitespace-nowrap sm:px-5">
                            {{ $item->created_at->format('d M Y') }}<br>{{ $item->created_at->format('H:i:s') }}
                        </td>
                        <td class="px-4 py-4 sm:px-5">
                            <p class="mb-1.5 text-xs font-medium text-slate-800">{{ $item->audio_filename }}</p>
                            @if ($item->audio_path)
                                <audio controls preload="none" src="{{ Storage::url($item->audio_path) }}" class="h-8 w-44 sm:w-52"></audio>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-xs whitespace-nowrap sm:px-5">
                            <p class="font-semibold text-slate-700">{{ $item->model_name_snapshot }}</p>
                            <p class="text-slate-500">{{ $item->mode }} (Fold: {{ implode(', ', $item->selected_folds ?? []) }})</p>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap sm:px-5">
                            <span class="inline-block rounded-full bg-indigo-100 px-3 py-1 text-xs font-bold text-indigo-700">
                                {{ $item->predicted_emotion }}
                            </span>
                            <p class="mt-1 text-xs font-medium text-slate-600">Confidence: {{ number_format($item->confidence, 2) }}%</p>
                        </td>
                        <td class="px-4 py-4 text-xs sm:px-5">
                            <div class="flex min-w-[200px] max-w-xs flex-wrap gap-1">
                                @foreach (collect($item->probabilities ?? [])->sortDesc() as $label => $score)
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-700 whitespace-nowrap">
                                        {{ $label }}: {{ number_format($score, 1) }}%
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap sm:px-5">
                            <form method="POST" action="{{ route('admin.histories.single.destroy', $item) }}"
                                  onsubmit="return confirm('Hapus riwayat ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                            Belum ada data riwayat pengenalan emosi tunggal.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $histories->links() }}</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('emotion-filter-form');
        const input = document.getElementById('emotion-filter-input');
        const toggleBtn = document.getElementById('emotion-dropdown-btn');
        const menu = document.getElementById('emotion-dropdown-menu');
        const chevron = document.getElementById('emotion-dropdown-chevron');
        const options = document.querySelectorAll('.emotion-option');

        if (!form || !input || !toggleBtn || !menu) return;

        function setMenuOpen(isOpen) {
            menu.classList.toggle('hidden', !isOpen);
            toggleBtn.setAttribute('aria-expanded', String(isOpen));
            if (chevron) {
                chevron.classList.toggle('rotate-180', isOpen);
            }
        }

        toggleBtn.addEventListener('click', function () {
            const isHidden = menu.classList.contains('hidden');
            setMenuOpen(isHidden);
        });

        options.forEach(function (option) {
            option.addEventListener('click', function () {
                input.value = option.getAttribute('data-emotion') || '';
                setMenuOpen(false);
                form.submit();
            });
        });

        document.addEventListener('click', function (event) {
            if (!form.contains(event.target)) {
                setMenuOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setMenuOpen(false);
            }
        });
    });
</script>
@endsection
