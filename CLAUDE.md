# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Projet

Trajectoire : app de préparation à l'examen du code de la route (Burkina Faso). Ce dépôt contient le **backend** (`backend/`, Laravel 13) : back-office Filament pour le contenu + API v1 pour l'app candidat (Flutter, plus tard). Tout le code, les noms métier et la doc sont **en français** (modèles `Serie`, `Question`, `Candidat`, `Resultat`, enums `StatutQuestion`, `Lettre`…) : garder cette convention.

Documents de référence (racine) :
- `Trajectoire — Cahier des charges v2.1.md` : spécification (les sections `§9.4`, `§8.2`… citées dans le code et les commits renvoient ici).
- `SCRUM.md` : sprints, user stories, **décisions PO datées** (seuils, arrondi, offres, ordre du parcours). Vérifier ici avant de changer une règle métier, et cocher/mettre à jour les tâches faites.
- `backend/docs/api.md` : contrat d'API v1 + décisions de conception (idempotence, ETag, jetons, verrouillage). À mettre à jour avec toute modification d'API.

`contenu/` est **hors dépôt** (diapos sous droits PROGRES AUTO-ECOLE / ECOLAUTO) : sources PDF, CSV transcrits par série (`contenu/serie-57/serie57.csv` + `images/` + `doutes.md`), table des panneaux. Ne jamais le committer. Les corrigés officiels sont les réponses encadrées en rouge sur les diapos ; une diapo d'une autre série dans un PDF est normale.

`contenu-original/` est **dans le dépôt** : questions et dessins créés pour le projet, seuls publiables (décision PO du 22 déc. 2026). `ecrire.py` et `dessiner.py` y génèrent les CSV et les images. Ne jamais y mettre ni paraphraser une diapo protégée.

## Commandes (depuis `backend/`)

```sh
composer setup                 # install, .env, clé, migrations, build front
composer dev                   # serveur + vite + queue + logs (php artisan dev)
composer test                  # suite complète (Pest, SQLite en mémoire)
php artisan test --filter=CorrectionService     # un test / fichier
php artisan test tests/Feature/Api              # un dossier
vendor/bin/pint                # formatage
vendor/bin/phpstan analyse     # Larastan niveau 5 sur app/
php artisan migrate:fresh --seed                # doit toujours passer (DoD)
```

Commandes métier :
```sh
php artisan trajectoire:admin                   # crée un compte back-office /admin
php artisan trajectoire:import <fichier.csv|xlsx> --serie=57 --images=<dossier> [--auteur=]
php artisan trajectoire:import-panneaux ../contenu/panneaux/panneaux.csv --images=../contenu/panneaux/images [--ecraser]
php artisan trajectoire:import-panneaux ../contenu-original/panneaux/panneaux.csv --images=../contenu-original/panneaux/images --ecraser --remplacer-images
```
Préparation des images d'une série (macOS, Swift/PDFKit, depuis la racine) : `outils/preparer-serie.sh contenu/sources/serie-55.pdf contenu/serie-55` rend les pages brutes dans `<sortie>/pages/` (pour lire les corrigés encadrés) et écrit les images nettoyées `images/qNN.jpg` (page N+1 = question N ; cadres rouges du corrigé effacés). Une ligne « ATTENTION » ou « AUCUN » = page à vérifier à l'œil ; supprimer l'image d'une diapo cassée ou en doublon.

Transcription : `contenu/serie-NN/questions.py` (hors dépôt) → `python3 -I outils/ecrire-csv.py contenu/serie-NN/questions.py contenu/serie-NN/serieNN.csv`.

L'import de série est idempotent (même référence `Q-000123` = mise à jour) et crée les questions en **brouillon**. Gabarit : `docs/gabarit-import.csv`. `ordre` d'une série = numéro de la série source (57 → 57).

Doc OpenAPI générée (Scramble) : `/docs/api` (libre en `APP_ENV=local`).

## Architecture

- **Contenu** : `Serie` → `Question` (id stable `Q-000123`, `reponses` A-D en JSON, `corrige` JSON `["A","D"]`, explication obligatoire) → `QuestionImage` versionnées (l'originale est toujours conservée : `ImageOriginaleProtegeeException`), `Panneau`, `Theme`, `CategoriePermis`. Statut `brouillon → vérifiée → publiée` piloté par `WorkflowQuestion` (transitions invalides : `TransitionStatutInterditeException`). Seul le contenu publié sort par l'API.
- **Versionnement des paquets** : les observers (`QuestionObserver`, `QuestionImageObserver`, `ContenuPaquetObserver`) incrémentent `series.version_paquet` à chaque changement visible du contenu publié ; l'ETag du paquet en dépend. Toute nouvelle donnée exposée dans le paquet doit être couverte par ces observers.
- **API v1** (`routes/api.php`, contrôleurs `Http/Controllers/Api/V1`, resources `Http/Resources/V1`) : candidat sans compte (code `TRJ-XXXX-XX` + jeton Sanctum, middleware `AuthentifierCandidat` qui refuse les `User` admin). Résultats envoyés en lot, idempotents par `client_uuid`.
- **Règles métier dans `app/Services`** (testées côté serveur, recodées plus tard en Dart — les cas partagés sont dans `tests/fixtures/regles-metier.json`) : `CorrectionService` (juste = toutes les bonnes lettres et elles seules), `SeuilService` (seuil en %, arrondi selon réglage), `ParcoursService` (déblocage des séries / examen final), `TirageExamenFinal`, `AccesContenu` (verrouillage commercial des séries payantes, même règle que `ParcoursService::acces()`), `PaquetService`, `ResultatService`, `AbonnementService`.
- **Réglages** : table `reglages` clé/valeur typée (`CleReglage`, `TypeReglage`), lus via `Services\Reglages`, éditables dans la page Filament `GererReglages`, exposés par `GET /api/v1/reglages`.
- **Modules dormants** (Laravel Pennant, `ModulesDormants`, enum `EtatModule`) : `module_auto_ecole`, `module_salle`, `paiement` à 3 états désactivé / simulation / activé. La simulation active déjà le verrouillage commercial. Le mode salle ne dépasse jamais l'état du module auto-école.
- **Paiement** (`app/Payment`) : interface `PaymentGateway`, pilotes `SimulationGateway` (webhook HMAC) et `ManuelGateway` (encaissement Mobile Money confirmé dans l'admin) ; `Passerelles` choisit le pilote. Nouvel agrégateur = nouveau pilote. L'abonnement est porté par `candidats.abonne_jusqu_au`.
- **Back-office** : Filament, ressources dans `app/Filament/Resources`.

## Conventions de travail

- BDD : PostgreSQL en local (base `trajectoire`) ; les tests tournent sur SQLite en mémoire (`phpunit.xml`) — éviter le SQL spécifique à un moteur.
- Définition de terminé (SCRUM.md) : tests Pest verts couvrant les règles métier, `migrate:fresh --seed` OK, `docs/api.md` / `SCRUM.md` à jour.
- `backend/CLAUDE.md` et `backend/AGENTS.md` ne contiennent que l'amorce Laravel Boost (Boost n'est pas installé) : ne pas suivre ses instructions d'installation sans demande explicite.
