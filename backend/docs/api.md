# API candidat Trajectoire — v1

Contrat d'API pour l'app candidat (PWA / Flutter). Sprint 2 (S2-1, S2-2, S2-3, S2-6).

- **Base** : `https://<hôte>/api/v1` (en local : `http://localhost:8000/api/v1`).
- **Format** : JSON, `Accept: application/json` conseillé. Dates en ISO 8601.
- **Documentation OpenAPI générée** (Scramble) : `/docs/api` (interface) et `/docs/api.json` (spécification).
  Accès libre quand `APP_ENV=local` ; ailleurs, réservé aux comptes admin connectés au back-office (gate `viewApiDocs`).
- **Authentification** : jeton Sanctum de **candidat**, `Authorization: Bearer <jeton>`. Les comptes admin (`User`) ne
  peuvent pas appeler les routes candidat.
- **Erreurs** : `401` jeton absent/invalide (toujours en JSON, même sans en-tête `Accept`), `404` ressource absente, `422` validation (`{"message", "errors": {champ: [..]}}`),
  `429` trop de requêtes (en-tête `Retry-After`).

| Méthode | Chemin | Auth | Limite de débit |
| --- | --- | --- | --- |
| `POST` | `/candidats` | aucune | 10/min et 100/h par IP |
| `POST` | `/candidats/restaurer` | aucune | 5/min et 30/h par IP |
| `GET` | `/catalogue` | jeton candidat | 120/min par candidat |
| `GET` | `/series/{id}/paquet` | jeton candidat | 120/min par candidat |
| `POST` | `/resultats` | jeton candidat | 120/min par candidat |
| `GET` | `/reglages` | aucune (agent Réglages) | — |
| `GET` | `/mini-test` | aucune | 60/min par IP |
| `POST` | `/mini-test/essais` | aucune | 30/min par IP |

---

## Décisions

1. **Contenu derrière le jeton candidat.** Catalogue et paquets exigent un jeton (obtenu sans compte, en un appel).
   Cela permet de tracer l'usage, de limiter le débit par candidat et prépare la distinction séries gratuites /
   payantes (§8.2) : voir « Verrouillage commercial » ci-dessous.
2. **Corrigé en clair dans le paquet** (décision Scrum master). La correction se fait hors ligne sur le téléphone ;
   chiffrer ou masquer le corrigé ne protégerait rien puisque la clé serait dans l'app.
