# Avitaillement — version PHP (déployable sur OVH mutualisé)

Réécriture en PHP + SQLite de l'application Next.js, conçue pour tourner sur
n'importe quel hébergement mutualisé OVH (FTP + Apache + PHP). Aucune commande
shell n'est requise sur le serveur.

## Prérequis serveur

- PHP **≥ 8.1** (testé avec 8.4)
- Extensions : `pdo_sqlite`, `sqlite3` (activées par défaut chez OVH)
- Apache avec **`mod_rewrite`** (activé par défaut chez OVH)
- Pas de SSH nécessaire

> Sur le manager OVH, dans l'onglet *Hébergements → Multisite*, vérifie que la
> version PHP de ton domaine est ≥ 8.1.

## Déploiement chez OVH (FTP)

1. **Connecte-toi en FTP** au serveur OVH (FileZilla, Cyberduck, etc.) avec les
   identifiants du manager (FTP host : `ftp.cluster0XX.hosting.ovh.net`).
2. **Va dans le dossier `www/`** (= racine publique de ton domaine).
3. **Upload tout le contenu du dossier `php/`** de ce dépôt :

   ```
   www/
   ├── .htaccess
   ├── index.php
   ├── seed.php
   ├── router.php           (utilisé seulement en local, sans danger)
   ├── lib/
   ├── views/
   ├── public/
   └── data/                ← restera vide jusqu'à la 1re visite
   ```

4. **Ouvre `https://ton-domaine.tld/`** dans ton navigateur.
   À la première visite, l'app crée automatiquement la base SQLite dans
   `data/avitaillement.sqlite`. Tu peux commencer à créer une sortie.

5. **(Optionnel) Charger les données de démo** :
   - Ouvre `https://ton-domaine.tld/seed.php` une fois.
     ⚠️ Ça réinitialise la sortie `demo-bretagne` à chaque appel.
   - Pour la sécurité, supprime `seed.php` du serveur après usage si tu n'en
     as plus besoin.

### Si tu déploies dans un sous-dossier

Si l'app doit vivre sur `https://ton-domaine.tld/avitaillement/` plutôt qu'à
la racine, upload le contenu de `php/` dans `www/avitaillement/`. Le code
détecte automatiquement le préfixe d'URL — rien à configurer.

## Sauvegarde / restauration

La base est un **simple fichier** : `data/avitaillement.sqlite`. Pour
sauvegarder, télécharge ce fichier en FTP. Pour restaurer, écrase-le.

## Accès & rôles

Deux niveaux d'accès, sans création de compte :

- **Organisateur** (le créateur) : tous les droits. Il est reconnu via un
  **cookie** posé à la création. Il dispose aussi d'un **lien admin secret**
  (`/t/<slug>/admin/<token>`) et, optionnellement, d'un **code PIN** pour
  récupérer son rôle sur un autre appareil (`/t/<slug>/admin`).
- **Équipage** (lien partagé `/t/<slug>`) : peut compléter les **repas** et les
  **produits**, assigner le **cuisinier**, **cocher les achats**, et éditer
  **sa propre** présence/régime. Ne peut pas toucher aux dates, aux
  participants, aux catégories (les bacs) ni supprimer la sortie.

Répartition « structure (organisateur) vs contenu (équipage) » appliquée
**côté serveur** (les actions sensibles renvoient 403 sans le cookie admin).

> La restriction « éditer seulement sa propre présence » est appliquée côté
> interface (identité = sélecteur « Je suis », stockée dans le navigateur).
> Ce n'est pas une barrière forte ; pour une séparation stricte il faudrait un
> lien individuel par participant.

### Sortie créée avant l'ajout des accès

Les anciennes sorties n'ont pas de PIN : la page `/t/<slug>/admin` affiche un
bouton « Je suis l'organisateur » pour réclamer le rôle. Définis ensuite un PIN
pour verrouiller. Tant qu'aucun PIN n'est posé, la sortie reste réclamable.

## Sécurité

- Token CSRF sur tous les formulaires (session PHP).
- Le dossier `data/` est interdit d'accès web via `.htaccess` (`Require all
  denied`) et l'extension `.sqlite` est bloquée globalement.
- Le `ownerToken` et le hash du PIN (`password_hash`) ne sont jamais exposés à
  l'équipage. Active **HTTPS** sur ton domaine (cookie marqué `secure`).

## Test local

```bash
cd php
php seed.php                                  # initialise la DB + démo
php -S 127.0.0.1:8000 router.php              # serveur local
# → http://127.0.0.1:8000/
```

## Réinitialiser la base

Supprime simplement le fichier `data/avitaillement.sqlite` (en FTP ou en local).
La prochaine visite de l'app le recréera vide.

## Différences avec la version Next.js

Fonctionnellement équivalent : participants + présence par jour, repas
planifiés (déjeuner/dîner) avec ingrédients par personne, catégories
(petit-déj, snacks, apéro, boissons) avec quantité par personne ou totale,
votes 👍/👎, cuisinier par repas, liste de courses agrégée groupée par rayon.

Le seul comportement légèrement différent : Tailwind est chargé via CDN (pas
de build), donc une connexion internet est nécessaire au premier chargement
chez le visiteur (puis cache navigateur).
