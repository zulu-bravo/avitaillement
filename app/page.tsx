import Link from "next/link";
import { createTrip } from "./actions";
import { prisma } from "@/lib/db";

export default async function HomePage() {
  const recent = await prisma.trip.findMany({
    orderBy: { createdAt: "desc" },
    take: 5,
    select: { slug: true, name: true, startDate: true, endDate: true },
  });

  const today = new Date().toISOString().slice(0, 10);

  return (
    <main className="mx-auto max-w-2xl px-4 py-12">
      <header className="mb-8">
        <h1 className="text-4xl font-bold text-sea-800">⛵ Avitaillement</h1>
        <p className="mt-2 text-sea-700">
          Préparez les provisions de votre prochaine sortie en voilier : participants,
          repas, votes et liste de courses.
        </p>
      </header>

      <section className="card">
        <h2 className="text-lg font-semibold text-sea-800 mb-4">Nouvelle sortie</h2>
        <form action={createTrip} className="space-y-3">
          <div>
            <label className="label" htmlFor="name">Nom de la sortie</label>
            <input
              id="name"
              name="name"
              required
              placeholder="Ex. Croisière Bretagne"
              className="input w-full"
            />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="label" htmlFor="startDate">Début</label>
              <input id="startDate" name="startDate" type="date" defaultValue={today} required className="input w-full" />
            </div>
            <div>
              <label className="label" htmlFor="endDate">Fin</label>
              <input id="endDate" name="endDate" type="date" defaultValue={today} required className="input w-full" />
            </div>
          </div>
          <button type="submit" className="btn-primary w-full justify-center">
            Créer la sortie
          </button>
        </form>
      </section>

      {recent.length > 0 && (
        <section className="mt-8">
          <h2 className="text-lg font-semibold text-sea-800 mb-3">Sorties récentes</h2>
          <ul className="space-y-2">
            {recent.map((t) => (
              <li key={t.slug}>
                <Link
                  href={`/t/${t.slug}`}
                  className="block card hover:border-sea-300 transition"
                >
                  <div className="font-medium text-sea-800">{t.name}</div>
                  <div className="text-xs text-sea-600">
                    {t.startDate.toISOString().slice(0, 10)} → {t.endDate.toISOString().slice(0, 10)}
                  </div>
                </Link>
              </li>
            ))}
          </ul>
        </section>
      )}
    </main>
  );
}
