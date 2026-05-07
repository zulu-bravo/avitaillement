"use client";

import { useTransition } from "react";
import { updateParticipantDiet } from "@/app/actions";

export function DietInput({
  slug,
  participantId,
  initial,
}: {
  slug: string;
  participantId: string;
  initial: string;
}) {
  const [pending, startTransition] = useTransition();

  function commit(value: string) {
    if (value === initial) return;
    startTransition(() => {
      updateParticipantDiet(slug, participantId, value);
    });
  }

  return (
    <input
      defaultValue={initial}
      placeholder="—"
      className={"input w-full max-w-[14rem] " + (pending ? "opacity-60" : "")}
      onBlur={(e) => commit(e.currentTarget.value)}
      onKeyDown={(e) => {
        if (e.key === "Enter") {
          e.preventDefault();
          (e.currentTarget as HTMLInputElement).blur();
        }
      }}
    />
  );
}
