"use client";

import { useRef, useState, useEffect, type ChangeEvent } from "react";
import { convertAudioToWav } from "@/app/lib/audioUtils";
import {
  fetchAvailableModels,
  predictEmotion,
  type PredictionResult,
  type SerModel,
} from "@/app/lib/api";

export type InputMode = "upload" | "record";

export function useAudioEmotion() {
  const [inputMode, setInputMode] = useState<InputMode>("upload");
  const [isRecording, setIsRecording] = useState(false);
  const [recordedUrl, setRecordedUrl] = useState<string | null>(null);
  const [recordingSeconds, setRecordingSeconds] = useState(0);
  const [file, setFile] = useState<File | null>(null);

  const [availableModels, setAvailableModels] = useState<SerModel[]>([]);
  const [loadingModels, setLoadingModels] = useState(true);
  const [selectedModelId, setSelectedModelId] = useState<number | null>(null);
  const [selectedFolds, setSelectedFolds] = useState<number[]>([]);

  const [loading, setLoading] = useState(false);
  const [result, setResult] = useState<PredictionResult | null>(null);
  const [error, setError] = useState<string | null>(null);

  const mediaRecorderRef = useRef<MediaRecorder | null>(null);
  const streamRef = useRef<MediaStream | null>(null);
  const chunksRef = useRef<Blob[]>([]);
  const timerRef = useRef<ReturnType<typeof setInterval> | null>(null);
  const fileInputRef = useRef<HTMLInputElement>(null);

  useEffect(() => {
    let active = true;
    // setLoadingModels(true);

    fetchAvailableModels()
      .then((models) => {
        if (!active) return;
        setAvailableModels(models);
        if (models.length > 0) {
          const firstModel = models[0];
          setSelectedModelId(firstModel.id);
          if (firstModel.files.length > 0) {
            setSelectedFolds([firstModel.files[0].fold_number]);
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

  const handleSelectModel = (modelId: number) => {
    setSelectedModelId(modelId);
    const found = availableModels.find((m) => m.id === modelId);
    if (found && found.files.length > 0) {
      setSelectedFolds([found.files[0].fold_number]);
    } else {
      setSelectedFolds([]);
    }
    setResult(null);
    setError(null);
  };

  const toggleFoldSelection = (foldNum: number) => {
    if (selectedFolds.includes(foldNum)) {
      if (selectedFolds.length === 1) return;
      setSelectedFolds(selectedFolds.filter((m) => m !== foldNum));
    } else {
      setSelectedFolds([...selectedFolds, foldNum].sort((a, b) => a - b));
    }
    setError(null);
  };

  const clearRecordingTimer = () => {
    if (timerRef.current !== null) {
      clearInterval(timerRef.current);
      timerRef.current = null;
    }
  };

  const releaseStream = () => {
    streamRef.current?.getTracks().forEach((track) => track.stop());
    streamRef.current = null;
  };

  const clearRecordedUrl = () => {
    setRecordedUrl((previousUrl) => {
      if (previousUrl) URL.revokeObjectURL(previousUrl);
      return null;
    });
  };

  useEffect(() => {
    return () => {
      clearRecordingTimer();
      if (mediaRecorderRef.current?.state === "recording") {
        mediaRecorderRef.current.stop();
      }
      releaseStream();
      if (recordedUrl) URL.revokeObjectURL(recordedUrl);
    };
  }, [recordedUrl]);

  const handleFileChange = async (event: ChangeEvent<HTMLInputElement>) => {
    const selectedFile = event.target.files?.[0];
    if (!selectedFile) return;

    setError(null);
    setResult(null);
    setFile(null);
    setLoading(false);
    clearRecordedUrl();

    try {
      if (/\.wav$/i.test(selectedFile.name)) {
        setFile(selectedFile);
      } else {
        const wavBlob = await convertAudioToWav(selectedFile);
        const baseName = selectedFile.name.replace(/\.[^.]+$/, "");
        const wavFile = new File([wavBlob], `${baseName || "audio"}.wav`, {
          type: "audio/wav",
        });
        setFile(wavFile);
      }
      // const wavBlob = await convertAudioToWav(selectedFile);
      // const baseName = selectedFile.name.replace(/\.[^.]+$/, "");
      // const wavFile = new File([wavBlob], `${baseName || "audio"}.wav`, {
      //   type: "audio/wav",
      // });
      // setFile(wavFile);
    } catch (err) {
      console.error("Konversi audio gagal:", err);
      setFile(null);
      setError(
        `Audio "${selectedFile.name}" tidak dapat dibaca browser. Gunakan format WAV/MP3 yang valid.`,
      );
    }
  };

  const startRecording = async () => {
    try {
      setError(null);
      setResult(null);
      setFile(null);
      clearRecordedUrl();

      if (
        !navigator.mediaDevices?.getUserMedia ||
        typeof MediaRecorder === "undefined"
      ) {
        setError("Browser ini tidak mendukung perekaman audio.");
        return;
      }

      const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      streamRef.current = stream;
      chunksRef.current = [];

      const supportedMimeType = [
        "audio/webm;codecs=opus",
        "audio/ogg;codecs=opus",
        "audio/webm",
      ].find((type) => MediaRecorder.isTypeSupported(type));

      const recorder = supportedMimeType
        ? new MediaRecorder(stream, { mimeType: supportedMimeType })
        : new MediaRecorder(stream);

      mediaRecorderRef.current = recorder;

      recorder.ondataavailable = (event) => {
        if (event.data.size > 0) {
          chunksRef.current.push(event.data);
        }
      };

      recorder.onstop = async () => {
        const recordedBlob = new Blob(chunksRef.current, {
          type: recorder.mimeType || "audio/webm",
        });

        try {
          if (recordedBlob.size === 0) {
            throw new Error("Rekaman kosong.");
          }

          const nextUrl = URL.createObjectURL(recordedBlob);
          setRecordedUrl((previousUrl) => {
            if (previousUrl) URL.revokeObjectURL(previousUrl);
            return nextUrl;
          });

          const wavBlob = await convertAudioToWav(recordedBlob);
          const recordedFile = new File(
            [wavBlob],
            `ser-recording-${Date.now()}.wav`,
            { type: "audio/wav" },
          );

          setFile(recordedFile);
          setResult(null);
          setError(null);
        } catch (err) {
          console.error("Konversi rekaman gagal:", err);
          setFile(null);
          setError("Rekaman dibuat, tetapi gagal diproses.");
        } finally {
          releaseStream();
          clearRecordingTimer();
          setIsRecording(false);
        }
      };

      recorder.start();
      setIsRecording(true);
      setRecordingSeconds(0);
      timerRef.current = setInterval(
        () => setRecordingSeconds((s) => s + 1),
        1000,
      );
    } catch (err) {
      console.error("Mikrofon error:", err);
      releaseStream();
      setIsRecording(false);
      setError("Mikrofon tidak dapat diakses. Periksa izin browser.");
    }
  };

  const stopRecording = () => {
    if (mediaRecorderRef.current?.state === "recording") {
      mediaRecorderRef.current.stop();
    }
  };

  const handleSubmitPrediction = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedModelId) {
      setError("Pilih model AI terlebih dahulu.");
      return;
    }
    if (!file) {
      setError("Silakan pilih atau rekam file audio terlebih dahulu.");
      return;
    }
    if (selectedFolds.length === 0) {
      setError("Pilih minimal 1 fold model.");
      return;
    }
    if (selectedFolds.length > 1 && selectedFolds.length % 2 === 0) {
      setError("Jumlah fold ensemble harus ganjil (misal: 3 atau 5 model).");
      return;
    }

    setLoading(true);
    setError(null);
    setResult(null);

    try {
      const prediction = await predictEmotion(
        file,
        selectedModelId,
        selectedFolds,
      );
      setResult(prediction);
    } catch (err: unknown) {
      setError(
        err instanceof Error
          ? err.message
          : "Terjadi kesalahan saat memproses prediksi.",
      );
    } finally {
      setLoading(false);
    }
  };

  return {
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
    setError,
    fileInputRef,
    startRecording,
    stopRecording,
    handleFileChange,
    handleSubmitPrediction,
    clearRecordedUrl,
    setRecordingSeconds,
    setResult,
  };
}
