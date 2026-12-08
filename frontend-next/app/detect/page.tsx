"use client";

import SinglePrediction from "@/app/components/SinglePrediction";
import { useAudioEmotion } from "@/app/hooks/useAudioEmotion";

export default function DetectEmotionPage() {
  const audioState = useAudioEmotion();

  return (
    <main className="mx-auto max-w-3xl px-6 py-10">
      <div className="rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 className="text-2xl font-bold text-slate-900">
          Pengenalan Emosi Suara
        </h1>
        <p className="mt-1 mb-6 text-sm text-slate-500">
          Pilih model AI dan fold, lalu unggah file audio atau rekam suara
          secara langsung.
        </p>

        <SinglePrediction state={audioState} />
      </div>
    </main>
  );
}