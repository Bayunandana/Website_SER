"use client";

import React from "react";

interface ModelSelectorDropdownProps {
  selectedModels: number[];
  toggleModelSelection: (foldNum: number) => void;
  isOpen: boolean;
  setIsOpen: React.Dispatch<React.SetStateAction<boolean>>;
  dropdownRef: React.RefObject<HTMLDivElement | null>;
}

export default function ModelSelectorDropdown({
  selectedModels,
  toggleModelSelection,
  isOpen,
  setIsOpen,
  dropdownRef,
}: ModelSelectorDropdownProps) {
  return (
    <div className="relative" ref={dropdownRef}>
      <label className="mb-2 block text-sm font-medium text-slate-700">
        Pilih Model AI (Fold 1–5):
      </label>

      <button
        type="button"
        onClick={() => setIsOpen((open) => !open)}
        className="flex w-full items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"
      >
        <span>
          {selectedModels.length === 1
            ? `Fold ${selectedModels[0]} (Single Model)`
            : `Ensemble Active (${selectedModels.length} Models: Fold ${selectedModels.join(", ")})`}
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
        <div className="absolute z-10 mt-2 w-full space-y-1 overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
          <div className="px-3 py-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
            Pilih fold model
          </div>

          {[1, 2, 3, 4, 5].map((fold) => {
            const isChecked = selectedModels.includes(fold);

            return (
              <button
                key={fold}
                type="button"
                onClick={() => toggleModelSelection(fold)}
                className={`flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left transition ${
                  isChecked
                    ? "bg-indigo-50 font-semibold text-indigo-700"
                    : "text-slate-700 hover:bg-slate-50"
                }`}
              >
                <span className="text-sm">Fold {fold}</span>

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

      <p className="ml-1 mt-1.5 text-xs text-slate-400">
        Pilih satu fold untuk model tunggal. Untuk ensemble, pilih jumlah fold ganjil.
      </p>
    </div>
  );
}