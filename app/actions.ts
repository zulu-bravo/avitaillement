"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { prisma } from "@/lib/db";
import { randomSlug, slugify } from "@/lib/utils";

function parseDay(value: string): Date {
  // value is YYYY-MM-DD; store as UTC midnight
  const [y, m, d] = value.split("-").map(Number);
  return new Date(Date.UTC(y, m - 1, d));
}

export async function createTrip(formData: FormData) {
  const name = String(formData.get("name") ?? "").trim() || "Sortie sans nom";
  const startStr = String(formData.get("startDate") ?? "");
  const endStr = String(formData.get("endDate") ?? "");
  if (!startStr || !endStr) throw new Error("Dates requises");

  const startDate = parseDay(startStr);
  const endDate = parseDay(endStr);
  if (endDate < startDate) throw new Error("La date de fin doit être après la date de début");

  let base = slugify(name) || "sortie";
  let slug = `${base}-${randomSlug().split("-").pop()}`;
  // ensure unique
  for (let i = 0; i < 5; i++) {
    const exists = await prisma.trip.findUnique({ where: { slug } });
    if (!exists) break;
    slug = `${base}-${randomSlug().split("-").pop()}`;
  }

  const trip = await prisma.trip.create({
    data: {
      slug,
      name,
      startDate,
      endDate,
      categories: {
        create: [
          { name: "Petit-déjeuner", icon: "🥐" },
          { name: "Snacks & en-cas", icon: "🍪" },
          { name: "Apéro", icon: "🍷" },
          { name: "Boissons", icon: "🥤" },
        ],
      },
    },
  });

  redirect(`/t/${trip.slug}`);
}

async function tripIdFromSlug(slug: string) {
  const t = await prisma.trip.findUnique({ where: { slug }, select: { id: true } });
  if (!t) throw new Error("Sortie introuvable");
  return t.id;
}

// --- Participants -----------------------------------------------------------

export async function addParticipant(slug: string, formData: FormData) {
  const name = String(formData.get("name") ?? "").trim();
  if (!name) return;
  const tripId = await tripIdFromSlug(slug);
  const trip = await prisma.trip.findUnique({ where: { id: tripId } });
  if (!trip) return;

  // par défaut, présent tous les jours
  const days: Date[] = [];
  const cur = new Date(trip.startDate);
  while (cur.getTime() <= trip.endDate.getTime()) {
    days.push(new Date(cur));
    cur.setUTCDate(cur.getUTCDate() + 1);
  }

  await prisma.participant.create({
    data: {
      tripId,
      name,
      diet: String(formData.get("diet") ?? "").trim() || null,
      attendance: { create: days.map((d) => ({ day: d })) },
    },
  });
  revalidatePath(`/t/${slug}`);
}

export async function removeParticipant(slug: string, participantId: string) {
  await prisma.participant.delete({ where: { id: participantId } });
  revalidatePath(`/t/${slug}`);
}

export async function updateParticipantDiet(slug: string, participantId: string, diet: string) {
  await prisma.participant.update({
    where: { id: participantId },
    data: { diet: diet.trim() || null },
  });
  revalidatePath(`/t/${slug}`);
}

export async function toggleAttendance(slug: string, participantId: string, dayIso: string, present: boolean) {
  const day = new Date(dayIso);
  if (present) {
    await prisma.attendance.upsert({
      where: { participantId_day: { participantId, day } },
      update: {},
      create: { participantId, day },
    });
  } else {
    await prisma.attendance
      .delete({ where: { participantId_day: { participantId, day } } })
      .catch(() => {});
  }
  revalidatePath(`/t/${slug}`);
}

// --- Meals ------------------------------------------------------------------

export async function addMeal(slug: string, formData: FormData) {
  const tripId = await tripIdFromSlug(slug);
  const dayStr = String(formData.get("day") ?? "");
  const type = String(formData.get("type") ?? "");
  const name = String(formData.get("name") ?? "").trim();
  if (!dayStr || !type || !name) return;

  await prisma.meal.create({
    data: {
      tripId,
      day: parseDay(dayStr),
      type,
      name,
      notes: String(formData.get("notes") ?? "").trim() || null,
      cookId: String(formData.get("cookId") ?? "").trim() || null,
    },
  });
  revalidatePath(`/t/${slug}`);
}

export async function removeMeal(slug: string, mealId: string) {
  await prisma.meal.delete({ where: { id: mealId } });
  revalidatePath(`/t/${slug}`);
}

export async function updateMealCook(slug: string, mealId: string, cookId: string) {
  await prisma.meal.update({
    where: { id: mealId },
    data: { cookId: cookId.trim() || null },
  });
  revalidatePath(`/t/${slug}`);
}

export async function addMealItem(slug: string, mealId: string, formData: FormData) {
  const ingredient = String(formData.get("ingredient") ?? "").trim();
  if (!ingredient) return;
  const qtyPerPerson = Number(formData.get("qtyPerPerson") ?? 0);
  const unit = String(formData.get("unit") ?? "g");
  const aisle = String(formData.get("aisle") ?? "Autre");
  await prisma.mealItem.create({
    data: { mealId, ingredient, qtyPerPerson, unit, aisle },
  });
  revalidatePath(`/t/${slug}`);
}

export async function removeMealItem(slug: string, itemId: string) {
  await prisma.mealItem.delete({ where: { id: itemId } });
  revalidatePath(`/t/${slug}`);
}

// --- Categories -------------------------------------------------------------

export async function addCategory(slug: string, formData: FormData) {
  const tripId = await tripIdFromSlug(slug);
  const name = String(formData.get("name") ?? "").trim();
  if (!name) return;
  await prisma.category.create({
    data: { tripId, name, icon: String(formData.get("icon") ?? "") || null },
  });
  revalidatePath(`/t/${slug}`);
}

export async function removeCategory(slug: string, categoryId: string) {
  await prisma.category.delete({ where: { id: categoryId } });
  revalidatePath(`/t/${slug}`);
}

export async function addCategoryItem(slug: string, categoryId: string, formData: FormData) {
  const ingredient = String(formData.get("ingredient") ?? "").trim();
  if (!ingredient) return;
  const mode = String(formData.get("mode") ?? "perPerson");
  const qty = Number(formData.get("qty") ?? 0);
  await prisma.categoryItem.create({
    data: {
      categoryId,
      ingredient,
      qtyPerPerson: mode === "perPerson" ? qty : null,
      qtyTotal: mode === "perPerson" ? null : qty,
      unit: String(formData.get("unit") ?? "pièce"),
      aisle: String(formData.get("aisle") ?? "Autre"),
    },
  });
  revalidatePath(`/t/${slug}`);
}

export async function removeCategoryItem(slug: string, itemId: string) {
  await prisma.categoryItem.delete({ where: { id: itemId } });
  revalidatePath(`/t/${slug}`);
}

// --- Votes ------------------------------------------------------------------

export async function voteMeal(slug: string, participantId: string, mealId: string, value: number) {
  if (!participantId) return;
  await prisma.vote.upsert({
    where: { participantId_mealId: { participantId, mealId } },
    update: { value },
    create: { participantId, mealId, value },
  });
  revalidatePath(`/t/${slug}`);
}

export async function voteCategoryItem(
  slug: string,
  participantId: string,
  categoryItemId: string,
  value: number,
) {
  if (!participantId) return;
  await prisma.vote.upsert({
    where: { participantId_categoryItemId: { participantId, categoryItemId } },
    update: { value },
    create: { participantId, categoryItemId, value },
  });
  revalidatePath(`/t/${slug}`);
}
