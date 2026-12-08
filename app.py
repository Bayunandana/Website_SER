from fastapi import FastAPI, UploadFile, File, Form, HTTPException
import tensorflow as tf
from tensorflow.keras import layers
import traceback
import librosa
import numpy as np
import io
import json
import os
import wave
from io import BytesIO
from collections import Counter
from starlette.responses import JSONResponse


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
        attn_output = self.dropout1(
            attn_output,
            training=training
        )

        out1 = self.layernorm1(inputs + attn_output)
        ffn_output = self.ffn(out1)
        ffn_output = self.dropout2(
            ffn_output,
            training=training
        )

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
    title="Speech Emotion Recognition Flexible Ensemble API"
)

# ============================================================
# 1. KONFIGURASI MODEL
# ============================================================

MODEL_DIR = "Model_IV"
NUM_FOLDS = 5

CLASS_INDICES_PATH = os.path.join(
    MODEL_DIR,
    "class_indices.json"
)

if os.path.exists(CLASS_INDICES_PATH):
    with open(CLASS_INDICES_PATH, "r", encoding="utf-8") as f:
        class_mapping = json.load(f)

    # Mendukung key JSON berupa "0", "1", dan seterusnya.
    EMOTIONS = [
        class_mapping[str(i)]
        for i in range(len(class_mapping))
    ]

    print(f"Label emosi berhasil dimuat: {EMOTIONS}")

else:
    EMOTIONS = [
        "Angry",
        "Disgusted",
        "Fearful",
        "Happy",
        "Neutral",
        "Sad",
        "Suprised"
    ]

    print(
        "Peringatan: class_indices.json tidak ditemukan. "
        "Menggunakan label default."
    )


# ============================================================
# 2. MEMUAT MODEL
# ============================================================

loaded_models = {}

print("Memuat model AI dari folder Model_IV...")

for i in range(1, NUM_FOLDS + 1):
    model_path = os.path.join(
        MODEL_DIR,
        f"model_fold_{i}.keras"
    )

    if os.path.exists(model_path):
        try:
            loaded_models[i] = tf.keras.models.load_model(
                model_path,
                custom_objects={
                    "TransformerBlock": TransformerBlock
                }
            )

            print(f"-> Model Fold {i} berhasil dimuat.")

        except Exception:
            print(f"-> Gagal memuat model: {model_path}")
            traceback.print_exc()

    else:
        print(f"-> File tidak ditemukan: {model_path}")


# ============================================================
# 3. ENDPOINT ROOT
# ============================================================

@app.get("/")
def read_root():
    return {
        "message": "API SER aktif",
        "available_models": list(loaded_models.keys())
    }


# ============================================================
# 4. ENDPOINT PREDIKSI EMOSI
# ============================================================

