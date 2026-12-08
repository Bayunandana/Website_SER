
const TARGET_SAMPLE_RATE = 16000;

function resampleAudio(
  input: Float32Array,
  sourceRate: number,
  targetRate: number,
): Float32Array {
  if (sourceRate === targetRate) return input;

  const ratio = sourceRate / targetRate;
  const outputLength = Math.round(input.length / ratio);
  const output = new Float32Array(outputLength);

  for (let i = 0; i < outputLength; i++) {
    const start = Math.floor(i * ratio);
    const end = Math.min(
      Math.floor((i + 1) * ratio),
      input.length,
    );

    let sum = 0;
    let count = 0;

    for (let j = start; j < Math.max(start + 1, end); j++) {
      if (j < input.length) {
        sum += input[j];
        count++;
      }
    }

    output[i] = count > 0 ? sum / count : 0;
  }

  return output;
}

function encodeWav(samples: Float32Array): Blob {
  const bytesPerSample = 2;
  const dataSize = samples.length * bytesPerSample;
  const buffer = new ArrayBuffer(44 + dataSize);
  const view = new DataView(buffer);

  const writeString = (offset: number, value: string) => {
    for (let i = 0; i < value.length; i++) {
      view.setUint8(offset + i, value.charCodeAt(i));
    }
  };

  writeString(0, "RIFF");
  view.setUint32(4, 36 + dataSize, true);
  writeString(8, "WAVE");
  writeString(12, "fmt ");
  view.setUint32(16, 16, true);
  view.setUint16(20, 1, true);
  view.setUint16(22, 1, true);
  view.setUint32(24, TARGET_SAMPLE_RATE, true);
  view.setUint32(
    28,
    TARGET_SAMPLE_RATE * bytesPerSample,
    true,
  );
  view.setUint16(32, bytesPerSample, true);
  view.setUint16(34, 16, true);
  writeString(36, "data");
  view.setUint32(40, dataSize, true);

  for (let i = 0; i < samples.length; i++) {
    const sample = Math.max(-1, Math.min(1, samples[i]));
    const pcmValue =
      sample < 0 ? sample * 0x8000 : sample * 0x7fff;

    view.setInt16(44 + i * bytesPerSample, pcmValue, true);
  }

  return new Blob([buffer], { type: "audio/wav" });
}

export async function convertAudioToWav(
  source: Blob,
): Promise<Blob> {
  if (source.size === 0) {
    throw new Error("File audio kosong.");
  }

  const AudioContextClass =
    window.AudioContext ||
    (
      window as typeof window & {
        webkitAudioContext?: typeof AudioContext;
      }
    ).webkitAudioContext;

  if (!AudioContextClass) {
    throw new Error("Browser tidak mendukung pemrosesan audio.");
  }

  const audioContext = new AudioContextClass();

  try {
    const arrayBuffer = await source.arrayBuffer();
    const audioBuffer =
      await audioContext.decodeAudioData(arrayBuffer);

    if (audioBuffer.length === 0) {
      throw new Error("Audio tidak memiliki data suara.");
    }

    // Downmix semua channel menjadi mono.
    const mono = new Float32Array(audioBuffer.length);

    for (
      let channel = 0;
      channel < audioBuffer.numberOfChannels;
      channel++
    ) {
      const channelData = audioBuffer.getChannelData(channel);

      for (let i = 0; i < channelData.length; i++) {
        mono[i] +=
          channelData[i] / audioBuffer.numberOfChannels;
      }
    }

    const resampled = resampleAudio(
      mono,
      audioBuffer.sampleRate,
      TARGET_SAMPLE_RATE,
    );

    return encodeWav(resampled);
  } finally {
    await audioContext.close();
  }
}