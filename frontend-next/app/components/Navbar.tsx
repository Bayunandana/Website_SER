"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { AudioWaveform, Mic, FolderKanban, ShieldCheck } from "lucide-react";
import { API_URL } from "@/app/lib/api";

export default function Navbar() {
  const pathname = usePathname();

  const navItems = [
    { href: "/", label: "Welcome", icon: AudioWaveform },
    { href: "/detect", label: "Pengenalan Emosi", icon: Mic },
    { href: "/batch", label: "Analisis Dataset", icon: FolderKanban },
  ];

  return (
    <header className="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
      <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-3.5">
        <Link href="/" className="flex items-center gap-2.5">
          <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
            <AudioWaveform size={20} />
          </span>
          <div>
            <span className="block text-sm font-bold text-slate-900 leading-tight">
              SER Platform
            </span>
            <span className="block text-[11px] text-slate-500">
              CNN-Transformer Speech Emotion
            </span>
          </div>
        </Link>

        <nav className="flex flex-wrap items-center gap-1.5">
          {navItems.map((item) => {
            const Icon = item.icon;
            const isActive = pathname === item.href;
            return (
              <Link
                key={item.href}
                href={item.href}
                className={`flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition ${
                  isActive
                    ? "bg-indigo-50 text-indigo-700 font-semibold"
                    : "text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                }`}
              >
                <Icon size={16} />
                {item.label}
              </Link>
            );
          })}

          <a
            href={`${API_URL}/login`}
            target="_blank"
            rel="noopener noreferrer"
            className="ml-2 flex items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
          >
            <ShieldCheck size={15} className="text-indigo-600" />
            Admin Panel
          </a>
        </nav>
      </div>
    </header>
  );
}