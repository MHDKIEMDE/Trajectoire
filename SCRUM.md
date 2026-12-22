# Trajectoire — Plan Scrum (backend d'abord)

> Référence : `Trajectoire — Cahier des charges v2.1.md`
> Stack : Laravel 13 + PostgreSQL + Filament + Pennant + Sanctum + Pest · App candidat Flutter (plus tard)
> Sprints de **2 semaines** · Estimation en points (1 = quelques heures, 8 = plusieurs jours)

## Rôles

| Rôle | Qui |
| --- | --- |
| Product Owner | Mohamed KIEMDE (MKD Studio) — priorise, valide le contenu, répond aux points ouverts |
| Scrum Master / Dev lead | Claude (session principale) — découpe, coordonne les agents, revue de code |
| Agent **Data** | Schéma BDD, migrations, modèles, import du contenu |
| Agent **Admin** | Back-office Filament |
| Agent **API** | Endpoints, contrat OpenAPI, synchronisation |
| Agent **QA** | Tests Pest, revue, vérification des critères d'acceptation |

## Rituels

- **Planning** : début de sprint — choisir les stories, valider les critères.
- **Point quotidien** : ce qui est fait / ce qui suit / ce qui bloque (dans la conversation).
- **Revue** : fin de sprint — démo au PO (admin + appels API).
- **Rétro** : 3 lignes — garder / arrêter / essayer.

## Définition de « terminé » (DoD)

- [ ] Code sur une branche `feature/*`, fusionné dans `main` après revue
- [ ] Tests Pest verts (règles métier couvertes)
- [ ] Migrations rejouables (`migrate:fresh --seed` passe)
- [ ] Documentation mise à jour (README / API)
- [ ] Démo possible au PO

---

## Sprint 0 — Mise en place (en cours, 30 nov.)

- [x] Dépôt cloné, cahier des charges récupéré
- [x] Projet Laravel 13 créé dans `backend/`
- [x] PostgreSQL 17 installé, base `trajectoire` créée, Laravel branché dessus
- [x] `.gitignore`, README, premier commit
- [x] Installer Pest, Larastan, Pint, Filament, Laravel Excel

---

## Sprint 1 — 1 → 12 déc. 2026 · « Le contenu entre dans le système »

**Objectif :** la série 57 (40 questions) est importée, vérifiable et publiable depuis l'admin.
Correspond à la micro-version **0.1** de la feuille de route.

| # | User story | Pts | Agent |
| --- | --- | --- | --- |
| S1-1 | En tant qu'admin, je veux un modèle de données des séries et questions conforme au §9.4 | 5 | Data |
| S1-2 | En tant qu'admin, je veux importer une série depuis un fichier Excel/CSV (1 ligne = 1 question) | 5 | Data |
| S1-3 | En tant qu'admin, je veux rattacher une image versionnée à chaque question (§9.5) | 3 | Data |
| S1-4 | En tant qu'admin, je veux lister, filtrer et corriger les questions dans un back-office | 8 | Admin |
| S1-5 | En tant qu'admin, je veux faire passer une question brouillon → vérifiée → publiée | 3 | Admin |
| S1-6 | En tant qu'admin, je veux ordonner les séries par glisser-déposer | 2 | Admin |
| S1-7 | En tant que dev, je veux tester la correction multi-réponses (toutes les bonnes lettres, et elles seules) | 2 | QA |
| | **Total** | **28** | |

### Tâches détaillées

**S1-1 Modèle de données**
- [x] Table `series` : id, titre, ordre, nb_questions (calculé), chrono_apprendre/examen (nullable = défaut global), statut
- [x] Table `questions` : id stable (`Q-000123`), serie_id, ordre, source, enonce, reponses (JSON A-D), corrige (JSON `["A","D"]`), explication (obligatoire), explication_simple, theme_id, statut
- [x] Table `panneaux` / indice : code (ex. A15b), nom, signification, zone (x, y, l, h)
- [x] Table `themes` (12 thèmes §9.6) + seeder
- [x] Table `categories_permis` + pivot `question_categorie`
- [x] Modèles Eloquent, relations, enums PHP (`StatutQuestion`, `Lettre`)
- [x] Factories + seeders

