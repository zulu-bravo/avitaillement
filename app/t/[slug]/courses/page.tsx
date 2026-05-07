import { prisma } from "@/lib/db";
import { AISLES, formatQty } from "@/lib/utils";
import { PrintButton } from "@/components/PrintButton";

type Aggregated = {
  ingredient: string;
  unit: string;
  qty: number;
  sources: string[];
};

export default async function ShoppingPage({ params }: { params: { slug: string } }) {
  const slug = params.slug;
  const trip = await prisma.trip.findUnique({
    where: { slug },
    include: {
      participants: {
        select: {
          id: true,
          attendance: { select: { day: true } },
        },
      },
      meals: { include: { items: true } },
      categories: { include: { items: true } },
    },
  });
  if (!trip) return null;

  // Présence par jour (timestamp -> count)
  const presenceByDay = new Map<number, number>();
  for (const p of trip.participants) {
    for (const a of p.attendance) {
      presenceByDay.set(a.day.getTime(), (presenceByDay.get(a.day.getTime()) ?? 0) + 1);
    }
  }
  const totalParticipants = trip.participants.length;

  // Map: aisle -> ingredient|unit -> Aggregated
  const buckets = new Map<string, Map<string, Aggregated>>();
  function add(aisle: string, ingredient: string, unit: string, qty: number, source: string) {
    if (qty <= 0) return;
    if (!buckets.has(aisle)) buckets.set(aisle, new Map());
    const inner = buckets.get(aisle)!;
    const key = `${ingredient.toLowerCase()}|${unit}`;
    const existing = inner.get(key);
    if (existing) {
      existing.qty += qty;
      if (!existing.sources.includes(source)) existing.sources.push(source);
    } else {
      inner.set(key, { ingredient, unit, qty, sources: [source] });
    }
  }

  // Repas : quantité par personne × nb présents ce jour
  for (const meal of trip.meals) {
    const headcount = presenceByDay.get(meal.day.getTime()) ?? 0;
    if (headcount === 0) continue;
    for (const it of meal.items) {
      add(
        it.aisle,
        it.ingredient,
        it.unit,
        it.qtyPerPerson * headcount,
        `${meal.name} (${meal.day.toISOString().slice(5, 10)})`,
      );
    }
  }

  // Catégories : qtyPerPerson × nb total OU qtyTotal
  for (const cat of trip.categories) {
    for (const it of cat.items) {
      if (it.qtyPerPerson != null) {
        add(it.aisle, it.ingredient, it.unit, it.qtyPerPerson * totalParticipants, cat.name);
      } else if (it.qtyTotal != null) {
        add(it.aisle, it.ingredient, it.unit, it.qtyTotal, cat.name);
      }
    }
  }

  // Tri des rayons par ordre canonique
  const orderedAisles: string[] = [
    ...AISLES.filter((a) => buckets.has(a)),
    ...Array.from(buckets.keys()).filter(
      (a) => !(AISLES as readonly string[]).includes(a),
    ),
  ];

  const grandTotal = Array.from(buckets.values()).reduce((s, m) => s + m.size, 0);

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between flex-wrap gap-2">
        <p className="text-sm text-sea-700">
          Liste agrégée à partir des repas planifiés et des catégories. Quantités calculées
          en fonction des présences quotidiennes.
        </p>
        <PrintButton />
      </div>

      {grandTotal === 0 ? (
        <div className="card text-sea-700 text-sm">
          Rien à acheter pour le moment. Ajoutez des repas ou des catégories pour
          générer la liste.
        </div>
      ) : (
        orderedAisles.map((aisle) => {
          const items = Array.from(buckets.get(aisle)!.values()).sort((a, b) =>
            a.ingredient.localeCompare(b.ingredient, "fr"),
          );
          return (
            <section key={aisle} className="card break-inside-avoid">
              <h2 className="text-lg font-semibold text-sea-800 mb-2">
                {aisle}{" "}
                <span className="text-xs font-normal text-sea-500">({items.length})</span>
              </h2>
              <ul className="text-sm divide-y divide-sea-100">
                {items.map((it) => (
                  <li
                    key={it.ingredient + it.unit}
                    className="py-1.5 flex items-baseline justify-between gap-3"
                  >
                    <span className="flex items-baseline gap-2">
                      <input type="checkbox" className="accent-sea-500" />
                      <span className="font-medium text-sea-800">{it.ingredient}</span>
                      <span className="text-xs text-sea-500">{it.sources.join(" + ")}</span>
                    </span>
                    <span className="font-mono text-sea-700">{formatQty(it.qty, it.unit)}</span>
                  </li>
                ))}
              </ul>
            </section>
          );
        })
      )}
    </div>
  );
}
