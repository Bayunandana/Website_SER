from fastapi import FastAPI, UploadFile, File, Form, HTTPException
import tensorflow as tf
from tensorflow.keras import layers
import traceback
import librosa
import numpy as np
import json
import os
import tempfile


class TransformerBlock(layers.Layer):
    def __init__(self, embed_dim, num_heads, ff_dim, rate, **kwargs):
        super(TransformerBlock, self).__init__(**kwargs)
        self.embed_dim = embed_dim
        self.num_heads = num_heads
        self.ff_dim = ff_dim
        self.rate = rate

        self.att = layers.MultiHeadAttention(
            num_heads=num_heads,
            key_dim=embed_dim
        )

        self.ffn = tf.keras.Sequential([
            layers.Dense(ff_dim, activation="relu"),
            layers.Dense(embed_dim),
        ])

        self.layernorm1 = layers.LayerNormalization(epsilon=1e-6)
        self.layernorm2 = layers.LayerNormalization(epsilon=1e-6)
        self.dropout1 = layers.Dropout(rate)
        self.dropout2 = layers.Dropout(rate)

    def call(self, inputs, training=False):
        attn_output = self.att(inputs, inputs)
        attn_output = self.dropout1(attn_output, training=training)

        out1 = self.layernorm1(inputs + attn_output)
        ffn_output = self.ffn(out1)
        ffn_output = self.dropout2(ffn_output, training=training)

        return self.layernorm2(out1 + ffn_output)

    def get_config(self):
        config = super(TransformerBlock, self).get_config()
        config.update({
            "embed_dim": self.embed_dim,
            "num_heads": self.num_heads,
            "ff_dim": self.ff_dim,
            "rate": self.rate,
        })
        return config


app = FastAPI(
    title="Speech Emotion Recognition Dynamic Ensemble API"
)

DEFAULT_EMOTIONS = [
    "Angry",
    "Disgusted",
    "Fearful",
    "Happy",
    "Neutral",
    "Sad",
    "Suprised"
]

# Cache model di memori: key = (abs_path, mtime) -> tf.keras.Model
MODEL_CACHE: dict[tuple[str, float], tf.keras.Model] = {}


def get_cached_model(model_path: str) -> tf.keras.Model:
    abs_path = os.path.abspath(model_path)

    if not os.path.exists(abs_path):
        raise HTTPException(
            status_code=404,
            detail=f"File model tidak ditemukan di server: {model_path}"
        )

    mtime = os.path.getmtime(abs_path)
    cache_key = (abs_path, mtime)

    if cache_key not in MODEL_CACHE:
        # Bersihkan versi lama dari path yang sama jika file diperbarui
        stale_keys = [k for k in MODEL_CACHE if k[0] == abs_path]
        for k in stale_keys:
            del MODEL_CACHE[k]

        print(f"Memuat model ke memori: {abs_path}")
        try:
            MODEL_CACHE[cache_key] = tf.keras.models.load_model(
                abs_path,
                custom_objects={"TransformerBlock": TransformerBlock}
            )
        except Exception as exc:
            traceback.print_exc()
            raise HTTPException(
                status_code=500,
                detail=f"Gagal memuat model '{os.path.basename(abs_path)}': {str(exc)}"
            ) from exc

    return MODEL_CACHE[cache_key]


def parse_inference_config(
    model_paths_json: str,
    fold_numbers_json: str | None,
    class_labels_json: str | None
) -> tuple[list[str], list[int], list[str], list[tf.keras.Model]]:
    try:
        model_paths = json.loads(model_paths_json)
    except Exception:
        raise HTTPException(status_code=400, detail="Format model_paths_json tidak valid.")

    if not isinstance(model_paths, list) or len(model_paths) == 0:
        raise HTTPException(status_code=400, detail="Pilih minimal 1 model.")

    if len(model_paths) > 1 and len(model_paths) % 2 == 0:
        raise HTTPException(status_code=400, detail="Jumlah model ensemble harus ganjil.")

    if fold_numbers_json:
        try:
            fold_numbers = [int(f) for f in json.loads(fold_numbers_json)]
        except Exception:
            fold_numbers = list(range(1, len(model_paths) + 1))
    else:
        fold_numbers = list(range(1, len(model_paths) + 1))

    if class_labels_json:
        try:
            parsed_labels = json.loads(class_labels_json)
            emotions = (
                [str(lbl) for lbl in parsed_labels]
                if isinstance(parsed_labels, list) and len(parsed_labels) > 0
                else DEFAULT_EMOTIONS
            )
        except Exception:
            emotions = DEFAULT_EMOTIONS
    else:
        emotions = DEFAULT_EMOTIONS

    active_models = [get_cached_model(path) for path in model_paths]
    return model_paths, fold_numbers, emotions, active_models


