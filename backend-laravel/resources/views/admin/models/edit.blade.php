@extends('layouts.admin')

@section('title', 'Edit Model')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.models.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke Daftar Model</a>
    <h2 class="mt-2 text-2xl font-bold text-slate-800">Edit Model: {{ $serModel->name }}</h2>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Metadata & Tambah File Fold -->
    <div class="lg:col-span-2 rounded-2xl bg-white p-6 border border-slate-200 shadow-sm">
        <form method="POST" action="{{ route('admin.models.update', $serModel) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Model *</label>
                <input type="text" name="name" value="{{ old('name', $serModel->name) }}" required
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Arsitektur</label>
                <input type="text" name="architecture" value="{{ old('architecture', $serModel->architecture) }}"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
                <textarea name="description" rows="2"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('description', $serModel->description) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Urutan Label Kelas (Pisahkan Koma)</label>
                <input type="text" name="class_labels_text" value="{{ old('class_labels_text', $labelsText) }}"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tambah File Fold Baru (`.keras` / `.h5`)</label>
                <input type="file" name="model_files[]" multiple accept=".keras,.h5"
                    class="block w-full rounded-xl border border-slate-300 p-2 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-indigo-700">
            </div>

            <div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" {{ $serModel->is_active ? 'checked' : '' }}
                        class="rounded border-slate-300 text-indigo-600">
                    Model Aktif
                </label>
            </div>

            <button type="submit"
                class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700">
                Simpan Perubahan
            </button>
        </form>
    </div>

    <!-- Daftar File Fold Tersimpan -->
    <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm">
        <h3 class="font-semibold text-slate-800 mb-3">Berkas Fold Terpasang ({{ $serModel->files->count() }})</h3>
        <div class="space-y-3">
            @foreach ($serModel->files as $file)
                <div class="flex items-center justify-between rounded-xl border border-slate-200 p-3 text-xs">
                    <div class="truncate pr-2">
                        <span class="font-bold text-indigo-700">Fold {{ $file->fold_number }}</span>
                        <p class="text-slate-700 truncate" title="{{ $file->original_filename }}">{{ $file->original_filename }}</p>
                        <p class="text-slate-400">{{ number_format(($file->file_size ?? 0) / 1048576, 2) }} MB</p>
                    </div>
                    <form method="POST" action="{{ route('admin.models.files.destroy', [$serModel, $file]) }}"
                          onsubmit="return confirm('Hapus file fold ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 hover:underline font-medium">Hapus</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
