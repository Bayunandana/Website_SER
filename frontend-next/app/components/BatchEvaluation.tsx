"use client";

import { useEffect, useMemo, useState, type ChangeEvent } from "react";
import { convertAudioToWav } from "@/app/lib/audioUtils";
import {
  API_URL,
  fetchAvailableModels,
  type SerModel,
} from "@/app/lib/api";
import ModelSelectorDropdown from "./ModelSelectorDropdown";

type BatchRow = {
  filename: string;
  true_label: string;
  predicted_label: string | null;
  correct: boolean | null;
  confidence: number | null;
  probabilities: Record<string, number>;
  error: string | null;
};

type EvaluationData = {
  labels: string[];
  selected_models: string[];
  metrics: {
    labels: string[];
    confusion_matrix: number[][];
    accuracy: number;
    macro_avg: {
      precision: number;
      recall: number;
      f1_score: number;
    };
    weighted_avg: {
      precision: number;
      recall: number;
      f1_score: number;
    };
    per_class: {
      label: string;
      support: number;
      precision: number;
      recall: number;
      f1_score: number;
    }[];
    total: number;
    correct: number;
    incorrect: number;
  };
  results: BatchRow[];
  processed: number;
  failed: number;
};

const AUDIO_EXTENSIONS = /\.(wav|mp3|ogg|m4a|webm|flac)$/i;

function getFolderLabel(file: File): string | null {
  const relativePath = (file as File & { webkitRelativePath?: string })
    .webkitRelativePath;
  if (!relativePath) return null;
  const segments = relativePath.split("/").filter(Boolean);
  if (segments.length < 2) return null;
  return segments[segments.length - 2];
}

function formatPercent(value: number) {
  return `${(value * 100).toFixed(2)}%`;
}

function escapeCsv(value: unknown) {
  const text = value == null ? "" : String(value);
  return `"${text.replace(/"/g, '""')}"`;
}

