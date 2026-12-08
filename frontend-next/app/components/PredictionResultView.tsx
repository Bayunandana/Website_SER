"use client";

import { PredictionResult } from "@/app/lib/api";

export default function PredictionResultView({ result }: { result: PredictionResult }) {
  return (
    <div className="mt-6 rounded-3xl border border-indigo-100 bg-indigo-50 p-6">
      <div className="mb-4 text-center">
        <span className="mb-2 inline-block rounded-full bg-indigo-200 px-3.5 py-1 text-xs font-semibold text-indigo-800">
          {result.mode} (Model: {result.selected_models.join(", ")})
        </span>
        <h2 className="mb-1 text-xs font-semibold uppercase tracking-wider text-indigo-800">Hasil Prediksi Utama</h2>
        <p className="my-1 text-3xl font-extrabold text-indigo-600">{result.emotion}</p>
        <p className="text-xs text-slate-500">Confidence Score: {(result.confidence * 100).toFixed(2)}%</p>
      </div>

      <div className="mt-4 border-t border-indigo-200 pt-4">
        <h3 className="mb-3 text-center text-xs font-bold uppercase tracking-wider text-slate-700">
          Distribusi Probabilitas Semua Kelas Emosi
        </h3>
        <div className="space-y-2.5">
          {Object.entries(result.probabilities)
            .sort(([, a], [, b]) => b - a)
            .map(([emotionName, score]) => (
              <div key={emotionName} className="text-xs">
                <div className="mb-1 flex justify-between font-medium text-slate-700">
                  <span>{emotionName}</span>
                  <span>{score.toFixed(2)}%</span>
                </div>
                <div className="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                  <div
                    className={`h-2 rounded-full transition-all duration-500 ${emotionName === result.emotion ? "bg-indigo-600" : "bg-slate-400"}`}
                    style={{ width: `${Math.max(0, Math.min(100, score))}%` }}
                  />
                </div>
              </div>
            ))}
        </div>
      </div>
    </div>
  );
}