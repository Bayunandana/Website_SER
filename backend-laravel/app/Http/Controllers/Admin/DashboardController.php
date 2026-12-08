<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BatchEvaluation;
use App\Models\SerModel;
use App\Models\SinglePrediction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_models' => SerModel::count(),
            'active_models' => SerModel::where('is_active', true)->count(),
            'total_single' => SinglePrediction::count(),
            'total_batch' => BatchEvaluation::count(),
            'avg_batch_accuracy' => BatchEvaluation::avg('accuracy') ?? 0,
        ];

        $recentSingles = SinglePrediction::latest()->take(5)->get();
        $recentBatches = BatchEvaluation::latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentSingles', 'recentBatches'));
    }

    public function singleHistories(Request $request)
    {
        $query = SinglePrediction::query()->latest();

        if ($request->filled('emotion')) {
            $query->where('predicted_emotion', $request->emotion);
        }

        $histories = $query->paginate(15)->withQueryString();
        $emotions = SinglePrediction::select('predicted_emotion')
            ->distinct()
            ->pluck('predicted_emotion');

        return view('admin.histories.single', compact('histories', 'emotions'));
    }

    public function destroySingleHistory(SinglePrediction $singlePrediction)
    {
        if ($singlePrediction->audio_path && Storage::disk('public')->exists($singlePrediction->audio_path)) {
            Storage::disk('public')->delete($singlePrediction->audio_path);
        }

        $singlePrediction->delete();

        return back()->with('success', 'Riwayat pengenalan emosi tunggal berhasil dihapus.');
    }

    public function batchHistories()
    {
        $batches = BatchEvaluation::latest()->paginate(15);

        return view('admin.histories.batch', compact('batches'));
    }

    public function showBatchDetail(Request $request, BatchEvaluation $batchEvaluation)
    {
        $filter = $request->query('filter', 'all');

        $detailsQuery = $batchEvaluation->details();

        if ($filter === 'wrong') {
            $detailsQuery->where('is_correct', false);
        } elseif ($filter === 'failed') {
            $detailsQuery->whereNotNull('error_message');
        } elseif ($filter === 'correct') {
            $detailsQuery->where('is_correct', true);
        }

        $details = $detailsQuery->paginate(25)->withQueryString();

        return view('admin.histories.batch-detail', compact('batchEvaluation', 'details', 'filter'));
    }

    public function destroyBatchHistory(BatchEvaluation $batchEvaluation)
    {
        $batchEvaluation->delete();

        return back()->with('success', 'Riwayat analisis batch berhasil dihapus.');
    }
}
