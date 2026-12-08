@extends('layouts.admin')

@section('title', 'Detail Analisis Batch — SER Platform')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.histories.batch') }}" class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke Riwayat Batch</a>
    <h2 class="mt-2 text-2xl font-bold text-slate-800">Detail Evaluasi Batch #{{ $batchEvaluation->id }}</h2>
    <p class="text-sm text-slate-500">
        Model: <strong>{{ $batchEvaluation->model_name_snapshot }}</strong> (Fold: {{ implode(', ', $batchEvaluation->selected_folds ?? []) }}) •
        {{ $batchEvaluation->created_at->format('d M Y H:i') }}
    </p>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="rounded-2xl bg-white p-4 border border-slate-200">
        <p class="text-xs text-slate-500">Accuracy</p>
        <p class="mt-1 text-xl font-bold text-emerald-600">{{ number_format($batchEvaluation->accuracy, 2) }}%</p>
    </div>
    <div class="rounded-2xl bg-white p-4 border border-slate-200">
        <p class="text-xs text-slate-500">Macro Precision</p>
        <p class="mt-1 text-xl font-bold text-slate-800">{{ number_format($batchEvaluation->macro_precision, 2) }}%</p>
    </div>
    <div class="rounded-2xl bg-white p-4 border border-slate-200">
        <p class="text-xs text-slate-500">Macro Recall</p>
        <p class="mt-1 text-xl font-bold text-slate-800">{{ number_format($batchEvaluation->macro_recall, 2) }}%</p>
    </div>
    <div class="rounded-2xl bg-white p-4 border border-slate-200">
        <p class="text-xs text-slate-500">Macro F1-Score</p>
        <p class="mt-1 text-xl font-bold text-slate-800">{{ number_format($batchEvaluation->macro_f1, 2) }}%</p>
    </div>
</div>

<!-- Filter Tab -->
<div class="mb-4 flex gap-2">
    @foreach (['all' => 'Semua (' . $batchEvaluation->total_files . ')', 'correct' => 'Benar (' . $batchEvaluation->correct_predictions . ')', 'wrong' => 'Salah (' . $batchEvaluation->incorrect_predictions . ')', 'failed' => 'Gagal (' . $batchEvaluation->failed_predictions . ')'] as $key => $label)
        <a href="{{ route('admin.histories.batch.show', [$batchEvaluation, 'filter' => $key]) }}"
           class="rounded-xl px-4 py-2 text-xs font-semibold {{ $filter === $key ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-slate-200 text-xs">
        <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
            <tr>
                <th class="px-5 py-3">Nama File</th>
                <th class="px-5 py-3">Label Asli</th>
                <th class="px-5 py-3">Prediksi AI</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Confidence</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($details as $row)
                <tr>
                    <td class="px-5 py-3 font-medium text-slate-800">{{ $row->filename }}</td>
                    <td class="px-5 py-3 text-slate-600">{{ $row->true_label }}</td>
                    <td class="px-5 py-3 font-semibold text-indigo-700">{{ $row->predicted_label ?? '-' }}</td>
                    <td class="px-5 py-3">
                        @if ($row->error_message)
                            <span class="rounded bg-amber-100 px-2 py-0.5 text-amber-800">Error: {{ $row->error_message }}</span>
                        @elseif ($row->is_correct)
                            <span class="rounded bg-emerald-100 px-2 py-0.5 text-emerald-700">Benar</span>
                        @else
                            <span class="rounded bg-red-100 px-2 py-0.5 text-red-700">Salah</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">{{ $row->confidence_score !== null ? number_format($row->confidence_score, 2) . '%' : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $details->links() }}</div>
@endsection
