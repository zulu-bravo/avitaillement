"use client";

import { useEffect, useState } from "react";

type Participant = { id: string; name: string };

const KEY_PREFIX = "avit:me:";

export function getMyId(slug: string): string | null {
  if (typeof window === "undefined") return null;
  return window.localStorage.getItem(KEY_PREFIX + slug);
}

export function MeSelector({ slug, participants }: { slug: string; participants: Participant[] }) {
  const [me, setMe] = useState<string>("");

  useEffect(() => {
    const stored = window.localStorage.getItem(KEY_PREFIX + slug) ?? "";
    setMe(stored);
  }, [slug]);

  function onChange(e: React.ChangeEvent<HTMLSelectElement>) {
    const v = e.target.value;
    setMe(v);
    if (v) window.localStorage.setItem(KEY_PREFIX + slug, v);
    else window.localStorage.removeItem(KEY_PREFIX + slug);
    // Force a refresh so server components see updated state via cookies/etc.
    // We rely on CSR-only voting components, so just dispatch an event.
    window.dispatchEvent(new CustomEvent("avit:me-change", { detail: v }));
  }

  return (
    <div className="flex items-center gap-2">
      <span className="text-xs text-sea-700 hidden sm:inline">Je suis</span>
      <select value={me} onChange={onChange} className="input min-w-[10rem]">
        <option value="">— sélectionner —</option>
        {participants.map((p) => (
          <option key={p.id} value={p.id}>{p.name}</option>
        ))}
      </select>
    </div>
  );
}

export function useMyId(slug: string): string {
  const [me, setMe] = useState("");
  useEffect(() => {
    setMe(window.localStorage.getItem(KEY_PREFIX + slug) ?? "");
    function onChange(e: Event) {
      setMe((e as CustomEvent<string>).detail ?? "");
    }
    window.addEventListener("avit:me-change", onChange);
    return () => window.removeEventListener("avit:me-change", onChange);
  }, [slug]);
  return me;
}
