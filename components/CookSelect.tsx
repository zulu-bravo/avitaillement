"use client";

import { useTransition } from "react";
import { updateMealCook } from "@/app/actions";

type Participant = { id: string; name: string };

export function CookSelect({
  slug,
  mealId,
  cookId,
  participants,
}: {
  slug: string;
  mealId: string;
  cookId: string | null;
  participants: Participant[];
}) {
  const [pending, startTransition] = useTransition();

  function onChange(e: React.ChangeEvent<HTMLSelectElement>) {
    const value = e.target.value;
    startTransition(() => {
      updateMealCook(slug, mealId, value);
    });
  }

  return (
    <label className={"inline-flex items-center gap-1 text-xs " + (pending ? "opacity-60" : "")}>
      <span className="text-sea-600">👨‍🍳</span>
      <select
        value={cookId ?? ""}
        onChange={onChange}
        className="input text-xs py-0.5 pr-6"
        title="Qui cuisine ?"
      >
        <option value="">— personne —</option>
        {participants.map((p) => (
          <option key={p.id} value={p.id}>{p.name}</option>
        ))}
      </select>
    </label>
  );
}
