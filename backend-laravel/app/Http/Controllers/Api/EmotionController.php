<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class EmotionController extends Controller
{
    public function predict(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|mimes:wav,mp3,ogg,m4a,webm|max:10240',
            'models_str' => 'required|string',
        ]);

        $audioFile = $request->file('audio');
        $modelsStr = $request->input('models_str');

        try {
            // Mengirim file audio dan parameter models_str ke FastAPI
            $response = Http::timeout(60)->attach(
                'file',
                file_get_contents($audioFile->getRealPath()),
                $audioFile->getClientOriginalName()
            )->post('http://127.0.0.1:8001/predict', [
                'models_str' => $modelsStr
            ]);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Prediksi emosi berhasil',
                    'data' => $response->json()
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan respons dari layanan AI.',
                'error' => $response->json() ?? $response->body()
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan koneksi ke AI service.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function evaluateBatch(Request $request)
    {
        $request->validate([
            'audio_files' => ['required', 'array', 'min:1'],
            'audio_files.*' => ['required', 'file', 'max:10240'],
            'labels_json' => ['required', 'string'],
            'models_str' => ['required', 'string'],
        ]);

        $files = $request->file('audio_files');
        $labels = json_decode($request->input('labels_json'), true);
        $models = json_decode($request->input('models_str'), true);
        $validFolds = [1, 2, 3, 4, 5];

        if (
            !is_array($models) ||
            count($models) === 0 ||
            count(array_diff($models, $validFolds)) > 0
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Daftar model fold tidak valid.',
            ], 422);
        }

        if (count($models) > 1 && count($models) % 2 === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah fold ensemble harus ganjil.',
            ], 422);
        }

        if (
            !is_array($labels) ||
            count($labels) !== count($files)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah label dan file audio tidak sama.',
            ], 422);
        }

        // if (!is_array($models) || count($models) < 1) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Daftar model fold tidak valid.',
        //     ], 422);
        // }

        try {
            // Kirim semua file menggunakan field multipart "files".
            $http = Http::timeout(900);
            // Ubah timeout dari 300 menjadi 900 detik (15 menit)
            // $http = Http::timeout(900);

            foreach ($files as $file) {
                $http = $http->attach(
                    'files',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName(),
                    ['Content-Type' => 'audio/wav']
                );
            }

            // Kirim label dan konfigurasi model sebagai field form.
            $response = $http->post(
                'http://127.0.0.1:8001/evaluate-batch',
                [
                    'labels_json' => json_encode(
                        $labels,
                        JSON_UNESCAPED_UNICODE
                    ),
                    'models_str' => json_encode($models),
                ]
            );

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