export default function BatchEvaluation() {
  const [selectedFiles, setSelectedFiles] = useState<File[]>([]);
  const [availableModels, setAvailableModels] = useState<SerModel[]>([]);
  const [loadingModels, setLoadingModels] = useState(true);
  const [selectedModelId, setSelectedModelId] = useState<number | null>(null);
  const [selectedFolds, setSelectedFolds] = useState<number[]>([]);

  const [loading, setLoading] = useState(false);
  const [progress, setProgress] = useState("");
  const [error, setError] = useState("");
  const [evaluation, setEvaluation] = useState<EvaluationData | null>(null);

  useEffect(() => {
    let active = true;

    fetchAvailableModels()
      .then((models) => {
        if (!active) return;
        setAvailableModels(models);
        if (models.length > 0) {
          setSelectedModelId(models[0].id);
          if (models[0].files.length > 0) {
            setSelectedFolds([models[0].files[0].fold_number]);
          }
        }
      })
      .catch((err) => {
        if (!active) return;
        setError(
          err instanceof Error
            ? err.message
            : "Gagal memuat daftar model dari server.",
        );
      })
      .finally(() => {
        if (active) setLoadingModels(false);
      });

    return () => {
      active = false;
    };
  }, []);

  const activeModel = useMemo(
    () => availableModels.find((m) => m.id === selectedModelId) ?? null,
    [availableModels, selectedModelId],
  );

  const invalidFiles = useMemo(
    () => selectedFiles.filter((file) => !getFolderLabel(file)),
    [selectedFiles],
  );

  const invalidAudioFiles = useMemo(
    () => selectedFiles.filter((file) => !AUDIO_EXTENSIONS.test(file.name)),
    [selectedFiles],
  );

  const classCounts = useMemo(() => {
    const counts: Record<string, number> = {};
    for (const file of selectedFiles) {
      const label = getFolderLabel(file);
      if (label) counts[label] = (counts[label] ?? 0) + 1;
    }
    return counts;
  }, [selectedFiles]);

  function handleSelectModel(modelId: number) {
    setSelectedModelId(modelId);
    const found = availableModels.find((m) => m.id === modelId);
    if (found && found.files.length > 0) {
      setSelectedFolds([found.files[0].fold_number]);
    } else {
      setSelectedFolds([]);
    }
    setEvaluation(null);
    setError("");
  }

  function toggleFold(fold: number) {
    setSelectedFolds((previous) => {
      if (previous.includes(fold)) {
        if (previous.length === 1) return previous;
        return previous.filter((item) => item !== fold);
      }
      return [...previous, fold].sort((a, b) => a - b);
    });
    setEvaluation(null);
  }

  function addFiles(event: ChangeEvent<HTMLInputElement>) {
    const incoming = Array.from(event.target.files ?? []);
    setError("");
    setEvaluation(null);
    setSelectedFiles((previous) => {
      const merged = new Map<string, File>();
      for (const file of [...previous, ...incoming]) {
        const relativePath =
          (file as File & { webkitRelativePath?: string }).webkitRelativePath ||
          file.name;
        merged.set(`${relativePath}:${file.size}:${file.lastModified}`, file);
      }
      return Array.from(merged.values());
    });
    event.target.value = "";
  }

  async function runEvaluation() {
    setError("");
    setEvaluation(null);

    if (!selectedModelId) {
      setError("Pilih model AI terlebih dahulu.");
      return;
    }
    if (selectedFiles.length === 0) {
      setError("Pilih folder dataset atau file audio terlebih dahulu.");
      return;
    }
    if (invalidFiles.length > 0) {
      setError(
        `${invalidFiles.length} file tidak memiliki informasi folder. ` +
          "Pilih folder dataset/kelas agar true label berasal dari nama folder.",
      );
      return;
    }
    if (invalidAudioFiles.length > 0) {
      setError(
        `Terdapat ${invalidAudioFiles.length} file dengan ekstensi audio yang tidak didukung.`,
      );
      return;
    }
    if (selectedFolds.length === 0) {
      setError("Pilih minimal satu fold model.");
      return;
    }
    if (selectedFolds.length > 1 && selectedFolds.length % 2 === 0) {
      setError("Jumlah fold untuk ensemble harus ganjil.");
      return;
    }

    setLoading(true);
    try {
      const validProcessedFiles: { file: File; label: string }[] = [];
      let failedCount = 0;

      for (let index = 0; index < selectedFiles.length; index++) {
        const file = selectedFiles[index];
        const label = getFolderLabel(file);
        if (!label) {
          throw new Error(`Tidak dapat menentukan kelas untuk ${file.name}.`);
        }

        setProgress(
          `Menyiapkan audio ${index + 1} dari ${selectedFiles.length}: ${file.name}`,
        );

        try {
          if (/\.wav$/i.test(file.name)) {
            validProcessedFiles.push({ file, label });
          } else {
            const wav = await convertAudioToWav(file);
            const wavFile = new File(
              [wav],
              file.name.replace(/\.[^.]+$/, "") + ".wav",
              { type: "audio/wav" },
            );
            validProcessedFiles.push({ file: wavFile, label });
          }
        } catch (err) {
          console.warn(
            `Gagal mendecode file ${file.name}, melewati file ini.`,
            err,
          );
          failedCount++;
        }
      }

      if (validProcessedFiles.length === 0) {
        throw new Error(
          "Tidak ada satupun file audio yang berhasil diproses/didecode.",
        );
      }

      const CHUNK_SIZE = 15;
      let allResults: BatchRow[] = [];
      let totalProcessed = 0;
      let totalFailed = failedCount;
      let modelLabels: string[] = activeModel?.class_labels ?? [];

      for (let i = 0; i < validProcessedFiles.length; i += CHUNK_SIZE) {
        const chunk = validProcessedFiles.slice(i, i + CHUNK_SIZE);
        setProgress(
          `Mengirim batch ${Math.floor(i / CHUNK_SIZE) + 1} dari ${Math.ceil(validProcessedFiles.length / CHUNK_SIZE)}...`,
        );

        const formData = new FormData();
        const labels: string[] = [];

        for (const item of chunk) {
          formData.append("audio_files[]", item.file);
          labels.push(item.label);
        }

        formData.append("ser_model_id", String(selectedModelId));
        formData.append("labels_json", JSON.stringify(labels));
        formData.append("models_str", JSON.stringify(selectedFolds));

        const response = await fetch(`${API_URL}/api/evaluate-dataset`, {
          method: "POST",
          body: formData,
        });

        const payload = await response.json();

        if (!response.ok || !payload.success) {
          throw new Error(
            payload.message ||
              payload.detail ||
              "Evaluasi dataset gagal dijalankan pada salah satu batch.",
          );
        }

        const chunkData = payload.data;
        if (Array.isArray(chunkData.labels) && chunkData.labels.length > 0) {
          modelLabels = chunkData.labels;
        }
        if (chunkData.results) {
          allResults = [...allResults, ...chunkData.results];
        }
        totalProcessed += chunkData.processed || 0;
        totalFailed += chunkData.failed || 0;
      }

      const validRows = allResults.filter((r) => r.error === null);
      const correctCount = validRows.filter((r) => r.correct === true).length;
      const incorrectCount = validRows.filter(
        (r) => r.correct === false,
      ).length;
      const accuracyVal =
        validRows.length > 0 ? correctCount / validRows.length : 0;

      const uniqueLabels =
        modelLabels.length > 0
          ? modelLabels
          : Array.from(new Set(validRows.map((f) => f.true_label)));

      const matrixSize = uniqueLabels.length;
      const confusionMatrix = Array.from({ length: matrixSize }, () =>
        Array(matrixSize).fill(0),
      );
      const labelToIndex = Object.fromEntries(
        uniqueLabels.map((l, idx) => [l, idx]),
      );

      for (const row of validRows) {
        if (
          row.true_label &&
          row.predicted_label &&
          labelToIndex[row.true_label] !== undefined &&
          labelToIndex[row.predicted_label] !== undefined
        ) {
          confusionMatrix[labelToIndex[row.true_label]][
            labelToIndex[row.predicted_label]
          ]++;
        }
      }

      const perClassMetrics = uniqueLabels.map((label) => {
        const idx = labelToIndex[label];
        const support = validRows.filter((r) => r.true_label === label).length;
        const tp = confusionMatrix[idx][idx];
        const fp = confusionMatrix.reduce((acc, row) => acc + row[idx], 0) - tp;
        const fn = confusionMatrix[idx].reduce((acc, val) => acc + val, 0) - tp;

        const precision = tp / (tp + fp) || 0;
        const recall = tp / (tp + fn) || 0;
        const f1_score = (2 * precision * recall) / (precision + recall) || 0;

        return { label, support, precision, recall, f1_score };
      });

      const macroPrecision =
        perClassMetrics.reduce((acc, m) => acc + m.precision, 0) /
        (matrixSize || 1);
      const macroRecall =
        perClassMetrics.reduce((acc, m) => acc + m.recall, 0) /
        (matrixSize || 1);
      const macroF1 =
        perClassMetrics.reduce((acc, m) => acc + m.f1_score, 0) /
        (matrixSize || 1);

      const totalSupport = validRows.length || 1;
      const weightedPrecision =
        perClassMetrics.reduce((acc, m) => acc + m.precision * m.support, 0) /
        totalSupport;
      const weightedRecall =
        perClassMetrics.reduce((acc, m) => acc + m.recall * m.support, 0) /
        totalSupport;
      const weightedF1 =
        perClassMetrics.reduce((acc, m) => acc + m.f1_score * m.support, 0) /
        totalSupport;

      const evaluationResult: EvaluationData = {
        labels: uniqueLabels,
        selected_models: selectedFolds.map(String),
        metrics: {
          labels: uniqueLabels,
          confusion_matrix: confusionMatrix,
          accuracy: accuracyVal,
          macro_avg: {
            precision: macroPrecision,
            recall: macroRecall,
            f1_score: macroF1,
          },
          weighted_avg: {
            precision: weightedPrecision,
            recall: weightedRecall,
            f1_score: weightedF1,
          },
          per_class: perClassMetrics,
          total: validRows.length,
          correct: correctCount,
          incorrect: incorrectCount,
        },
        results: allResults,
        processed: totalProcessed,
        failed: totalFailed,
      };

      setEvaluation(evaluationResult);

      setProgress("Menyimpan riwayat evaluasi ke database...");
      const metrics = evaluationResult.metrics;
      const dbPayload = {
        ser_model_id: selectedModelId,
        total_files: metrics.total,
        correct_predictions: metrics.correct,
        incorrect_predictions: metrics.incorrect,
        failed_predictions: totalFailed,
        accuracy: metrics.accuracy * 100,
        macro_precision: metrics.macro_avg.precision * 100,
        macro_recall: metrics.macro_avg.recall * 100,
        macro_f1: metrics.macro_avg.f1_score * 100,
        selected_folds: selectedFolds,
        results: evaluationResult.results,
      };

      const dbResponse = await fetch(`${API_URL}/api/batch-evaluations`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(dbPayload),
      });

      const dbPayloadRes = await dbResponse.json();
      if (!dbResponse.ok || !dbPayloadRes.success) {
        console.error("Gagal menyimpan ke database:", dbPayloadRes);
      }

      setProgress("");
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : "Terjadi kesalahan saat mengevaluasi dataset.",
      );
      setProgress("");
    } finally {
      setLoading(false);
    }
  }

  function exportCsv() {
    if (!evaluation) return;
    const headers = [
      "filename",
      "true_label",
      "predicted_label",
      "correct",
      "confidence",
      "error",
    ];
    const rows = evaluation.results.map((row) =>
      [
        row.filename,
        row.true_label,
        row.predicted_label,
        row.correct,
        row.confidence,
        row.error,
      ]
        .map(escapeCsv)
        .join(","),
    );
    const csv = [headers.map(escapeCsv).join(","), ...rows].join("\r\n");
    const blob = new Blob(["\uFEFF" + csv], {
      type: "text/csv;charset=utf-8;",
    });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement("a");
    anchor.href = url;
    anchor.download = "evaluasi-dataset-ser.csv";
    anchor.click();
    URL.revokeObjectURL(url);
  }

  const metrics = evaluation?.metrics;
  const wrongPredictions =
    evaluation?.results.filter((row) => row.correct === false) ?? [];
  const failedPredictions =
    evaluation?.results.filter((row) => row.error !== null) ?? [];

  return (
    <div className="space-y-5 sm:space-y-6">
      <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:space-y-5 sm:p-6">
        <ModelSelectorDropdown
          availableModels={availableModels}
          loadingModels={loadingModels}
          selectedModelId={selectedModelId}
          onSelectModel={handleSelectModel}
          selectedFolds={selectedFolds}
          onToggleFold={toggleFold}
          disabled={loading}
        />

        <div>
          <label className="block rounded-2xl border border-dashed border-slate-300 bg-slate-50/50 p-4 transition hover:border-indigo-400 sm:p-5">
            <span className="block text-sm font-semibold text-slate-800 sm:text-base">
              Pilih folder dataset
            </span>
            <span className="mt-1 block text-xs leading-relaxed text-slate-500">
              Pilih folder utama yang di dalamnya terdapat subfolder kelas
              emosi (contoh:{" "}
              <code className="break-words">
                {activeModel?.class_labels?.join(", ") ||
                  "Angry, Happy, Sad, ..."}
              </code>
              ).
            </span>
            <input
              type="file"
              multiple
              accept="audio/*,.wav,.mp3,.ogg,.m4a,.webm,.flac"
              {...({ webkitdirectory: "", directory: "" } as object)}
              onChange={addFiles}
              className="mt-3 block w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1 text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 sm:text-sm sm:file:mr-4 sm:file:px-4 sm:file:text-sm"
            />
          </label>
        </div>

        {selectedFiles.length > 0 && (
          <div className="rounded-xl border border-slate-200 bg-slate-50 p-3.5 sm:p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <p className="text-sm font-semibold text-slate-800">
                {selectedFiles.length} file audio dipilih
              </p>
              <button
                type="button"
                onClick={() => {
                  setSelectedFiles([]);
                  setEvaluation(null);
                  setError("");
                }}
                disabled={loading}
                className="text-xs font-medium text-red-600 hover:underline"
              >
                Hapus semua
              </button>
            </div>
            <div className="mt-3 flex flex-wrap gap-1.5 sm:gap-2">
              {Object.entries(classCounts).map(([label, count]) => (
                <span
                  key={label}
                  className="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-700 ring-1 ring-slate-200 sm:px-3"
                >
                  {label}: {count}
                </span>
              ))}
            </div>
          </div>
        )}

        {error && (
          <div
            role="alert"
            className="rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-700 sm:text-sm"
          >
            {error}
          </div>
        )}

        {progress && (
          <p
            className="break-words text-xs font-medium text-indigo-600 sm:text-sm"
            aria-live="polite"
          >
            {progress}
          </p>
        )}

        <div className="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:gap-3">
          <button
            type="button"
            onClick={runEvaluation}
            disabled={loading || selectedFiles.length === 0 || !selectedModelId}
            className="w-full rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
          >
            {loading ? "Memproses Dataset..." : "Mulai Evaluasi"}
          </button>
          {evaluation && (
            <button
              type="button"
              onClick={exportCsv}
              className="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:w-auto"
            >
              Ekspor CSV
            </button>
          )}
        </div>
      </section>

      {evaluation && metrics && (
        <>
          <section className="grid grid-cols-2 gap-3 lg:grid-cols-4">
            {[
              { label: "Accuracy", value: formatPercent(metrics.accuracy) },
              {
                label: "Macro Precision",
                value: formatPercent(metrics.macro_avg.precision),
              },
              {
                label: "Macro Recall",
                value: formatPercent(metrics.macro_avg.recall),
              },
              {
                label: "Macro F1-score",
                value: formatPercent(metrics.macro_avg.f1_score),
              },
            ].map((item) => (
              <div
                key={item.label}
                className="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm sm:p-4"
              >
                <p className="text-[11px] font-medium text-slate-500 sm:text-xs">
                  {item.label}
                </p>
                <p className="mt-1 text-lg font-bold text-slate-900 sm:mt-1.5 sm:text-2xl">
                  {item.value}
                </p>
              </div>
            ))}
          </section>

          <section className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h3 className="text-base font-semibold text-slate-900 sm:text-lg">
              Confusion Matrix
            </h3>
            <p className="mt-1 text-xs text-slate-500">
              Baris menunjukkan true label; kolom menunjukkan hasil prediksi
              (geser ke samping pada layar kecil).
            </p>
            <div className="mt-4 overflow-x-auto rounded-lg border border-slate-200">
              <table className="min-w-full border-collapse text-center text-xs">
                <thead>
                  <tr>
                    <th className="sticky left-0 z-10 border-b border-r border-slate-200 bg-slate-50 p-2.5 text-left whitespace-nowrap">
                      True \ Prediksi
                    </th>
                    {metrics.labels.map((label) => (
                      <th
                        key={label}
                        className="border-b border-r border-slate-200 bg-slate-50 p-2.5 whitespace-nowrap last:border-r-0"
                      >
                        {label}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {metrics.confusion_matrix.map((row, rowIndex) => (
                    <tr key={metrics.labels[rowIndex]}>
                      <th className="sticky left-0 z-10 border-b border-r border-slate-200 bg-slate-50 p-2.5 text-left whitespace-nowrap">
                        {metrics.labels[rowIndex]}
                      </th>
                      {row.map((count, columnIndex) => (
                        <td
                          key={`${rowIndex}-${columnIndex}`}
                          className={`border-b border-r border-slate-200 p-2.5 last:border-r-0 ${
                            rowIndex === columnIndex
                              ? "bg-emerald-50 font-semibold text-emerald-800"
                              : count > 0
                                ? "bg-red-50 text-red-700"
                                : "text-slate-600"
                          }`}
                        >
                          {count}
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </section>

          {/* Penjabaran Kesalahan & File Gagal */}
          <div className="grid gap-4 sm:gap-6 lg:grid-cols-2">
            <section className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
              <h3 className="text-base font-semibold text-slate-900">
                File Salah Prediksi ({wrongPredictions.length})
              </h3>
              <p className="mt-1 text-xs text-slate-500">
                Daftar file audio yang tebakan AI-nya tidak sesuai label asli.
              </p>
              <div className="mt-4 max-h-64 overflow-x-auto overflow-y-auto">
                {wrongPredictions.length === 0 ? (
                  <p className="text-sm text-emerald-600">
                    Tidak ada kesalahan prediksi!
                  </p>
                ) : (
                  <table className="min-w-full border-collapse text-left text-xs">
                    <thead>
                      <tr className="border-b bg-slate-50 whitespace-nowrap">
                        <th className="p-2">Filename</th>
                        <th className="p-2">True Label</th>
                        <th className="p-2">Predicted</th>
                        <th className="p-2">Confidence</th>
                      </tr>
                    </thead>
                    <tbody>
                      {wrongPredictions.map((row, idx) => (
                        <tr key={idx} className="border-b hover:bg-slate-50">
                          <td className="p-2 font-medium text-slate-800">
                            {row.filename}
                          </td>
                          <td className="p-2 whitespace-nowrap text-indigo-600">
                            {row.true_label}
                          </td>
                          <td className="p-2 whitespace-nowrap text-red-600">
                            {row.predicted_label ?? "-"}
                          </td>
                          <td className="p-2 whitespace-nowrap">
                            {row.confidence !== null
                              ? `${(row.confidence * 100).toFixed(1)}%`
                              : "-"}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                )}
              </div>
            </section>

            <section className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
              <h3 className="text-base font-semibold text-slate-900">
                File Gagal Diproses ({failedPredictions.length})
              </h3>
              <p className="mt-1 text-xs text-slate-500">
                Daftar file yang mengalami error saat prapemrosesan/inferensi.
              </p>
              <div className="mt-4 max-h-64 overflow-x-auto overflow-y-auto">
                {failedPredictions.length === 0 ? (
                  <p className="text-sm text-emerald-600">
                    Semua file berhasil diproses!
                  </p>
                ) : (
                  <table className="min-w-full border-collapse text-left text-xs">
                    <thead>
                      <tr className="border-b bg-slate-50 whitespace-nowrap">
                        <th className="p-2">Filename</th>
                        <th className="p-2">Error Message</th>
                      </tr>
                    </thead>
                    <tbody>
                      {failedPredictions.map((row, idx) => (
                        <tr key={idx} className="border-b hover:bg-slate-50">
                          <td className="p-2 font-medium text-slate-800">
                            {row.filename}
                          </td>
                          <td className="p-2 text-red-600">{row.error}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                )}
              </div>
            </section>
          </div>
        </>
      )}
    </div>
  );
}