def extract_features_from_bytes(audio_bytes: bytes) -> np.ndarray:
    if not audio_bytes:
        raise ValueError("File audio kosong.")

    with tempfile.NamedTemporaryFile(delete=False, suffix=".wav") as temp_file:
        temp_file.write(audio_bytes)
        temp_file_path = temp_file.name

    try:
        SAMPLE_RATE = 16000
        DURATION = 4
        y, _ = librosa.load(temp_file_path, sr=SAMPLE_RATE)
    finally:
        if os.path.exists(temp_file_path):
            os.remove(temp_file_path)

    if len(y) == 0:
        raise ValueError("Audio tidak memiliki data sinyal suara.")

    target_length = int(SAMPLE_RATE * DURATION)
    if len(y) < target_length:
        y_final = np.pad(y, (0, target_length - len(y)))
    else:
        y_final = y[:target_length]

    N_MELS = 128
    MAX_LEN = 800

    mel_spec = librosa.feature.melspectrogram(
        y=y_final,
        sr=SAMPLE_RATE,
        n_mels=N_MELS,
        hop_length=88
    )

    mel_spec_db = librosa.power_to_db(mel_spec, ref=np.max)

    if mel_spec_db.shape[1] > MAX_LEN:
        mel_spec_db_padded = mel_spec_db[:, :MAX_LEN]
    else:
        mel_spec_db_padded = np.pad(
            mel_spec_db,
            ((0, 0), (0, MAX_LEN - mel_spec_db.shape[1]))
        )

    mel_spec_db_T = mel_spec_db_padded.T
    delta1 = librosa.feature.delta(mel_spec_db_T)
    delta2 = librosa.feature.delta(mel_spec_db_T, order=2)

    features_3d = np.stack([mel_spec_db_T, delta1, delta2], axis=-1)
    return np.expand_dims(features_3d, axis=0).astype(np.float32)


def run_ensemble_inference(
    input_tensor: np.ndarray,
    active_models: list[tf.keras.Model],
    emotions: list[str]
) -> tuple[str, float, dict[str, float]]:
    all_predictions = []

    for model in active_models:
        preds = model.predict(input_tensor, verbose=0)
        if preds.ndim != 2 or preds.shape[0] != 1:
            raise ValueError(f"Bentuk output model tidak valid: {preds.shape}")
        all_predictions.append(preds[0])

    output_sizes = {len(pred) for pred in all_predictions}
    if len(output_sizes) != 1:
        raise ValueError("Model ensemble menghasilkan jumlah kelas yang berbeda.")

    avg_predictions = np.mean(np.stack(all_predictions, axis=0), axis=0)

    if len(avg_predictions) != len(emotions):
        raise ValueError(
            f"Output model memiliki {len(avg_predictions)} kelas, "
            f"sedangkan konfigurasi model memiliki {len(emotions)} label."
        )

    predicted_index = int(np.argmax(avg_predictions))
    probabilities = {
        emotions[i]: float(avg_predictions[i]) * 100
        for i in range(len(emotions))
    }

    return (
        emotions[predicted_index],
        float(avg_predictions[predicted_index]),
        probabilities,
    )


def _calculate_metrics(y_true: list[str], y_pred: list[str], labels: list[str]):
    matrix = [[0 for _ in labels] for _ in labels]
    label_to_index = {label: index for index, label in enumerate(labels)}

    for actual, predicted in zip(y_true, y_pred):
        matrix[label_to_index[actual]][label_to_index[predicted]] += 1

    total = len(y_true)
    correct = sum(matrix[i][i] for i in range(len(labels)))
    per_class = []

    for i, label in enumerate(labels):
        tp = matrix[i][i]
        fp = sum(matrix[row][i] for row in range(len(labels))) - tp
        fn = sum(matrix[i]) - tp

        precision = tp / (tp + fp) if tp + fp else 0.0
        recall = tp / (tp + fn) if tp + fn else 0.0
        f1 = (
            2 * precision * recall / (precision + recall)
            if precision + recall else 0.0
        )

        per_class.append({
            "label": label,
            "support": sum(matrix[i]),
            "precision": precision,
            "recall": recall,
            "f1_score": f1,
        })

    macro = {
        metric: (
            sum(item[metric] for item in per_class) / len(labels)
            if labels else 0.0
        )
        for metric in ("precision", "recall", "f1_score")
    }

    weighted = {
        metric: (
            sum(item[metric] * item["support"] for item in per_class) / total
            if total else 0.0
        )
        for metric in ("precision", "recall", "f1_score")
    }

    return {
        "labels": labels,
        "confusion_matrix": matrix,
        "accuracy": correct / total if total else 0.0,
        "macro_avg": macro,
        "weighted_avg": weighted,
        "per_class": per_class,
        "total": total,
        "correct": correct,
        "incorrect": total - correct,
    }


