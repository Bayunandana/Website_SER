"use client";

import { Upload, Mic } from "lucide-react";
import { useAudioEmotion } from "@/app/hooks/useAudioEmotion";
import ModelSelectorDropdown from "./ModelSelectorDropdown";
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
    availableModels,
    loadingModels,
    selectedModelId,
    handleSelectModel,
    selectedFolds,
    toggleFoldSelection,
    loading,
    result,
    error,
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
      <form onSubmit={handleSubmitPrediction} className="space-y-4 sm:space-y-5">
        <ModelSelectorDropdown
          availableModels={availableModels}
          loadingModels={loadingModels}
          selectedModelId={selectedModelId}
          onSelectModel={handleSelectModel}
          selectedFolds={selectedFolds}
          onToggleFold={toggleFoldSelection}
          disabled={loading || isRecording}
        />

        {/* Mode Selector (Upload / Record) */}
        <div className="grid grid-cols-2 gap-1.5 rounded-2xl bg-slate-100 p-1 sm:gap-2">
          <button
            type="button"
            onClick={() => setInputMode("upload")}
            className={`flex items-center justify-center gap-1.5 rounded-xl px-2.5 py-2.5 text-xs font-semibold transition sm:gap-2 sm:px-3 sm:py-3 sm:text-sm ${
              inputMode === "upload"
                ? "bg-white text-indigo-700 shadow-sm"
                : "text-slate-500 hover:text-slate-800"
            }`}
          >
            <Upload size={16} className="shrink-0" />
            <span>Upload Audio</span>
          </button>
          <button
            type="button"
            onClick={() => setInputMode("record")}
            className={`flex items-center justify-center gap-1.5 rounded-xl px-2.5 py-2.5 text-xs font-semibold transition sm:gap-2 sm:px-3 sm:py-3 sm:text-sm ${
              inputMode === "record"
                ? "bg-white text-indigo-700 shadow-sm"
                : "text-slate-500 hover:text-slate-800"
            }`}
          >
            <Mic size={16} className="shrink-0" />
            <span>Rekam Audio</span>
          </button>
        </div>

        {inputMode === "upload" ? (
          <div className="mt-4 sm:mt-5">
            <label className="mb-2 block text-sm font-medium text-slate-700">
              Pilih File Audio
            </label>
            <input
              ref={fileInputRef}
              type="file"
              accept=".wav,.mp3,.ogg,.m4a,.webm,audio/*"
              onChange={handleFileChange}
              className="block w-full cursor-pointer rounded-2xl border border-slate-200 p-1 text-xs text-slate-500 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 sm:text-sm sm:file:mr-4 sm:file:px-4 sm:file:py-2.5 sm:file:text-sm"
            />
            {file && (
              <p className="mt-2 break-all text-xs text-slate-500">
                File siap: {file.name}
              </p>
            )}
          </div>
        ) : (
          <div className="mt-4 rounded-2xl border border-slate-200 p-4 text-center sm:mt-5 sm:p-6">
            <div className="mb-3 text-xs text-slate-500 sm:mb-4 sm:text-sm">
              {isRecording
                ? "Sedang merekam suara..."
                : file && recordedUrl
                  ? "Rekaman siap dianalisis"
                  : "Tekan tombol untuk mulai merekam"}
            </div>
            <div className="mb-4 text-3xl font-bold tabular-nums text-slate-800 sm:mb-5 sm:text-4xl">
              {formatTime(recordingSeconds)}
            </div>
            <button
              type="button"
              onClick={isRecording ? stopRecording : startRecording}
              className={`w-full rounded-xl px-6 py-3 text-sm font-semibold text-white sm:w-auto ${
                isRecording
                  ? "bg-red-600 hover:bg-red-700"
                  : "bg-indigo-600 hover:bg-indigo-700"
              }`}
            >
              {isRecording ? "Hentikan Rekaman" : "Mulai Rekam"}
            </button>
            {recordedUrl && !isRecording && (
              <div className="mt-4 sm:mt-5">
                <audio
                  key={recordedUrl}
                  controls
                  src={recordedUrl}
                  className="w-full"
                />
                <button
                  type="button"
                  onClick={() => {
                    setFile(null);
                    setResult(null);
                    setError(null);
                    setRecordingSeconds(0);
                    clearRecordedUrl();
                  }}
                  className="mt-3 text-xs font-medium text-red-600 hover:text-red-700 sm:text-sm"
                >
                  Hapus rekaman
                </button>
              </div>
            )}
          </div>
        )}

        <button
          type="submit"
          disabled={loading || isRecording || !selectedModelId}
          className="w-full rounded-2xl bg-indigo-600 px-4 py-3.5 text-sm font-semibold text-white shadow-md transition duration-200 hover:bg-indigo-700 disabled:opacity-50 sm:text-base"
        >
          {loading ? "Menganalisis Emosi..." : "Analisis Audio"}
        </button>
      </form>

      {error && (
        <div className="mt-4 rounded-2xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-600 sm:p-4 sm:text-sm">
          {error}
        </div>
      )}
      {result && <PredictionResultView result={result} />}
    </div>
  );
}