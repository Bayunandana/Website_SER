"use client";

import { Upload, Mic } from "lucide-react";
import { useAudioEmotion } from "@/app/hooks/useAudioEmotion";
import PredictionResultView from "./PredictionResultView";

export default function SinglePrediction({
  state,
}: {
  state: ReturnType<typeof useAudioEmotion>;
}) {
  const {
    inputMode,
    setInputMode,
    isRecording,
    recordedUrl,
    recordingSeconds,
    file,
    setFile,
    selectedModels,
    toggleModelSelection,
    isOpen,
    setIsOpen,
    loading,
    result,
    error,
    dropdownRef,
    fileInputRef,
    startRecording,
    stopRecording,
    handleFileChange,
    handleSubmitPrediction,
    clearRecordedUrl,
    setRecordingSeconds,
    setResult,
    setError,
  } = state;

  const formatTime = (seconds: number) => {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${String(mins).padStart(2, "0")}:${String(secs).padStart(2, "0")}`;
  };

  return (
    <div>
      <form onSubmit={handleSubmitPrediction} className="space-y-5">
        {/* Dropdown Model Selector */}
        <div className="relative" ref={dropdownRef}>
          <label className="mb-2 block text-sm font-medium text-slate-700">
            Pilih Model AI (Fold 1–5):
          </label>
          <button
            type="button"
            onClick={() => setIsOpen(!isOpen)}
            className="flex w-full items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-100"
          >
            <span>
              {selectedModels.length === 1
                ? `Fold ${selectedModels[0]} (Single Model)`
                : `Ensemble Active (${selectedModels.length} Models: Fold ${selectedModels.join(", ")})`}
            </span>
            <svg
              className={`h-4 w-4 text-slate-500 transition-transform ${isOpen ? "rotate-180" : ""}`}
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth="2"
                d="M19 9l-7 7-7-7"
              />
            </svg>
          </button>

          {isOpen && (
            <div className="absolute z-10 mt-2 w-full space-y-1 overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
              <div className="px-3 py-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
                Pilih fold model
              </div>
              {[1, 2, 3, 4, 5].map((fold) => {
                const isChecked = selectedModels.includes(fold);
                return (
                  <button
                    key={fold}
                    type="button"
                    onClick={() => toggleModelSelection(fold)}
                    className={`flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left transition ${isChecked ? "bg-indigo-50 font-semibold text-indigo-700" : "text-slate-700 hover:bg-slate-50"}`}
                  >
                    <span className="text-sm">Fold {fold}</span>
                    <span
                      className={`flex h-5 w-5 items-center justify-center rounded-lg border ${isChecked ? "border-indigo-600 bg-indigo-600 text-white" : "border-slate-300 bg-white"}`}
                    >
                      {isChecked && (
                        <svg
                          className="h-3.5 w-3.5"
                          fill="none"
                          stroke="currentColor"
                          viewBox="0 0 24 24"
                        >
                          <path
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            strokeWidth="3"
                            d="M5 13l4 4L19 7"
                          />
                        </svg>
                      )}
                    </span>
                  </button>
                );
              })}
            </div>
          )}
        </div>

        {/* Mode Selector (Upload / Record) */}
        <div className="grid grid-cols-2 gap-2 rounded-2xl bg-slate-100 p-1">
          <button
            type="button"
            onClick={() => setInputMode("upload")}
            className={`flex items-center justify-center gap-2 rounded-xl px-3 py-3 text-sm font-semibold transition ${inputMode === "upload" ? "bg-white text-indigo-700 shadow-sm" : "text-slate-500 hover:text-slate-800"}`}
          >
            <Upload size={18} /> Upload Audio
          </button>
          <button
            type="button"
            onClick={() => setInputMode("record")}
            className={`flex items-center justify-center gap-2 rounded-xl px-3 py-3 text-sm font-semibold transition ${inputMode === "record" ? "bg-white text-indigo-700 shadow-sm" : "text-slate-500 hover:text-slate-800"}`}
          >
            <Mic size={18} /> Rekam Audio
          </button>
        </div>

        {inputMode === "upload" ? (
          <div className="mt-5">
            <label className="mb-2 block text-sm font-medium text-slate-700">
              Pilih File Audio
            </label>
            <input
              ref={fileInputRef}
              type="file"
              accept=".wav,.mp3,.ogg,.m4a,.webm,audio/*"
              onChange={handleFileChange}
              className="block w-full cursor-pointer rounded-2xl border border-slate-200 p-1 text-sm text-slate-500 file:mr-4 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
            />
            {file && (
              <p className="mt-2 break-all text-xs text-slate-500">
                File siap: {file.name}
              </p>
            )}
          </div>
        ) : (
          <div className="mt-5 rounded-2xl border border-slate-200 p-6 text-center">
            <div className="mb-4 text-sm text-slate-500">
              {isRecording
                ? "Sedang merekam suara..."
                : file && recordedUrl
                  ? "Rekaman siap dianalisis"
                  : "Tekan tombol untuk mulai merekam"}
            </div>
            <div className="mb-5 text-4xl font-bold tabular-nums text-slate-800">
              {formatTime(recordingSeconds)}
            </div>
            <button
              type="button"
              onClick={isRecording ? stopRecording : startRecording}
              className={`rounded-xl px-6 py-3 font-semibold text-white ${isRecording ? "bg-red-600 hover:bg-red-700" : "bg-indigo-600 hover:bg-indigo-700"}`}
            >
              {isRecording ? "Hentikan Rekaman" : "Mulai Rekam"}
            </button>
            {recordedUrl && !isRecording && (
              <div className="mt-5">
                <audio key={recordedUrl} controls src={recordedUrl} className="w-full" />
                <button
                  type="button"
                  onClick={() => {
                    setFile(null);
                    setResult(null);
                    setError(null);
                    setRecordingSeconds(0);
                    clearRecordedUrl();
                  }}
                  className="mt-3 text-sm font-medium text-red-600 hover:text-red-700"
                >
                  Hapus rekaman
                </button>
              </div>
            )}
          </div>
        )}

        <button
          type="submit"
          disabled={loading || isRecording}
          className="w-full rounded-2xl bg-indigo-600 px-4 py-3.5 font-semibold text-white shadow-md transition duration-200 hover:bg-indigo-700 disabled:opacity-50"
        >
          {loading ? "Menganalisis Emosi..." : "Analisis Audio"}
        </button>
      </form>

      {error && (
        <div className="mt-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-600">
          {error}
        </div>
      )}
      {result && <PredictionResultView result={result} />}
    </div>
  );
}
