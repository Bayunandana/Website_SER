@extends('layouts.admin')

@section('title', 'Riwayat Pengenalan Emosi Tunggal — SER Platform')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Riwayat Pengenalan Emosi (Audio Tunggal)</h2>
        <p class="text-sm text-slate-500">Log seluruh pengujian audio unggahan maupun rekaman mikrofon pengguna.</p>
    </div>

    <form method="GET" class="flex items-center gap-2">
        <select name="emotion" onchange="this.form.submit()"
            class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
            <option value="">Semua Emosi</option>
            @foreach ($emotions as $emotion)
                <option value="{{ $emotion }}" {{ request('emotion') === $emotion ? 'selected' : '' }}>
                    {{ $emotion }}
                </option>
            @endforeach
        </select>
    </form>
</div>

<div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
            <tr>
                <th class="px-5 py-3.5">Waktu</th>
                <th class="px-5 py-3.5">File &amp; Pemutar Audio</th>
                <th class="px-5 py-3.5">Model &amp; Fold</th>
                <th class="px-5 py-3.5">Emosi Terdeteksi</th>
                <th class="px-5 py-3.5">Distribusi Probabilitas</th>
                <th class="px-5 py-3.5 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($histories as $item)
                <tr class="hover:bg-slate-50/70 align-top">
                    <td class="px-5 py-4 text-xs text-slate-500 whitespace-nowrap">
                        {{ $item->created_at->format('d M Y') }}<br>{{ $item->created_at->format('H:i:s') }}
                    </td>
                    <td class="px-5 py-4">
                        <p class="font-medium text-slate-800 text-xs mb-1.5">{{ $item->audio_filename }}</p>
                        @if ($item->audio_path)
                            <audio controls preload="none" src="{{ Storage::url($item->audio_path) }}" class="h-8 w-52"></audio>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-xs">
                        <p class="font-semibold text-slate-700">{{ $item->model_name_snapshot }}</p>
                        <p class="text-slate-500">{{ $item->mode }} (Fold: {{ implode(', ', $item->selected_folds ?? []) }})</p>
                    </td>
                    <td class="px-5 py-4">
                        <span class="inline-block rounded-full bg-indigo-100 px-3 py-1 text-xs font-bold text-indigo-700">
                            {{ $item->predicted_emotion }}
                        </span>
                        <p class="mt-1 text-xs font-medium text-slate-600">Confidence: {{ number_format($item->confidence, 2) }}%</p>
                    </td>
                    <td class="px-5 py-4 text-xs">
                        <div class="flex flex-wrap gap-1 max-w-xs">
                            @foreach (collect($item->probabilities ?? [])->sortDesc() as $label => $score)
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-700">
                                    {{ $label }}: {{ number_format($score, 1) }}%
                                </span>
                            @endforeach
                        </div>
                    </td>
                    <td class="px-5 py-4 text-right">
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

<div class="mt-4">{{ $histories->links() }}</div>
@endsection