3. **Identifiants stables** : une question est identifiée par sa référence `Q-000123`, qui ne change jamais
   (modification du texte, du corrigé, de l'image…). La progression du téléphone s'appuie dessus.
4. **Version de paquet** (`series.version_paquet`, démarre à 1) incrémentée automatiquement (observers) quand :
   une question de la série devient publiée ; une question publiée est modifiée, dépubliée, supprimée, restaurée ou
   change de série (les deux séries) ; l'image courante d'une question publiée change (nouvelle version ou
   retour à une ancienne) ; ses catégories de permis changent ; le panneau ou le thème qu'elle utilise est modifié ;
   le titre, l'ordre ou un chrono de la série change. Les brouillons / questions vérifiées n'ont aucun effet.
5. **ETag** : paquet = `"paquet-{id}-v{version}-f{format}"` (calculé sans charger les questions) ; catalogue = empreinte
   des séries publiées. `If-None-Match` identique → `304` sans corps. `Cache-Control: private`.
6. **Restauration de code** : les anciens jetons **ne sont pas révoqués**, pour que l'ancien téléphone puisse encore
   envoyer ses résultats hors ligne en attente (sinon perte de données). En revanche un code n'a jamais plus de
   **3 jetons actifs** : chaque restauration supprime les plus anciens (limite le partage d'un même code, utile quand
   l'abonnement arrivera). Code inconnu et code mal formé donnent la même réponse `422` (anti-énumération).
7. **Résultats : validation par élément.** Un élément invalide n'empêche pas l'enregistrement des autres ; la réponse
   donne le statut de chacun. Le lot est limité à **50** éléments. Idempotence par `(candidat, client_uuid)` : le
   premier envoi fait foi, les suivants renvoient `deja_present` même si le contenu diffère.
8. **Score** : le score déclaré par le téléphone est conservé (c'est ce que le candidat a vu, badge compris).
   Si les réponses détaillées sont envoyées, le serveur recalcule `score_serveur` avec les corrigés **actuels**
   (`CorrectionService`) ; `null` si une question est inconnue. Le pourcentage est recalculé (`score × 100 / total`,
   2 décimales) et un pourcentage envoyé incohérent (écart > 0,01) rend l'élément invalide.
9. **Horodatage** : `fait_le` (horloge du téléphone) est conservé tel quel, même s'il est ancien ; `recu_le` est
   l'heure de réception serveur.

---

## POST /candidats — créer un code

Corps (facultatif) :

```json
{ "parrain_code": "TRJ-7K4M-2P" }
```

`parrain_code` doit exister (casse et tirets tolérés). Réponse `201` :

```json
{
  "data": {
    "code": "TRJ-836F-UD",
    "jeton": "1|r4YXaFnYHZWCLX4fnQUAMSxvzXnE3r2fRodtgY128b03b98f",
    "parrain_code": null,
    "cree_le": "2026-11-30T16:52:06+00:00"
  }
}
```

Format du code : `TRJ-XXXX-XX`, alphabet `23456789ABCDEFGHJKMNPQRSTUVWXYZ` (ni 0/O, ni 1/I/L), ≈ 887 millions de
combinaisons. Le jeton n'est affiché qu'une fois : le stocker sur le téléphone. Le **code** est à faire noter au candidat.

Erreur `422` : `{"message": "Code de parrainage inconnu.", "errors": {"parrain_code": ["Code de parrainage inconnu."]}}`.

## POST /candidats/restaurer — changement de téléphone

```json
{ "code": "trj 836f ud" }
```

Réponse `200` : même forme que la création (nouveau jeton). Code inconnu ou mal formé, `422` :

```json
{ "message": "Code inconnu ou invalide.", "errors": { "code": ["Code inconnu ou invalide."] } }
```

## GET /catalogue — séries disponibles

Séries **publiées**, triées par ordre du parcours.

```json
{
  "data": [
    {
      "id": 1,
      "titre": "Série 1",
      "ordre": 1,
      "nb_questions": 40,
      "version_paquet": 3,
      "etag": "\"paquet-1-v3-f1\"",
      "taille_octets": 2123456,
      "taille_json_octets": 48210,
      "taille_images_octets": 2075246,
      "url_paquet": "https://trajectoire.example/api/v1/series/1/paquet",
      "acces": "gratuite",
      "verrouillee": false,
      "raison_verrou": null
    }
  ],
  "meta": {
    "paiement_en_vigueur": true,
    "series_gratuites": 3,
    "abonne": false,
    "abonne_jusqu_au": null,
    "examen_final": { "acces": "payante", "verrouille": true }
  }
}
```

- `nb_questions` : questions publiées uniquement (celles du paquet).
- `etag` : à comparer avec celui du paquet stocké ; s'il diffère, retélécharger.
- Tailles approximatives (mises en cache par version) ; les images absentes du disque sont ignorées.
- En-tête `ETag` sur la réponse ; renvoyer `If-None-Match` → `304`. L'ETag intègre l'état du paiement,
  le nombre de séries gratuites et l'abonnement du candidat : il change dès que l'un d'eux change.

### Verrouillage commercial (§8.2, §12.2)

| Module `paiement` | Séries 1 à N (N = `series_gratuites`) | Séries suivantes | Examen final |
| --- | --- | --- | --- |
| `desactive` | `libre` | `libre` | `libre` |
| `simulation` ou `active`, non abonné | `gratuite` | `payante` → **verrouillée** | `payante` → **verrouillé** |
| `simulation` ou `active`, abonné | `gratuite` | `abonnement` | `abonnement` |

- Toutes les séries restent **visibles** au catalogue ; une série verrouillée s'affiche avec un cadenas.
- La position compte parmi les séries **publiées**, dans l'ordre du parcours.
- Abonnement : `candidats.abonne_jusqu_au` dans le futur (renseigné plus tard par la passerelle de paiement).
- L'examen final est tiré sur le téléphone : le serveur n'expose que `meta.examen_final`, l'app le respecte.
- Les résultats déjà obtenus ne sont jamais refusés pour une raison commerciale (`POST /resultats` inchangé).

## GET /series/{id}/paquet — contenu hors ligne

`404` si la série n'existe pas ou n'est pas publiée. `403` si elle est verrouillée pour ce candidat
(vérifié avant l'ETag : jamais de `304` sur un contenu verrouillé) :

```json
{ "message": "Cette série est réservée aux abonnés.", "raison": "abonnement_requis", "acces": "payante" }
```

Seules les questions **publiées** y figurent, triées par `ordre`.

```json
{
  "data": {
    "id": 1,
    "titre": "Série 1",
    "ordre": 1,
    "version_paquet": 3,
    "format": 1,
    "chrono_apprendre": null,
    "chrono_examen": 25,
    "questions": [
      {
        "id": "Q-000001",
        "ordre": 1,
        "enonce": "Ce panneau annonce le passage éventuel :",
        "reponses": { "A": "d'animaux domestiques", "B": "d'animaux sauvages" },
        "corrige": ["B"],
        "explication": "Regarde ce panneau triangulaire avec un cerf : il annonce un passage d'animaux sauvages.",
        "explication_simple": null,
        "theme": { "id": 1, "nom": "Signalisation" },
        "panneau": { "code": "A15b", "nom": "Passage d'animaux sauvages", "signification": "Danger : passage d'animaux sauvages" },
        "indice": null,
        "zone": { "x": 40, "y": 20, "l": 25, "h": 30 },
        "categories_permis": [{ "code": "B", "libelle": "Voiture" }],
        "image": { "url": "https://trajectoire.example/storage/questions/img-000001-v2.jpg", "version": 2 }
      }
    ]
  }
}
```

- `chrono_*` : secondes par question ; `null` = réglage global (`GET /reglages`, `chronos`).
- `format` : version de la structure JSON (≠ version du contenu).
- `image` : image courante (version active), URL absolue ; `null` si pas encore d'image. Les images se téléchargent
  à part (ETag/cache HTTP du serveur de fichiers, plus tard CDN).
- `zone` : position du panneau sur l'image en % (`x`, `y`, largeur `l`, hauteur `h`), ou `null`.

Requête conditionnelle :

```
GET /api/v1/series/1/paquet
Authorization: Bearer 1|…
If-None-Match: "paquet-1-v3-f1"

HTTP/1.1 304 Not Modified
ETag: "paquet-1-v3-f1"
```

## POST /resultats — synchronisation (lot idempotent)

Corps : 1 à 50 résultats.

```json
{
  "resultats": [
    {
      "client_uuid": "6f1c2b9e-3a4d-4c1e-9f7a-2b8e5d0c1a11",
      "mode": "examen_serie",
      "serie_id": 1,
      "score": 2,
      "total": 2,
      "pourcentage": 100,
      "duree_secondes": 41,
      "sorties_app": 1,
      "duree_sorties_secondes": 6,
      "fait_le": "2026-12-20T09:15:00+00:00",
      "reponses": [
        { "question_id": "Q-000001", "cochees": ["B"], "temps_secondes": 8 },
        { "question_id": "Q-000002", "cochees": [], "temps_secondes": 20 }
      ]
    }
  ]
}
```

| Champ | Règle |
| --- | --- |
| `client_uuid` | obligatoire, UUID généré par le téléphone (clé d'idempotence) |
| `mode` | `apprendre`, `examen_serie` ou `examen_final` |
| `serie_id` | obligatoire sauf `examen_final` (où il doit être `null`/absent) ; série existante |
| `score`, `total` | entiers, `0 ≤ score ≤ total`, `1 ≤ total ≤ 500` |
| `pourcentage` | facultatif ; s'il est fourni, doit valoir `score × 100 / total` à 0,01 près |
| `duree_secondes` | obligatoire, 0 à 86 400 |
| `sorties_app`, `duree_sorties_secondes` | facultatifs (§10.2 : sorties d'app signalées) |
| `fait_le` | obligatoire, date ISO 8601 du téléphone |
| `reponses` | facultatif ; si présent, autant d'éléments que `total`, `question_id` distincts, `cochees` ⊂ {A,B,C,D} (vide = temps écoulé) |

Réponse `200` (toujours, si l'enveloppe est valide) :

```json
{
  "data": [
    { "index": 0, "client_uuid": "6f1c2b9e-3a4d-4c1e-9f7a-2b8e5d0c1a11", "statut": "cree", "id": 12, "score_serveur": 1 },
    { "index": 1, "client_uuid": "0b7e…", "statut": "deja_present", "id": 9 },
    { "index": 2, "client_uuid": "c2d1…", "statut": "invalide", "erreurs": { "score": ["The score field must be less than or equal to 40."] } }
  ],
  "resume": { "crees": 1, "deja_presents": 1, "invalides": 1 }
}
```

Conduite de l'app : retirer de la file d'envoi les éléments `cree` et `deja_present` ; mettre de côté (journal)
les `invalide` — les renvoyer tels quels ne changera rien. En cas d'erreur réseau, `5xx` ou `429`, renvoyer le
lot entier plus tard : c'est sans risque grâce à `client_uuid`.

`422` seulement si l'enveloppe est invalide (`resultats` absent, vide, pas une liste ou plus de 50 éléments).

## GET /reglages — réglages de l'app (agent Réglages, S2-4/S2-5)

Public. Exemple observé sur la base de dev :

```json
{
  "version": "2b11c7ef42e9ca07",
  "chronos": { "apprendre": 15, "examen": 20 },
  "seuils": { "badge_serie": 83.0, "examen_final": 83.0, "mode_arrondi": "ceil" },
  "examen_final": { "nombre_questions": 30, "bonnes_reponses_requises": 25 },
  "series_gratuites": 3,
  "modules": { "module_auto_ecole": "desactive", "module_salle": "desactive", "paiement": "desactive" }
}
```

Voir la documentation de l'agent Réglages pour le détail.

---

## GET /mini-test — découverte sans code

Public : 10 questions fixes, choisies dans l'admin (Questions, action « Ajouter au mini-test »), pour essayer l'app
avant de créer un code.

```json
{ "data": { "disponible": true, "nombre_questions": 10, "bonnes_reponses_requises": 9, "message_fin": "Sur l'app Trajectoire, …", "questions": [ { "id": "Q-000001", "ordre": 1, "…": "…" } ] } }
```

- `questions` : même format que dans le paquet d'une série (corrigé, explication, image), avec `ordre` de 1 à 10.
- `disponible: false` et `questions: []` tant que 10 questions **publiées**, dans des séries **publiées**, ne sont pas
  choisies : l'app masque alors le mini-test.
- Une question dépubliée quitte le mini-test et doit être choisie à nouveau après republication.
- Ces 10 questions sont publiques même si leur série est payante : l'administrateur les choisit en connaissance de cause.
- La correction s'affiche sur le téléphone, puis l'essai est envoyé avec `POST /mini-test/essais` (pas `POST /resultats`).
- `message_fin` : à afficher avec le score, réussi ou non ; modifiable dans l'admin (Réglages).
- En-tête `ETag` ; `If-None-Match` identique → `304` sans corps.

## POST /mini-test/essais — suivi du mini-test

Public. Le serveur corrige l'essai et donne un numéro à l'utilisateur.

```json
{
  "visiteur_uuid": "0d9f7c1e-…",
  "client_uuid": "5b1c2a90-…",
  "reponses": [ { "question_id": "Q-000001", "cochees": ["B"] } ]
}
```

`201` au premier envoi, `200` si le même essai est renvoyé (le premier envoi fait foi) :

```json
{ "data": { "numero": "MT-000042", "score": 9, "total": 10, "reussi": true, "message": "Sur l'app Trajectoire, …" } }
```

- `visiteur_uuid` : UUID aléatoire créé une fois par le téléphone et conservé ; même UUID = même numéro. Aucun nom,
  téléphone ni adresse IP n'est enregistré avec l'essai. Réinstaller l'app donne donc un nouveau numéro.
- `client_uuid` : UUID de l'essai (idempotence). Hors ligne, garder l'essai et l'envoyer au retour du réseau.
- `reponses` : les 10 questions du mini-test, une fois chacune ; `cochees` vide = temps écoulé.
- `reussi` : même seuil que le badge d'une série (83 % → 9/10), figé au moment de l'envoi.
- `422` si les questions ne sont plus celles du mini-test actuel : recharger `GET /mini-test`.
- Suivi dans l'admin : Suivi > Mini-test.

---

## Abonnement (Sprint 3)

| Méthode | Chemin | Auth | Rôle |
| --- | --- | --- | --- |
| `GET` | `/offres` | jeton candidat | offres proposées + prix par jour |
| `POST` | `/abonnements` | jeton candidat | lancer un paiement pour une offre |
| `GET` | `/abonnements/{reference}` | jeton candidat | état d'un paiement (le sien uniquement) |
| `POST` | `/paiements/webhook/{pilote}` | signature du pilote | notification de l'agrégateur |

**Pilotes** (choisis selon le module `paiement`) : `desactive` → aucun paiement (409) ; `simulation` → pilote
`simulation` (aucun argent) ; `active` → `PAIEMENT_PILOTE` (`manuel` tant qu'aucun agrégateur n'est branché :
le candidat envoie l'argent par mobile money avec sa référence, un admin confirme dans le back-office).

**Règles** : un paiement confirmé ajoute sa durée à la fin de l'abonnement en cours (ou à maintenant s'il est
expiré) ; confirmer est idempotent (webhook rejoué = aucun effet) ; relancer la même offre réutilise le paiement
en attente ; pas de prélèvement automatique.

### GET /offres

```json
{
  "data": [
    { "code": "pass_7_jours", "nom": "Pass 7 jours", "accroche": "Pour réviser juste avant l'examen",
      "prix_fcfa": 1000, "duree_jours": 7, "prix_par_jour_fcfa": 143, "mise_en_avant": false },
    { "code": "pass_examen", "nom": "Pass Examen", "accroche": "3 mois pour préparer ton permis tranquillement",
      "prix_fcfa": 5000, "duree_jours": 90, "prix_par_jour_fcfa": 56, "mise_en_avant": true }
  ],
  "meta": { "paiement_en_vigueur": true, "pilote": "manuel", "prelevement_automatique": false,
            "abonne": false, "abonne_jusqu_au": null }
}
```

### POST /abonnements

Corps : `{"offre": "pass_examen"}`. `201` (nouveau) ou `200` (paiement en attente réutilisé) ; `409`
`{"raison": "paiement_desactive"}` ; `422` offre inconnue ou retirée.

```json
{
  "data": {
    "reference": "PAY-01JDX4K2MZ", "offre": "Pass Examen", "montant_fcfa": 5000, "duree_jours": 90,
    "pilote": "manuel", "statut": "en_attente", "confirme_le": null, "abonne_jusqu_au": null,
    "instructions": { "type": "manuel", "url": null,
      "message": "Envoie 5000 FCFA par Orange Money, Moov Money ou Wave au 70 00 00 00, en indiquant la référence PAY-01JDX4K2MZ. Ton accès est débloqué dès réception." },
    "cree_le": "2026-12-01T10:00:00+00:00"
  }
}
```

`GET /abonnements/{reference}` renvoie la même forme, sans `instructions`. Quand `statut` passe à `confirme`,
`abonne_jusqu_au` donne la date à afficher (« Valable jusqu'au … ») ; recharger alors le catalogue (son ETag change).

### POST /paiements/webhook/simulation

Corps `{"reference": "PAY-…", "statut": "confirme"|"echoue", "transaction": "SIM-…", "montant": 5000}`,
en-tête `X-Signature` = HMAC-SHA256 hexadécimal du corps brut avec `PAIEMENT_SIMULATION_SECRET`.
Réponses : `200 {"reference", "statut"}` · `401` signature invalide · `404` référence inconnue · `422` montant
différent (rien n'est appliqué). Traité même si le module a été désactivé entre-temps (l'argent est reçu).

## Démo (curl)

```bash
B=http://localhost:8000/api/v1
H='-H Accept:application/json -H Content-Type:application/json'

# 1. Créer un code
curl -s -X POST $B/candidats $H
JETON='1|…'   # data.jeton de la réponse

# 2. Catalogue (puis 304 avec l'ETag reçu)
curl -si $B/catalogue $H -H "Authorization: Bearer $JETON"

# 3. Paquet de la série 1 (puis 304 avec If-None-Match)
curl -si $B/series/1/paquet $H -H "Authorization: Bearer $JETON"
curl -si $B/series/1/paquet $H -H "Authorization: Bearer $JETON" -H 'If-None-Match: "paquet-1-v1-f1"'

# 4. Envoyer deux fois le même résultat → "cree" puis "deja_present"
LOT='{"resultats":[{"client_uuid":"6f1c2b9e-3a4d-4c1e-9f7a-2b8e5d0c1a11","mode":"examen_serie","serie_id":1,"score":30,"total":40,"duree_secondes":812,"fait_le":"2026-12-20T09:15:00+00:00"}]}'
curl -s -X POST $B/resultats $H -H "Authorization: Bearer $JETON" -d "$LOT"
curl -s -X POST $B/resultats $H -H "Authorization: Bearer $JETON" -d "$LOT"
```
