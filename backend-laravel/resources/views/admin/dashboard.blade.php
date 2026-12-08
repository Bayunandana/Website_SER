@extends('layouts.admin')

@section('title', 'Dashboard Admin — SER Platform')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-800">Dashboard Administrator</h2>
    <p class="text-sm text-slate-500">Ringkasan model terpasang serta aktivitas pengujian emosi suara.</p>
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-8">
    <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-medium text-slate-500 uppercase">Model Aktif / Total</p>
        <p class="mt-2 text-2xl font-bold text-indigo-600">{{ $stats['active_models'] }} / {{ $stats['total_models'] }}</p>
    </div>
    <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-medium text-slate-500 uppercase">Pengujian Audio Tunggal</p>
        <p class="mt-2 text-2xl font-bold text-slate-800">{{ $stats['total_single'] }}</p>
    </div>
    <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-medium text-slate-500 uppercase">Sesi Analisis Batch</p>
        <p class="mt-2 text-2xl font-bold text-slate-800">{{ $stats['total_batch'] }}</p>
    </div>
    <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-medium text-slate-500 uppercase">Rata-Rata Akurasi Batch</p>
        <p class="mt-2 text-2xl font-bold text-emerald-600">{{ number_format($stats['avg_batch_accuracy'], 2) }}%</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Riwayat Tunggal Terbaru -->
    <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-slate-800">Pengenalan Emosi Terbaru</h3>
            <a href="{{ route('admin.histories.single') }}" class="text-xs font-medium text-indigo-600 hover:underline">Lihat semua</a>
        </div>
        <div class="divide-y divide-slate-100 text-sm">
            @forelse ($recentSingles as $item)
                <div class="py-3 flex items-center justify-between">
                    <div>
                        <p class="font-medium text-slate-800">{{ $item->audio_filename }}</p>
                        <p class="text-xs text-slate-400">{{ $item->model_name_snapshot }} • {{ $item->created_at->format('d M Y H:i') }}</p>
                    </div>
                    <div class="text-right">
                        <span class="inline-block rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                            {{ $item->predicted_emotion }}
                        </span>
                        <p class="text-xs text-slate-500 mt-0.5">{{ number_format($item->confidence, 2) }}%</p>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-slate-400">Belum ada riwayat pengenalan emosi.</p>
            @endforelse
        </div>
    </div>

    <!-- Riwayat Batch Terbaru -->
    <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-slate-800">Analisis Dataset Batch Terbaru</h3>
            <a href="{{ route('admin.histories.batch') }}" class="text-xs font-medium text-indigo-600 hover:underline">Lihat semua</a>
        </div>
        <div class="divide-y divide-slate-100 text-sm">
            @forelse ($recentBatches as $batch)
                <div class="py-3 flex items-center justify-between">
                    <div>
                        <p class="font-medium text-slate-800">{{ $batch->model_name_snapshot ?? 'Model SER' }} ({{ $batch->total_files }} file)</p>
                        <p class="text-xs text-slate-400">Fold: {{ implode(', ', $batch->selected_folds ?? []) }} • {{ $batch->created_at->format('d M Y H:i') }}</p>
                    </div>
                    <div class="text-right">
                        <span class="inline-block rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                            Akurasi: {{ number_format($batch->accuracy, 2) }}%
                        </span>
                        <a href="{{ route('admin.histories.batch.show', $batch) }}" class="block text-xs text-indigo-600 hover:underline mt-0.5">Detail</a>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-slate-400">Belum ada riwayat analisis batch.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
