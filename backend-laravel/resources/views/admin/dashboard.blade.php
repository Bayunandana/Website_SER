@extends('layouts.admin')

@section('title', 'Dashboard Admin — SER Platform')
@section('header-title', 'Dashboard Ringkasan')
@section('header-subtitle', 'Pantau ketersediaan model AI dan aktivitas pengenalan emosi suara')

@section('header-actions')
    <a href="{{ route('admin.models.create') }}" title="Tambah Model Baru" aria-label="Tambah Model Baru"
        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm transition hover:bg-indigo-700">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
            stroke-linejoin="round" viewBox="0 0 24 24">
            <path d="M12 5v14M5 12h14" />
        </svg>
    </a>
@endsection

@section('content')
    @php
        $statTotalModels =
            $totalModels ??
            ($modelsCount ?? (class_exists(\App\Models\SerModel::class) ? \App\Models\SerModel::count() : 0));
        $statActiveModels =
            $activeModels ??
            ($activeModelsCount ??
                (class_exists(\App\Models\SerModel::class)
                    ? \App\Models\SerModel::where('is_active', true)->count()
                    : 0));

        $singleModelClass = collect([
            \App\Models\SinglePrediction::class,
            \App\Models\PredictionHistory::class,
            \App\Models\SingleHistory::class,
        ])->first(fn($cls) => class_exists($cls));

        $statTotalSingle =
            $totalSingle ??
            ($totalSinglePredictions ??
                ($totalPredictions ?? ($singleCount ?? ($singleModelClass ? $singleModelClass::count() : 0))));
        $latestSingleItems =
            $recentSingles ??
            ($recentPredictions ??
                ($latestSingles ?? ($singleModelClass ? $singleModelClass::latest()->take(5)->get() : collect())));

        $statTotalBatch =
            $totalBatch ??
            ($totalBatchEvaluations ??
                ($batchCount ??
                    (class_exists(\App\Models\BatchEvaluation::class) ? \App\Models\BatchEvaluation::count() : 0)));
        $latestBatchItems =
            $recentBatches ??
            ($latestBatches ??
                (class_exists(\App\Models\BatchEvaluation::class)
                    ? \App\Models\BatchEvaluation::latest()->take(5)->get()
                    : collect()));
    @endphp

    <!-- Kartu Statistik Utama -->
    <div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Total Model AI</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" viewBox="0 0 24 24">
                        <polygon points="12 2 2 7 12 12 22 7 12 2" />
                        <polyline points="2 17 12 22 22 17" />
                        <polyline points="2 12 12 17 22 12" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $statTotalModels }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Model terdaftar di sistem</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Model Aktif</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <polyline points="22 4 12 14.01 9 11.01" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-indigo-600 sm:text-3xl">{{ $statActiveModels }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Siap digunakan di frontend</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Audio Tunggal</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z" />
                        <path d="M19 10v2a7 7 0 0 1-14 0v-2" />
                        <line x1="12" x2="12" y1="19" y2="22" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $statTotalSingle }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Total pengujian satuan</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Analisis Batch</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" viewBox="0 0 24 24">
                        <path
                            d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $statTotalBatch }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Sesi evaluasi dataset</p>
        </div>
    </div>

    <!-- Ringkasan Aktivitas Terbaru -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Tabel Riwayat Audio Tunggal Terbaru -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5 sm:px-5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 sm:text-base">Pengenalan Emosi Terbaru</h3>
                    <p class="text-xs text-slate-500">5 pengujian audio tunggal terakhir</p>
                </div>

                <a href="{{ route('admin.histories.single') }}" title="Lihat Semua Riwayat Tunggal"
                    aria-label="Lihat Semua Riwayat Tunggal"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M7 17 17 7" />
                        <path d="M7 7h10v10" />
                    </svg>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead
                        class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        <tr>
                            <th class="px-4 py-3 sm:px-5">File Audio</th>
                            <th class="px-4 py-3 sm:px-5">Emosi</th>
                            <th class="px-4 py-3 sm:px-5">Confidence</th>
                            <th class="px-4 py-3 text-right sm:px-5">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($latestSingleItems as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="max-w-[160px] truncate px-4 py-3 font-medium text-slate-800 sm:px-5"
                                    title="{{ $item->audio_filename }}">
                                    {{ $item->audio_filename }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap sm:px-5">
                                    <span
                                        class="inline-block rounded-full bg-indigo-50 px-2.5 py-0.5 font-semibold text-indigo-700 ring-1 ring-indigo-200">
                                        {{ $item->predicted_emotion }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-medium text-slate-700 sm:px-5">
                                    {{ number_format($item->confidence, 2) }}%
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap text-slate-400 sm:px-5">
                                    {{ $item->created_at->diffForHumans() }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-400">
                                    Belum ada riwayat pengujian audio tunggal.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Tabel Riwayat Analisis Batch Terbaru -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5 sm:px-5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 sm:text-base">Evaluasi Dataset Terbaru</h3>
                    <p class="text-xs text-slate-500">5 pengujian batch dataset terakhir</p>
                </div>

                <a href="{{ route('admin.histories.batch') }}" title="Lihat Semua Riwayat Batch"
                    aria-label="Lihat Semua Riwayat Batch"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M7 17 17 7" />
                        <path d="M7 7h10v10" />
                    </svg>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead
                        class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        <tr>
                            <th class="px-4 py-3 sm:px-5">Model &amp; Fold</th>
                            <th class="px-4 py-3 sm:px-5">File</th>
                            <th class="px-4 py-3 sm:px-5">Accuracy</th>
                            <th class="px-4 py-3 text-right sm:px-5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($latestBatchItems as $batch)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 sm:px-5">
                                    <p class="font-semibold text-slate-800">
                                        {{ $batch->model_name_snapshot ?? 'Model SER' }}</p>
                                    <p class="text-[11px] text-slate-400">Fold:
                                        {{ implode(', ', $batch->selected_folds ?? []) }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600 sm:px-5">
                                    {{ $batch->total_files }} audio
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap sm:px-5">
                                    <span
                                        class="inline-block rounded-full bg-indigo-50 px-2.5 py-0.5 font-bold text-indigo-700 ring-1 ring-indigo-200">
                                        {{ number_format($batch->accuracy, 2) }}%
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap sm:px-5">
                                    <a href="{{ route('admin.histories.batch.show', $batch) }}" title="Lihat Detail"
                                        aria-label="Lihat Detail"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 transition hover:bg-indigo-100 hover:text-indigo-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-400">
                                    Belum ada riwayat evaluasi dataset batch.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
