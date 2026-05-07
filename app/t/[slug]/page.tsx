import Link from "next/link";
import { prisma } from "@/lib/db";
import { eachDay, formatDay } from "@/lib/utils";

export default async function TripHome({ params }: { params: { slug: string } }) {
  const trip = await prisma.trip.findUnique({
    where: { slug: params.slug },
    include: {
      participants: {
        include: { attendance: true },
      },
      meals: {
        include: { items: true, votes: true, cook: { select: { name: true } } },
        orderBy: [{ day: "asc" }, { type: "asc" }],
      },
      categories: { include: { items: { include: { votes: true } } } },
    },
  });
  if (!trip) return null;

  const days = eachDay(trip.startDate, trip.endDate);
  const totalParticipantDays = trip.participants.reduce(
    (s, p) => s + p.attendance.length,
    0,
  );

  const stats = [
    { label: "Participants", value: trip.participants.length },
    { label: "Jours", value: days.length },
    { label: "Personnes-jours", value: totalParticipantDays },
    { label: "Repas planifiés", value: trip.meals.length },
    {
      label: "Items catégories",
      value: trip.categories.reduce((s, c) => s + c.items.length, 0),
    },
  ];

  return (
    <div className="space-y-6">
      <section className="grid grid-cols-2 sm:grid-cols-5 gap-3">
        {stats.map((s) => (
          <div key={s.label} className="card text-center">
            <div className="text-2xl font-bold text-sea-800">{s.value}</div>
            <div className="text-xs text-sea-600">{s.label}</div>
          </div>
        ))}
      </section>

      <section className="card">
        <h2 className="text-lg font-semibold text-sea-800 mb-3">Présence par jour</h2>
        {trip.participants.length === 0 ? (
          <p className="text-sm text-sea-600">
            Aucun participant pour l'instant.{" "}
            <Link href={`/t/${trip.slug}/participants`} className="text-sea-700 underline">
              Ajouter l'équipage →
            </Link>
          </p>
        ) : (
          <div className="overflow-x-auto">
            <table className="text-sm w-full">
              <thead>
                <tr className="text-left text-sea-700">
                  <th className="py-1 pr-3">Jour</th>
                  <th className="py-1 pr-3">À bord</th>
                  <th className="py-1">Détails</th>
                </tr>
              </thead>
              <tbody>
                {days.map((d) => {
                  const present = trip.participants.filter((p) =>
                    p.attendance.some((a) => a.day.getTime() === d.getTime()),
                  );
                  return (
                    <tr key={d.toISOString()} className="border-t border-sea-100">
                      <td className="py-1 pr-3 font-medium text-sea-800">{formatDay(d)}</td>
                      <td className="py-1 pr-3">{present.length}</td>
                      <td className="py-1 text-sea-600">
                        {present.map((p) => p.name).join(", ") || "—"}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </section>

      {trip.meals.length > 0 && (
        <section className="card">
          <h2 className="text-lg font-semibold text-sea-800 mb-3">Qui cuisine quoi ?</h2>
          <ul className="text-sm divide-y divide-sea-100">
            {trip.meals.map((m) => (
              <li key={m.id} className="py-1.5 flex items-baseline justify-between gap-3">
                <span>
                  <span className="text-sea-600 text-xs mr-2">
                    {m.day.toISOString().slice(5, 10)} · {m.type === "LUNCH" ? "☀️" : "🌙"}
                  </span>
                  <span className="font-medium text-sea-800">{m.name}</span>
                </span>
                <span className="text-sm text-sea-700">
                  {m.cook ? `👨‍🍳 ${m.cook.name}` : <span className="text-sea-400 italic">à attribuer</span>}
                </span>
              </li>
            ))}
          </ul>
        </section>
      )}

      <section className="card">
        <h2 className="text-lg font-semibold text-sea-800 mb-2">Pour démarrer</h2>
        <ol className="text-sm text-sea-700 space-y-1 list-decimal pl-5">
          <li><Link className="underline" href={`/t/${trip.slug}/participants`}>Ajouter l'équipage</Link> et leurs jours de présence</li>
          <li><Link className="underline" href={`/t/${trip.slug}/repas`}>Planifier les repas</Link> (déjeuner / dîner)</li>
          <li><Link className="underline" href={`/t/${trip.slug}/categories`}>Compléter les catégories</Link> (petit-déj, snacks, apéro…)</li>
          <li><Link className="underline" href={`/t/${trip.slug}/courses`}>Imprimer la liste de courses</Link> agrégée</li>
        </ol>
      </section>
    </div>
  );
}
