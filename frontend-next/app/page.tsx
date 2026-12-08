"use client";

import BatchEvaluation from "@/app/components/BatchEvaluation";
import SinglePrediction from "@/app/components/SinglePrediction";
import { useAudioEmotion } from "@/app/hooks/useAudioEmotion";

export default function Home() {
  const audioState = useAudioEmotion();
  const { mainTab, setMainTab } = audioState;

  return (
    <main className="flex min-h-screen flex-col items-center justify-center bg-slate-50 p-6">
      <div className="w-full max-w-3xl rounded-3xl border border-slate-100 bg-white p-8 shadow-xl">
        <h1 className="mb-2 text-center text-2xl font-bold text-slate-800">
          Speech Emotion Recognition
        </h1>
        <p className="mb-6 text-center text-sm text-slate-500">
          Pilih model AI dan upload audio untuk mendeteksi emosi.
        </p>

        {/* Tab Navigation */}
        <div className="mb-6 flex gap-2 border-b border-gray-200">
          <button
            type="button"
            onClick={() => setMainTab("single")}
            className={`border-b-2 px-4 py-3 text-sm font-medium ${
              mainTab === "single"
                ? "border-blue-600 text-blue-600"
                : "border-transparent text-gray-500 hover:text-gray-700"
            }`}
          >
            Prediksi Audio
          </button>
          <button
            type="button"
            onClick={() => setMainTab("batch")}
            className={`border-b-2 px-4 py-3 text-sm font-medium ${
              mainTab === "batch"
                ? "border-blue-600 text-blue-600"
                : "border-transparent text-gray-500 hover:text-gray-700"
            }`}
          >
            Evaluasi Dataset Batch
          </button>
        </div>

        {/* Tab Content */}
        {mainTab === "single" ? (
          <SinglePrediction state={audioState} />
        ) : (
          <BatchEvaluation />
        )}
      </div>
    </main>
  );
}