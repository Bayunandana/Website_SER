"use client";

import BatchEvaluation from "@/app/components/BatchEvaluation";

export default function BatchAnalysisPage() {
  return (
    <main className="mx-auto max-w-5xl px-4 py-6 sm:px-6 sm:py-10">
      <div className="mb-5 sm:mb-6">
        <h1 className="text-xl font-bold text-slate-900 sm:text-2xl">
          Analisis Banyak Audio (Evaluasi Dataset)
        </h1>
        <p className="mt-1 text-xs text-slate-500 sm:text-sm">
          Unggah folder dataset berisi subfolder kelas emosi untuk mengevaluasi
          akurasi dan matriks kebingungan model secara massal.
        </p>
      </div>

      <BatchEvaluation />
    </main>
  );
}