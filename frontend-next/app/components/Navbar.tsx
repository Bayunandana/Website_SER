"use client";

import { useState, useSyncExternalStore } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  AudioWaveform,
  Mic,
  FolderKanban,
  ShieldCheck,
  Menu,
  X,
} from "lucide-react";
import { DEFAULT_API_URL, getApiUrl } from "@/app/lib/api";

const emptySubscribe = () => () => {};

export default function Navbar() {
  const pathname = usePathname();
  const [mobileOpen, setMobileOpen] = useState(false);

  const adminLoginUrl = useSyncExternalStore(
    emptySubscribe,
    () => `${getApiUrl()}/login`,
    () => `${DEFAULT_API_URL}/login`,
  );

  const navItems = [
    { href: "/", label: "Welcome", icon: AudioWaveform },
    { href: "/detect", label: "Pengenalan Emosi", icon: Mic },
    { href: "/batch", label: "Analisis Dataset", icon: FolderKanban },
  ];

  return (
    <header className="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur shadow-lg">
      <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 sm:px-6 sm:py-3.5">
        <Link
          href="/"
          onClick={() => setMobileOpen(false)}
          className="flex items-center gap-2.5"
        >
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

        {/* Navigasi Desktop */}
        <nav className="hidden items-center gap-1.5 md:flex">
          {navItems.map((item) => {
            const Icon = item.icon;
            const isActive = pathname === item.href;
            return (
              <Link
                key={item.href}
                href={item.href}
                className={`flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition ${
                  isActive
                    ? "bg-indigo-50 font-semibold text-indigo-700"
                    : "text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                }`}
              >
                <Icon size={16} />
                {item.label}
              </Link>
            );
          })}

          <a
            href={adminLoginUrl}
            target="_blank"
            rel="noopener noreferrer"
            className="ml-2 flex items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
          >
            <ShieldCheck size={15} className="text-indigo-600" />
            Admin Panel
          </a>
        </nav>

        {/* Tombol Hamburger Mobile */}
        <button
          type="button"
          onClick={() => setMobileOpen((prev) => !prev)}
          aria-label="Toggle Menu"
          aria-expanded={mobileOpen}
          className="relative z-40 inline-flex cursor-pointer touch-manipulation items-center justify-center rounded-xl border border-slate-200 p-2.5 text-slate-700 hover:bg-slate-100 active:bg-slate-200 md:hidden"
        >
          {mobileOpen ? <X size={20} /> : <Menu size={20} />}
        </button>
      </div>

      {/* Menu Dropdown Mobile */}
      {mobileOpen && (
        <nav className="relative z-40 space-y-1.5 border-t border-slate-100 bg-white px-4 py-3 shadow-lg md:hidden">
          {navItems.map((item) => {
            const Icon = item.icon;
            const isActive = pathname === item.href;
            return (
              <Link
                key={item.href}
                href={item.href}
                onClick={() => setMobileOpen(false)}
                className={`flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-medium transition ${
                  isActive
                    ? "bg-indigo-50 font-semibold text-indigo-700"
                    : "text-slate-600 hover:bg-slate-50"
                }`}
              >
                <Icon size={17} />
                {item.label}
              </Link>
            );
          })}

          <a
            href={adminLoginUrl}
            target="_blank"
            rel="noopener noreferrer"
            onClick={() => setMobileOpen(false)}
            className="mt-2 flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
          >
            <ShieldCheck size={16} className="text-indigo-600" />
            Masuk Admin Panel
          </a>
        </nav>
      )}
    </header>
  );
}