"use client";

import BatchEvaluation from "@/app/components/BatchEvaluation";

export default function BatchAnalysisPage() {
  return (
    <main className="mx-auto max-w-5xl px-6 py-10">
      <div className="mb-6">
        <h1 className="text-2xl font-bold text-slate-900">
          Analisis Banyak Audio (Evaluasi Dataset)
        </h1>
        <p className="mt-1 text-sm text-slate-500">
          Unggah folder dataset berisi subfolder kelas emosi untuk mengevaluasi
          akurasi dan matriks kebingungan model secara massal.
        </p>
      </div>

      <BatchEvaluation />
    </main>
  );
}