# Avitaillement — contexte projet

Application web pour préparer l'avitaillement (provisions) d'une sortie en
voilier. Permet de gérer les participants, planifier les repas, voter, et
générer une liste de courses agrégée.

## Stack

- **Framework** : Next.js 14 (App Router, TypeScript)
- **Base de données** : SQLite via Prisma ORM (fichier `prisma/dev.db`)
- **Styling** : Tailwind CSS (palette `sea` en bleu marine)
- **Pas d'auth** : chaque sortie a un slug + lien partageable (`/t/<slug>`)
  ; n'importe qui avec le lien peut éditer et voter

## Modèle de données (Prisma)

- `Trip` : sortie (slug unique, dates de début/fin)
- `Participant` : nom + restrictions alimentaires (texte libre)
- `Attendance` : présence d'un participant par jour (jours non contigus OK)
- `Meal` : repas planifié (jour + LUNCH/DINNER + nom + notes)
- `MealItem` : ingrédient d'un repas, **quantité par personne** + unité + rayon
- `Category` : catégorie sans planning par jour (petit-déj, snacks, apéro, boissons…)
- `CategoryItem` : produit dans une catégorie. Soit `qtyPerPerson` (multiplié
  par nb participants présents au moins 1 jour), soit `qtyTotal` (quantité fixe)
- `Vote` : polymorphe (cible = `Meal` ou `CategoryItem`), valeur dans {-1, 0, 1}.
  Contrainte unique sur `(participant, meal)` et `(participant, categoryItem)`.

## Fonctionnalités clés

1. **Création de sortie** depuis la page d'accueil (`/`) : génère un slug et
   redirige vers `/t/<slug>`.
2. **Onglet Participants** : ajouter/supprimer, cocher les jours de présence,
   noter régime alimentaire.
3. **Onglet Repas** : grille par jour avec déjeuner et dîner, ajout
   d'ingrédients (quantité/personne + unité + rayon), votes 👍 / 👎.
4. **Onglet Catégories** : listes type petit-déj/snacks. Quantité par personne
   ou fixe. Votes 👍 / 👎 sur chaque produit.
5. **Onglet Liste de courses** : agrégation auto, regroupée par rayon.
   Quantités calculées en fonction des présences quotidiennes pour les
   `MealItem`, et du nombre total de participants pour les `CategoryItem`
   en `qtyPerPerson`.

## Commandes

- `npm run dev` — serveur de dev (port 3000)
- `npm run db:push` — synchronise le schéma Prisma vers SQLite
- `npm run db:seed` — données d'exemple (sortie de démo + ingrédients)
- `npm run build` — build de prod (génère client Prisma + migrations)

## Déploiement local (pour tester)

Prérequis : **Node.js ≥ 18** (testé avec Node 22) et npm.

### Première installation

```bash
# 1. Cloner et entrer dans le projet
git clone <url-du-repo> avitaillement
cd avitaillement

# 2. Copier le fichier d'environnement
cp .env.example .env
# (par défaut DATABASE_URL="file:./dev.db" — pas besoin de modifier)

# 3. Installer les dépendances (le postinstall génère le client Prisma)
npm install

# 4. Créer la base SQLite + appliquer le schéma
npm run db:push

# 5. (optionnel) Charger des données d'exemple
npm run db:seed

# 6. Lancer le serveur de développement
npm run dev
```

L'application est accessible sur http://localhost:3000 .

- La page d'accueil permet de créer une nouvelle sortie.
- Chaque sortie a une URL stable de la forme `/t/<slug>` à partager avec
  l'équipage.
- Si tu lances `db:seed`, une sortie de démo est dispo sur `/t/demo-bretagne`.

### Mettre à jour après un `git pull`

```bash
npm install         # au cas où des deps ont changé
npx prisma migrate deploy   # applique les nouvelles migrations
# si erreur P3005 (DB créée avec db:push sans historique de migrations) :
#   → soit `rm prisma/dev.db && npx prisma migrate deploy && npm run db:seed`
#   → soit `npm run db:push` qui force la synchro sans toucher à l'historique
npx prisma generate
```

### Réinitialiser la base

```bash
rm prisma/dev.db prisma/dev.db-journal 2>/dev/null
npx prisma migrate deploy
npm run db:seed   # optionnel
```

### Build de production en local

```bash
npm run build
npm start
```

### Dépannage

- **Erreur "Module @prisma/client did not initialize"** : lance
  `npx prisma generate` puis relance `npm run dev`.
- **Erreur de migration** : supprime `prisma/dev.db` et relance `npm run db:push`.
- **Le port 3000 est occupé** : `npm run dev -- -p 3001`.

## Branches

Travail sur `claude/sailing-provisioning-app-8mxrZ`.

## Version PHP (sous-dossier `php/`)

Une réécriture complète **en PHP + SQLite (PDO)** vit dans `php/` pour le
déploiement sur hébergement OVH mutualisé (FTP-only, pas de Node.js). Voir
`php/README.md` pour les instructions de déploiement détaillées.

- Front controller : `php/index.php` (router + dispatcher d'actions POST)
- DB SQLite auto-créée dans `php/data/avitaillement.sqlite` à la 1re visite
  (migrations idempotentes dans `lib/db.php` : `Purchased`, colonnes owner)
- Vues PHP avec Tailwind via CDN
- JS minimal pour "Je suis" / présence / achats (AJAX)
- Token CSRF via session PHP sur tous les formulaires
- Test local : `cd php && php seed.php && php -S 127.0.0.1:8000 router.php`

### Accès (version PHP uniquement)

- **Organisateur** : reconnu par cookie (`avit_owner_<slug>` = `ownerToken`),
  posé à la création, via le lien admin `/t/<slug>/admin/<token>`, ou via PIN
  (`ownerPinHash`, `password_hash`) sur `/t/<slug>/admin`.
- **Équipage** (lien `/t/<slug>`) : contenu seulement (repas, produits,
  cuisinier, achats, sa propre présence/régime).
- Frontière « structure (orga) vs contenu (équipage) » vérifiée **côté serveur**
  via `requireOwnerBySlug()` dans `lib/actions.php`.
- **Pas de votes** : la fonctionnalité a été retirée de la version PHP.

> La version Next.js (racine) n'a PAS l'auth ni le retrait des votes : les deux
> implémentations sont indépendantes. La version PHP est celle déployée/à jour.

## Conventions

- Pas d'auth, pas de comptes : tout est public via le slug. Les "votes" sont
  associés à un `Participant` choisi via un sélecteur "Je suis…" en haut de
  page (stocké en `localStorage` côté client).
- Server Actions Next.js pour toutes les mutations ; pas d'API REST séparée.
- Tous les libellés en français.
