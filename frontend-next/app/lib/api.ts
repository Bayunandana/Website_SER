import axios from "axios";

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000";

export interface PredictionResult {
  mode: string;
  selected_models: number[];
  emotion: string;
  confidence: number;
  probabilities: { [key: string]: number };
}

export async function predictEmotion(file: File, selectedModels: number[]): Promise<PredictionResult> {
  const formData = new FormData();
  formData.append("audio", file);
  formData.append("models_str", JSON.stringify(selectedModels));

  const response = await axios.post(`${API_URL}/api/predict-emotion`, formData);
  const prediction = response.data?.data;

  if (!prediction?.emotion) {
    throw new Error("Respons server tidak memiliki hasil prediksi yang valid.");
  }

  return prediction;
}