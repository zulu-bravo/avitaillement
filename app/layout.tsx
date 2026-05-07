import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "Avitaillement",
  description: "Préparez l'avitaillement de votre prochaine sortie en voilier",
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="fr">
      <body className="min-h-screen">{children}</body>
    </html>
  );
}
