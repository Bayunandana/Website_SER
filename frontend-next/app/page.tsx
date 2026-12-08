import Link from "next/link";
import { Mic, FolderKanban, Cpu, Layers, ArrowRight } from "lucide-react";

const EMOTION_CLASSES = [
  { name: "Angry", desc: "Intonasi tinggi, energi vokal kuat" },
  { name: "Disgusted", desc: "Artikulasi tertahan dan nada rendah" },
  { name: "Fearful", desc: "Tempo cepat dengan getaran vokal" },
  { name: "Happy", desc: "Nada cerah dan variasi pitch dinamis" },
  { name: "Neutral", desc: "Pola bicara datar dan stabil" },
  { name: "Sad", desc: "Tempo lambat dengan energi rendah" },
  { name: "Surprised", desc: "Lonjakan frekuensi mendadak" },
];

export default function WelcomePage() {
  return (
    <main className="mx-auto max-w-6xl px-6 py-12">
      {/* Hero Section */}
      <section className="rounded-3xl border border-slate-200 bg-white p-8 md:p-12 shadow-sm">
        <div className="max-w-3xl">
          <span className="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3.5 py-1 text-xs font-semibold text-indigo-700">
            <Cpu size={14} /> Hybrid CNN + Transformer Architecture
          </span>
          <h1 className="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
            Pengenalan Emosi Manusia Melalui Suara
          </h1>
          <p className="mt-4 text-base leading-relaxed text-slate-600">
            Platform analisis emosi sinyal ucapan menggunakan ekstraksi fitur{" "}
            <strong>Mel-Spectrogram, Delta, dan Delta-2</strong> (16 kHz, 4
            detik) yang diklasifikasikan oleh model{" "}
            <strong>Convolutional Neural Network &amp; Transformer</strong>{" "}
            dengan dukungan <em>Ensemble Soft Voting</em>.
          </p>

          <div className="mt-8 flex flex-wrap gap-4">
            <Link
              href="/detect"
              className="inline-flex items-center gap-2 rounded-2xl bg-indigo-600 px-6 py-3.5 text-sm font-semibold text-white shadow-md transition hover:bg-indigo-700"
            >
              <Mic size={18} />
              Mulai Pengenalan Emosi
              <ArrowRight size={16} />
            </Link>
            <Link
              href="/batch"
              className="inline-flex items-center gap-2 rounded-2xl border border-slate-300 bg-white px-6 py-3.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
            >
              <FolderKanban size={18} />
              Analisis Banyak Audio (Dataset)
            </Link>
          </div>
        </div>
      </section>

      {/* Fitur Utama */}
      <section className="mt-10 grid gap-6 md:grid-cols-2">
        <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
            <Mic size={22} />
          </div>
          <h2 className="mt-4 text-lg font-bold text-slate-900">
            1. Pengenalan Emosi Audio Tunggal
          </h2>
          <p className="mt-2 text-sm leading-relaxed text-slate-600">
            Unggah berkas rekaman suara (<code>.wav</code>, <code>.mp3</code>,{" "}
            <code>.ogg</code>, <code>.m4a</code>) atau rekam langsung melalui
            mikrofon browser. Sistem menampilkan emosi dominan beserta
            distribusi probabilitas seluruh kelas.
          </p>
          <Link
            href="/detect"
            className="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline"
          >
            Buka halaman pengenalan emosi &rarr;
          </Link>
        </div>

        <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
            <Layers size={22} />
          </div>
          <h2 className="mt-4 text-lg font-bold text-slate-900">
            2. Analisis Banyak Audio &amp; Evaluasi Dataset
          </h2>
          <p className="mt-2 text-sm leading-relaxed text-slate-600">
            Uji performa model pada puluhan hingga ratusan berkas audio sekaligus
            berdasarkan struktur folder kelas, lengkap dengan perhitungan{" "}
            <em>Accuracy</em>, <em>Macro Precision/Recall/F1-Score</em>,{" "}
            <em>Confusion Matrix</em>, dan ekspor CSV.
          </p>
          <Link
            href="/batch"
            className="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-emerald-600 hover:underline"
          >
            Buka halaman analisis dataset &rarr;
          </Link>
        </div>
      </section>

      {/* Daftar Kelas Emosi */}
      <section className="mt-10 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 className="text-base font-bold text-slate-900">
          7 Kelas Emosi yang Didukung Model Standar
        </h2>
        <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          {EMOTION_CLASSES.map((item) => (
            <div
              key={item.name}
              className="rounded-xl border border-slate-100 bg-slate-50 p-3.5"
            >
              <span className="text-sm font-bold text-indigo-700">
                {item.name}
              </span>
              <p className="mt-1 text-xs text-slate-500">{item.desc}</p>
            </div>
          ))}
        </div>
      </section>
    </main>
  );
}