@extends('layouts.admin')

@section('title', 'Manajemen Model AI')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="text-xl font-bold text-slate-800 sm:text-2xl">Manajemen Model AI</h2>
        <p class="text-xs text-slate-500 sm:text-sm">Kelola model `.keras` / `.h5` (single maupun multi-fold ensemble) yang tersedia di Frontend.</p>
    </div>
    <a href="{{ route('admin.models.create') }}"
       class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow transition hover:bg-indigo-700 sm:w-auto">
        + Tambah Model Baru
    </a>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500 whitespace-nowrap">
                <tr>
                    <th class="px-4 py-3.5 sm:px-6">Nama Model</th>
                    <th class="px-4 py-3.5 sm:px-6">Daftar Fold Terunggah</th>
                    <th class="px-4 py-3.5 sm:px-6">Kelas Emosi</th>
                    <th class="px-4 py-3.5 sm:px-6">Status</th>
                    <th class="px-4 py-3.5 text-right sm:px-6">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($models as $model)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-4 sm:px-6">
                            <p class="font-semibold text-slate-800">{{ $model->name }}</p>
                            <p class="text-xs text-slate-500">{{ $model->architecture ?? 'CNN-Transformer' }}</p>
                        </td>
                        <td class="px-4 py-4 sm:px-6">
                            <div class="flex flex-wrap gap-1.5 min-w-[140px]">
                                @foreach ($model->files as $file)
                                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 whitespace-nowrap" title="{{ $file->original_filename }}">
                                        Fold {{ $file->fold_number }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-4 text-xs text-slate-600 sm:px-6 min-w-[180px]">
                            {{ implode(', ', $model->class_labels ?? []) }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap sm:px-6">
                            <form method="POST" action="{{ route('admin.models.toggle-active', $model) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="rounded-full px-3 py-1 text-xs font-semibold {{ $model->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $model->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap space-x-2 sm:px-6">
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
</div>

<div class="mt-4">{{ $models->links() }}</div>
@endsection