**S1-2 Import**
- [x] Installer Laravel Excel
- [x] Définir le gabarit du tableur (colonnes = champs §9.4) → `docs/gabarit-import.xlsx`
- [x] Commande `php artisan trajectoire:import {fichier} {--serie=}`
- [x] Validation ligne par ligne + rapport d'erreurs
- [x] Ré-import idempotent (même `id` = mise à jour, pas de doublon)

**S1-3 Images**
- [x] Table `question_images` : version, chemin, origine (originale / améliorée / photo Burkina), auteur, date
- [x] Disque de stockage local (R2 plus tard)
- [x] Original toujours conservé à côté de la version améliorée

**S1-4 à S1-6 Admin Filament**
- [x] Installer Filament, compte admin
- [x] Ressource Séries (liste, ordre glisser-déposer, nombre de questions)
- [x] Ressource Questions : aperçu image, cases A-D, corrigé, explication, panneau, thème
- [x] Filtres : série, statut, thème, « sans explication », « sans image »
- [x] Actions groupées : marquer vérifié / publier

**S1-7 Tests**
- [x] Classe `CorrectionService` : `estJuste(array $cochees, array $corrige): bool`
- [x] Cas : A-D juste, A seul faux, A-B-D faux, rien coché = faux, OUI/NON (A-B / C-D)

### Démo de fin de sprint
Import de la série 57 → 40 questions visibles dans l'admin → correction d'une question → publication.

### Dépendances PO (à fournir avant / pendant le sprint)
- [ ] PDF de la série 57
- [ ] Corrigés existants (format ? — point ouvert n° 5)
- [x] Liste des catégories de permis au Burkina (point ouvert n° 6, réglé le 22 déc. 2026) : A1, A, B1, B, C, D, E, F, BCD — loi n°005-2018/AN du 19 avril 2018, art. 5 ; seeder mis à jour

---

## Sprint 2 — 15 → 26 déc. 2026 · « Le contenu sort vers l'app »

**Objectif :** une app (Flutter plus tard, ou un client de test) peut télécharger les séries, s'identifier par code et envoyer ses résultats.

| # | User story | Pts | Agent |
| --- | --- | --- | --- |
| S2-1 | En tant que candidat, je veux télécharger un **paquet de série** versionné (JSON + images) pour apprendre hors ligne | 5 | API |
| S2-2 | En tant que candidat, je veux recevoir un **code** sans compte ni mot de passe | 3 | API |
| S2-3 | En tant que candidat, je veux que mes résultats soient envoyés **quand le réseau revient** (sans doublon) | 5 | API |
| S2-4 | En tant qu'admin, je veux régler chronos, seuils (%), taille de l'examen final, séries gratuites (§8.2) | 3 | Admin |
| S2-5 | En tant qu'admin, je veux des interrupteurs **désactivé / simulation / activé** pour auto-école, salle, paiement | 3 | Data |
| S2-6 | En tant que dev, je veux un contrat d'API documenté (OpenAPI) pour le futur front Flutter | 2 | API |
| S2-7 | En tant que dev, je veux tester déblocage, seuils en %, tirage de l'examen final | 3 | QA |
| | **Total** | **24** | |

### Tâches détaillées

**S2-1 Paquets de séries**
- [x] `GET /api/v1/catalogue` : liste des séries publiées + version + taille
- [x] `GET /api/v1/series/{id}/paquet` : JSON complet (questions, corrigés chiffrés ?, panneaux, URLs images)
- [x] Numéro de version du paquet ; incrémenté à chaque publication
- [x] `ETag` / `If-None-Match` pour ne rien retélécharger si inchangé
- [x] Mise à jour d'une question sans casser la progression (ids stables)

**S2-2 Codes candidats**
- [x] Table `candidats` : code (ex. `TRJ-7K4M-2P`), créé le, dernière activité, parrain_code
- [x] `POST /api/v1/candidats` → code + jeton Sanctum
- [x] `POST /api/v1/candidats/restaurer` (code → nouveau jeton, changement de téléphone)
- [x] Limitation de débit (anti-abus)

