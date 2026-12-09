@extends('layouts.admin')

@section('title', 'Detail Analisis Batch — SER Platform')
@section('header-title', 'Detail Evaluasi Batch #' . $batchEvaluation->id)
@section('header-subtitle', ($batchEvaluation->model_name_snapshot ?? 'Model SER') . ' (Fold: ' . implode(', ', $batchEvaluation->selected_folds ?? []) . ') • ' . $batchEvaluation->created_at->format('d M Y H:i'))

@section('header-leading')
    <a href="{{ route('admin.histories.batch') }}"
       title="Kembali ke Riwayat Batch"
       aria-label="Kembali ke Riwayat Batch"
       class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
            <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
        </svg>
    </a>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm sm:p-4">
        <p class="text-[11px] font-medium text-slate-500 sm:text-xs">Accuracy</p>
        <p class="mt-1 text-lg font-bold text-indigo-600 sm:text-xl">{{ number_format($batchEvaluation->accuracy, 2) }}%</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm sm:p-4">
        <p class="text-[11px] font-medium text-slate-500 sm:text-xs">Macro Precision</p>
        <p class="mt-1 text-lg font-bold text-slate-900 sm:text-xl">{{ number_format($batchEvaluation->macro_precision, 2) }}%</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm sm:p-4">
        <p class="text-[11px] font-medium text-slate-500 sm:text-xs">Macro Recall</p>
        <p class="mt-1 text-lg font-bold text-slate-900 sm:text-xl">{{ number_format($batchEvaluation->macro_recall, 2) }}%</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm sm:p-4">
        <p class="text-[11px] font-medium text-slate-500 sm:text-xs">Macro F1-Score</p>
        <p class="mt-1 text-lg font-bold text-slate-900 sm:text-xl">{{ number_format($batchEvaluation->macro_f1, 2) }}%</p>
    </div>
</div>

<!-- Filter Tab -->
<div class="mb-4 flex flex-wrap gap-2">
    @foreach (['all' => 'Semua (' . $batchEvaluation->total_files . ')', 'correct' => 'Benar (' . $batchEvaluation->correct_predictions . ')', 'wrong' => 'Salah (' . $batchEvaluation->incorrect_predictions . ')', 'failed' => 'Gagal (' . $batchEvaluation->failed_predictions . ')'] as $key => $label)
        <a href="{{ route('admin.histories.batch.show', [$batchEvaluation, 'filter' => $key]) }}"
           class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $filter === $key ? 'bg-indigo-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                <tr>
                    <th class="px-4 py-3 sm:px-5">Nama File</th>
                    <th class="px-4 py-3 sm:px-5">Label Asli</th>
                    <th class="px-4 py-3 sm:px-5">Prediksi AI</th>
                    <th class="px-4 py-3 sm:px-5">Status</th>
                    <th class="px-4 py-3 sm:px-5">Confidence</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($details as $row)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-medium text-slate-800 sm:px-5">{{ $row->filename }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600 sm:px-5">{{ $row->true_label }}</td>
                        <td class="px-4 py-3 whitespace-nowrap font-semibold text-indigo-700 sm:px-5">{{ $row->predicted_label ?? '-' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap sm:px-5">
                            @if ($row->error_message)
                                <span class="rounded-md bg-amber-100 px-2 py-0.5 text-amber-800">Error: {{ $row->error_message }}</span>
                            @elseif ($row->is_correct)
                                <span class="rounded-md bg-emerald-100 px-2 py-0.5 font-medium text-emerald-700">Benar</span>
                            @else
                                <span class="rounded-md bg-red-100 px-2 py-0.5 font-medium text-red-700">Salah</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-700 sm:px-5">{{ $row->confidence_score !== null ? number_format($row->confidence_score, 2) . '%' : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $details->links() }}</div>
@endsection
