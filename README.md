# OuiDay

Invitations de mariage numériques pour le Togo : une invitation animée au nom de chaque invité, envoyée sur WhatsApp, les réponses suivies en direct, et l'accueil des invités le jour J grâce à un billet QR code.

## Fonctionnalités

**Pour les invités** (sans compte, par un lien personnel `/i/{jeton}`)
- Invitation animée : 4 thèmes, 3 styles (défilement, stories, livret), couleurs personnalisées, musique.
- Réponse par événement (dot, mairie, église, réception), accompagnants avec leurs prénoms, mot pour les mariés.
- Billet d'entrée QR code (page et PDF), « billet personnel, ne pas transférer ».
- Français ou anglais (choix des mariés, ou de l'invité en haut de la page).
- Bouton « Suivre en direct » (Zoom, YouTube) sur les moments retransmis, livre d'or, album photo partagé.
- Après le mariage, l'invitation se transforme : remerciements et album.

**Pour les mariés** (`/mon-mariage`)
- Fiche de l'invitation modifiable par le couple lui-même (textes, thème, programme, photo, musique).
- Invités : ajout, import Excel, export (une colonne par événement), corbeille de 30 jours.
- Envoi en série sur WhatsApp : invitations, relances des retardataires, remerciements.
- Notifications à chaque réponse (cloche et e-mail, ou un récapitulatif chaque soir).
- Liens transférés détectés (ouverts sur plusieurs téléphones) et nouveau lien en un geste.
- Plan de tables visuel, jour J en direct, album photo (modération, téléchargement ZIP, QR code des tables).
- Formules et paiement Mobile Money.

**Le jour J** (`/accueil/{clé}` + code PIN, sans compte)
- Scan des billets avec un simple téléphone, plusieurs téléphones en même temps.
- Mode hors ligne : la liste des invités est gardée sur le téléphone, les entrées sont envoyées au retour du réseau.
- Accès mémorisé 36 heures sur le téléphone.

**Organisateurs de mariages** (`/organisateur`) : tous leurs mariages au même endroit, création des accès des couples.

**Admin** (`/admin`) : tous les mariages, formules, chiffre d'affaires, mise hors ligne, formule activée à la main (paiement en espèces).

## Installation (Windows, développement)

Prérequis : PHP 8.4 (`C:\php84`), Composer, Node.js, MySQL (XAMPP).

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Pour montrer le site depuis ce PC : double-cliquer sur `partager.bat` (tunnel Cloudflare temporaire).

Tâches planifiées (récapitulatif du soir aux mariés, vidage de la corbeille) : lancer `php artisan schedule:work` en développement, ou une tâche cron `php artisan schedule:run` chaque minute en production.

## Réglages importants (`.env`)

| Clé | Rôle |
| --- | --- |
| `OUIDAY_PRICE_ESSENTIEL`, `_PREMIUM`, `_PRESTIGE` | Prix des formules en FCFA |
| `OUIDAY_TRIAL_MAX_GUESTS` | Invitations autorisées pendant l'essai |
| `OUIDAY_PAYMENT_PROVIDER` | `simulation` (aucun débit) ou `fedapay` |
| `FEDAPAY_SECRET_KEY`, `FEDAPAY_ENVIRONMENT` | Clé FedaPay, `sandbox` puis `live` |
| `MAIL_MAILER`, `MAIL_HOST`... | Envoi des e-mails aux mariés (`log` en développement) |
| `TRUSTED_PROXIES` | Proxys de confiance en production (Cloudflare, hébergeur) |

Le reste des réglages propres à OuiDay est dans `config/ouiday.php`.

## Avant la mise en ligne

1. Renseigner un vrai serveur d'e-mails (`MAIL_*`) et une adresse d'expéditeur.
2. Ouvrir un compte FedaPay, tester en `sandbox`, puis passer `OUIDAY_PAYMENT_PROVIDER=fedapay` et `FEDAPAY_ENVIRONMENT=live`.
3. Définir `TRUSTED_PROXIES` selon l'hébergeur.
4. Activer le planificateur de tâches (cron).

## Tests

```sh
php artisan test --compact
```