**S2-3 Synchronisation des résultats**
- [x] Table `resultats` : candidat, série, mode (apprendre / examen série / final), score, total, %, durée, sorties d'app, réponses (JSON), `client_uuid`
- [x] `POST /api/v1/resultats` en lot, idempotent via `client_uuid`
- [x] Horodatage côté téléphone conservé (fait hors ligne)

**S2-4 Réglages**
- [x] Table `reglages` (clé / valeur typée) + page Filament
- [x] Défauts : apprendre 15 s, examen 20 s, final 30 q, seuil final 83 %, seuil badge 83 %, gratuites 3
- [x] `GET /api/v1/reglages` pour l'app

**S2-5 Modules dormants**
- [x] Installer Laravel Pennant
- [x] Flags `module_auto_ecole`, `module_salle`, `paiement` à 3 états
- [x] Bascule depuis l'admin ; exposés dans `/api/v1/reglages`

**S2-6 Documentation API**
- [x] Installer Scramble (OpenAPI auto)
- [x] Exemples de réponses dans `docs/api.md`

**S2-7 Règles métier (testées côté serveur, recodées plus tard en Dart)**
- [x] `ParcoursService` : série N+1 ouverte quand N apprise ; examen final ouvert quand tous les examens de série passés
- [x] `SeuilService` : seuil en % + **règle d'arrondi** (point ouvert n° 2)
- [x] Tirage de l'examen final : 30 questions, toutes séries, différent à chaque essai
- [x] Jeux de cas de test exportés en JSON → réutilisés par les tests Flutter

### Démo de fin de sprint
Créer un code → télécharger le paquet série 57 → envoyer 2 fois le même résultat (1 seul enregistré) → basculer un module en « simulation » depuis l'admin.

### Décisions PO attendues pendant le sprint
- [x] Seuil du badge de série : **83 %** (point ouvert n° 1, tranché le 30 nov. 2026)
- [x] Arrondi du seuil : **supérieur** — atteindre au moins le % (point ouvert n° 2, tranché le 1er déc. 2026 ; réglage `mode_arrondi` = `ceil`)
- [x] Séries gratuites : **3** (point ouvert n° 7, tranché le 30 nov. 2026)

