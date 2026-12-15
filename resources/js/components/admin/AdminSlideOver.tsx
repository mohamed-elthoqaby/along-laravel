import React from "react";
import { X } from "lucide-react";

interface AdminSlideOverProps {
  open: boolean;
  title: string;
  subtitle?: string;
  onClose: () => void;
  children: React.ReactNode;
}

export function AdminSlideOver({
  open,
  title,
  subtitle,
  onClose,
  children,
}: AdminSlideOverProps) {
  if (!open) return null;

  return (
    <div className="fixed inset-0 z-50 flex justify-end">
      <div
        className="fixed inset-0 bg-[#050412]/45 backdrop-blur-xs"
        onClick={onClose}
      />
      <aside className="relative z-10 flex h-full w-full max-w-lg flex-col bg-white shadow-2xl">
        <div className="flex items-start justify-between gap-3 border-b border-[#DCE3EE] px-5 py-4">
          <div className="min-w-0">
            <h2 className="truncate text-base font-extrabold text-[#050412]">
              {title}
            </h2>
            {subtitle && (
              <p className="mt-0.5 truncate text-xs text-[#5E6878]">{subtitle}</p>
            )}
          </div>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close detail drawer"
            className="rounded-xl p-1.5 text-[#5E6878] hover:bg-[#F4F7FB] hover:text-[#050412]"
          >
            <X className="h-5 w-5" />
          </button>
        </div>
        <div className="flex-1 overflow-y-auto p-5">{children}</div>
      </aside>
    </div>
  );
}
