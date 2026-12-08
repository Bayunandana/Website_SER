<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BatchEvaluation;
use App\Models\BatchEvaluationDetails;
use App\Models\SerModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BatchEvaluationController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'ser_model_id' => 'nullable|integer|exists:ser_models,id',
            'total_files' => 'required|integer',
            'correct_predictions' => 'required|integer',
            'incorrect_predictions' => 'required|integer',
            'failed_predictions' => 'required|integer',
            'accuracy' => 'required|numeric',
            'macro_precision' => 'required|numeric',
            'macro_recall' => 'required|numeric',
            'macro_f1' => 'required|numeric',
            'selected_folds' => 'required|array',
            'results' => 'required|array',
        ]);

        $serModel = $request->ser_model_id
            ? SerModel::find($request->ser_model_id)
            : null;

        DB::beginTransaction();

        try {
            $batchEvaluation = BatchEvaluation::create([
                'ser_model_id' => $serModel?->id,
                'model_name_snapshot' => $serModel?->name ?? 'Model Tidak Diketahui',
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

            foreach ($request->results as $result) {
                $rawConf = $result['confidence'] ?? $result['confidence_score'] ?? null;
                $confPercent = $rawConf !== null
                    ? ($rawConf <= 1 ? round($rawConf * 100, 2) : round($rawConf, 2))
                    : null;

                BatchEvaluationDetails::create([
                    'batch_evaluation_id' => $batchEvaluation->id,
                    'filename' => $result['filename'],
                    'true_label' => $result['true_label'],
                    'predicted_label' => $result['predicted_label'] ?? null,
                    'is_correct' => $result['correct'] ?? $result['is_correct'] ?? null,
                    'confidence_score' => $confPercent,
                    'probabilities' => $result['probabilities'] ?? null,
                    'error_message' => $result['error'] ?? $result['error_message'] ?? null,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data evaluasi batch berhasil disimpan ke database.',
                'data' => $batchEvaluation->load('details'),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data evaluasi.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
