@extends('layouts.admin')

@section('title', 'Riwayat Analisis Batch')

@section('content')
<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-800 sm:text-2xl">Riwayat Analisis Banyak Audio (Batch Dataset)</h2>
    <p class="text-xs text-slate-500 sm:text-sm">Rekap metrik evaluasi dataset (Accuracy, Precision, Recall, F1-Score) beserta rincian prediksi per file.</p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500 whitespace-nowrap">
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
                            <p class="font-semibold text-slate-800">{{ $batch->model_name_snapshot ?? 'Model SER' }}</p>
                            <p class="text-xs text-slate-500">Fold: {{ implode(', ', $batch->selected_folds ?? []) }}</p>
                        </td>
                        <td class="px-4 py-4 text-xs text-slate-700 whitespace-nowrap sm:px-5">
                            Total: <strong>{{ $batch->total_files }}</strong><br>
                            <span class="text-emerald-600">Benar: {{ $batch->correct_predictions }}</span> •
                            <span class="text-red-600">Salah: {{ $batch->incorrect_predictions }}</span>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap sm:px-5">
                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">
                                {{ number_format($batch->accuracy, 2) }}%
                            </span>
                        </td>
                        <td class="px-4 py-4 text-xs font-semibold text-slate-700 whitespace-nowrap sm:px-5">
                            {{ number_format($batch->macro_f1, 2) }}%
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap space-x-2 sm:px-5">
                            <a href="{{ route('admin.histories.batch.show', $batch) }}"
                               class="inline-block rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                Lihat Detail
                            </a>
                            <form method="POST" action="{{ route('admin.histories.batch.destroy', $batch) }}" class="inline"
                                  onsubmit="return confirm('Hapus sesi riwayat batch ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                            </form>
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