@app.get("/")
def read_root():
    return {
        "message": "API SER Dinamis Aktif",
        "cached_models": [os.path.basename(k[0]) for k in MODEL_CACHE.keys()],
    }


@app.post("/predict")
async def predict_emotion(
    file: UploadFile = File(...),
    model_paths_json: str = Form(...),
    fold_numbers_json: str | None = Form(None),
    class_labels_json: str | None = Form(None),
):
    _, fold_numbers, emotions, active_models = parse_inference_config(
        model_paths_json, fold_numbers_json, class_labels_json
    )

    try:
        audio_bytes = await file.read()
        input_tensor = extract_features_from_bytes(audio_bytes)
        emotion, confidence, probabilities = run_ensemble_inference(
            input_tensor, active_models, emotions
        )

        return {
            "status": "success",
            "mode": (
                "Single Model"
                if len(active_models) == 1
                else f"Ensemble Soft Voting ({len(active_models)} Models)"
            ),
            "selected_models": fold_numbers,
            "emotion": emotion,
            "confidence": confidence,
            "probabilities": probabilities,
        }
    except HTTPException:
        raise
    except Exception as e:
        traceback.print_exc()
        raise HTTPException(
            status_code=500,
            detail=f"{type(e).__name__}: {str(e)}"
        )


@app.post("/evaluate-batch")
async def evaluate_batch(
    files: list[UploadFile] = File(...),
    labels_json: str = Form(...),
    model_paths_json: str = Form(...),
    fold_numbers_json: str | None = Form(None),
    class_labels_json: str | None = Form(None),
):
    if len(files) == 0:
        raise HTTPException(status_code=400, detail="Tidak ada file audio.")

    _, fold_numbers, emotions, active_models = parse_inference_config(
        model_paths_json, fold_numbers_json, class_labels_json
    )

    try:
        true_labels = json.loads(labels_json)
    except (json.JSONDecodeError, TypeError):
        raise HTTPException(status_code=400, detail="labels_json bukan JSON valid.")

    if not isinstance(true_labels, list) or len(true_labels) != len(files):
        raise HTTPException(
            status_code=400,
            detail="Jumlah label harus sama dengan jumlah file audio."
        )

    canonical_labels = {label.casefold(): label for label in emotions}
    normalized_true_labels = []

    for label in true_labels:
        if not isinstance(label, str):
            raise HTTPException(status_code=400, detail="Setiap label harus berupa string.")

        canonical = canonical_labels.get(label.strip().casefold())
        if canonical is None:
            raise HTTPException(
                status_code=400,
                detail=(
                    f"Label folder '{label}' tidak cocok dengan kelas model. "
                    f"Kelas yang valid: {emotions}"
                ),
            )
        normalized_true_labels.append(canonical)

    results = []
    y_true = []
    y_pred = []

    for index, (audio_file, true_label) in enumerate(zip(files, normalized_true_labels)):
        filename = audio_file.filename or f"audio_{index + 1}.wav"

        try:
            audio_bytes = await audio_file.read()
            input_tensor = extract_features_from_bytes(audio_bytes)
            predicted_label, confidence, probabilities = run_ensemble_inference(
                input_tensor, active_models, emotions
            )

            is_correct = predicted_label == true_label
            y_true.append(true_label)
            y_pred.append(predicted_label)

            results.append({
                "filename": filename,
                "true_label": true_label,
                "predicted_label": predicted_label,
                "correct": is_correct,
                "confidence": confidence,
                "probabilities": probabilities,
                "error": None,
            })
        except Exception as exc:
            traceback.print_exc()
            results.append({
                "filename": filename,
                "true_label": true_label,
                "predicted_label": None,
                "correct": None,
                "confidence": None,
                "probabilities": {},
                "error": str(exc),
            })
        finally:
            await audio_file.close()

    if not y_true:
        raise HTTPException(
            status_code=422,
            detail="Tidak ada audio yang berhasil diprediksi."
        )

    metrics = _calculate_metrics(y_true, y_pred, emotions)

    return {
        "status": "success",
        "labels": emotions,
        "selected_models": [str(f) for f in fold_numbers],
        "metrics": metrics,
        "results": results,
        "processed": len(y_true),
        "failed": sum(1 for item in results if item["error"]),
    }