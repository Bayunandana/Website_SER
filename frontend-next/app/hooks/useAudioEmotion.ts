"use client";

import { useRef, useState, useEffect, type ChangeEvent } from "react";
import { convertAudioToWav } from "@/app/lib/audioUtils";
import { predictEmotion, type PredictionResult } from "@/app/lib/api";

export type InputMode = "upload" | "record";
export type MainTab = "single" | "batch";

export function useAudioEmotion() {
  const [inputMode, setInputMode] = useState<InputMode>("upload");
  const [isRecording, setIsRecording] = useState(false);
  const [recordedUrl, setRecordedUrl] = useState<string | null>(null);
  const [recordingSeconds, setRecordingSeconds] = useState(0);
  const [file, setFile] = useState<File | null>(null);
  const [selectedModels, setSelectedModels] = useState<number[]>([1]);
  const [isOpen, setIsOpen] = useState(false);
  const [loading, setLoading] = useState(false);
  const [result, setResult] = useState<PredictionResult | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [mainTab, setMainTab] = useState<MainTab>("single");

  const mediaRecorderRef = useRef<MediaRecorder | null>(null);
  const streamRef = useRef<MediaStream | null>(null);
  const chunksRef = useRef<Blob[]>([]);
  const timerRef = useRef<ReturnType<typeof setInterval> | null>(null);
  const dropdownRef = useRef<HTMLDivElement>(null);
  const fileInputRef = useRef<HTMLInputElement>(null);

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
    const handleClickOutside = (event: MouseEvent) => {
      if (
        dropdownRef.current &&
        !dropdownRef.current.contains(event.target as Node)
      ) {
        setIsOpen(false);
      }
    };
    document.addEventListener("mousedown", handleClickOutside);
    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, []);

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
      const wavBlob = await convertAudioToWav(selectedFile);
      const baseName = selectedFile.name.replace(/\.[^.]+$/, "");
      const wavFile = new File([wavBlob], `${baseName || "audio"}.wav`, {
        type: "audio/wav",
      });
      setFile(wavFile);
    } catch (err) {
      console.error("Konversi audio gagal:", err);
      setFile(null);
      setError(
        `Audio "${selectedFile.name}" tidak dapat dibaca browser. Gunakan format WAV/MP3 yang valid.`,
      );
    }
  };

  const toggleModelSelection = (foldNum: number) => {
    if (selectedModels.includes(foldNum)) {
      if (selectedModels.length === 1) return;
      setSelectedModels(selectedModels.filter((m) => m !== foldNum));
    } else {
      setSelectedModels([...selectedModels, foldNum].sort((a, b) => a - b));
    }
    setError(null);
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

      // recorder.ondataavailable = (event) => {
      //   if (event.data.size > 0) chunksRef.current.push(event.data);
      // };

      recorder.ondataavailable = (event) => {
        if (event.data.size > 0) {
          chunksRef.current.push(event.data);
          console.log("Chunk audio terekam, ukuran:", event.data.size);
        }
      };

      // recorder.onstop = async () => {
      //   const recordedBlob = new Blob(chunksRef.current, {
      //     type: recorder.mimeType || "audio/webm",
      //   });

      //   try {
      //     if (recordedBlob.size === 0) {
      //       throw new Error("Rekaman kosong.");
      //     }

      //     // Konversi langsung ke WAV untuk AI sekaligus untuk pemutar audio
      //     const wavBlob = await convertAudioToWav(recordedBlob);
      //     console.log("Ukuran Blob WAV:", wavBlob.size);

      //     const recordedFile = new File(
      //       [wavBlob],
      //       `ser-recording-${Date.now()}.wav`,
      //       { type: "audio/wav" },
      //     );

      //     setFile(recordedFile);

      //     // Buat URL objek khusus dari wavBlob agar bisa diputar browser
      //     const nextUrl = URL.createObjectURL(wavBlob);
      //     setRecordedUrl((previousUrl) => {
      //       if (previousUrl) {
      //         URL.revokeObjectURL(previousUrl);
      //       }
      //       return nextUrl;
      //     });

      //     setResult(null);
      //     setError(null);
      //   } catch (err) {
      //     console.error("Konversi rekaman gagal:", err);
      //     setFile(null);
      //     setError("Rekaman dibuat, tetapi gagal dikonversi menjadi WAV.");
      //   } finally {
      //     releaseStream();
      //     clearRecordingTimer();
      //     setIsRecording(false);
      //   }
      // };

      recorder.onstop = async () => {
        const recordedBlob = new Blob(chunksRef.current, {
          type: recorder.mimeType || "audio/webm",
        });

        try {
          if (recordedBlob.size === 0) {
            throw new Error("Rekaman kosong.");
          }

          // 1. Buat URL untuk PEMUTAR AUDIO browser dari blob mentah (agar ada suaranya)
          const nextUrl = URL.createObjectURL(recordedBlob);
          setRecordedUrl((previousUrl) => {
            if (previousUrl) {
              URL.revokeObjectURL(previousUrl);
            }
            return nextUrl;
          });

          // 2. Konversi ke WAV untuk dikirim ke Backend AI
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
    if (!file) {
      setError("Silakan pilih atau rekam file audio terlebih dahulu.");
      return;
    }
    if (selectedModels.length > 1 && selectedModels.length % 2 === 0) {
      setError("Jumlah fold ensemble harus ganjil (misal: 3 atau 5 model).");
      return;
    }

    setLoading(true);
    setError(null);
    setResult(null);

    try {
      const prediction = await predictEmotion(file, selectedModels);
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
    selectedModels,
    toggleModelSelection,
    isOpen,
    setIsOpen,
    loading,
    result,
    error,
    setError,
    mainTab,
    setMainTab,
    dropdownRef,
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
