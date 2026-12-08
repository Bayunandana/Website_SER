@extends('layouts.admin')

@section('title', 'Manajemen Model AI — SER Platform')

@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Manajemen Model AI</h2>
        <p class="text-sm text-slate-500">Kelola model `.keras` / `.h5` (single maupun multi-fold ensemble) yang tersedia di Frontend.</p>
    </div>
    <a href="{{ route('admin.models.create') }}"
       class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 transition">
        + Tambah Model Baru
    </a>
</div>

<div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
            <tr>
                <th class="px-6 py-3.5">Nama Model</th>
                <th class="px-6 py-3.5">Daftar Fold Terunggah</th>
                <th class="px-6 py-3.5">Kelas Emosi</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($models as $model)
                <tr class="hover:bg-slate-50/70">
                    <td class="px-6 py-4">
                        <p class="font-semibold text-slate-800">{{ $model->name }}</p>
                        <p class="text-xs text-slate-500">{{ $model->architecture ?? 'CNN-Transformer' }}</p>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($model->files as $file)
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700" title="{{ $file->original_filename }}">
                                    Fold {{ $file->fold_number }}
                                </span>
                            @endforeach
                        </div>
                    </td>
                    <td class="px-6 py-4 text-xs text-slate-600">
                        {{ implode(', ', $model->class_labels ?? []) }}
                    </td>
                    <td class="px-6 py-4">
                        <form method="POST" action="{{ route('admin.models.toggle-active', $model) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                class="rounded-full px-3 py-1 text-xs font-semibold {{ $model->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $model->is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </form>
                    </td>
                    <td class="px-6 py-4 text-right space-x-2">
                        <a href="{{ route('admin.models.edit', $model) }}"
                           class="inline-block rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                            Edit
                        </a>
                        <form method="POST" action="{{ route('admin.models.destroy', $model) }}" class="inline"
                              onsubmit="return confirm('Hapus model ini beserta seluruh file fold-nya?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-100">
                                Hapus
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                        Belum ada model AI yang diunggah. Klik "+ Tambah Model Baru" untuk memulai.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $models->links() }}</div>
@endsection
