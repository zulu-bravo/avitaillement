import { PrismaClient } from "@prisma/client";

const prisma = new PrismaClient();

function utcDay(y, m, d) {
  return new Date(Date.UTC(y, m - 1, d));
}

async function main() {
  await prisma.trip.deleteMany({ where: { slug: "demo-bretagne" } });

  const start = utcDay(2026, 6, 5);
  const end = utcDay(2026, 6, 8);
  const days = [];
  const cur = new Date(start);
  while (cur.getTime() <= end.getTime()) {
    days.push(new Date(cur));
    cur.setUTCDate(cur.getUTCDate() + 1);
  }

  const trip = await prisma.trip.create({
    data: {
      slug: "demo-bretagne",
      name: "Croisière Bretagne (démo)",
      startDate: start,
      endDate: end,
      participants: {
        create: [
          {
            name: "Alice",
            diet: "végétarienne",
            attendance: { create: days.map((d) => ({ day: d })) },
          },
          {
            name: "Bruno",
            attendance: { create: days.map((d) => ({ day: d })) },
          },
          {
            name: "Camille",
            attendance: { create: days.slice(0, 2).map((d) => ({ day: d })) },
          },
          {
            name: "Damien",
            diet: "sans gluten",
            attendance: { create: days.slice(1).map((d) => ({ day: d })) },
          },
        ],
      },
    },
    include: { participants: true },
  });

  const byName = Object.fromEntries(trip.participants.map((p) => [p.name, p.id]));

  await prisma.trip.update({
    where: { id: trip.id },
    data: {
      categories: {
        create: [
          {
            name: "Petit-déjeuner",
            icon: "🥐",
            items: {
              create: [
                { ingredient: "Pain de mie", qtyPerPerson: 4, unit: "tranche", aisle: "Boulangerie" },
                { ingredient: "Confiture", qtyTotal: 2, unit: "pièce", aisle: "Épicerie sucrée" },
                { ingredient: "Café moulu", qtyPerPerson: 20, unit: "g", aisle: "Épicerie sucrée" },
                { ingredient: "Lait", qtyPerPerson: 150, unit: "ml", aisle: "Crèmerie" },
                { ingredient: "Œufs", qtyPerPerson: 1, unit: "pièce", aisle: "Crèmerie" },
              ],
            },
          },
          {
            name: "Snacks & en-cas",
            icon: "🍪",
            items: {
              create: [
                { ingredient: "Barres céréales", qtyPerPerson: 2, unit: "pièce", aisle: "Épicerie sucrée" },
                { ingredient: "Pommes", qtyPerPerson: 1, unit: "pièce", aisle: "Fruits & légumes" },
              ],
            },
          },
          {
            name: "Apéro",
            icon: "🍷",
            items: {
              create: [
                { ingredient: "Chips", qtyTotal: 3, unit: "paquet", aisle: "Épicerie salée" },
                { ingredient: "Saucisson", qtyTotal: 2, unit: "pièce", aisle: "Boucherie" },
                { ingredient: "Vin rouge", qtyTotal: 4, unit: "bouteille", aisle: "Boissons" },
              ],
            },
          },
          {
            name: "Boissons",
            icon: "🥤",
            items: {
              create: [
                { ingredient: "Eau plate", qtyPerPerson: 1.5, unit: "L", aisle: "Boissons" },
              ],
            },
          },
        ],
      },
      meals: {
        create: [
          {
            day: days[0],
            type: "DINNER",
            name: "Pâtes carbonara",
            cookId: byName["Bruno"],
            items: {
              create: [
                { ingredient: "Pâtes", qtyPerPerson: 100, unit: "g", aisle: "Épicerie salée" },
                { ingredient: "Lardons", qtyPerPerson: 80, unit: "g", aisle: "Boucherie" },
                { ingredient: "Œufs", qtyPerPerson: 1, unit: "pièce", aisle: "Crèmerie" },
                { ingredient: "Parmesan", qtyPerPerson: 20, unit: "g", aisle: "Crèmerie" },
              ],
            },
          },
          {
            day: days[1],
            type: "LUNCH",
            name: "Salade niçoise",
            cookId: byName["Camille"],
            items: {
              create: [
                { ingredient: "Tomates", qtyPerPerson: 1, unit: "pièce", aisle: "Fruits & légumes" },
                { ingredient: "Œufs", qtyPerPerson: 1, unit: "pièce", aisle: "Crèmerie" },
                { ingredient: "Thon en boîte", qtyPerPerson: 50, unit: "g", aisle: "Épicerie salée" },
                { ingredient: "Olives", qtyPerPerson: 30, unit: "g", aisle: "Épicerie salée" },
              ],
            },
          },
          {
            day: days[1],
            type: "DINNER",
            name: "Curry de légumes",
            notes: "végé",
            cookId: byName["Alice"],
            items: {
              create: [
                { ingredient: "Riz basmati", qtyPerPerson: 80, unit: "g", aisle: "Épicerie salée" },
                { ingredient: "Lait de coco", qtyPerPerson: 100, unit: "ml", aisle: "Épicerie salée" },
                { ingredient: "Courgettes", qtyPerPerson: 1, unit: "pièce", aisle: "Fruits & légumes" },
              ],
            },
          },
          {
            day: days[2],
            type: "DINNER",
            name: "Poisson grillé",
            cookId: byName["Damien"],
            items: {
              create: [
                { ingredient: "Filet de cabillaud", qtyPerPerson: 150, unit: "g", aisle: "Poissonnerie" },
                { ingredient: "Pommes de terre", qtyPerPerson: 200, unit: "g", aisle: "Fruits & légumes" },
                { ingredient: "Citron", qtyPerPerson: 0.5, unit: "pièce", aisle: "Fruits & légumes" },
              ],
            },
          },
        ],
      },
    },
  });

  console.log(`✅ Sortie de démo créée : http://localhost:3000/t/${trip.slug}`);
}

main()
  .catch((e) => {
    console.error(e);
    process.exit(1);
  })
  .finally(async () => {
    await prisma.$disconnect();
  });
