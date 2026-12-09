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
  const [isModelOpen, setIsModelOpen] = useState(false);
  const [isFoldOpen, setIsFoldOpen] = useState(false);

  const modelDropdownRef = useRef<HTMLDivElement>(null);
  const foldDropdownRef = useRef<HTMLDivElement>(null);

  const activeModel =
    availableModels.find((m) => m.id === selectedModelId) ?? null;
  const availableFolds = activeModel?.files.map((f) => f.fold_number) ?? [];

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      const target = event.target as Node;
      if (
        modelDropdownRef.current &&
        !modelDropdownRef.current.contains(target)
      ) {
        setIsModelOpen(false);
      }
      if (
        foldDropdownRef.current &&
        !foldDropdownRef.current.contains(target)
      ) {
        setIsFoldOpen(false);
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
      {/* Dropdown Kustom Pilihan Model Utama */}
      <div className="relative" ref={modelDropdownRef}>
        <label className="mb-1.5 block text-sm font-medium text-slate-700">
          Pilih Model AI:
        </label>

        <button
          type="button"
          disabled={disabled}
          onClick={() => {
            setIsModelOpen((open) => !open);
            setIsFoldOpen(false);
          }}
          className="flex w-full cursor-pointer touch-manipulation items-center justify-between rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-left text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60"
        >
          <span className="truncate pr-2">
            {activeModel
              ? `${activeModel.name}${activeModel.architecture ? ` (${activeModel.architecture})` : ""} — ${activeModel.files.length} Fold`
              : "Pilih model AI..."}
          </span>

          <svg
            className={`h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200 ${
              isModelOpen ? "rotate-180" : ""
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

        {isModelOpen && (
          <div className="absolute z-30 mt-2 max-h-64 w-full space-y-1 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
            <div className="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400">
              Pilih model AI aktif
            </div>

            {availableModels.map((model) => {
              const isSelected = model.id === selectedModelId;

              return (
                <button
                  key={model.id}
                  type="button"
                  onClick={() => {
                    onSelectModel(model.id);
                    setIsModelOpen(false);
                  }}
                  className={`flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl px-3 py-2 text-left transition ${
                    isSelected
                      ? "bg-indigo-50 font-semibold text-indigo-700"
                      : "text-slate-700 hover:bg-slate-50"
                  }`}
                >
                  <div className="min-w-0">
                    <span className="block truncate text-sm">{model.name}</span>
                    <span className="block truncate text-[11px] font-normal text-slate-400">
                      {model.architecture ?? "CNN-Transformer"} •{" "}
                      {model.files.length} Fold
                    </span>
                  </div>

                  <span
                    className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-lg border ${
                      isSelected
                        ? "border-indigo-600 bg-indigo-600 text-white"
                        : "border-slate-300 bg-white"
                    }`}
                  >
                    {isSelected && (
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

        {activeModel?.description && (
          <p className="mt-1.5 text-xs text-slate-500">
            {activeModel.description}
          </p>
        )}
      </div>

      {/* Dropdown Kustom Pilihan Fold (Single / Ensemble) */}
      {availableFolds.length > 0 && (
        <div className="relative" ref={foldDropdownRef}>
          <label className="mb-1.5 block text-sm font-medium text-slate-700">
            Pilih Fold Inferensi (Single / Ensemble):
          </label>

          <button
            type="button"
            disabled={disabled}
            onClick={() => {
              setIsFoldOpen((open) => !open);
              setIsModelOpen(false);
            }}
            className="flex w-full cursor-pointer touch-manipulation items-center justify-between rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-left text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60"
          >
            <span className="truncate pr-2">
              {selectedFolds.length === 1
                ? `Fold ${selectedFolds[0]} (Single Model)`
                : `Ensemble Active (${selectedFolds.length} Models: Fold ${selectedFolds.join(", ")})`}
            </span>

            <svg
              className={`h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200 ${
                isFoldOpen ? "rotate-180" : ""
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

          {isFoldOpen && (
            <div className="absolute z-20 mt-2 max-h-64 w-full space-y-1 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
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
                    className={`flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl px-3 py-2 text-left transition ${
                      isChecked
                        ? "bg-indigo-50 font-semibold text-indigo-700"
                        : "text-slate-700 hover:bg-slate-50"
                    }`}
                  >
                    <div className="min-w-0">
                      <span className="block text-sm">Fold {fold}</span>
                      <span className="block truncate text-[11px] font-normal text-slate-400">
                        {fileItem.original_filename}
                      </span>
                    </div>

                    <span
                      className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-lg border ${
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