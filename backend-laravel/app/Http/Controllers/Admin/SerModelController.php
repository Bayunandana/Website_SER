<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SerModel;
use App\Models\SerModelFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SerModelController extends Controller
{
    private const DEFAULT_LABELS = [
        'Angry',
        'Disgusted',
        'Fearful',
        'Happy',
        'Neutral',
        'Sad',
        'Suprised',
    ];

    public function index()
    {
        $models = SerModel::with('files')->latest()->paginate(10);
        return view('admin.models.index', compact('models'));
    }

    public function create()
    {
        $defaultLabelsText = implode(', ', self::DEFAULT_LABELS);
        return view('admin.models.create', compact('defaultLabelsText'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'architecture' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'class_indices_file' => ['nullable', 'file', 'mimes:json,txt', 'max:2048'],
            'class_labels_text' => ['nullable', 'string'],
            'model_files' => ['required', 'array', 'min:1'],
            'model_files.*' => ['required', 'file', 'max:307200'], // Maks 300MB per file
        ]);

        // Validasi ekstensi .keras atau .h5 secara eksplisit
        foreach ($request->file('model_files') as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['keras', 'h5'], true)) {
                return back()
                    ->withErrors(['model_files' => "File {$file->getClientOriginalName()} tidak valid. Hanya ekstensi .keras dan .h5 yang didukung."])
                    ->withInput();
            }
        }

        $classLabels = $this->resolveClassLabels($request);

        DB::beginTransaction();
        try {
            $serModel = SerModel::create([
                'name' => $request->name,
                'architecture' => $request->architecture,
                'description' => $request->description,
                'class_labels' => $classLabels,
                'is_active' => $request->boolean('is_active'),
            ]);

            $this->storeUploadedModelFiles($serModel, $request->file('model_files'));

            DB::commit();

            return redirect()->route('admin.models.index')
                ->with('success', 'Model AI dan seluruh file fold berhasil ditambahkan.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()
                ->withErrors(['error' => 'Gagal menyimpan model: ' . $e->getMessage()])
                ->withInput();
        }
    }

    public function edit(SerModel $serModel)
    {
        $serModel->load('files');
        $labelsText = implode(', ', $serModel->class_labels ?? self::DEFAULT_LABELS);
        return view('admin.models.edit', compact('serModel', 'labelsText'));
    }

    public function update(Request $request, SerModel $serModel)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'architecture' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'class_indices_file' => ['nullable', 'file', 'mimes:json,txt', 'max:2048'],
            'class_labels_text' => ['nullable', 'string'],
            'model_files' => ['nullable', 'array'],
            'model_files.*' => ['file', 'max:307200'],
        ]);

        if ($request->hasFile('model_files')) {
            foreach ($request->file('model_files') as $file) {
                $ext = strtolower($file->getClientOriginalExtension());
                if (!in_array($ext, ['keras', 'h5'], true)) {
                    return back()
                        ->withErrors(['model_files' => "File {$file->getClientOriginalName()} harus berekstensi .keras atau .h5."])
                        ->withInput();
                }
            }
        }

        $classLabels = $this->resolveClassLabels($request, $serModel->class_labels);

        DB::beginTransaction();
        try {
            $serModel->update([
                'name' => $request->name,
                'architecture' => $request->architecture,
                'description' => $request->description,
                'class_labels' => $classLabels,
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($request->hasFile('model_files')) {
                $this->storeUploadedModelFiles($serModel, $request->file('model_files'));
            }

            DB::commit();

            return redirect()->route('admin.models.index')
                ->with('success', 'Data model berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()
                ->withErrors(['error' => 'Gagal memperbarui model: ' . $e->getMessage()])
                ->withInput();
        }
    }

    public function toggleActive(SerModel $serModel)
    {
        $serModel->update(['is_active' => !$serModel->is_active]);

        return back()->with('success', 'Status aktif model berhasil diubah.');
    }

    public function destroyFile(SerModel $serModel, SerModelFile $file)
    {
        if ($file->ser_model_id !== $serModel->id) {
            abort(404);
        }

        if ($serModel->files()->count() <= 1) {
            return back()->withErrors(['error' => 'Model minimal harus memiliki 1 file bobot (.keras/.h5).']);
        }

        if (Storage::disk('public')->exists($file->file_path)) {
            Storage::disk('public')->delete($file->file_path);
        }

        $file->delete();

        return back()->with('success', "File {$file->original_filename} berhasil dihapus.");
    }

    public function destroy(SerModel $serModel)
    {
        $directory = "ser_models/{$serModel->id}";
        if (Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->deleteDirectory($directory);
        }

        $serModel->delete();

        return redirect()->route('admin.models.index')
            ->with('success', 'Model AI beserta seluruh berkasnya telah dihapus.');
    }

    private function storeUploadedModelFiles(SerModel $serModel, array $uploadedFiles): void
    {
        $existingMaxFold = (int) $serModel->files()->max('fold_number');
        $nextAutoFold = $existingMaxFold + 1;

        foreach ($uploadedFiles as $file) {
            $originalName = $file->getClientOriginalName();

            // Ekstrak nomor fold dari nama file (misal: model_fold_1.keras -> 1)
            if (preg_match('/(?:fold[_\-\s]*)(\d+)/i', $originalName, $matches)) {
                $foldNumber = (int) $matches[1];
            } else {
                $foldNumber = $nextAutoFold++;
            }

            // Pastikan fold_number tidak bentrok di dalam model yang sama
            while ($serModel->files()->where('fold_number', $foldNumber)->exists()) {
                $foldNumber = $nextAutoFold++;
            }

            $storedName = "fold_{$foldNumber}_" . time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
            $path = $file->storeAs("ser_models/{$serModel->id}", $storedName, 'public');

            SerModelFile::create([
                'ser_model_id' => $serModel->id,
                'fold_number' => $foldNumber,
                'original_filename' => $originalName,
                'file_path' => $path,
                'file_size' => $file->getSize(),
            ]);
        }
    }

    private function resolveClassLabels(Request $request, ?array $fallback = null): array
    {
        if ($request->hasFile('class_indices_file')) {
            $raw = file_get_contents($request->file('class_indices_file')->getRealPath());
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && count($decoded) > 0) {
                ksort($decoded, SORT_NATURAL);
                return array_values(array_map('strval', $decoded));
            }
        }

        if ($request->filled('class_labels_text')) {
            $parsed = array_values(array_filter(array_map(
                'trim',
                explode(',', $request->input('class_labels_text'))
            )));
            if (count($parsed) > 0) {
                return $parsed;
            }
        }

        return $fallback ?? self::DEFAULT_LABELS;
    }
}