@app.post("/predict")
async def predict_emotion(
    file: UploadFile = File(...),
    models_str: str = Form(...)
):
    # 1. Validasi pilihan model
    try:
        selected_folds = json.loads(models_str)
    except Exception:
        raise HTTPException(
            status_code=400,
            detail="Format pilihan model tidak valid."
        )

    if not isinstance(selected_folds, list) or not selected_folds:
        raise HTTPException(
            status_code=400,
            detail="Pilih minimal 1 model."
        )

    if any(
        not isinstance(fold, int) or isinstance(fold, bool)
        for fold in selected_folds
    ):
        raise HTTPException(
            status_code=400,
            detail="Nomor model harus berupa integer."
        )

    if len(set(selected_folds)) != len(selected_folds):
        raise HTTPException(
            status_code=400,
            detail="Pilihan model tidak boleh duplikat."
        )

    if len(selected_folds) > 1 and len(selected_folds) % 2 == 0:
        raise HTTPException(
            status_code=400,
            detail="Jumlah model ensemble harus ganjil."
        )

    active_models = []

    for fold in selected_folds:
        if fold not in loaded_models:
            raise HTTPException(
                status_code=404,
                detail=f"Model Fold {fold} tidak ditemukan."
            )
        active_models.append(loaded_models[fold])

    # 2. Baca dan validasi WAV
    try:
        # print("\n========== PREDIKSI SER ==========")
        # print("Nama file:", file.filename)
        # print("Content-Type:", file.content_type)

        # audio_bytes = await file.read()

        # if not audio_bytes:
        #     raise ValueError("File audio kosong.")

        # # Membaca WAV PCM melalui modul bawaan Python.
        # # Tidak membutuhkan FFmpeg.
        # try:
        #     with wave.open(io.BytesIO(audio_bytes), "rb") as wav:
        #         channels = wav.getnchannels()
        #         sample_width = wav.getsampwidth()
        #         original_sr = wav.getframerate()
        #         num_frames = wav.getnframes()
        #         compression = wav.getcomptype()

        #         if compression != "NONE":
        #             raise ValueError(
        #                 "WAV harus menggunakan PCM tanpa kompresi."
        #             )

        #         if sample_width not in (1, 2, 3, 4):
        #             raise ValueError(
        #                 f"Lebar sampel WAV tidak didukung: {sample_width}"
        #             )

        #         raw_audio = wav.readframes(num_frames)

        # except (wave.Error, EOFError) as exc:
        #     raise ValueError(
        #         "File bukan WAV PCM yang valid. "
        #         "Pastikan frontend mengirim file WAV, bukan WebM."
        #     ) from exc

        # if num_frames == 0:
        #     raise ValueError("WAV tidak memiliki sampel audio.")

        # print(
        #     f"WAV: channels={channels}, "
        #     f"sample_width={sample_width}, "
        #     f"sample_rate={original_sr}, "
        #     f"frames={num_frames}"
        # )

        # # 3. Konversi data PCM menjadi float32
        # if sample_width == 1:
        #     # PCM 8-bit WAV bersifat unsigned
        #     pcm = np.frombuffer(
        #         raw_audio, dtype=np.uint8
        #     ).astype(np.float32)
        #     pcm = (pcm - 128.0) / 128.0

        # elif sample_width == 2:
        #     pcm = np.frombuffer(
        #         raw_audio, dtype="<i2"
        #     ).astype(np.float32) / 32768.0

        # elif sample_width == 3:
        #     # PCM 24-bit little-endian
        #     b = np.frombuffer(raw_audio, dtype=np.uint8)
        #     b = b.reshape(-1, 3)

        #     samples = (
        #         b[:, 0].astype(np.int32)
        #         | (b[:, 1].astype(np.int32) << 8)
        #         | (b[:, 2].astype(np.int32) << 16)
        #     )

        #     # Sign extension 24-bit
        #     samples = np.where(
        #         samples & 0x800000,
        #         samples - 0x1000000,
        #         samples
        #     )

        #     pcm = samples.astype(np.float32) / 8388608.0

        # else:
        #     pcm = np.frombuffer(
        #         raw_audio, dtype="<i4"
        #     ).astype(np.float32) / 2147483648.0

        # # Susun kembali menjadi (samples, channels)
        # pcm = pcm.reshape(-1, channels)

        # # Konversi ke mono jika audio stereo
        # if channels > 1:
        #     pcm = np.mean(pcm, axis=1)
        # else:
        #     pcm = pcm[:, 0]

        # if original_sr <= 0:
        #     raise ValueError("Sample rate WAV tidak valid.")

        # # 4. Resampling ke 16 kHz jika diperlukan
        # SAMPLE_RATE = 16000

        # if original_sr != SAMPLE_RATE:
        #     pcm = librosa.resample(
        #         pcm,
        #         orig_sr=original_sr,
        #         target_sr=SAMPLE_RATE
        #     )

        # y = pcm.astype(np.float32)

        # # 5. Samakan durasi menjadi 4 detik
        # DURATION = 4
        # target_length = SAMPLE_RATE * DURATION

        # if len(y) < target_length:
        #     y_final = np.pad(
        #         y,
        #         (0, target_length - len(y))
        #     )
        # else:
        #     y_final = y[:target_length]

        # # 6. Ekstraksi Mel Spectrogram
        # N_MELS = 128
        # MAX_LEN = 800

        # mel_spec = librosa.feature.melspectrogram(
        #     y=y_final,
        #     sr=SAMPLE_RATE,
        #     n_mels=N_MELS,
        #     hop_length=88
        # )

        # mel_spec_db = librosa.power_to_db(
        #     mel_spec,
        #     ref=np.max
        # )

        # # 7. Padding / truncating dimensi waktu
        # if mel_spec_db.shape[1] > MAX_LEN:
        #     mel_spec_db_padded = mel_spec_db[:, :MAX_LEN]
        # else:
        #     mel_spec_db_padded = np.pad(
        #         mel_spec_db,
        #         (
        #             (0, 0),
        #             (0, MAX_LEN - mel_spec_db.shape[1])
        #         )
        #     )

        # # Bentuk (800, 128)
        # mel_spec_db_T = mel_spec_db_padded.T

        # # 8. Delta dan Delta-2
        # delta1 = librosa.feature.delta(mel_spec_db_T)
        # delta2 = librosa.feature.delta(
        #     mel_spec_db_T,
        #     order=2
        # )

        # # Bentuk (1, 800, 128, 3)
        # features_3d = np.stack(
        #     [mel_spec_db_T, delta1, delta2],
        #     axis=-1
        # )

        # input_tensor = np.expand_dims(
        #     features_3d, axis=0
        # ).astype(np.float32)

        # print("Bentuk input model:", input_tensor.shape)

        print("\n========== PREDIKSI SER (MODE COLAB SYNC) ==========")
        print("Nama file:", file.filename)

        audio_bytes = await file.read()

        if not audio_bytes:
            raise ValueError("File audio kosong.")

        # Simpan sementara ke disk lokal agar bisa dibaca bersih oleh librosa.load
        import tempfile
        with tempfile.NamedTemporaryFile(delete=False, suffix=".wav") as temp_file:
            temp_file.write(audio_bytes)
            temp_file_path = temp_file.name

        try:
            # Memuat audio menggunakan librosa.load persis seperti skrip Colab
            SAMPLE_RATE = 16000
            DURATION = 4
            
            y, sr = librosa.load(temp_file_path, sr=SAMPLE_RATE)
        finally:
            # Pastikan file sementara selalu dihapus setelah dibaca
            if os.path.exists(temp_file_path):
                os.remove(temp_file_path)

        target_length = int(SAMPLE_RATE * DURATION)
        if len(y) < target_length:
            y_final = np.pad(y, (0, target_length - len(y)))
        else:
            y_final = y[:target_length]

        print(f"Audio berhasil dimuat via librosa: panjang sampel = {len(y_final)}")

        # 3. Ekstraksi Mel Spectrogram (Persis Colab)
        N_MELS = 128
        MAX_LEN = 800

        mel_spec = librosa.feature.melspectrogram(
            y=y_final,
            sr=SAMPLE_RATE,
            n_mels=N_MELS,
            hop_length=88
        )

        mel_spec_db = librosa.power_to_db(
            mel_spec,
            ref=np.max
        )

        # 4. Padding / truncating dimensi waktu
        if mel_spec_db.shape[1] > MAX_LEN:
            mel_spec_db_padded = mel_spec_db[:, :MAX_LEN]
        else:
            mel_spec_db_padded = np.pad(
                mel_spec_db,
                (
                    (0, 0),
                    (0, MAX_LEN - mel_spec_db.shape[1])
                )
            )

        # Bentuk (800, 128)
        mel_spec_db_T = mel_spec_db_padded.T

        # 5. Delta dan Delta-2
        delta1 = librosa.feature.delta(mel_spec_db_T)
        delta2 = librosa.feature.delta(
            mel_spec_db_T,
            order=2
        )

        # Bentuk (1, 800, 128, 3)
        features_3d = np.stack(
            [mel_spec_db_T, delta1, delta2],
            axis=-1
        )

        input_tensor = np.expand_dims(
            features_3d, axis=0
        ).astype(np.float32)

        print("Bentuk input model:", input_tensor.shape)

        # 9. Prediksi dan ensemble soft voting
        all_predictions = []

        for fold, model in zip(selected_folds, active_models):
            print(f"Prediksi menggunakan Fold {fold}...")

            preds = model.predict(
                input_tensor,
                verbose=0
            )

            if preds.ndim != 2 or preds.shape[0] != 1:
                raise ValueError(
                    f"Bentuk output model Fold {fold} tidak valid: "
                    f"{preds.shape}"
                )

            all_predictions.append(preds[0])

        output_sizes = {
            len(pred) for pred in all_predictions
        }

        if len(output_sizes) != 1:
            raise ValueError(
                "Model menghasilkan jumlah kelas yang berbeda."
            )

        avg_predictions = np.mean(
            np.stack(all_predictions, axis=0),
            axis=0
        )

        if len(avg_predictions) != len(EMOTIONS):
            raise ValueError(
                f"Output model memiliki {len(avg_predictions)} kelas, "
                f"sedangkan EMOTIONS memiliki {len(EMOTIONS)} label."
            )

        predicted_index = int(np.argmax(avg_predictions))

        probabilities = {
            EMOTIONS[i]: float(avg_predictions[i]) * 100
            for i in range(len(EMOTIONS))
        }

        result = {
            "status": "success",
            "mode": (
                "Single Model"
                if len(active_models) == 1
                else f"Ensemble Soft Voting ({len(active_models)} Models)"
            ),
            "selected_models": selected_folds,
            "emotion": EMOTIONS[predicted_index],
            "confidence": float(avg_predictions[predicted_index]),
            "probabilities": probabilities
        }

        print("Prediksi:", result["emotion"])
        print("Confidence:", result["confidence"])
        print("Prediksi berhasil.")
        print("=================================\n")

        return result

    except HTTPException:
        raise

    except Exception as e:
        print("\n========== ERROR PREDIKSI ==========")
        print("Jenis error:", type(e).__name__)
        print("Pesan error:", str(e))
        traceback.print_exc()
        print("====================================\n")

        raise HTTPException(
            status_code=500,
            detail=f"{type(e).__name__}: {str(e)}"
        )

