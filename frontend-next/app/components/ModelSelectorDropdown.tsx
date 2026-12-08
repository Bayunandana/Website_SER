"use client";

import React, { useEffect, useRef, useState } from "react";
import type { SerModel } from "@/app/lib/api";

interface ModelSelectorDropdownProps {
  availableModels: SerModel[];
  loadingModels: boolean;
  selectedModelId: number | null;
  onSelectModel: (modelId: number) => void;
  selectedFolds: number[];
  onToggleFold: (foldNum: number) => void;
  disabled?: boolean;
}

export default function ModelSelectorDropdown({
  availableModels,
  loadingModels,
  selectedModelId,
  onSelectModel,
  selectedFolds,
  onToggleFold,
  disabled = false,
}: ModelSelectorDropdownProps) {
  const [isOpen, setIsOpen] = useState(false);
  const dropdownRef = useRef<HTMLDivElement>(null);

  const activeModel =
    availableModels.find((m) => m.id === selectedModelId) ?? null;
  const availableFolds = activeModel?.files.map((f) => f.fold_number) ?? [];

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

  if (loadingModels) {
    return (
      <div className="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500">
        Memuat daftar model AI dari server...
      </div>
    );
  }

  if (availableModels.length === 0) {
    return (
      <div className="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        Belum ada model AI yang aktif. Silakan unggah dan aktifkan model melalui
        halaman Admin Laravel.
      </div>
    );
  }

  return (
    <div className="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
      {/* Pilihan Model Utama */}
      <div>
        <label className="mb-1.5 block text-sm font-medium text-slate-700">
          Pilih Model AI:
        </label>
        <select
          value={selectedModelId ?? ""}
          onChange={(e) => onSelectModel(Number(e.target.value))}
          disabled={disabled}
          className="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200 disabled:opacity-60"
        >
          {availableModels.map((model) => (
            <option key={model.id} value={model.id}>
              {model.name}{" "}
              {model.architecture ? `(${model.architecture})` : ""} —{" "}
              {model.files.length} Fold
            </option>
          ))}
        </select>
        {activeModel?.description && (
          <p className="mt-1 text-xs text-slate-500">
            {activeModel.description}
          </p>
        )}
      </div>

      {/* Pilihan Fold (Single / Ensemble) */}
      {availableFolds.length > 0 && (
        <div className="relative" ref={dropdownRef}>
          <label className="mb-1.5 block text-sm font-medium text-slate-700">
            Pilih Fold Inferensi (Single / Ensemble):
          </label>

          <button
            type="button"
            disabled={disabled}
            onClick={() => setIsOpen((open) => !open)}
            className="flex w-full items-center justify-between rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60"
          >
            <span>
              {selectedFolds.length === 1
                ? `Fold ${selectedFolds[0]} (Single Model)`
                : `Ensemble Active (${selectedFolds.length} Models: Fold ${selectedFolds.join(", ")})`}
            </span>

            <svg
              className={`h-4 w-4 text-slate-500 transition-transform duration-200 ${
                isOpen ? "rotate-180" : ""
              }`}
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth="2"
                d="M19 9l-7 7-7-7"
              />
            </svg>
          </button>

          {isOpen && (
            <div className="absolute z-20 mt-2 w-full space-y-1 overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
              <div className="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400">
                Pilih fold tersedia
              </div>

              {activeModel?.files.map((fileItem) => {
                const fold = fileItem.fold_number;
                const isChecked = selectedFolds.includes(fold);

                return (
                  <button
                    key={fileItem.id}
                    type="button"
                    onClick={() => onToggleFold(fold)}
                    className={`flex w-full items-center justify-between rounded-xl px-3 py-2 text-left transition ${
                      isChecked
                        ? "bg-indigo-50 font-semibold text-indigo-700"
                        : "text-slate-700 hover:bg-slate-50"
                    }`}
                  >
                    <div>
                      <span className="block text-sm">Fold {fold}</span>
                      <span className="block text-[11px] font-normal text-slate-400">
                        {fileItem.original_filename}
                      </span>
                    </div>

                    <span
                      className={`flex h-5 w-5 items-center justify-center rounded-lg border ${
                        isChecked
                          ? "border-indigo-600 bg-indigo-600 text-white"
                          : "border-slate-300 bg-white"
                      }`}
                    >
                      {isChecked && (
                        <svg
                          className="h-3.5 w-3.5"
                          fill="none"
                          stroke="currentColor"
                          viewBox="0 0 24 24"
                        >
                          <path
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            strokeWidth="3"
                            d="M5 13l4 4L19 7"
                          />
                        </svg>
                      )}
                    </span>
                  </button>
                );
              })}
            </div>
          )}

          <p className="mt-1.5 text-xs text-slate-500">
            Pilih 1 fold untuk mode tunggal, atau jumlah fold ganjil (misal: 3
            atau 5) untuk ensemble soft voting.
          </p>
        </div>
      )}
    </div>
  );
}