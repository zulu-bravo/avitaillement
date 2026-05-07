import Link from "next/link";
import { notFound } from "next/navigation";
import { prisma } from "@/lib/db";
import { MeSelector } from "@/components/MeSelector";
import { ShareLink } from "@/components/ShareLink";

export default async function TripLayout({
  params,
  children,
}: {
  params: { slug: string };
  children: React.ReactNode;
}) {
  const trip = await prisma.trip.findUnique({
    where: { slug: params.slug },
    include: {
      participants: { select: { id: true, name: true }, orderBy: { name: "asc" } },
    },
  });
  if (!trip) notFound();

  const tabs = [
    { href: `/t/${trip.slug}`, label: "Accueil" },
    { href: `/t/${trip.slug}/participants`, label: "Équipage" },
    { href: `/t/${trip.slug}/repas`, label: "Repas" },
    { href: `/t/${trip.slug}/categories`, label: "Catégories" },
    { href: `/t/${trip.slug}/courses`, label: "Liste de courses" },
  ];

  return (
    <div className="min-h-screen">
      <header className="border-b border-sea-200 bg-white">
        <div className="mx-auto max-w-6xl px-4 py-3 flex flex-wrap items-center justify-between gap-3">
          <div>
            <Link href="/" className="text-xs text-sea-600 hover:underline">⛵ Avitaillement</Link>
            <h1 className="text-xl font-bold text-sea-800">{trip.name}</h1>
            <p className="text-xs text-sea-600">
              {trip.startDate.toISOString().slice(0, 10)} → {trip.endDate.toISOString().slice(0, 10)}
            </p>
          </div>
          <div className="flex items-center gap-3">
            <MeSelector slug={trip.slug} participants={trip.participants} />
            <ShareLink slug={trip.slug} />
          </div>
        </div>
        <nav className="mx-auto max-w-6xl px-4 flex gap-1 overflow-x-auto">
          {tabs.map((t) => (
            <Link
              key={t.href}
              href={t.href}
              className="px-3 py-2 text-sm font-medium text-sea-700 border-b-2 border-transparent hover:border-sea-400 whitespace-nowrap"
            >
              {t.label}
            </Link>
          ))}
        </nav>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-6">{children}</main>
    </div>
  );
}
