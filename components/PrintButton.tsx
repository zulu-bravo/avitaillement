"use client";

export function PrintButton() {
  return (
    <button onClick={() => window.print()} className="btn-ghost text-xs print:hidden">
      🖨 Imprimer
    </button>
  );
}
