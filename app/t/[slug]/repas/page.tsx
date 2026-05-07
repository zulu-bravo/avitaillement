import { prisma } from "@/lib/db";
import { AISLES, UNITS, eachDay, formatDay } from "@/lib/utils";
import { VoteButtons } from "@/components/VoteButtons";
import { CookSelect } from "@/components/CookSelect";
import {
  addMeal,
  addMealItem,
  removeMeal,
  removeMealItem,
  voteMeal,
} from "@/app/actions";

const TYPES = [
  { value: "LUNCH", label: "Déjeuner", icon: "☀️" },
  { value: "DINNER", label: "Dîner", icon: "🌙" },
];

export default async function MealsPage({ params }: { params: { slug: string } }) {
  const slug = params.slug;
  const trip = await prisma.trip.findUnique({
    where: { slug },
    include: {
      participants: {
        select: { id: true, name: true, attendance: { select: { day: true } } },
      },
      meals: {
        include: { items: true, votes: true, cook: { select: { id: true, name: true } } },
        orderBy: [{ day: "asc" }, { type: "asc" }],
      },
    },
  });
  if (!trip) return null;

  const days = eachDay(trip.startDate, trip.endDate);
  const participantsLite = trip.participants.map((p) => ({ id: p.id, name: p.name }));

  function presentCount(day: Date): number {
    return trip!.participants.filter((p) =>
      p.attendance.some((a) => a.day.getTime() === day.getTime()),
    ).length;
  }

  return (
    <div className="space-y-6">
      <p className="text-sm text-sea-700">
        Planifiez les <strong>déjeuners</strong> et <strong>dîners</strong> jour par jour.
        Les quantités sont <strong>par personne</strong> ; la liste de courses les
        multipliera automatiquement par le nombre de participants présents ce jour-là.
      </p>

      {days.map((day) => {
        const present = presentCount(day);
        const dayMeals = trip.meals.filter((m) => m.day.getTime() === day.getTime());
        return (
          <section key={day.toISOString()} className="card">
            <div className="flex items-center justify-between mb-3">
              <h2 className="text-lg font-semibold text-sea-800 capitalize">{formatDay(day)}</h2>
              <span className="text-xs text-sea-600">{present} à bord</span>
            </div>

            <div className="grid md:grid-cols-2 gap-4">
              {TYPES.map((type) => {
                const meals = dayMeals.filter((m) => m.type === type.value);
                return (
                  <div key={type.value} className="rounded-lg border border-sea-100 p-3 bg-sea-50/40">
                    <div className="text-sm font-semibold text-sea-700 mb-2">
                      {type.icon} {type.label}
                    </div>

                    <div className="space-y-3">
                      {meals.map((meal) => (
                        <div key={meal.id} className="rounded bg-white border border-sea-100 p-3">
                          <div className="flex items-start justify-between gap-2">
                            <div className="flex-1">
                              <div className="font-medium text-sea-800">{meal.name}</div>
                              {meal.notes && (
                                <div className="text-xs text-sea-600 mt-0.5">{meal.notes}</div>
                              )}
                              <div className="mt-1">
                                <CookSelect
                                  slug={slug}
                                  mealId={meal.id}
                                  cookId={meal.cookId}
                                  participants={participantsLite}
                                />
                              </div>
                            </div>
                            <div className="flex items-center gap-2">
                              <VoteButtons
                                slug={slug}
                                votes={meal.votes.map((v) => ({
                                  participantId: v.participantId,
                                  value: v.value,
                                }))}
                                participants={participantsLite}
                                action={voteMeal}
                                targetId={meal.id}
                              />
                              <form
                                action={async () => {
                                  "use server";
                                  await removeMeal(slug, meal.id);
                                }}
                              >
                                <button className="btn-danger text-xs" title="Supprimer">✕</button>
                              </form>
                            </div>
                          </div>

                          {meal.items.length > 0 && (
                            <ul className="mt-2 text-xs space-y-0.5 text-sea-700">
                              {meal.items.map((it) => (
                                <li key={it.id} className="flex items-center justify-between gap-2">
                                  <span>
                                    <span className="font-medium">{it.ingredient}</span>{" "}
                                    <span className="text-sea-500">
                                      ({it.qtyPerPerson} {it.unit}/pers · {it.aisle})
                                    </span>
                                  </span>
                                  <form
                                    action={async () => {
                                      "use server";
                                      await removeMealItem(slug, it.id);
                                    }}
                                  >
                                    <button className="text-red-500 text-xs hover:underline">×</button>
                                  </form>
                                </li>
                              ))}
                            </ul>
                          )}

                          <form
                            action={addMealItem.bind(null, slug, meal.id)}
                            className="mt-2 grid grid-cols-2 sm:grid-cols-5 gap-1 text-xs"
                          >
                            <input
                              name="ingredient"
                              required
                              placeholder="Ingrédient"
                              className="input col-span-2 text-xs py-1"
                            />
                            <input
                              name="qtyPerPerson"
                              type="number"
                              step="any"
                              required
                              placeholder="Qté/pers"
                              className="input text-xs py-1"
                            />
                            <select name="unit" className="input text-xs py-1">
                              {UNITS.map((u) => (
                                <option key={u} value={u}>{u}</option>
                              ))}
                            </select>
                            <select name="aisle" className="input text-xs py-1">
                              {AISLES.map((a) => (
                                <option key={a} value={a}>{a}</option>
                              ))}
                            </select>
                            <button type="submit" className="btn-ghost text-xs col-span-2 sm:col-span-5 justify-center py-1 border border-dashed border-sea-200">
                              + Ajouter un ingrédient
                            </button>
                          </form>
                        </div>
                      ))}

                      <details className="rounded border border-dashed border-sea-200 p-2">
                        <summary className="text-xs text-sea-700 cursor-pointer select-none">
                          + Ajouter un {type.label.toLowerCase()}
                        </summary>
                        <form
                          action={addMeal.bind(null, slug)}
                          className="mt-2 space-y-2"
                        >
                          <input type="hidden" name="day" value={day.toISOString().slice(0, 10)} />
                          <input type="hidden" name="type" value={type.value} />
                          <input
                            name="name"
                            required
                            placeholder="Ex. Pâtes carbonara"
                            className="input w-full text-sm"
                          />
                          <select name="cookId" className="input w-full text-sm" defaultValue="">
                            <option value="">👨‍🍳 Cuisinier (optionnel)</option>
                            {participantsLite.map((p) => (
                              <option key={p.id} value={p.id}>{p.name}</option>
                            ))}
                          </select>
                          <input
                            name="notes"
                            placeholder="Notes (optionnel)"
                            className="input w-full text-sm"
                          />
                          <button type="submit" className="btn-primary text-xs w-full justify-center">
                            Ajouter
                          </button>
                        </form>
                      </details>
                    </div>
                  </div>
                );
              })}
            </div>
          </section>
        );
      })}
    </div>
  );
}
