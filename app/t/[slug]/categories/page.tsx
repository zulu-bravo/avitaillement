import { prisma } from "@/lib/db";
import { AISLES, UNITS } from "@/lib/utils";
import { VoteButtons } from "@/components/VoteButtons";
import {
  addCategory,
  addCategoryItem,
  removeCategory,
  removeCategoryItem,
  voteCategoryItem,
} from "@/app/actions";

export default async function CategoriesPage({ params }: { params: { slug: string } }) {
  const slug = params.slug;
  const trip = await prisma.trip.findUnique({
    where: { slug },
    include: {
      participants: { select: { id: true, name: true } },
      categories: {
        orderBy: { name: "asc" },
        include: {
          items: {
            include: { votes: true },
            orderBy: { ingredient: "asc" },
          },
        },
      },
    },
  });
  if (!trip) return null;

  const participantsLite = trip.participants;

  return (
    <div className="space-y-6">
      <p className="text-sm text-sea-700">
        Pour le <strong>petit-déjeuner</strong>, les <strong>snacks</strong> ou
        l'<strong>apéro</strong>, on liste les produits sans planning par jour.
        L'équipage peut voter sur ce qu'il aime ; les quantités peuvent être
        définies <em>par personne</em> ou <em>au total</em>.
      </p>

      {trip.categories.map((cat) => (
        <section key={cat.id} className="card">
          <div className="flex items-center justify-between mb-3">
            <h2 className="text-lg font-semibold text-sea-800">
              {cat.icon ? `${cat.icon} ` : ""}
              {cat.name}
            </h2>
            <form
              action={async () => {
                "use server";
                await removeCategory(slug, cat.id);
              }}
            >
              <button className="btn-danger text-xs" title="Supprimer la catégorie">
                ✕ Catégorie
              </button>
            </form>
          </div>

          {cat.items.length === 0 ? (
            <p className="text-sm text-sea-600 mb-3">Aucun produit pour le moment.</p>
          ) : (
            <ul className="text-sm divide-y divide-sea-100 mb-3">
              {cat.items.map((it) => (
                <li key={it.id} className="py-2 flex items-center justify-between gap-2">
                  <div className="flex-1">
                    <div className="font-medium text-sea-800">{it.ingredient}</div>
                    <div className="text-xs text-sea-600">
                      {it.qtyPerPerson != null
                        ? `${it.qtyPerPerson} ${it.unit} / personne`
                        : `${it.qtyTotal} ${it.unit} (total)`}
                      {" · "}
                      {it.aisle}
                    </div>
                  </div>
                  <VoteButtons
                    slug={slug}
                    votes={it.votes.map((v) => ({
                      participantId: v.participantId,
                      value: v.value,
                    }))}
                    participants={participantsLite}
                    action={voteCategoryItem}
                    targetId={it.id}
                  />
                  <form
                    action={async () => {
                      "use server";
                      await removeCategoryItem(slug, it.id);
                    }}
                  >
                    <button className="btn-danger text-xs">✕</button>
                  </form>
                </li>
              ))}
            </ul>
          )}

          <details className="rounded border border-dashed border-sea-200 p-2">
            <summary className="text-xs text-sea-700 cursor-pointer select-none">
              + Ajouter un produit
            </summary>
            <form
              action={addCategoryItem.bind(null, slug, cat.id)}
              className="mt-2 grid grid-cols-2 sm:grid-cols-6 gap-2 text-xs"
            >
              <input
                name="ingredient"
                required
                placeholder="Produit"
                className="input col-span-2 text-xs py-1"
              />
              <select name="mode" className="input text-xs py-1" defaultValue="perPerson">
                <option value="perPerson">par pers.</option>
                <option value="total">total</option>
              </select>
              <input
                name="qty"
                type="number"
                step="any"
                required
                placeholder="Qté"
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
              <button type="submit" className="btn-primary text-xs col-span-2 sm:col-span-6 justify-center py-1">
                Ajouter
              </button>
            </form>
          </details>
        </section>
      ))}

      <section className="card">
        <h2 className="text-lg font-semibold text-sea-800 mb-3">Nouvelle catégorie</h2>
        <form
          action={addCategory.bind(null, slug)}
          className="flex flex-wrap gap-2 items-end"
        >
          <div className="flex-1 min-w-[12rem]">
            <label className="label">Nom</label>
            <input name="name" required className="input w-full" placeholder="Ex. Goûter, Vrac…" />
          </div>
          <div className="w-24">
            <label className="label">Emoji</label>
            <input name="icon" maxLength={2} className="input w-full" placeholder="🍫" />
          </div>
          <button type="submit" className="btn-primary">Ajouter</button>
        </form>
      </section>
    </div>
  );
}
