<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SerModel;
use App\Models\SinglePrediction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class EmotionController extends Controller
{
    public function availableModels()
    {
        $models = SerModel::with(['files' => function ($query) {
            $query->select('id', 'ser_model_id', 'fold_number', 'original_filename', 'file_size')
                ->orderBy('fold_number');
        }])
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get(['id', 'name', 'architecture', 'description', 'class_labels']);

        return response()->json([
            'success' => true,
            'data' => $models,
        ]);
    }

    public function predict(Request $request)
    {
        $request->validate([
            'audio' => ['required', 'file', 'mimes:wav,mp3,ogg,m4a,webm', 'max:15360'],
            'ser_model_id' => ['required', 'integer', 'exists:ser_models,id'],
            'models_str' => ['required', 'string'], // Array JSON nomor fold, misal: "[1]" atau "[1,3,5]"
        ]);

        $selectedFolds = json_decode($request->input('models_str'), true);

        if (!is_array($selectedFolds) || count($selectedFolds) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal 1 fold model.',
            ], 422);
        }

        if (count($selectedFolds) > 1 && count($selectedFolds) % 2 === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah model ensemble harus ganjil (misal: 3 atau 5).',
            ], 422);
        }

        $serModel = SerModel::with('files')->where('is_active', true)->find($request->ser_model_id);
        if (!$serModel) {
            return response()->json([
                'success' => false,
                'message' => 'Model yang dipilih tidak ditemukan atau sedang nonaktif.',
            ], 404);
        }

        $filesByFold = $serModel->files->keyBy('fold_number');
        $modelPaths = [];
        $foldNumbers = [];

        foreach ($selectedFolds as $fold) {
            $foldInt = (int) $fold;
            if (!$filesByFold->has($foldInt)) {
                return response()->json([
                    'success' => false,
                    'message' => "Fold {$foldInt} tidak tersedia pada model {$serModel->name}.",
                ], 422);
            }
            $modelPaths[] = storage_path('app/public/' . $filesByFold[$foldInt]->file_path);
            $foldNumbers[] = $foldInt;
        }

        $audioFile = $request->file('audio');
        $fastApiUrl = rtrim(config('services.fastapi.url'), '/');

        try {
            $response = Http::timeout(90)->attach(
                'file',
                file_get_contents($audioFile->getRealPath()),
                $audioFile->getClientOriginalName()
            )->post("{$fastApiUrl}/predict", [
                'model_paths_json' => json_encode($modelPaths),
                'fold_numbers_json' => json_encode($foldNumbers),
                'class_labels_json' => json_encode($serModel->class_labels),
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => $response->json('detail') ?? 'Gagal mendapatkan respons dari layanan AI.',
                    'error' => $response->json() ?? $response->body(),
                ], $response->status());
            }

            $aiResult = $response->json();

            // Simpan arsip audio & riwayat prediksi tunggal ke MySQL
            $savedAudioPath = $audioFile->store('histories/single', 'public');
            $confidencePercent = round(((float) ($aiResult['confidence'] ?? 0)) * 100, 2);

            SinglePrediction::create([
                'ser_model_id' => $serModel->id,
                'model_name_snapshot' => $serModel->name,
                'selected_folds' => $foldNumbers,
                'mode' => $aiResult['mode'] ?? (count($foldNumbers) === 1 ? 'Single Model' : 'Ensemble Soft Voting'),
                'audio_filename' => $audioFile->getClientOriginalName(),
                'audio_path' => $savedAudioPath,
                'predicted_emotion' => $aiResult['emotion'],
                'confidence' => $confidencePercent,
                'probabilities' => $aiResult['probabilities'] ?? [],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Prediksi emosi berhasil',
                'data' => $aiResult,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan koneksi ke AI service.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function evaluateBatch(Request $request)
    {
        $request->validate([
            'audio_files' => ['required', 'array', 'min:1'],
            'audio_files.*' => ['required', 'file', 'max:15360'],
            'labels_json' => ['required', 'string'],
            'ser_model_id' => ['required', 'integer', 'exists:ser_models,id'],
            'models_str' => ['required', 'string'],
        ]);

        $files = $request->file('audio_files');
        $labels = json_decode($request->input('labels_json'), true);
        $selectedFolds = json_decode($request->input('models_str'), true);

        if (!is_array($selectedFolds) || count($selectedFolds) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Daftar model fold tidak valid.',
            ], 422);
        }

        if (count($selectedFolds) > 1 && count($selectedFolds) % 2 === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah fold ensemble harus ganjil.',
            ], 422);
        }

        if (!is_array($labels) || count($labels) !== count($files)) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah label dan file audio tidak sama.',
            ], 422);
        }

        $serModel = SerModel::with('files')->where('is_active', true)->find($request->ser_model_id);
        if (!$serModel) {
            return response()->json([
                'success' => false,
                'message' => 'Model yang dipilih tidak ditemukan atau nonaktif.',
            ], 404);
        }

        $filesByFold = $serModel->files->keyBy('fold_number');
        $modelPaths = [];
        $foldNumbers = [];

        foreach ($selectedFolds as $fold) {
            $foldInt = (int) $fold;
            if (!$filesByFold->has($foldInt)) {
                return response()->json([
                    'success' => false,
                    'message' => "Fold {$foldInt} tidak tersedia pada model {$serModel->name}.",
                ], 422);
            }
            $modelPaths[] = storage_path('app/public/' . $filesByFold[$foldInt]->file_path);
            $foldNumbers[] = $foldInt;
        }

        $fastApiUrl = rtrim(config('services.fastapi.url'), '/');

        try {
            $http = Http::timeout(900);

            foreach ($files as $file) {
                $http = $http->attach(
                    'files',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName(),
                    ['Content-Type' => 'audio/wav']
                );
            }

            $response = $http->post("{$fastApiUrl}/evaluate-batch", [
                'labels_json' => json_encode($labels, JSON_UNESCAPED_UNICODE),
                'model_paths_json' => json_encode($modelPaths),
                'fold_numbers_json' => json_encode($foldNumbers),
                'class_labels_json' => json_encode($serModel->class_labels),
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => $response->json('detail')
                        ?? $response->json('message')
                        ?? 'Evaluasi batch gagal.',
                    'error' => $response->json() ?? $response->body(),
                ], $response->status());
            }

            return response()->json([
                'success' => true,
                'message' => 'Evaluasi dataset selesai.',
                'data' => $response->json(),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat menghubungi layanan prediksi.',
                'error' => $e->getMessage(),
            ], 502);
        }
    }
}
