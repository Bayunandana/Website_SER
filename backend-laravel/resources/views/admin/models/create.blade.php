@extends('layouts.admin')

@section('title', 'Tambah Model Baru')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.models.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke Daftar Model</a>
    <h2 class="mt-2 text-2xl font-bold text-slate-800">Unggah Model SER Baru</h2>
    <p class="text-sm text-slate-500">Anda dapat memilih beberapa file `.keras` atau `.h5` sekaligus (misalnya `model_fold_1.keras` sampai `model_fold_5.keras`).</p>
</div>

<div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm max-w-3xl">
    <form method="POST" action="{{ route('admin.models.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Model *</label>
            <input type="text" name="name" value="{{ old('name') }}" required
                placeholder="Contoh: CNN-Transformer Model IV (5-Fold)"
                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Arsitektur</label>
            <input type="text" name="architecture" value="{{ old('architecture', 'Hybrid CNN + Transformer') }}"
                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Singkat</label>
            <textarea name="description" rows="2" placeholder="Catatan dataset pelatihan atau hyperparameter..."
                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('description') }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">
                File Bobot Model (`.keras` atau `.h5`) — Bisa Pilih Banyak File Sekaligus *
            </label>
            <input type="file" name="model_files[]" multiple required accept=".keras,.h5"
                class="block w-full rounded-xl border border-slate-300 p-2 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-indigo-700">
            <p class="mt-1 text-xs text-slate-400">
                Nomor fold dideteksi otomatis dari nama berkas (contoh: `model_fold_1.keras` &rarr; Fold 1).
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Unggah `class_indices.json` (Opsional)</label>
                <input type="file" name="class_indices_file" accept=".json"
                    class="block w-full rounded-xl border border-slate-300 p-2 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-indigo-700">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Atau Urutan Label Kelas (Pisahkan Koma)</label>
                <input type="text" name="class_labels_text" value="{{ old('class_labels_text', $defaultLabelsText) }}"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-indigo-600">
                Aktifkan model agar langsung muncul di pilihan pengguna (Next.js)
            </label>
        </div>

        <div class="pt-2 flex gap-3">
            <button type="submit"
                class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700">
                Simpan &amp; Unggah Model
            </button>
            <a href="{{ route('admin.models.index') }}"
               class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection
