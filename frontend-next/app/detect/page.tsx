"use client";

import SinglePrediction from "@/app/components/SinglePrediction";
import { useAudioEmotion } from "@/app/hooks/useAudioEmotion";

export default function DetectEmotionPage() {
  const audioState = useAudioEmotion();

  return (
    <main className="mx-auto max-w-3xl px-4 py-6 sm:px-6 sm:py-10">
      <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:rounded-3xl sm:p-8">
        <h1 className="text-xl font-bold text-slate-900 sm:text-2xl">
          Pengenalan Emosi Suara
        </h1>
        <p className="mt-1 mb-5 text-xs text-slate-500 sm:mb-6 sm:text-sm">
          Pilih model AI dan fold, lalu unggah file audio atau rekam suara
          secara langsung.
        </p>

        <SinglePrediction state={audioState} />
      </div>
    </main>
  );
}