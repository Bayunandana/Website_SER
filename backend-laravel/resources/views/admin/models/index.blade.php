@extends('layouts.admin')

@section('title', 'Manajemen Model AI — SER Platform')
@section('header-title', 'Manajemen Model AI')
@section('header-subtitle', 'Kelola berkas model .keras / .h5 (single maupun multi-fold ensemble) untuk Frontend')

@section('header-actions')
    <a href="{{ route('admin.models.create') }}"
       title="Tambah Model Baru"
       aria-label="Tambah Model Baru"
       class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm transition hover:bg-indigo-700">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
            <path d="M12 5v14M5 12h14"/>
        </svg>
    </a>
@endsection

@section('content')
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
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
                            <p class="font-semibold text-slate-900">{{ $model->name }}</p>
                            <p class="text-xs text-slate-500">{{ $model->architecture ?? 'CNN-Transformer' }}</p>
                        </td>
                        <td class="px-4 py-4 sm:px-6">
                            <div class="flex min-w-[140px] flex-wrap gap-1.5">
                                @foreach ($model->files as $file)
                                    <span class="rounded-lg border border-slate-200/80 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 whitespace-nowrap" title="{{ $file->original_filename }}">
                                        Fold {{ $file->fold_number }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="min-w-[180px] px-4 py-4 text-xs text-slate-600 sm:px-6">
                            {{ implode(', ', $model->class_labels ?? []) }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap sm:px-6">
                            <form method="POST" action="{{ route('admin.models.toggle-active', $model) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="cursor-pointer rounded-full px-3 py-1 text-xs font-semibold transition {{ $model->is_active ? 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200 hover:bg-indigo-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                    {{ $model->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-4 text-right whitespace-nowrap sm:px-6">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.models.edit', $model) }}"
                                   title="Edit Model"
                                   aria-label="Edit Model"
                                   class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                        <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/>
                                    </svg>
                                </a>

                                <form method="POST" action="{{ route('admin.models.destroy', $model) }}" class="inline"
                                      onsubmit="return confirm('Hapus model ini beserta seluruh file fold-nya?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        title="Hapus Model"
                                        aria-label="Hapus Model"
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
                        <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                            Belum ada model AI yang diunggah. Klik tombol <strong>+</strong> pada header kanan atas untuk memulai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $models->links() }}</div>
@endsection
