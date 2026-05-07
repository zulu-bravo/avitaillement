"use client";

import { useTransition } from "react";
import { useMyId } from "./MeSelector";

type Props = {
  slug: string;
  votes: { participantId: string; value: number }[];
  participants: { id: string; name: string }[];
  action: (slug: string, participantId: string, targetId: string, value: number) => Promise<void>;
  targetId: string;
};

export function VoteButtons({ slug, votes, participants, action, targetId }: Props) {
  const me = useMyId(slug);
  const [pending, startTransition] = useTransition();

  const myVote = votes.find((v) => v.participantId === me)?.value ?? 0;
  const ups = votes.filter((v) => v.value > 0);
  const downs = votes.filter((v) => v.value < 0);
  const score = ups.length - downs.length;

  function vote(value: number) {
    if (!me) return;
    const next = myVote === value ? 0 : value;
    startTransition(() => {
      action(slug, me, targetId, next);
    });
  }

  const upNames = ups.map((v) => participants.find((p) => p.id === v.participantId)?.name).filter(Boolean).join(", ");
  const downNames = downs.map((v) => participants.find((p) => p.id === v.participantId)?.name).filter(Boolean).join(", ");

  return (
    <div className={"flex items-center gap-1 " + (pending ? "opacity-60" : "")}>
      <button
        type="button"
        onClick={() => vote(1)}
        disabled={!me}
        className={
          "px-2 py-0.5 rounded text-sm transition " +
          (myVote === 1 ? "bg-green-100 text-green-800" : "text-sea-700 hover:bg-sea-50") +
          (!me ? " cursor-not-allowed opacity-50" : "")
        }
        title={upNames ? `👍 ${upNames}` : "J'aime"}
      >
        👍 {ups.length || ""}
      </button>
      <button
        type="button"
        onClick={() => vote(-1)}
        disabled={!me}
        className={
          "px-2 py-0.5 rounded text-sm transition " +
          (myVote === -1 ? "bg-red-100 text-red-800" : "text-sea-700 hover:bg-sea-50") +
          (!me ? " cursor-not-allowed opacity-50" : "")
        }
        title={downNames ? `👎 ${downNames}` : "Je n'aime pas"}
      >
        👎 {downs.length || ""}
      </button>
      {score !== 0 && (
        <span className={"text-xs font-medium " + (score > 0 ? "text-green-700" : "text-red-700")}>
          {score > 0 ? `+${score}` : score}
        </span>
      )}
    </div>
  );
}
