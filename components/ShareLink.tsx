"use client";

import { useState } from "react";

export function ShareLink({ slug }: { slug: string }) {
  const [copied, setCopied] = useState(false);

  function copy() {
    const url = typeof window !== "undefined" ? window.location.origin + "/t/" + slug : "";
    navigator.clipboard.writeText(url).then(() => {
      setCopied(true);
      setTimeout(() => setCopied(false), 1500);
    });
  }

  return (
    <button onClick={copy} className="btn-ghost text-xs" title="Copier le lien partageable">
      🔗 {copied ? "Copié !" : "Partager"}
    </button>
  );
}
