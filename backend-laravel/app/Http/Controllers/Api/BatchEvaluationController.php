<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BatchEvaluation;
use App\Models\BatchEvaluationDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BatchEvaluationController extends Controller
{
    /**
     * Menyimpan hasil evaluasi batch beserta detail per file audio.
     */
    public function store(Request $request)
    {
        // Validasi struktur data yang dikirim dari Frontend (Next.js)
        $request->validate([
            'total_files' => 'required|integer',
            'correct_predictions' => 'required|integer',
            'incorrect_predictions' => 'required|integer',
            'failed_predictions' => 'required|integer',
            'accuracy' => 'required|numeric',
            'macro_precision' => 'required|numeric',
            'macro_recall' => 'required|numeric',
            'macro_f1' => 'required|numeric',
            'selected_folds' => 'required|array',
            'results' => 'required|array', // Berisi array detail per file audio
        ]);

        // Gunakan Database Transaction demi keamanan integritas data
        DB::beginTransaction();

        try {
            // 1. Simpan ringkasan utama ke tabel batch_evaluations
            $batchEvaluation = BatchEvaluation::create([
                'total_files' => $request->total_files,
                'correct_predictions' => $request->correct_predictions,
                'incorrect_predictions' => $request->incorrect_predictions,
                'failed_predictions' => $request->failed_predictions,
                'accuracy' => $request->accuracy,
                'macro_precision' => $request->macro_precision,
                'macro_recall' => $request->macro_recall,
                'macro_f1' => $request->macro_f1,
                'selected_folds' => $request->selected_folds,
            ]);

            // 2. Looping data hasil prediksi per file dan simpan ke batch_evaluation_details
            foreach ($request->results as $result) {
                BatchEvaluationDetails::create([
                    'batch_evaluation_id' => $batchEvaluation->id,
                    'filename' => $result['filename'],
                    'true_label' => $result['true_label'],
                    'predicted_label' => $result['predicted_label'] ?? null,
                    'is_correct' => $result['is_correct'] ?? null,
                    'confidence_score' => $result['confidence_score'] ?? null,
                    'probabilities' => $result['probabilities'] ?? null,
                    'error_message' => $result['error_message'] ?? null,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data evaluasi batch berhasil disimpan ke database.',
                'data' => $batchEvaluation->load('details')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data evaluasi.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