def _response_to_dict(result):
    """Normalisasi hasil fungsi predict menjadi dictionary."""
    if isinstance(result, JSONResponse):
        return json.loads(result.body.decode("utf-8"))

    if isinstance(result, dict):
        return result

    raise ValueError("Format hasil prediksi tidak dikenali.")


def _calculate_metrics(y_true, y_pred, labels):
    """Metrik multiclass tanpa ketergantungan sklearn."""
    matrix = [
        [0 for _ in labels]
        for _ in labels
    ]

    label_to_index = {
        label: index for index, label in enumerate(labels)
    }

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

    weighted = {}
    for metric in ("precision", "recall", "f1_score"):
        weighted[metric] = (
            sum(item[metric] * item["support"] for item in per_class) / total
            if total else 0.0
        )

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


@app.post("/evaluate-batch")
async def evaluate_batch(
    files: list[UploadFile] = File(...),
    labels_json: str = Form(...),
    models_str: str = Form(...),
):
    """
    files:
        Audio WAV yang sudah dikonversi oleh frontend.
    labels_json:
        JSON array label sebenarnya, sejajar dengan urutan files.
    models_str:
        JSON array fold model, sama seperti endpoint /predict.
    """
    if len(files) == 0:
        raise HTTPException(status_code=400, detail="Tidak ada file audio.")

    try:
        true_labels = json.loads(labels_json)
        selected_models = json.loads(models_str)
    except (json.JSONDecodeError, TypeError):
        raise HTTPException(
            status_code=400,
            detail="labels_json atau models_str bukan JSON yang valid.",
        )

    if not isinstance(true_labels, list) or len(true_labels) != len(files):
        raise HTTPException(
            status_code=400,
            detail="Jumlah label harus sama dengan jumlah file audio.",
        )

    if not isinstance(selected_models, list) or not selected_models:
        raise HTTPException(
            status_code=400,
            detail="Pilih minimal satu model fold.",
        )

    # Mengikuti aturan pemilihan model pada endpoint /predict.
    if len(selected_models) > 1 and len(selected_models) % 2 == 0:
        raise HTTPException(
            status_code=400,
            detail="Jumlah fold ensemble harus ganjil.",
        )

    allowed_folds = {"1", "2", "3", "4", "5"}
    normalized_folds = [str(fold) for fold in selected_models]

    if any(fold not in allowed_folds for fold in normalized_folds):
        raise HTTPException(
            status_code=400,
            detail="Fold model hanya boleh bernilai 1 sampai 5.",
        )

    # EMOTIONS berasal dari class_indices.json yang sudah dibaca
    # oleh aplikasi FastAPI Anda.
    if len(EMOTIONS) != 7:
        raise HTTPException(
            status_code=500,
            detail=(
                "Evaluasi ini membutuhkan tepat 7 kelas. "
                f"class_indices.json saat ini memuat {len(EMOTIONS)} kelas."
            ),
        )

    # Folder class dapat berbeda kapitalisasi, tetapi nama kelas harus
    # cocok dengan nilai label di class_indices.json.
    canonical_labels = {label.casefold(): label for label in EMOTIONS}
    normalized_true_labels = []

    for label in true_labels:
        if not isinstance(label, str):
            raise HTTPException(
                status_code=400,
                detail="Setiap label harus berupa string.",
            )

        canonical = canonical_labels.get(label.strip().casefold())
        if canonical is None:
            raise HTTPException(
                status_code=400,
                detail=(
                    f"Label folder '{label}' tidak cocok dengan kelas model. "
                    f"Kelas yang valid: {EMOTIONS}"
                ),
            )

        normalized_true_labels.append(canonical)

    results = []
    y_true = []
    y_pred = []

    for index, (audio_file, true_label) in enumerate(
        zip(files, normalized_true_labels)
    ):
        filename = audio_file.filename or f"audio_{index + 1}.wav"

        try:
            audio_bytes = await audio_file.read()

            if not audio_bytes:
                raise ValueError("File kosong.")

            # Memanggil fungsi predict yang sudah ada, sehingga batch
            # memakai preprocessing dan inferensi yang sama persis.
            internal_file = UploadFile(
                filename=filename,
                file=BytesIO(audio_bytes),
            )

            int_folds = [int(f) for f in normalized_folds]

            prediction_result = await predict_emotion(
                file=internal_file,
                models_str=json.dumps(int_folds),
            )
            prediction = _response_to_dict(prediction_result)

            # prediction_result = await predict(
            #     file=internal_file,
            #     models_str=json.dumps(normalized_folds),
            # )
            # prediction = _response_to_dict(prediction_result)

            if prediction.get("status") != "success":
                raise ValueError(
                    prediction.get("message", "Prediksi gagal.")
                )

            predicted_label = prediction.get("emotion")

            if predicted_label not in EMOTIONS:
                raise ValueError(
                    f"Label prediksi '{predicted_label}' tidak dikenali."
                )

            is_correct = predicted_label == true_label
            y_true.append(true_label)
            y_pred.append(predicted_label)

            results.append({
                "filename": filename,
                "true_label": true_label,
                "predicted_label": predicted_label,
                "correct": is_correct,
                "confidence": prediction.get("confidence"),
                "probabilities": prediction.get("probabilities", {}),
                "error": None,
            })

        except Exception as exc:
            print(f"ERROR DETAIL pada file {filename}: {str(exc)}")
            import traceback
            traceback.print_exc()

            # Jangan memasukkan file gagal diproses ke metrik.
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
            detail="Tidak ada audio yang berhasil diprediksi.",
        )

    metrics = _calculate_metrics(y_true, y_pred, EMOTIONS)

    return {
        "status": "success",
        "labels": EMOTIONS,
        "selected_models": normalized_folds,
        "metrics": metrics,
        "results": results,
        "processed": len(y_true),
        "failed": sum(1 for item in results if item["error"]),
    }
