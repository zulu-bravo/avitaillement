import { prisma } from "@/lib/db";
import { eachDay, formatDay } from "@/lib/utils";
import { DietInput } from "@/components/DietInput";
import {
  addParticipant,
  removeParticipant,
  toggleAttendance,
} from "@/app/actions";

export default async function ParticipantsPage({ params }: { params: { slug: string } }) {
  const slug = params.slug;
  const trip = await prisma.trip.findUnique({
    where: { slug },
    include: {
      participants: {
        orderBy: { name: "asc" },
        include: { attendance: true },
      },
    },
  });
  if (!trip) return null;

  const days = eachDay(trip.startDate, trip.endDate);

  return (
    <div className="space-y-6">
      <section className="card">
        <h2 className="text-lg font-semibold text-sea-800 mb-3">Ajouter un participant</h2>
        <form action={addParticipant.bind(null, slug)} className="flex flex-wrap gap-2 items-end">
          <div className="flex-1 min-w-[12rem]">
            <label className="label">Prénom</label>
            <input name="name" required className="input w-full" placeholder="Ex. Marin" />
          </div>
          <div className="flex-1 min-w-[14rem]">
            <label className="label">Régime alimentaire (optionnel)</label>
            <input
              name="diet"
              className="input w-full"
              placeholder="Ex. végétarien, sans gluten…"
            />
          </div>
          <button type="submit" className="btn-primary">Ajouter</button>
        </form>
      </section>

      <section className="card">
        <h2 className="text-lg font-semibold text-sea-800 mb-3">
          Équipage ({trip.participants.length})
        </h2>
        {trip.participants.length === 0 ? (
          <p className="text-sm text-sea-600">Aucun participant. Ajoutez votre équipage ci-dessus.</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="text-sm w-full">
              <thead>
                <tr className="text-left text-sea-700 border-b border-sea-200">
                  <th className="py-2 pr-3">Nom</th>
                  <th className="py-2 pr-3">Régime</th>
                  {days.map((d) => (
                    <th key={d.toISOString()} className="py-2 px-1 text-center font-medium">
                      {formatDay(d)}
                    </th>
                  ))}
                  <th className="py-2 pl-3"></th>
                </tr>
              </thead>
              <tbody>
                {trip.participants.map((p) => (
                  <tr key={p.id} className="border-b border-sea-100">
                    <td className="py-2 pr-3 font-medium text-sea-800 whitespace-nowrap">{p.name}</td>
                    <td className="py-2 pr-3">
                      <DietInput slug={slug} participantId={p.id} initial={p.diet ?? ""} />
                    </td>
                    {days.map((d) => {
                      const dayIso = d.toISOString();
                      const present = p.attendance.some((a) => a.day.getTime() === d.getTime());
                      const participantId = p.id;
                      return (
                        <td key={dayIso} className="py-2 px-1 text-center">
                          <form
                            action={async () => {
                              "use server";
                              await toggleAttendance(slug, participantId, dayIso, !present);
                            }}
                          >
                            <button
                              type="submit"
                              aria-pressed={present}
                              className={
                                "w-7 h-7 rounded-full border text-sm transition " +
                                (present
                                  ? "bg-sea-500 text-white border-sea-500"
                                  : "border-sea-200 text-sea-400 hover:border-sea-400")
                              }
                              title={present ? "À bord" : "Absent"}
                            >
                              {present ? "✓" : ""}
                            </button>
                          </form>
                        </td>
                      );
                    })}
                    <td className="py-2 pl-3">
                      <form
                        action={async () => {
                          "use server";
                          await removeParticipant(slug, p.id);
                        }}
                      >
                        <button type="submit" className="btn-danger" title="Retirer">✕</button>
                      </form>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </div>
  );
}
