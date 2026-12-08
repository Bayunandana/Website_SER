"use client";

import { useMemo, useState, type ChangeEvent } from "react";
import { convertAudioToWav } from "@/app/lib/audioUtils";

console.log("API URL:", process.env.NEXT_PUBLIC_API_URL);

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

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000";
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
  const [selectedFolds, setSelectedFolds] = useState<number[]>([1]);
  const [loading, setLoading] = useState(false);
  const [progress, setProgress] = useState("");
  const [error, setError] = useState("");
  const [evaluation, setEvaluation] = useState<EvaluationData | null>(null);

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

  function toggleFold(fold: number) {
    setSelectedFolds((previous) => {
      const next = previous.includes(fold)
        ? previous.filter((item) => item !== fold)
        : [...previous, fold].sort((a, b) => a - b);
      return next;
    });
    setEvaluation(null);
  }

  // async function runEvaluation() {
  //   setError("");
  //   setEvaluation(null);
  //   if (selectedFiles.length === 0) {
  //     setError("Pilih folder dataset atau file audio terlebih dahulu.");
  //     return;
  //   }
  //   if (invalidFiles.length > 0) {
  //     setError(
  //       `${invalidFiles.length} file tidak memiliki informasi folder. ` +
  //         "Pilih folder dataset/kelas agar true label berasal dari nama folder.",
  //     );
  //     return;
  //   }
  //   if (invalidAudioFiles.length > 0) {
  //     setError(
  //       `Terdapat ${invalidAudioFiles.length} file dengan ekstensi audio yang tidak didukung.`,
  //     );
  //     return;
  //   }
  //   if (selectedFolds.length === 0) {
  //     setError("Pilih minimal satu fold model.");
  //     return;
  //   }
  //   if (selectedFolds.length > 1 && selectedFolds.length % 2 === 0) {
  //     setError("Jumlah fold untuk ensemble harus ganjil.");
  //     return;
  //   }

  //   setLoading(true);
  //   try {
  //     const formData = new FormData();
  //     const labels: string[] = [];
  //     let failedCount = 0; // Penghitung file yang gagal diproses

  //     for (let index = 0; index < selectedFiles.length; index++) {
  //       const file = selectedFiles[index];
  //       const label = getFolderLabel(file);
  //       if (!label) {
  //         throw new Error(`Tidak dapat menentukan kelas untuk ${file.name}.`);
  //       }

  //       setProgress(
  //         `Memproses audio ${index + 1} dari ${selectedFiles.length}: ${file.name}`,
  //       );

  //       try {
  //         // Bungkus konversi dengan try-catch agar jika 1 file gagal, tidak merusak seluruh batch
  //         const wav = await convertAudioToWav(file);
  //         const wavFile = new File(
  //           [wav],
  //           file.name.replace(/\.[^.]+$/, "") + ".wav",
  //           { type: "audio/wav" },
  //         );
  //         formData.append("audio_files[]", wavFile);
  //         labels.push(label);
  //       } catch (err) {
  //         console.warn(
  //           `Gagal mendecode file ${file.name}, melewati file ini.`,
  //           err,
  //         );
  //         failedCount++;
  //         // Anda bisa memutuskan apakah ingin melewatkan file ini atau menghentikannya
  //       }
  //     }

  //     if (failedCount > 0) {
  //       console.warn(`${failedCount} file audio gagal didecode dan dilewati.`);
  //     }

  //     if (labels.length === 0) {
  //       throw new Error(
  //         "Tidak ada satupun file audio yang berhasil diproses/didecode.",
  //       );
  //     }

  //     // Kirim sisa label dan file yang berhasil dikonversi ke backend
  //     formData.append("labels_json", JSON.stringify(labels));
  //     formData.append("models_str", JSON.stringify(selectedFolds));

  //     setProgress("Menjalankan inferensi dan menghitung metrik...");
  //     const response = await fetch(`${API_URL}/api/evaluate-dataset`, {
  //       method: "POST",
  //       body: formData,
  //     });
  //     const payload = await response.json();
  //     if (!response.ok || !payload.success) {
  //       throw new Error(
  //         payload.message ||
  //           payload.detail ||
  //           "Evaluasi dataset gagal dijalankan.",
  //       );
  //     }

  //     const evaluationResult = payload.data as EvaluationData;
  //     setEvaluation(evaluationResult);

  //     // ==========================================
  //     // TAMBAHAN: Simpan hasil evaluasi ke Database Laravel
  //     // ==========================================
  //     setProgress("Menyimpan riwayat evaluasi ke database...");

  //     const metrics = evaluationResult.metrics;
  //     const dbPayload = {
  //       total_files: metrics.total,
  //       correct_predictions: metrics.correct,
  //       incorrect_predictions: metrics.incorrect,
  //       failed_predictions: evaluationResult.failed,
  //       accuracy: metrics.accuracy * 100, // Menyesuaikan format desimal/persen jika diperlukan
  //       macro_precision: metrics.macro_avg.precision * 100,
  //       macro_recall: metrics.macro_avg.recall * 100,
  //       macro_f1: metrics.macro_avg.f1_score * 100,
  //       selected_folds: selectedFolds,
  //       results: evaluationResult.results,
  //     };

  //     const dbResponse = await fetch(`${API_URL}/api/batch-evaluations`, {
  //       method: "POST",
  //       headers: {
  //         "Content-Type": "application/json",
  //       },
  //       body: JSON.stringify(dbPayload),
  //     });

  //     const dbPayloadRes = await dbResponse.json();
  //     if (!dbResponse.ok || !dbPayloadRes.success) {
  //       console.error("Gagal menyimpan ke database:", dbPayloadRes);
  //     } else {
  //       console.log("Riwayat evaluasi berhasil disimpan ke database Laravel.");
  //     }
  //     // setEvaluation(payload.data as EvaluationData);
  //     setProgress("");
  //   } catch (exception) {
  //     setError(
  //       exception instanceof Error
  //         ? exception.message
  //         : "Terjadi kesalahan saat mengevaluasi dataset.",
  //     );
  //     setProgress("");
  //   } finally {
  //     setLoading(false);
  //   }
  // }

  // async function runEvaluation() {
  //   setError("");
  //   setEvaluation(null);
  //   if (selectedFiles.length === 0) {
  //     setError("Pilih folder dataset atau file audio terlebih dahulu.");
  //     return;
  //   }
  //   if (invalidFiles.length > 0) {
  //     setError(
  //       `${invalidFiles.length} file tidak memiliki informasi folder. ` +
  //         "Pilih folder dataset/kelas agar true label berasal dari nama folder.",
  //     );
  //     return;
  //   }
  //   if (invalidAudioFiles.length > 0) {
  //     setError(
  //       `Terdapat ${invalidAudioFiles.length} file dengan ekstensi audio yang tidak didukung.`,
  //     );
  //     return;
  //   }
  //   if (selectedFolds.length === 0) {
  //     setError("Pilih minimal satu fold model.");
  //     return;
  //   }
  //   if (selectedFolds.length > 1 && selectedFolds.length % 2 === 0) {
  //     setError("Jumlah fold untuk ensemble harus ganjil.");
  //     return;
  //   }

  //   setLoading(true);
  //   try {
  //     // Konversi semua file audio terlebih dahulu dengan aman (menyelipkan try-catch per file)
  //     const validProcessedFiles: { file: File; label: string }[] = [];
  //     let failedCount = 0;

  //     for (let index = 0; index < selectedFiles.length; index++) {
  //       const file = selectedFiles[index];
  //       const label = getFolderLabel(file);
  //       if (!label) {
  //         throw new Error(`Tidak dapat menentukan kelas untuk ${file.name}.`);
  //       }

  //       setProgress(
  //         `Mengonversi audio ${index + 1} dari ${selectedFiles.length}: ${file.name}`,
  //       );

  //       try {
  //         const wav = await convertAudioToWav(file);
  //         const wavFile = new File(
  //           [wav],
  //           file.name.replace(/\.[^.]+$/, "") + ".wav",
  //           { type: "audio/wav" },
  //         );
  //         validProcessedFiles.push({ file: wavFile, label });
  //       } catch (err) {
  //         console.warn(
  //           `Gagal mendecode file ${file.name}, melewati file ini.`,
  //           err,
  //         );
  //         failedCount++;
  //       }
  //     }

  //     if (validProcessedFiles.length === 0) {
  //       throw new Error(
  //         "Tidak ada satupun file audio yang berhasil diproses/didecode.",
  //       );
  //     }

  //     if (failedCount > 0) {
  //       console.warn(`${failedCount} file audio gagal didecode dan dilewati.`);
  //     }

  //     setProgress("Mengirim data ke server untuk evaluasi batch...");

  //     // Mengirim sekaligus dalam satu payload karena Laravel dan FastAPI sudah disesuaikan,
  //     // namun kita pisahkan array-nya agar rapi.
  //     const formData = new FormData();
  //     const labels: string[] = [];

  //     for (const item of validProcessedFiles) {
  //       formData.append("audio_files[]", item.file);
  //       labels.push(item.label);
  //     }

  //     formData.append("labels_json", JSON.stringify(labels));
  //     formData.append("models_str", JSON.stringify(selectedFolds));

  //     const response = await fetch(`${API_URL}/api/evaluate-dataset`, {
  //       method: "POST",
  //       body: formData,
  //     });

  //     const payload = await response.json();
  //     if (!response.ok || !payload.success) {
  //       throw new Error(
  //         payload.message ||
  //           payload.detail ||
  //           "Evaluasi dataset gagal dijalankan.",
  //       );
  //     }

  //     const evaluationResult = payload.data as EvaluationData;
  //     setEvaluation(evaluationResult);

  //     // Simpan riwayat evaluasi ke Database Laravel
  //     setProgress("Menyimpan riwayat evaluasi ke database...");
  //     const metrics = evaluationResult.metrics;
  //     const dbPayload = {
  //       total_files: metrics.total,
  //       correct_predictions: metrics.correct,
  //       incorrect_predictions: metrics.incorrect,
  //       failed_predictions: evaluationResult.failed + failedCount,
  //       accuracy: metrics.accuracy * 100,
  //       macro_precision: metrics.macro_avg.precision * 100,
  //       macro_recall: metrics.macro_avg.recall * 100,
  //       macro_f1: metrics.macro_avg.f1_score * 100,
  //       selected_folds: selectedFolds,
  //       results: evaluationResult.results,
  //     };

  //     const dbResponse = await fetch(`${API_URL}/api/batch-evaluations`, {
  //       method: "POST",
  //       headers: {
  //         "Content-Type": "application/json",
  //       },
  //       body: JSON.stringify(dbPayload),
  //     });

  //     const dbPayloadRes = await dbResponse.json();
  //     if (!dbResponse.ok || !dbPayloadRes.success) {
  //       console.error("Gagal menyimpan ke database:", dbPayloadRes);
  //     } else {
  //       console.log("Riwayat evaluasi berhasil disimpan ke database Laravel.");
  //     }

  //     setProgress("");
  //   } catch (exception) {
  //     setError(
  //       exception instanceof Error
  //         ? exception.message
  //         : "Terjadi kesalahan saat mengevaluasi dataset.",
  //     );
  //     setProgress("");
  //   } finally {
  //     setLoading(false);
  //   }
  // }

  async function runEvaluation() {
    setError("");
    setEvaluation(null);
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
          `Mengonversi audio ${index + 1} dari ${selectedFiles.length}: ${file.name}`,
        );

        try {
          const wav = await convertAudioToWav(file);
          const wavFile = new File(
            [wav],
            file.name.replace(/\.[^.]+$/, "") + ".wav",
            { type: "audio/wav" },
          );
          validProcessedFiles.push({ file: wavFile, label });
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

      // Pecah menjadi beberapa chunk (misal: 30 file per request untuk mencegah payload terlalu besar)
      const CHUNK_SIZE = 15;
      let allResults: BatchRow[] = [];
      let totalProcessed = 0;
      let totalFailed = failedCount;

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

        formData.append("labels_json", JSON.stringify(labels));
        formData.append("models_str", JSON.stringify(selectedFolds));

        const response = await fetch(`${API_URL}/api/evaluate-dataset`, {
          method: "POST",
          body: formData,
        });

        const payload = await response.json();

        if (!response.ok || !payload.success) {
          console.error("Detail Error Laravel (422):", payload);
          throw new Error(
            payload.message ||
              JSON.stringify(payload.errors) ||
              "Evaluasi dataset gagal dijalankan pada salah satu batch.",
          );
        }
        
        if (!response.ok || !payload.success) {
          throw new Error(
            payload.message ||
              payload.detail ||
              "Evaluasi dataset gagal dijalankan pada salah satu batch.",
          );
        }

        const chunkData = payload.data;
        if (chunkData.results) {
          allResults = [...allResults, ...chunkData.results];
        }
        totalProcessed += chunkData.processed || chunk.length;
        totalFailed += chunkData.failed || 0;
      }

      // Hitung ulang metrik gabungan secara sederhana atau gunakan hasil agregat
      // Untuk amannya, kita bangun struktur EvaluationData dari akumulasi chunk
      const correctCount = allResults.filter((r) => r.correct === true).length;
      const incorrectCount = allResults.filter(
        (r) => r.correct === false,
      ).length;
      const accuracyVal =
        allResults.length > 0 ? correctCount / allResults.length : 0;

      // Ambil labels unik dari data
      const uniqueLabels = Array.from(
        new Set(validProcessedFiles.map((f) => f.label)),
      );

      // Buat confusion matrix sederhana atau struktur metrik
      const matrixSize = uniqueLabels.length;
      const confusionMatrix = Array.from({ length: matrixSize }, () =>
        Array(matrixSize).fill(0),
      );
      const labelToIndex = Object.fromEntries(
        uniqueLabels.map((l, idx) => [l, idx]),
      );

      for (const row of allResults) {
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
        const support = allResults.filter((r) => r.true_label === label).length;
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
            precision: macroPrecision,
            recall: macroRecall,
            f1_score: macroF1,
          },
          per_class: perClassMetrics,
          total: allResults.length,
          correct: correctCount,
          incorrect: incorrectCount,
        },
        results: allResults,
        processed: totalProcessed,
        failed: totalFailed,
      };

      setEvaluation(evaluationResult);

      // Simpan riwayat evaluasi ke Database Laravel
      setProgress("Menyimpan riwayat evaluasi ke database...");
      const metrics = evaluationResult.metrics;
      const dbPayload = {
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
      } else {
        console.log("Riwayat evaluasi berhasil disimpan ke database Laravel.");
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
    <div className="space-y-6">
      <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div className="mt-5 grid gap-4 md:grid-cols-2">
          <label className="block rounded-lg border border-dashed border-gray-300 p-4">
            <span className="block font-medium text-gray-800">
              Pilih folder dataset
            </span>
            <span className="mt-1 block text-sm text-gray-500">
              Disarankan: pilih folder yang di dalamnya terdapat folder-folder
              kelas.
            </span>
            <input
              type="file"
              multiple
              accept="audio/*,.wav,.mp3,.ogg,.m4a,.webm,.flac"
              {...({ webkitdirectory: "", directory: "" } as object)}
              onChange={addFiles}
              className="mt-3 block w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-slate-200 rounded-2xl p-1"
            />
          </label>
        </div>

        <div className="mt-5">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h3 className="font-medium text-gray-800">Model yang digunakan</h3>
            <span className="text-xs text-gray-500">
              Ensemble harus berjumlah ganjil
            </span>
          </div>
          <div className="mt-3 flex flex-wrap gap-4">
            {[1, 2, 3, 4, 5].map((fold) => (
              <label
                key={fold}
                className="flex items-center gap-2 text-sm cursor-pointer"
              >
                <input
                  type="checkbox"
                  checked={selectedFolds.includes(fold)}
                  onChange={() => toggleFold(fold)}
                  disabled={
                    loading ||
                    (selectedFolds.length === 1 && selectedFolds.includes(fold))
                  }
                  className="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                />
                Fold {fold}
              </label>
            ))}
          </div>
        </div>

        {selectedFiles.length > 0 && (
          <div className="mt-5 rounded-lg bg-gray-50 p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <p className="font-medium text-gray-800">
                {selectedFiles.length} file dipilih
              </p>
              <button
                type="button"
                onClick={() => {
                  setSelectedFiles([]);
                  setEvaluation(null);
                  setError("");
                }}
                disabled={loading}
                className="text-sm text-red-600 hover:underline"
              >
                Hapus semua
              </button>
            </div>
            <div className="mt-3 flex flex-wrap gap-2">
              {Object.entries(classCounts).map(([label, count]) => (
                <span
                  key={label}
                  className="rounded-full bg-white px-3 py-1 text-sm text-gray-700 ring-1 ring-gray-200"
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
            className="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
          >
            {error}
          </div>
        )}

        {progress && (
          <p className="mt-4 text-sm text-gray-600" aria-live="polite">
            {progress}
          </p>
        )}

        <div className="mt-5 flex flex-wrap gap-3">
          <button
            type="button"
            onClick={runEvaluation}
            disabled={loading || selectedFiles.length === 0}
            className="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white shadow hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
          >
            {loading ? "Memproses..." : "Mulai Evaluasi"}
          </button>
          {evaluation && (
            <button
              type="button"
              onClick={exportCsv}
              className="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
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
                className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm"
              >
                <p className="text-sm text-gray-500">{item.label}</p>
                <p className="mt-2 text-2xl font-semibold text-gray-900">
                  {item.value}
                </p>
              </div>
            ))}
          </section>

          <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h3 className="text-lg font-semibold text-gray-900">
              Confusion Matrix
            </h3>
            <p className="mt-1 text-sm text-gray-500">
              Baris menunjukkan true label; kolom menunjukkan hasil prediksi.
            </p>
            <div className="mt-4 overflow-x-auto">
              <table className="min-w-full border-collapse text-center text-sm">
                <thead>
                  <tr>
                    <th className="border border-gray-200 bg-gray-50 p-3">
                      True \ Prediksi
                    </th>
                    {metrics.labels.map((label) => (
                      <th
                        key={label}
                        className="border border-gray-200 bg-gray-50 p-3"
                      >
                        {label}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {metrics.confusion_matrix.map((row, rowIndex) => (
                    <tr key={metrics.labels[rowIndex]}>
                      <th className="border border-gray-200 bg-gray-50 p-3 text-left">
                        {metrics.labels[rowIndex]}
                      </th>
                      {row.map((count, columnIndex) => (
                        <td
                          key={`${rowIndex}-${columnIndex}`}
                          className={`border border-gray-200 p-3 ${
                            rowIndex === columnIndex
                              ? "bg-green-50 font-semibold text-green-800"
                              : count > 0
                                ? "bg-red-50 text-red-700"
                                : "text-gray-600"
                          }`}
                        >
                          {count}
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
              {/* Bagian Penjabaran Kesalahan Prediksi (Menggunakan wrongPredictions & failedPredictions) */}
              <div className="grid gap-6 lg:grid-cols-2">
                {/* Tabel File yang Salah Prediksi */}
                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                  <h3 className="text-lg font-semibold text-gray-900">
                    File Salah Prediksi ({wrongPredictions.length})
                  </h3>
                  <p className="mt-1 text-sm text-gray-500">
                    Daftar file audio yang tebakan AI-nya tidak sesuai dengan
                    label asli.
                  </p>
                  <div className="mt-4 max-h-64 overflow-y-auto">
                    {wrongPredictions.length === 0 ? (
                      <p className="text-sm text-green-600">
                        Tidak ada kesalahan prediksi!
                      </p>
                    ) : (
                      <table className="min-w-full border-collapse text-left text-xs">
                        <thead>
                          <tr className="border-b bg-gray-50">
                            <th className="p-2">Filename</th>
                            <th className="p-2">True Label</th>
                            <th className="p-2">Predicted</th>
                            <th className="p-2">Confidence</th>
                          </tr>
                        </thead>
                        <tbody>
                          {wrongPredictions.map((row, idx) => (
                            <tr key={idx} className="border-b hover:bg-gray-50">
                              <td className="p-2 font-medium text-gray-800">
                                {row.filename}
                              </td>
                              <td className="p-2 text-blue-600">
                                {row.true_label}
                              </td>
                              <td className="p-2 text-red-600">
                                {row.predicted_label ?? "-"}
                              </td>
                              <td className="p-2">
                                {row.confidence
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

                {/* Tabel File yang Gagal Diproses */}
                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                  <h3 className="text-lg font-semibold text-gray-900">
                    File Gagal Diproses ({failedPredictions.length})
                  </h3>
                  <p className="mt-1 text-sm text-gray-500">
                    Daftar file yang mengalami error sistem saat inferensi.
                  </p>
                  <div className="mt-4 max-h-64 overflow-y-auto">
                    {failedPredictions.length === 0 ? (
                      <p className="text-sm text-green-600">
                        Semua file berhasil diproses!
                      </p>
                    ) : (
                      <table className="min-w-full border-collapse text-left text-xs">
                        <thead>
                          <tr className="border-b bg-gray-50">
                            <th className="p-2">Filename</th>
                            <th className="p-2">Error Message</th>
                          </tr>
                        </thead>
                        <tbody>
                          {failedPredictions.map((row, idx) => (
                            <tr key={idx} className="border-b hover:bg-gray-50">
                              <td className="p-2 font-medium text-gray-800">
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
            </div>
          </section>
        </>
      )}
    </div>
  );
}
