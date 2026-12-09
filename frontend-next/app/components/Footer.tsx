import Link from "next/link";
import {
  AudioWaveform,
  Mic,
  FolderKanban,
  Home,
  GraduationCap,
  Cpu,
} from "lucide-react";

export default function Footer() {
  return (
    <footer className="mt-12 border-t border-slate-200 bg-white">
      <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
        <div className="grid grid-cols-1 gap-8 md:grid-cols-12">
          {/* Kolom 1: Tentang Kami & Deskripsi Platform */}
          <div className="md:col-span-5">
            <Link href="/" className="inline-flex items-center gap-2.5">
              <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                <AudioWaveform size={20} />
              </span>
              <div>
                <span className="block text-sm font-bold leading-tight text-slate-900">
                  SER Platform
                </span>
                <span className="block text-[11px] text-slate-500">
                  CNN-Transformer Speech Emotion
                </span>
              </div>
            </Link>

            <h2 className="mt-4 text-xs font-bold uppercase tracking-wider text-slate-400">
              Tentang Kami
            </h2>
            <p className="mt-1.5 text-xs leading-relaxed text-slate-600 sm:text-sm">
              Sistem Pengenalan Emosi Manusia Melalui Suara (
              <em>Speech Emotion Recognition</em>) berbasis arsitektur hibrida{" "}
              <strong>Convolutional Neural Network (CNN)</strong> dan{" "}
              <strong>Transformer</strong> dengan ekstraksi fitur
              Mel-Spectrogram, Delta, dan Delta-2.
            </p>
          </div>

          {/* Kolom 2: Navigasi Halaman */}
          <div className="md:col-span-3">
            <h2 className="text-xs font-bold uppercase tracking-wider text-slate-400">
              Menu Utama
            </h2>
            <ul className="mt-3 space-y-2.5 text-xs sm:text-sm">
              <li>
                <Link
                  href="/"
                  className="inline-flex items-center gap-2 text-slate-600 transition hover:text-indigo-600"
                >
                  <Home size={15} className="text-slate-400" />
                  Beranda (Welcome)
                </Link>
              </li>
              <li>
                <Link
                  href="/detect"
                  className="inline-flex items-center gap-2 text-slate-600 transition hover:text-indigo-600"
                >
                  <Mic size={15} className="text-slate-400" />
                  Pengenalan Emosi
                </Link>
              </li>
              <li>
                <Link
                  href="/batch"
                  className="inline-flex items-center gap-2 text-slate-600 transition hover:text-indigo-600"
                >
                  <FolderKanban size={15} className="text-slate-400" />
                  Analisis Dataset
                </Link>
              </li>
            </ul>
          </div>

          {/* Kolom 3: Informasi Peneliti & Institusi */}
          <div className="md:col-span-4">
            <h2 className="text-xs font-bold uppercase tracking-wider text-slate-400">
              Informasi Penelitian
            </h2>
            <div className="mt-3 space-y-2.5 rounded-2xl border border-slate-100 bg-slate-50/80 p-4 text-xs text-slate-600">
              <div className="flex items-start gap-2.5">
                <GraduationCap
                  size={16}
                  className="mt-0.5 shrink-0 text-indigo-600"
                />
                <div>
                  <p className="font-semibold text-slate-800">
                    Ida Bagus Sebali Bayu Nandana
                  </p>
                  <p className="text-[11px] text-slate-500">2215101034</p>
                  <p className="mt-1 text-[11px] leading-snug text-slate-600">
                    Program Studi Ilmu Komputer, Jurusan Teknik Informatika, {" "}
                    <strong>Universitas Pendidikan Ganesha</strong>
                  </p>
                </div>
              </div>

              <div className="flex items-center gap-2.5 border-t border-slate-200/70 pt-2.5 text-[11px] text-slate-500">
                <Cpu size={15} className="shrink-0 text-indigo-600" />
                <span>Next.js • Laravel • FastAPI • TensorFlow</span>
              </div>
            </div>
          </div>
        </div>

        {/* Baris Bawah Hak Cipta */}
        <div className="mt-8 flex flex-col items-center justify-between gap-2 border-t border-slate-100 pt-5 text-center text-xs text-slate-400 sm:flex-row sm:text-left">
          <p>
            &copy; 2026 SER Platform — Penelitian Tugas Akhir Ilmu Komputer
            Undiksha.
          </p>
          <p>7 Kelas Emosi • 16 kHz Audio Processing</p>
        </div>
      </div>
    </footer>
  );
}