### Décisions PO du 30 nov. 2026
- Examen final réservé aux abonnés quand le paiement est actif (champ `acces` de l'examen final : libre / abonnement / payante).
- Tirage de l'examen final : réparti selon la taille des séries, nouveau tirage aléatoire à chaque ouverture.
- Une série ajoutée après l'ouverture de l'examen final le referme jusqu'à ce que son examen soit passé.
- Un examen de série déjà passé compte comme série apprise.
- Le badge reste acquis dès qu'un examen atteint le seuil, même si un essai suivant est moins bon.
- Le mode salle dépend du module auto-école : jamais dans un état plus élevé que lui.
- Offre gratuite : 3 séries complètes (Apprendre + examen) ; au-delà, rien de gratuit — séries visibles au catalogue avec cadenas.

---

## Sprint 3 — ouvert le 1er déc. 2026 · « Paiement simulé de bout en bout »

**Objectif :** un candidat choisit une offre, paie (simulation ou encaissement manuel), et ses séries payantes se déverrouillent.
Correspond à la micro-version **0.7** (Paiement) de la feuille de route, avancée.

| # | User story | Pts | Agent |
| --- | --- | --- | --- |
| S3-1 | En tant que dev, je veux une interface `PaymentGateway` avec pilotes **simulation** et **manuel** | 3 | API |
| S3-2 | En tant qu'admin, je veux régler les offres (nom, phrase, prix FCFA, durée en jours, mise en avant) | 2 | Admin |
| S3-3 | En tant que candidat, je veux choisir une offre, lancer le paiement et suivre son état | 5 | API |
| S3-4 | En tant que dev, je veux un webhook de confirmation signé et idempotent | 3 | API |
| S3-5 | En tant qu'admin, je veux voir les paiements, confirmer un encaissement et débloquer un candidat par son code | 3 | Admin |
| S3-6 | En tant que dev, je veux tester : abonnement ouvre l'accès, expiration le referme, webhook rejoué une seule fois | 3 | QA |
| | **Total** | **19** | |

### Tâches détaillées
- [x] `PaymentGateway` + `SimulationGateway` (webhook HMAC) + `ManuelGateway` ; `Passerelles` choisit selon le module paiement
- [x] Tables `offres` (seeder des 3 offres PO) et `paiements` (copie nom / montant / durée, référence `PAY-…`)
- [x] `AbonnementService` : démarrer (réutilise l'attente), confirmer (idempotent, verrou de ligne, prolonge depuis la fin en cours), échouer, déblocage manuel
- [x] API : `GET /offres`, `POST /abonnements`, `GET /abonnements/{reference}`, `POST /paiements/webhook/{pilote}`
- [x] Admin : ressource Offres, ressource Paiements (confirmer un encaissement, « Débloquer un candidat » par code)
- [x] Tests : 33 (service, API de bout en bout, webhook rejoué / mal signé / montant faux, admin)
- [x] `docs/api.md`, `.env.example`

### Décisions PO du 1er déc. 2026
- Offres affichées en **jours** (pas « semaine » / « mois ») avec le **prix par jour** et une offre mise en avant :
  - **Pass 7 jours** — 1 000 FCFA — « Pour réviser juste avant l'examen »
  - **Pass 30 jours** — 2 500 FCFA — « Toutes les séries pendant un mois »
  - **Pass Examen** ⭐ — 5 000 FCFA, 90 jours — « 3 mois pour préparer ton permis tranquillement »
- « Pas de prélèvement automatique » affiché ; l'abonnement suit le **code** du candidat.
- Pilote **manuel** : encaissement Orange Money / Moov / Wave par le PO, déblocage dans l'admin par le code — permet de vendre avant l'agrégateur (pas encore d'IFU / RCCM, §12.3).
- Agrégateur réel : à choisir plus tard (accepte un particulier avec KYC) ; ajouté comme nouveau pilote.

### Démo de fin de sprint
Paiement en simulation → webhook → candidat abonné → série 4 déverrouillée au catalogue ; puis déblocage manuel d'un autre code depuis l'admin.

---

## Contenu — 1er déc. 2026 · « Series.zip »

> **Décision PO du 22 déc. 2026 : aucun contenu protégé dans l'app.** Les diapos ECOLAUTO / PROGRES AUTO-ECOLE et les questions transcrites (séries 48 à 57 et PL) ne seront **pas publiées** : elles restent en brouillon, comme archive interne. Les tâches ci-dessous sur ces séries (diapos manquantes, import PL, avis moniteur) sont **sans objet**. Contenu à créer : questions, explications et photos originales, validées par un moniteur.

Sources reçues : 11 séries scannées (48 à 57 + PL) et « TOUS LES PANNEAUX », rangées hors dépôt dans `contenu/sources/`. Les **corrigés officiels** sont les réponses encadrées en rouge sur les diapos (point ouvert n° 5 réglé). Une diapo peut venir d'une autre série Ecolauto : c'est normal, le PDF fait foi.

- [x] Série 57 vérifiée contre les cadres rouges : 12 corrigés sur 40 rectifiés (Q4, 8, 13, 16, 18, 20, 21, 24, 25, 26, 32, 33), explications réécrites, ré-importée — détail dans `contenu/serie-57/doutes.md`
- [x] Table de référence des panneaux : 523 panneaux (code, nom, signification, dessin) extraits du PDF → `contenu/panneaux/` ; commande `php artisan trajectoire:import-panneaux contenu/panneaux/panneaux.csv --images=contenu/panneaux/images [--ecraser]` (un panneau existant garde son nom réécrit, reçoit son dessin s'il n'en a pas) ; 5 tests
- [x] 132 noms de panneaux tronqués réécrits en nom court (21 déc. 2026) : `contenu/panneaux/panneaux.csv` et base mis à jour ; 11 significations qui mêlaient deux panneaux à l'extraction nettoyées (B19, B50c, B50e, C1b, D43, D52c, G1a, G1b, K10, M6a, SI12) ; panneaux absorbés non créés (voir ligne suivante)
- [x] Panneaux manquants (21 déc. 2026) : 33 panneaux présents dans le PDF mais absents de la table créés avec leur dessin découpé dans le PDF (B21-1, versions « ancien » de B6b3, B6b5, B50c, B50e, C1b, G1a-bis, G1b-bis, J1bis, SE2b, SE2c, SE3, signalisation temporaire K5a, K5b, K14, KC1, KD8 à KD79, KR11, KR41 à KR44) ; 6 lignes cassées à l'extraction réparées (B6b1 et B6d n'avaient qu'un bout du texte de M6a, J1 et K1 un nom mêlé, J3, J6 sans dessin) ; M6a et K16 complétés. 556 panneaux, tous avec dessin. Reste : M6c ancien modèle non créé
- [x] Ordre du parcours (décision PO du 1er déc. 2026) : séries rangées par numéro croissant, la 57 en dernier ; `ordre` = numéro de la série source (57 → 57), les séries 40 à 47 pourront s'intercaler sans renumérotation
- [ ] Place de la série PL dans le parcours : à décider
- [x] Série 56 transcrite (4 déc. 2026) : 39 questions importées en brouillon, corrigés relevés sur les cadres rouges ; images recadrées et cadres rouges effacés (les diapos 56 montrent le corrigé) — doutes dans `contenu/serie-56/doutes.md`
- [ ] Série 56, **Q3 manquante** : page 4 du PDF cassée (carré « A » seul) — retrouver la diapo
- [x] Série 55 transcrite (4 déc. 2026) : 39 questions importées en brouillon — doutes dans `contenu/serie-55/doutes.md`
- [ ] Série 55, **Q2 manquante** : la page 3 du PDF est un doublon de la diapo 12 — retrouver la diapo
- [x] Outils de préparation des images (`outils/preparer-serie.sh`) : rendu des pages du PDF, recadrage, effacement automatique des cadres rouges du corrigé, alerte s'il reste du rose ; images de la 56 régénérées et ré-importées
- [x] Série 54 transcrite (10 déc. 2026, importée le 17 déc.) : 40 questions importées en brouillon, série complète — doutes dans `contenu/serie-54/doutes.md`
- [x] Série 53 transcrite (17 déc. 2026) : 40 questions importées en brouillon, série complète ; cadres de Q37, Q39, Q40 effacés à la main (non détectés sur fond sombre) — doutes dans `contenu/serie-53/doutes.md` (Q40 à trancher)
- [x] Série 52 transcrite (18 déc. 2026) : 40 questions importées en brouillon, série complète ; cadre de Q27 effacé et lettres de Q37, Q39 restaurées à la main — doutes dans `contenu/serie-52/doutes.md` (Q24 à trancher)
- [x] Série 51 transcrite (18 déc. 2026) : 40 questions importées en brouillon, série complète ; cadres de Q37 effacés à la main (non détectés) — doutes dans `contenu/serie-51/doutes.md`
- [x] Série 50 transcrite (18 déc. 2026) : 40 questions importées en brouillon, série complète ; cadre de Q40 effacé à la main — doutes dans `contenu/serie-50/doutes.md`
- [x] Série 49 transcrite (18 déc. 2026) : 39 questions importées en brouillon ; **Q20 absente du PDF** (diapo Q19 en double) — doutes dans `contenu/serie-49/doutes.md`
- [x] Série 48 transcrite (18 déc. 2026) : 38 questions importées en brouillon ; **Q3 et Q14 absentes du PDF** (pages blanches) ; corrigés entourés d'ellipses effacés par script — doutes dans `contenu/serie-48/doutes.md`
- [x] Série PL transcrite (18 déc. 2026) : 40 questions (3 sous-séries C1/C2/C3), catégorie C, CSV + images prêts — **non importée** en attendant la décision sur sa place dans le parcours ; doutes dans `contenu/serie-pl/doutes.md`
- [ ] Import de la série PL (après décision PO sur sa place dans le parcours)
- [x] Décision PO du 22 déc. 2026 : 5 questions **retirées** (restent en brouillon, **ne pas publier**, rien n'est supprimé) : 52 Q24 (`Q-000222`), 53 Q2 (`Q-000160`), 53 Q40 (`Q-000198`), 54 Q18 (`Q-000136`), 49 Q38 (`Q-000355`)
- [ ] Avis d'un moniteur sur 49 Q15 (`Q-000333`) ; en brouillon d'ici là

---

## Backlog (sprints suivants)

- Transcription et vérification des 10 autres séries (janv. 2027)
- Stockage images sur Cloudflare R2 + CDN
- Paiement : interface `PaymentGateway` + pilote simulation, puis agrégateur réel
  - [x] Bloquer côté serveur le paquet des séries payantes (et l'examen final) pour les non-abonnés quand le paiement est actif (catalogue : drapeau `verrouillee` + raison) — fait le 1er déc. 2026, actif aussi en simulation ; abonnement = `candidats.abonne_jusqu_au`
- Parrainage et partage
- Statistiques admin (séries les plus ratées, candidats actifs)
- Module auto-école (dormant) : licences, codes élèves, espace moniteur, note de préparation, facturation par élève actif
- Mode salle (dormant) : Laravel Reverb, sessions avec code
- App Flutter candidat (après stabilisation de l'API)
- Idées candidat, par priorité (22 déc. 2026) :
  1. Mini-test de 10 questions sans créer de code (nouveau, absent du cahier des charges)
     - [x] Backend (22 déc. 2026) : `GET /api/v1/mini-test`, choix des questions dans l'admin, 10 questions publiées obligatoires
     - [x] Suivi (22 déc. 2026) : numéro par utilisateur (`MT-000042`), score, réussi ou non (seuil du badge : 9/10), page admin « Mini-test », message de fin réglable
     - [x] 10 questions originales rédigées (22 déc. 2026), importées en brouillon : série n° 2 « Découverte », `Q-000396` à `Q-000405`, 4 dessins originaux ; sources dans `contenu-original/mini-test/` (dans le dépôt)
     - [ ] Validation par un moniteur (fiche `contenu-original/mini-test/validation-moniteur.pdf`)
     - [ ] Publier la série puis choisir les 10 questions (PO)
     - [ ] Écran dans l'app Flutter
  2. Mode « Mes erreurs », méthode Leitner (§4 du cahier des charges ; calculé sur le téléphone)
  3. Thèmes faibles et courbe de progression (§4 du cahier des charges ; calculés sur le téléphone)
  4. Quiz par thème (prévu en phase 2 dans le cahier des charges ; à avancer ou non : décision PO), limité aux séries accessibles au candidat
  5. Rappels de révision (rythme de révision prévu ; notifications locales à concevoir avec l'app Flutter)
- Contenu original (décision PO du 22 déc. 2026) :
  - [x] Licence des panneaux vérifiée (22 déc. 2026) : le PDF reçu ne donne ni origine ni licence, donc dessins et textes de la table `panneaux` **à remplacer avant publication**. Wikimedia Commons a les principaux panneaux en CC BY-SA (usage commercial permis, auteur à citer, même licence pour les versions modifiées)
  - [x] 40 panneaux courants redessinés et réécrits (22 déc. 2026), 5 familles (danger, priorité, interdiction, obligation, indication) : `contenu-original/panneaux/` (dans le dépôt), importés avec `--ecraser --remplacer-images` ; fichiers `trj-<code>.png`
  - [ ] Faire relire les 40 textes par un moniteur
  - [ ] Remplacer ou retirer les autres panneaux de la table (dessins et textes du PDF) avant publication
  - Source officielle des règles : décret n°2003-418 du 12 août 2003 (contraventions routières) ; modifications éventuelles à vérifier. Exemple d'écart avec les diapos françaises : stationnement abusif après 3 jours en agglomération, 7 jours en rase campagne (art. 4)
  - Rédiger des questions originales par thème à partir du code de la route burkinabè, puis validation par un moniteur
  - Prendre des photos au Burkina (plaques et visages floutés), droits détenus par le projet
- Fonctions inspirées de la concurrence (fonctions seulement : ni textes, ni images, ni écrans copiés) :
  1. Mode Panneaux : apprendre par famille, puis quiz (table `panneaux` déjà en base)
  2. Lecture audio des questions, explications et panneaux
  3. Feuille de réponses pour les séries projetées par le moniteur (à relier au mode salle)
  4. Aide par WhatsApp (numéro réglable dans l'admin)
- Déploiement VPS + CI
