# Cartes surprises : référence du projet

Document de référence pour la nouvelle offre « Cartes surprises » (anniversaire et nouvel an).
Branche : `feature/cartes-surprises`.

**Règle d'or : ne rien casser de la partie mariage.** Les cartes surprises vivent dans leurs propres tables, routes, contrôleurs, vues et scripts. Elles ne touchent aux fichiers existants qu'à quatre endroits : la page d'accueil (deux grandes cartes en haut), le menu admin (nouvel onglet), `routes/web.php` (nouveaux groupes de routes) et `vite.config.js` (nouvelle entrée JS).

Rappels de style :
- Aucun emoji dans les textes du site. Les emojis des specs ci-dessous (cadenas, sablier, appareil photo…) sont remplacés par des icônes SVG fines (trait `currentColor`), comme sur le reste du site.
- Aucune mention d'outil d'IA dans le code livré, les textes ou les commits.

---

## Sommaire

1. [Principe](#1-principe)
2. [Parcours client](#2-parcours-client)
3. [Expérience de la carte](#3-expérience-de-la-carte)
4. [Paiement](#4-paiement)
5. [Après validation](#5-après-validation)
6. [Ambassadeurs](#6-ambassadeurs)
7. [Admin](#7-admin)
8. [Contraintes](#8-contraintes)
9. [Architecture proposée](#9-architecture-proposée-à-valider)
10. [Schéma de base de données](#10-schéma-de-base-de-données-à-valider)
11. [Décisions validées](#11-décisions-validées)
12. [Plan de la journée](#12-plan-de-la-journée)

---

## 1. Principe

- Une personne crée elle-même une carte animée pour un(e) ami(e) : **anniversaire** ou **nouvel an**.
- Elle paie, puis reçoit un **lien unique** à envoyer.
- Surprise à deux : seuls l'expéditeur et le destinataire la voient.
- Pas de compte, pas de mot de passe : tout passe par des liens secrets.

## 2. Parcours client

### 2.1 Entrée
- **Accueil (`/`)** : deux grandes cartes en haut de la page : « Invitation de mariage » / « Carte surprise ». Le reste de la page mariage ne change pas.
- **Page dédiée `/surprise`** avec sa propre présentation (démo animée, prix, offre de lancement).
- Le lien `/surprise?code=XXXX` applique automatiquement le code promo (mémorisé pour tout le parcours).

### 2.2 Création
1. Choix de l'occasion : **Anniversaire** / **Nouvel an**.
2. Choix du thème (au départ un seul : « Ciel de Lomé »).
3. Création en mode conversation, **une question par écran** :
   - Prénom du destinataire (obligatoire)
   - Âge = nombre de bougies (obligatoire pour un anniversaire, sans objet pour le nouvel an)
   - Où vit ton ami(e) ? (fuseau horaire, Togo par défaut)
   - Date et heure d'ouverture (obligatoire), dans le fuseau du destinataire
   - Étapes **facultatives**, chacune avec un bouton « Passer » :
     - Photos
     - Message : tapé **ou** écrit au doigt
     - Vocal
     - Quiz : 3 questions
     - Cadeau
   - Ton prénom (« de la part de » ; il sert aussi au code ambassadeur)
4. **Brouillon sauvegardé automatiquement** à chaque réponse.
5. **Aperçu complet** de la carte avec un filigrane « OuiDay ».
6. Paiement (section 4).

## 3. Expérience de la carte

Objectif : **elle doit choquer, du jamais vu, pas un template basique.**

### 3.1 Thème 1 : « Ciel de Lomé »
- Nuit étoilée, navigation à 360° avec le gyroscope (glisser du doigt si pas de gyroscope).
- Le prénom se forme en étoiles.
- Chaque souvenir / photo est une étoile.

### 3.2 Modules (étapes de la carte)
| Module | Comportement |
|---|---|
| Lien verrouillé | « Reviens le JJ/MM à minuit » + icône cadenas + compte à rebours. Le contenu n'est pas envoyé au téléphone avant l'heure. |
| Nouvel an | Compte à rebours puis feux d'artifice. Secouer le téléphone relance les feux ; vibration sur Android. |
| Bougies | À souffler pour de vrai (micro, Web Audio API, détection du souffle). **Plan B obligatoire** : micro refusé ou non pris en charge → on touche les bougies. **Ne doit jamais planter.** |
| Ballons photos | Bougent quand on penche le téléphone ; on les éclate pour révéler les photos. |
| Message manuscrit | Rejoué trait par trait (ou message tapé qui s'écrit). |
| Quiz « Tu te souviens ? » | 3 questions ; débloque le cadeau. |
| Cadeau | Boîte à secouer qui libère un ticket (« Bon pour : soirée ciné samedi 20h ») avec bouton « J'accepte ». Sans cadeau : juste des confettis. |
| Vocal caché | Joué à la fin. |
| Réponse vocale | Le destinataire enregistre une réponse à la fin. |
| Fin | Bouton « Crée la tienne » sur chaque carte. |

### 3.3 Unicité
Couleurs et détails générés à partir du **prénom + date** : aucune carte identique (même prénom et même date donnent toujours le même rendu, deux cartes différentes ne se ressemblent jamais).

### 3.4 Thèmes à venir
- « Lettre scellée » : sceau de cire, papier 3D, pop-up.
- « Monde miniature » : pâte à modeler 3D.

## 4. Paiement

Pas d'agrégateur : **Flooz et T-Money uniquement**, envoi direct sur le numéro de OuiDay.

### 4.1 Prix
| Période | Sans code | Avec code |
|---|---|---|
| Lancement (jusqu'au 31 janvier 2027 inclus) | 500 F | **250 F** (500 F barré + compte à rebours de fin d'offre) |
| Après le lancement | 500 F | 400 F |

### 4.2 Déclaration du paiement
Le client envoie l'argent puis saisit :
- ID de transaction (obligatoire)
- Numéro payeur (obligatoire)
- Réseau : Flooz / T-Money (obligatoire)
- Capture du SMS (**facultative**), avec le message « Ajoutez la capture du SMS, votre carte sera validée plus vite » (icône appareil photo) et une image d'exemple montrant où trouver l'ID dans le SMS.

### 4.3 Attente
- Page « Vérification en cours » (icône sablier) : « validation en général sous 30 min, entre 7h et 22h ».
- Mise à jour automatique (interrogation légère du serveur toutes les ~20 s, pas de WebSocket).
- Après **2 h** sans validation : bouton « Me contacter » vers le WhatsApp Business de OuiDay avec un message pré-rempli (référence de la carte, ID de transaction).

### 4.4 Règles
- Admin : **Valider** ou **Refuser avec motif** :
  - ID introuvable → le client peut corriger l'ID ;
  - Montant incorrect → indiquer le montant reçu et ce qui manque.
- Un ID de transaction ne peut servir **qu'une seule fois** (refus automatique).
- **3 refus** pour un même numéro → blocage + « Contactez-nous sur WhatsApp ».
- Bouton « J'ai déjà payé » pour retrouver sa carte.
- Statut « À rembourser » pour les doubles paiements.

### 4.5 Fonctionnement retenu (bloc 4)
- **Montant incorrect** : l'admin saisit le montant reçu. Cet argent est inscrit dans l'historique (ligne « paiement » au statut `partial`) et son ID reste réservé. Le client voit « Nous avons reçu X F, il manque Y F », envoie ce qui manque et déclare le nouvel ID ; le paiement attendu est alors de Y F.
- **ID déjà utilisé** : refus immédiat à la déclaration, gardé comme tentative refusée (il compte dans les 3 refus).
- **Prix figé** au premier paiement déclaré : le code ne peut plus être changé ensuite, et un client qui corrige son ID après le 31 janvier garde le prix de lancement.
- **Commission** écrite dans l'historique au moment de la validation, jamais si le numéro payeur est celui de l'ambassadeur.
- **Déblocage** : les refus ne comptent qu'à partir du dernier déblocage.
- Un premier écran admin (paiements en attente, Valider / Refuser) est livré dès ce bloc pour pouvoir encaisser ; l'admin complet reste au bloc 7.

## 5. Après validation

- Deux liens :
  - **lien cadeau** (à envoyer au destinataire) ;
  - **lien privé de suivi** (pour l'expéditeur uniquement).
- Boutons « Copier » et « M'envoyer sur WhatsApp » (lien `wa.me`, gratuit, aucune API WhatsApp payante).
- « Mes cartes » mémorisé dans le navigateur (`localStorage`).
- Page de suivi : carte ouverte (heure), bougies soufflées, score du quiz, cadeau accepté, réponse vocale à écouter.
- Modification possible **tant que la carte n'a pas été ouverte**.

## 6. Ambassadeurs

- Chaque acheteur devient ambassadeur automatiquement et reçoit un code (ex. `KOFI50`).
- Avec un code :
  - lancement : le client paie 250 F, l'ambassadeur gagne **100 F**, OuiDay garde 150 F ;
  - après le lancement : le client paie 400 F, l'ambassadeur gagne **100 F**, OuiDay garde 300 F.
- Interdit d'utiliser son propre code (même numéro).
- La commission n'est comptée **qu'à la validation** du paiement par l'admin.
- Espace ambassadeur par lien privé : code, ventes, solde, Top 3 de la semaine, bouton « Demander un retrait » dès **1 000 F**.
- Le retrait est payé à la main (Flooz / T-Money) par l'admin, qui clique ensuite « Payé ».

## 7. Admin

Dans l'admin existant, nouvel onglet **« Cartes surprises »** :
- Paiements en attente : validation / refus.
- Tableau de bord financier filtrable (jour / semaine / mois) : encaissé, dû aux ambassadeurs, payé aux ambassadeurs, gain net, à rembourser, nombre de cartes (anniversaire / nouvel an, avec / sans code).
- Historique de **tous** les mouvements d'argent : date, type, montant, numéro, réseau, ID, statut. **Une ligne n'est jamais supprimée** : on ajoute une ligne de correction.
- Classement des ambassadeurs.
- Export Excel.
- Pour chaque envoi WhatsApp depuis l'admin : **deux boutons** « WhatsApp » et « WA Business » (lien `intent://` Android avec le paquet `com.whatsapp` ou `com.whatsapp.w4b`). Choix à chaque fois, rien n'est mémorisé.

## 8. Contraintes

- **Zéro dépense supplémentaire** : aucune API payante, aucun service externe.
- Doit marcher sur **Android bas de gamme** (Tecno, Itel) et dans le **navigateur intégré de WhatsApp**.
- Pages légales : politique de confidentialité + conditions d'utilisation (textes fournis par le gérant).

---

## 9. Architecture proposée (à valider)

### 9.1 Existant
- Laravel 13, PHP 8.4, MySQL, hébergement Hostinger mutualisé (cron horaire, pas de worker permanent, pas de WebSocket).
- Front : Blade + Alpine.js + Tailwind 3, compilé par Vite. Pas de framework JS lourd.
- Excel : `maatwebsite/excel` déjà installé. QR : `chillerlan/php-qrcode`. PDF : `dompdf`.
- Admin : rôle `admin` (middleware `role:admin`), routes `/admin`, vues `resources/views/admin`.
- Envoi WhatsApp : `resources/js/whatsapp.js` (gère déjà `intent://` + paquets `com.whatsapp` / `com.whatsapp.w4b`).
- Enregistrement audio : déjà présent dans l'invitation (bénédictions vocales), réutilisable.

**Aucune nouvelle dépendance** n'est nécessaire : tout le rendu de la carte se fait en Canvas 2D et JavaScript natif (plus léger que WebGL / Three.js sur Tecno et Itel).

### 9.2 Où va le code (dossiers existants, rien de nouveau à la racine)
```
app/Enums/Surprise/            Occasion, CardStatus, PaymentStatus, Network, LedgerType…
app/Models/                    SurpriseCard, SurpriseCardMedia, SurprisePayment, SurpriseAmbassador,
                               SurprisePromoCode, SurpriseWithdrawal, SurpriseLedgerEntry, SurpriseBlockedPhone
app/Http/Controllers/Surprise/ Builder, Payment, Card (destinataire), Tracking (suivi), Ambassador
app/Http/Controllers/Admin/Surprise/  Payments, Finance, Ledger, Ambassadors, Withdrawals, Export
app/Support/Surprise/          Pricing, PaymentVerifier, Ledger, CardSeed, StepRegistry, ThemeRegistry
app/Support/Surprise/Steps/    une classe par module (CandlesStep, QuizStep…)
app/Support/Surprise/Themes/   une classe par thème (CielDeLomeTheme…)
app/Exports/                   SurpriseLedgerExport
config/surprise.php            prix, dates, commissions, numéros, liste des modules et thèmes
resources/views/surprise/      pages publiques (présentation, création, paiement, carte, suivi, ambassadeur)
resources/views/admin/surprise/
resources/js/surprise/         moteur de carte + modules + thèmes
```

### 9.3 Module = un fichier PHP + un fichier JS + une ligne de config

**Côté serveur** : chaque étape implémente une interface commune.
```php
interface SurpriseStep
{
    public function key(): string;                 // 'candles'
    public function occasions(): array;            // [Occasion::Birthday]
    public function isOptional(): bool;            // bouton « Passer »
    public function rules(): array;                // validation des données saisies à la création
    public function isEnabled(SurpriseCard $card): bool;
    public function publicPayload(SurpriseCard $card): array; // données envoyées à la carte, rien de plus
    public function builderView(): ?string;        // écran de la conversation de création
}
```
```php
interface SurpriseTheme
{
    public function key(): string;                 // 'ciel-de-lome'
    public function occasions(): array;
    public function steps(Occasion $occasion): array; // ordre des modules pour ce thème
    public function palette(CardSeed $seed): array;   // couleurs dérivées du prénom + date
}
```
`config/surprise.php` liste les classes de modules et de thèmes. Ajouter un module plus tard = écrire sa classe + son fichier JS + l'ajouter à la liste. Aucun autre fichier ne change.

**Côté navigateur** : un moteur (`resources/js/surprise/engine.js`) enchaîne les modules ; chaque module est chargé à la demande (`import()` dynamique), pour qu'une carte sans quiz ne télécharge pas le quiz.
```js
// resources/js/surprise/steps/candles.js
export default {
    key: 'candles',
    // Le module dit lui-même ce dont il a besoin ; le moteur prévoit le plan B.
    needs: ['microphone?'],
    async mount(stage, { data, theme, rng, device, api, done }) { … },
    unmount() { … },
};
```
- `stage` : la zone de dessin (canvas + calque HTML).
- `theme` : couleurs et décor du thème (un thème = un fichier JS qui dessine le fond et fournit les couleurs).
- `rng` : générateur aléatoire **déterministe** semé par prénom + date (même carte = même rendu, deux cartes = deux rendus).
- `device` : capteurs encapsulés avec repli automatique : `device.tilt()` (gyroscope sinon glisser du doigt), `device.shake()` (accéléromètre sinon toucher), `device.blow()` (micro sinon toucher), `device.vibrate()` (sans effet si non pris en charge), `device.record()` (MediaRecorder sinon étape masquée).
- `api` : signale les événements au serveur (bougies soufflées, score du quiz, cadeau accepté, réponse vocale).
- `done()` : passe au module suivant.

**Le moteur protège chaque module** : `try/catch` autour de `mount`, délai de sécurité, et en cas d'erreur on passe au module suivant. Une carte ne doit jamais rester bloquée.

### 9.4 Modules prévus
| Clé | Occasion | Facultatif | Remarques techniques |
|---|---|---|---|
| `lock` | toutes | non | Compte à rebours ; le serveur refuse le contenu avant l'heure (rien de caché dans le code de la page). |
| `sky-name` | toutes | non | Prénom formé en étoiles (propre au thème Ciel de Lomé). |
| `new-year` | nouvel an | non | Compte à rebours + feux d'artifice, `devicemotion` pour secouer, `navigator.vibrate`. |
| `candles` | anniversaire | non | Web Audio `AnalyserNode` : énergie basse fréquence soutenue ~300 ms = souffle. Repli : toucher. |
| `balloons` | toutes | oui (si photos) | Physique simple en Canvas, inclinaison via `device.tilt()`. |
| `message` | toutes | oui | Tracé enregistré en points horodatés (JSON compact), rejoué trait par trait. |
| `quiz` | toutes | oui | 3 questions, score envoyé au serveur. |
| `gift` | toutes | oui | Boîte à secouer → ticket « Bon pour… » → « J'accepte ». Sans cadeau : confettis. |
| `hidden-voice` | toutes | oui | Vocal de l'expéditeur joué à la fin. |
| `reply` | toutes | oui | Réponse vocale du destinataire (masqué si l'enregistrement n'est pas possible). |
| `outro` | toutes | non | « Crée la tienne » (avec le code ambassadeur de l'expéditeur dans le lien). |

### 9.5 Liens secrets (pas de compte)
| Lien | Qui | Usage |
|---|---|---|
| `/surprise/retrouver` | expéditeur | « J'ai déjà payé » : numéro payeur **+ ID de transaction** |
| `/surprise/creer/{owner_token}` | expéditeur | brouillon, reprise de la création, aperçu |
| `/surprise/suivi/{owner_token}` | expéditeur | suivi, modification avant ouverture, liens |
| `/s/{gift_token}` | destinataire | la carte |
| `/ambassadeur/{token}` | ambassadeur | espace ambassadeur |

Jetons aléatoires de 32 caractères, comme les invitations de mariage. Le lien de suivi et le lien cadeau sont différents : le destinataire ne peut pas voir le suivi.

### 9.6 Points techniques importants
- **Brouillon** : la carte est créée dès la première réponse (statut `draft`), chaque écran l'enregistre (requête légère). Le jeton est gardé dans `localStorage` pour reprendre plus tard.
- **Photos** : réduites dans le téléphone avant envoi (1280 px, JPEG ~0,8) pour économiser les données et l'espace disque Hostinger.
- **Verrou** : avant l'heure d'ouverture, la page ne reçoit que le prénom, la date et le compte à rebours. Le contenu arrive par une requête qui est refusée avant l'heure.
- **Aperçu** : même moteur, avec un calque filigrane « OuiDay » ; le lien cadeau n'existe pas avant la validation du paiement.
- **Navigateur WhatsApp** : gyroscope et micro peuvent être absents → replis automatiques (glisser, toucher) ; un discret « Ouvrir dans Chrome pour souffler les bougies » est proposé.
- **iPhone** : le gyroscope demande une autorisation au premier toucher (bouton « Commencer » sur l'écran d'ouverture).
- **Montants** : entiers en francs CFA, jamais de nombres à virgule.
- **Gestes du destinataire** (ouverture, bougies...) : envoyés à `/s/{gift_token}/evenements`, exclu de la protection CSRF car le lien cadeau est la seule clé (aucune session) et la carte peut rester ouverte des heures. Seul le premier geste compte.
- **Moteur** : `resources/js/surprise/card/` (sans framework, ~20 Ko). Un module inconnu est ignoré, un module qui plante est sauté, et un bouton de secours « suivant » apparaît après 30 s sur un module.
- **Partie mariage intacte** : aucune table existante modifiée, toutes les nouvelles tables sont préfixées `surprise_`.

---

## 10. Schéma de base de données (à valider)

Toutes les tables sont nouvelles et préfixées `surprise_`. Montants en **entiers FCFA**.

### `surprise_cards`: les cartes
| Colonne | Type | Remarques |
|---|---|---|
| id | bigint | |
| occasion | string | `birthday` / `new_year` |
| theme | string | `ciel-de-lome` |
| status | string | `draft` → `awaiting_payment` → `pending_verification` → `active` (ou `blocked`) |
| owner_token | char(32) unique | lien privé de l'expéditeur (création + suivi) |
| gift_token | char(32) unique nullable | lien cadeau, créé à la validation |
| recipient_name | string | |
| age | tinyint nullable | nombre de bougies |
| timezone | string | fuseau du destinataire (`Africa/Lome` par défaut) |
| opens_at | datetime | instant d'ouverture, calculé dans le fuseau du destinataire, stocké en heure du serveur (Lomé = UTC) |
| content | json | message (texte ou tracé), quiz, cadeau : données de chaque module, par clé |
| skipped_steps | json | modules passés |
| seed | string | graine prénom + date (couleurs, positions) |
| sender_name | string nullable | |
| sender_phone | string nullable | renseigné au paiement, format international |
| promo_code_id | FK nullable | code utilisé |
| price | int | prix dû au moment du paiement |
| opened_at | datetime nullable | première ouverture après l'heure |
| candles_blown_at | datetime nullable | |
| candles_method | string nullable | `blow` / `tap` |
| quiz_score | tinyint nullable | |
| gift_accepted_at | datetime nullable | |
| finished_at | datetime nullable | |
| activated_at | datetime nullable | validation du paiement |
| timestamps | | |

### `surprise_card_media`: photos et vocaux
| Colonne | Type | Remarques |
|---|---|---|
| id, card_id (FK) | | |
| kind | string | `photo` / `voice` / `reply` |
| path | string | fichier sur le disque, nom aléatoire |
| position | tinyint | ordre des photos |
| duration | smallint nullable | secondes (vocaux) |
| timestamps | | |

### `surprise_payments`: déclarations de paiement
| Colonne | Type | Remarques |
|---|---|---|
| id, card_id (FK) | | |
| network | string | `flooz` / `tmoney` |
| transaction_id | string | tel que saisi |
| transaction_ref | string **unique** nullable | ID normalisé (majuscules, sans espaces). Rempli tant que le paiement est en attente, validé ou à rembourser ; vide pour un refus. Garantit « un ID = une seule fois » au niveau de la base. |
| payer_phone | string | format international, indexé |
| amount_expected | int | |
| amount_received | int nullable | saisi par l'admin si montant incorrect |
| screenshot_path | string nullable | capture du SMS |
| status | string | `pending` / `validated` / `rejected` / `refund_due` / `refunded` |
| rejection_reason | string nullable | `id_not_found` / `wrong_amount` / `duplicate_id` / `other` |
| rejection_note | string nullable | |
| reviewed_by | FK users nullable | |
| reviewed_at | datetime nullable | |
| timestamps | | |

Chaque tentative est une ligne (un ID corrigé = nouvelle ligne) : on garde la trace de tout, et les refus d'un numéro se comptent simplement.

### `surprise_blocked_phones`: numéros bloqués
| Colonne | Type | Remarques |
|---|---|---|
| id, phone (unique) | | |
| reason | string | `too_many_rejections` / `manual` |
| blocked_at | datetime | |
| unblocked_at / unblocked_by | nullable | déblocage par l'admin |

### `surprise_ambassadors`: ambassadeurs
| Colonne | Type | Remarques |
|---|---|---|
| id | | |
| phone | string unique | un numéro = un ambassadeur |
| name | string | prénom (sert au code) |
| token | char(32) unique | lien privé de l'espace ambassadeur |
| first_card_id | FK nullable | carte qui l'a fait ambassadeur |
| timestamps | | |

Solde, ventes et classement sont **calculés** depuis l'historique financier (pas de colonne « solde » qui pourrait se désynchroniser).

### `surprise_promo_codes`: codes promo
| Colonne | Type | Remarques |
|---|---|---|
| id | | |
| code | string unique | `KOFI50`, ou un code maison (`LANCEMENT`) |
| ambassador_id | FK nullable | vide = code maison, sans commission |
| is_active | bool | |
| timestamps | | |

### `surprise_withdrawals`: demandes de retrait
| Colonne | Type | Remarques |
|---|---|---|
| id, ambassador_id (FK) | | |
| amount | int | ≥ 1 000 |
| network, phone | | où envoyer l'argent |
| status | string | `requested` / `paid` / `cancelled` |
| transaction_id | string nullable | ID de l'envoi fait par l'admin |
| paid_at, paid_by | nullable | |
| timestamps | | |

### `surprise_ledger`: historique financier (jamais modifié, jamais supprimé)
| Colonne | Type | Remarques |
|---|---|---|
| id | | |
| occurred_at | datetime | |
| type | string | `card_payment`, `commission_earned`, `commission_paid`, `refund_due`, `refund_paid`, `correction` |
| amount | int | signé (+ entrée, − sortie ou dette annulée) |
| phone, network, transaction_id | nullable | |
| status | string | état au moment de l'écriture |
| card_id, payment_id, ambassador_id, withdrawal_id | FK nullable | |
| corrects_id | FK vers `surprise_ledger` nullable | ligne corrigée |
| note | string nullable | |
| created_by | FK users nullable | |
| created_at | | pas de `updated_at` |

Le modèle refuse toute modification ou suppression ; une erreur se corrige par une ligne `correction`.
Calculs du tableau de bord (sur une période) :
- **Encaissé** = somme des `card_payment`
- **Dû aux ambassadeurs** = `commission_earned` − `commission_paid` (toutes périodes)
- **Payé aux ambassadeurs** = somme des `commission_paid`
- **À rembourser** = `refund_due` − `refund_paid`
- **Gain net** = encaissé − commissions gagnées − remboursements

---

## 11. Décisions validées

1. **Numéros** dans `config/surprise.php`, lus depuis `.env` :
   - `SURPRISE_FLOOZ_NUMBER` : réception Flooz
   - `SURPRISE_TMONEY_NUMBER` : réception T-Money
   - `SURPRISE_WHATSAPP_BUSINESS` : WhatsApp Business (par défaut le contact actuel `22879721482`)
2. **Code maison `LANCEMENT`** : sans ambassadeur, donc sans commission ; même réduction que les codes ambassadeurs. Créé par la migration des codes promo.
3. **« J'ai déjà payé »** : numéro payeur **+ ID de transaction**.
4. **Conservation** des photos et vocaux : **6 mois après l'ouverture**, puis suppression des fichiers par le cron existant (`model:prune`, chaque jour). La carte reste ; si elle n'a jamais été ouverte, ses fichiers sont gardés.
5. **Code ambassadeur** : prénom en majuscules (sans accents, 8 lettres au plus) + 2 chiffres pris entre **2 et 9**. Aucun code ne contient donc de `0` ni de `1` : un `O` ou un `I` du prénom ne peut pas être confondu avec un chiffre, et à la saisie un `0` tapé est lu `O`, un `1` est lu `I`. Unicité garantie (essais aléatoires puis 3 chiffres si besoin, et index unique en base). Exemple : `KOFI47`.
6. **Fuseau du destinataire** : question « Où vit ton ami(e) ? » dans la création, Togo par défaut. Choix : Togo, Bénin, Côte d'Ivoire, Ghana, France, Belgique, Canada (Est), États-Unis (Est). L'heure d'ouverture et le minuit du nouvel an se calculent dans ce fuseau. Colonne `timezone` dans `surprise_cards`.
7. **Ordre du plan** : le paiement passe avant le deuxième lot de modules, pour pouvoir encaisser même en cas de retard (section 12).

## 12. Plan de la journée

Chaque bloc se termine par ses tests et un commit.

1. Tables, modèles, configuration, prix, historique financier.
2. Page `/surprise`, deux cartes sur l'accueil, création en conversation, brouillon.
3. Moteur + thème « Ciel de Lomé » + modules lock, sky-name, candles, new-year + aperçu avec filigrane.
4. Paiement, page d'attente, règles (ID unique, 3 refus, 2 h).
5. Liens, suivi, « Mes cartes », modification avant ouverture.
6. Ambassadeurs, retraits.
7. Admin complet : paiements, finance, historique, classement, export Excel, boutons WhatsApp / WA Business.
8. Modules balloons, message, quiz, gift, hidden-voice, reply, outro.
9. Pages légales, tests sur Android bas de gamme et dans WhatsApp, mise en ligne.
