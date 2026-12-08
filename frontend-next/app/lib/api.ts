import axios from "axios";

export const API_URL =
  process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000";

export interface SerModelFile {
  id: number;
  ser_model_id: number;
  fold_number: number;
  original_filename: string;
  file_size: number | null;
}

export interface SerModel {
  id: number;
  name: string;
  architecture: string | null;
  description: string | null;
  class_labels: string[];
  files: SerModelFile[];
}

export interface PredictionResult {
  mode: string;
  selected_models: number[];
  emotion: string;
  confidence: number;
  probabilities: { [key: string]: number };
}

export async function fetchAvailableModels(): Promise<SerModel[]> {
  const response = await axios.get(`${API_URL}/api/models`);
  if (!response.data?.success || !Array.isArray(response.data?.data)) {
    throw new Error("Gagal mengambil daftar model AI dari server.");
  }
  return response.data.data;
}

export async function predictEmotion(
  file: File,
  serModelId: number,
  selectedFolds: number[],
): Promise<PredictionResult> {
  const formData = new FormData();
  formData.append("audio", file);
  formData.append("ser_model_id", String(serModelId));
  formData.append("models_str", JSON.stringify(selectedFolds));

  const response = await axios.post(`${API_URL}/api/predict-emotion`, formData);
  const prediction = response.data?.data;

  if (!prediction?.emotion) {
    throw new Error("Respons server tidak memiliki hasil prediksi yang valid.");
  }

  return prediction;
}