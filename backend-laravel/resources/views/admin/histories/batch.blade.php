@extends('layouts.admin')

@section('title', 'Riwayat Analisis Batch — SER Platform')
@section('header-title', 'Riwayat Analisis Batch')
@section('header-subtitle', 'Rekap metrik evaluasi dataset (Accuracy, Precision, Recall, F1-Score) per sesi')

@section('content')
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                <tr>
                    <th class="px-4 py-3.5 sm:px-5">Waktu</th>
                    <th class="px-4 py-3.5 sm:px-5">Model &amp; Fold</th>
                    <th class="px-4 py-3.5 sm:px-5">Jumlah File</th>
                    <th class="px-4 py-3.5 sm:px-5">Accuracy</th>
                    <th class="px-4 py-3.5 sm:px-5">Macro F1</th>
                    <th class="px-4 py-3.5 text-right sm:px-5">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($batches as $batch)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-4 text-xs text-slate-500 whitespace-nowrap sm:px-5">
                            {{ $batch->created_at->format('d M Y H:i') }}
                        </td>
                        <td class="px-4 py-4 sm:px-5">
                            <p class="font-semibold text-slate-900">{{ $batch->model_name_snapshot ?? 'Model SER' }}</p>
                            <p class="text-xs text-slate-500">Fold: {{ implode(', ', $batch->selected_folds ?? []) }}</p>
                        </td>
                        <td class="px-4 py-4 text-xs text-slate-700 whitespace-nowrap sm:px-5">
                            Total: <strong>{{ $batch->total_files }}</strong><br>
                            <span class="text-emerald-600">Benar: {{ $batch->correct_predictions }}</span> •
                            <span class="text-red-600">Salah: {{ $batch->incorrect_predictions }}</span>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap sm:px-5">
                            <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 ring-1 ring-indigo-200">
                                {{ number_format($batch->accuracy, 2) }}%
                            </span>
                        </td>
                        <td class="px-4 py-4 text-xs font-semibold text-slate-700 whitespace-nowrap sm:px-5">
                            {{ number_format($batch->macro_f1, 2) }}%
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap sm:px-5">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.histories.batch.show', $batch) }}"
                                   title="Lihat Detail"
                                   aria-label="Lihat Detail"
                                   class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 transition hover:bg-indigo-100 hover:text-indigo-700">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </a>

                                <form method="POST" action="{{ route('admin.histories.batch.destroy', $batch) }}" class="inline"
                                      onsubmit="return confirm('Hapus sesi riwayat batch ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        title="Hapus Riwayat Batch"
                                        aria-label="Hapus Riwayat Batch"
                                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-red-50 text-red-600 transition hover:bg-red-100 hover:text-red-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                            <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                            Belum ada data riwayat analisis batch.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $batches->links() }}</div>
@endsection
