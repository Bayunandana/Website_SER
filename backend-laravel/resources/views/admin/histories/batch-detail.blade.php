@extends('layouts.admin')

@section('title', 'Detail Analisis Batch')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.histories.batch') }}" class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke Riwayat Batch</a>
    <h2 class="mt-2 text-xl font-bold text-slate-800 sm:text-2xl">Detail Evaluasi Batch #{{ $batchEvaluation->id }}</h2>
    <p class="text-xs text-slate-500 sm:text-sm">
        Model: <strong>{{ $batchEvaluation->model_name_snapshot }}</strong> (Fold: {{ implode(', ', $batchEvaluation->selected_folds ?? []) }}) •
        {{ $batchEvaluation->created_at->format('d M Y H:i') }}
    </p>
</div>

<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4 sm:gap-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 sm:p-4">
        <p class="text-[11px] text-slate-500 sm:text-xs">Accuracy</p>
        <p class="mt-1 text-lg font-bold text-emerald-600 sm:text-xl">{{ number_format($batchEvaluation->accuracy, 2) }}%</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 sm:p-4">
        <p class="text-[11px] text-slate-500 sm:text-xs">Macro Precision</p>
        <p class="mt-1 text-lg font-bold text-slate-800 sm:text-xl">{{ number_format($batchEvaluation->macro_precision, 2) }}%</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 sm:p-4">
        <p class="text-[11px] text-slate-500 sm:text-xs">Macro Recall</p>
        <p class="mt-1 text-lg font-bold text-slate-800 sm:text-xl">{{ number_format($batchEvaluation->macro_recall, 2) }}%</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 sm:p-4">
        <p class="text-[11px] text-slate-500 sm:text-xs">Macro F1-Score</p>
        <p class="mt-1 text-lg font-bold text-slate-800 sm:text-xl">{{ number_format($batchEvaluation->macro_f1, 2) }}%</p>
    </div>
</div>

<!-- Filter Tab -->
<div class="mb-4 flex flex-wrap gap-2">
    @foreach (['all' => 'Semua (' . $batchEvaluation->total_files . ')', 'correct' => 'Benar (' . $batchEvaluation->correct_predictions . ')', 'wrong' => 'Salah (' . $batchEvaluation->incorrect_predictions . ')', 'failed' => 'Gagal (' . $batchEvaluation->failed_predictions . ')'] as $key => $label)
        <a href="{{ route('admin.histories.batch.show', [$batchEvaluation, 'filter' => $key]) }}"
           class="rounded-xl px-3.5 py-2 text-xs font-semibold {{ $filter === $key ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500 whitespace-nowrap">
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
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-800 sm:px-5">{{ $row->filename }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600 sm:px-5">{{ $row->true_label }}</td>
                        <td class="px-4 py-3 whitespace-nowrap font-semibold text-indigo-700 sm:px-5">{{ $row->predicted_label ?? '-' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap sm:px-5">
                            @if ($row->error_message)
                                <span class="rounded bg-amber-100 px-2 py-0.5 text-amber-800">Error: {{ $row->error_message }}</span>
                            @elseif ($row->is_correct)
                                <span class="rounded bg-emerald-100 px-2 py-0.5 text-emerald-700">Benar</span>
                            @else
                                <span class="rounded bg-red-100 px-2 py-0.5 text-red-700">Salah</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap sm:px-5">{{ $row->confidence_score !== null ? number_format($row->confidence_score, 2) . '%' : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $details->links() }}</div>
@endsection
