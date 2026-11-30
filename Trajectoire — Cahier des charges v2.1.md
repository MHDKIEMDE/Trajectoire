# Trajectoire — Cahier des charges v2.1

Nov 30, 2026 · @MHD

**Projet :** Trajectoire — apprendre le code de la route et la conduite **Porteur :** Mohamed KIEMDE — éditeur **MKD Studio** (prestations web sous le nom OFFICIE), Ouagadougou **Version :** 2.1 (provisoire) — remplace la v2.0 du 23 novembre 2026 **Objectif de lancement :** novembre 2027

## Ce qui change par rapport à la v2.0

| Sujet | v2.0 | v2.1 |
| --- | --- | --- |
| Cible de départ | Les auto-écoles d'abord | **Le candidat seul d'abord**, diffusion par bouche-à-oreille |
| Auto-école, mode salle, paiement | Livrés au lancement | **Codés mais dormants** (ou en simulation) au lancement, activés quand le moment vient |
| Taille des séries | 40 questions par série | **Nombre de questions variable** selon la série |
| Seuils | En nombre de bonnes réponses (25) | En **pourcentage**, pour s'adapter à chaque série |
| Bonnes réponses | Une ou plusieurs | Une ou plusieurs, souvent des paires (ex. A-D, A-B-C) : confirmé |
| Éditeur | OFFICIE | **MKD Studio** (nom de développeur pour toutes les apps) |
| Paiement | Agrégateur au nom d'une entreprise | Agrégateur qui **accepte un particulier** (KYC pièce d'identité), passage en entreprise plus tard |
| IA | Seulement pour préparer le contenu | IA aussi **dans l'app**, sans interface au « style IA » |
| Design | — | UX sobre, professionnelle, responsive, inspirée d'apps existantes (références Pinterest / Dribbble) |

## 1. Vision et objectifs

### 1.1 Vision

Trajectoire veut devenir **la référence pour apprendre et réviser tout ce qui touche au permis de conduire**, d'abord au Burkina Faso, puis dans la sous-région : code de la route, pratique (créneau, manœuvres, circulation), révision pour les titulaires, tests de chauffeurs pour les entreprises.

À long terme, la base doit être assez solide pour qu'un **examen officiel** puisse un jour se faire sur la plateforme, en partenariat avec l'État.

### 1.2 Objectifs du lancement (novembre 2027)

- Les **11 premières séries** du code disponibles, transcrites, corrigées et expliquées.
- Un candidat apprend **seul, hors ligne**, et suit un parcours complet jusqu'à l'examen final.
- L'app se fait connaître **par le bouche-à-oreille** : un lien qu'on partage, une app qu'on installe en un geste.
- Les modules **auto-école, mode salle et paiement** existent dans le code, testés, prêts à être allumés.

### 1.3 Principes

| Principe | Ce que ça veut dire |
| --- | --- |
| Hors ligne d'abord | Apprentissage et examens individuels sans réseau ; les résultats partent quand le réseau revient |
| Pas de compte obligatoire | Le candidat est identifié par un **code**, pas par un nom, un e-mail ou un mot de passe |
| Peu de données | Contenu téléchargé une fois ; échanges réseau minuscules |
| Téléphones modestes | Conçu pour des Android d'entrée de gamme |
| Contenu séparé des images | Chaque image est un fichier rattaché à une question, remplaçable sans rien casser |
| Fondation extensible | Plusieurs catégories de permis, langues et pays prévus dès le départ |
| Interface sobre | Professionnelle, lisible, sans effets « IA » ; on s'inspire de ce qui marche déjà |

### 1.4 Format : PWA

- S'ouvre avec un simple lien, comme un site : idéal pour le bouche-à-oreille.
- S'installe sur l'écran d'accueil et marche hors ligne, comme une application.
- Publiable sur le Play Store plus tard (TWA, package `com.mkdstudio.*`) sans réécriture.

## 2. Publics et offres

| Public | Besoin | Offre | Quand |
| --- | --- | --- | --- |
| **Candidat libre** | Apprendre seul avant l'examen | Séries gratuites au départ, abonnement ensuite | **Lancement** (cible n° 1) |
| **Élève d'auto-école** | Apprendre le code, passer l'examen | Accès payé par l'auto-école | Module prêt, activé plus tard |
| **Auto-école / moniteur** | Cours en salle, suivi des élèves | Licence par élève actif | Module prêt, activé plus tard |
| **Conducteur titulaire** | Réviser un code oublié | Formule « Révision » | Après lancement |
| **Entreprise qui recrute** | Tester un chauffeur | Test à l'unité ou forfait | Plus tard |
| **Entreprise avec une flotte** | Faire réviser ses chauffeurs | Espace entreprise | Long terme |
| **État / ONASER** | Moderniser formation et examen | Partenariat, licence ou cession | Long terme |

## 3. Parcours du candidat

### 3.1 Vue d'ensemble

```
Série 1 ─ Apprendre ──► [Examen série 1 disponible]
   │
   ▼  (débloquée dès la fin de l'apprentissage, quel que soit le score)
Série 2 ─ Apprendre ──► [Examen série 2 disponible]
   │
   ▼
  ...
Série 11 ─ Apprendre ─► [Examen série 11 disponible]

Tous les examens de série passés (quel que soit le score)
   │
   ▼
EXAMEN FINAL : 30 questions tirées dans toutes les séries — réussite à 25/30 (83 %)
```

### 3.2 Règles

1. Un **nouveau candidat** est accueilli par : « Commence par la Série 1. » Seule la série 1 est ouverte.
2. Les séries suivent l'**ordre fixé par l'admin** (de la plus simple à la plus difficile), renumérotées 1, 2, 3…
3. Chaque série a **son propre nombre de questions** ; l'app l'affiche (« Série 4 · 36 questions »).
4. **Apprendre** une série jusqu'au bout débloque l'**examen de cette série** et la **série suivante**, quel que soit le score.
5. L'**examen de série** porte sur **toutes les questions** de la série. Au-dessus du **seuil en pourcentage** (réglable, voir §16), la série reçoit un **badge « validée »** ✅.
6. L'**examen final** ne s'ouvre que lorsque **tous les examens de série ont été passés**, même sous le seuil. Sinon : « Il te reste les examens des séries 4 et 9 avant l'examen final. »
7. Avant l'examen final, l'app montre les **séries faibles** et conseille de les revoir.
8. L'**examen final** tire **30 questions au hasard** dans toutes les séries ; il faut **25/30**. Chaque essai tire 30 nouvelles questions.

### 3.3 Après un examen final raté

- Pour chaque question ratée, l'app indique **sa série d'origine**.
- Consigne claire : « Va refaire l'examen de la série 3 et celui de la série 7. »
- Les examens de série réussis sont **marqués validés et mis en retrait**, mais restent ouverts.

### 3.4 Après n'importe quel échec

1. **Encouragement** adapté au score, jamais négatif :
   - proche du seuil : « Plus que 3 bonnes réponses et c'était bon. Tu y es presque ! »
   - loin du seuil : « Chaque erreur t'apprend quelque chose. On revoit ensemble les questions difficiles. »
2. **Révision des erreurs** : seulement les questions ratées, en mode Apprendre.
3. **Nouvel essai** tout de suite, sans attente.
4. Après **2 échecs de suite** sur le même examen : conseil de refaire la série en mode Apprendre, avec les thèmes à travailler.

## 4. Fonctionnalités candidat

### 4.1 Écran d'accueil (parcours)

- Séries dans l'ordre : 🔒 verrouillée · ▶ en cours · ✔ apprise · ✅ examen validé.
- Nombre de questions et meilleur score par série.
- Bloc **Examen final** (verrouillé tant que tous les examens de série ne sont pas passés).
- Indicateur **« Prêt pour l'examen »**.

### 4.2 Écran d'une question

- **Photo** de la diapo (recadrée, améliorée), en haut.
- **Énoncé et réponses en texte**, recopiés fidèlement de la diapo.
- **4 boutons A B C D** en bas ; seuls les boutons utiles sont actifs (ex. A-B pour 2 choix).
- **Plusieurs bonnes réponses possibles** (ex. A-D, A-B-C, ou OUI/NON en A-B puis en C-D).
- Une question est juste **seulement si toutes les bonnes lettres, et elles seules,** sont cochées.
- **Barre de temps** sous la photo.
- Portrait et paysage (en paysage : photo plus grande, boutons à droite).

### 4.3 Les deux modes

|  | **Apprendre** | **Examen** (série ou final) |
| --- | --- | --- |
| Correction | Après **chaque diapo** | Seulement **à la fin** |
| Après la réponse | Couleurs + **panneau mis en avant** + **explication**, puis **Suivant** | Passage automatique à la diapo suivante |
| Chrono par diapo | **15 s** par défaut (réglable) | **20 s** par défaut (réglable) |
| Score | Seule la **première réponse** compte | Score final |
| Fin | Score + conseil + examen de la série débloqué | Score, correction complète, conseil |

Couleurs : **vert** = bonne réponse cochée · **rouge** = mauvaise réponse cochée · **entouré de vert** = bonne réponse oubliée.

### 4.4 Le chrono

- Réglé par l'admin pour chaque mode (5 à 60 s), avec exception possible **par série**.
- Annonce avant un examen : « 30 questions, 20 secondes par question, environ 10 minutes. »
- **Alerte** (couleur et vibration) sur les 3 dernières secondes.
- À zéro : lettres cochées enregistrées ; **rien de coché = faute** (« temps écoulé ») ; diapo verrouillée.
- **Pas de pause** ; le chrono continue si le candidat quitte l'app.
- **Temps de lecture** avant le chrono, en attendant les voix off : voir §16.

### 4.5 Le panneau mis en avant

Le réflexe à donner : **sur chaque diapo, chercher d'abord le panneau.**

- Après la correction (mode Apprendre) : panneau **entouré** sur la photo, **affiché en grand** avec son **nom** et sa **signification** ; l'explication **commence par lui**.
- Sans panneau (marquage, véhicule, réglementation) : l'app met en avant **l'indice qui compte** — « Cherche l'indice. »
- Un **guide visuel** (icône, petite animation) montre où regarder et où toucher, pour ceux qui lisent difficilement.

### 4.6 Conseil intelligent

Calculé sur le téléphone, sans connexion :

- **Thèmes faibles** : « Tu rates souvent les priorités : 6 erreurs sur 9. »
- **Série conseillée** : celle qui couvre le plus ces thèmes.
- **Mes erreurs** : les questions ratées reviennent, de plus en plus espacées une fois réussies (méthode Leitner).
- **Progression** : courbe des scores.

### 4.7 Hors ligne

- Après le premier téléchargement, tout le parcours individuel marche **sans réseau**.
- Résultats envoyés **dès que le réseau revient**. Installable sur l'écran d'accueil.

### 4.8 Bouche-à-oreille

- Bouton **« Partager Trajectoire »** (lien WhatsApp, Facebook, SMS).
- **Partage d'un résultat** (« J'ai validé la série 5 sur Trajectoire ») avec le lien de l'app.
- Lien de parrainage simple, rattaché au code du candidat (récompense à décider, ex. une semaine offerte).

## 5. IA dans l'app

L'IA sert le candidat **en coulisses** : pas de robot, pas de bulle de chat, pas d'effets « IA » dans l'interface.

| Usage | Rôle | Quand |
| --- | --- | --- |
| Préparation du contenu | Extraction du texte des PDF, recadrage, panneau ou indice, thème, explication proposée — toujours **vérifiés par un humain** | Dès maintenant |
| Amélioration des images | Plus net, moins de taches, couleurs corrigées — chaque image vérifiée | Dès maintenant |
| Conseil personnalisé | Thèmes faibles, série conseillée, rythme de révision (calculé sur le téléphone, sans réseau) | Lancement |
| « Explique-moi autrement » | Une deuxième explication plus simple d'une question, préparée à l'avance et relue (pas générée en direct) | À confirmer |
| Voix off | Lecture des questions en français, mooré, dioula | V3 ou V4 |

Règle : rien de ce qui est montré au candidat n'est généré en direct sans relecture ; tout ce qui marche hors ligne est calculé sur le téléphone.

## 6. Auto-école et moniteur

> **Statut au lancement : codé, testé, dormant.** Le module est livré mais désactivé par un interrupteur dans l'administration. Il peut tourner **en simulation** (fausse auto-école, faux élèves, faux paiements) pour les tests et les démonstrations.

### 6.1 Licence et codes élèves

- L'auto-école prend une **licence** et reçoit des **codes** ; chaque élève reçoit **un code personnel**.
- **Aucun nom obligatoire** : le serveur ne connaît que des codes et des scores. L'auto-école garde le lien code ↔ nom.
- Champ libre **facultatif** : prénom, surnom ou numéro de dossier.
- Un candidat libre déjà inscrit peut **rattacher son code** à une auto-école sans perdre sa progression.

### 6.2 Espace moniteur

- Liste des élèves avec séries apprises, examens passés, scores, thèmes faibles, dernière activité.
- Le parcours remonte **à chaque connexion** de l'élève.
- Lancement du **mode salle**.

### 6.3 Note de préparation et « élève prêt »

| Source | Poids |
| --- | --- |
| Examens faits **en salle** (surveillés) | **70 %** |
| Examens de série faits **seul** | **20 %** |
| Examen final fait **seul** | **10 %** |

- Au-dessus du **seuil** (60 ou 70 %, réglable), le moniteur reçoit une **notification « élève prêt pour l'examen »**.
- Le moniteur peut aussi **déclarer un élève prêt** lui-même.

### 6.4 Après l'examen officiel

- Le moniteur saisit les **résultats**. Élève **reçu** : code désactivé, il sort de la liste et de la facture. Élève **ajourné** : il continue.

### 6.5 Facturation par élève actif

- L'auto-école paie **pour les élèves réellement actifs** dans le mois (30 le mois dernier, 10 ce mois-ci → facture de 10).
- Paliers d'affichage possibles (10, 20, 30, 40, 100, 150 élèves), ajustés au réel.
- Paiement par mobile money.

## 7. Mode salle

> **Statut au lancement : codé, testé, dormant** (activé avec le module auto-école).

### 7.1 Fonctionnement (comme Menti)

1. Le moniteur ouvre une **session** sur son ordinateur et choisit une série ou un examen.
2. Un **code de session** s'affiche à l'écran projeté ; les élèves le tapent et **rejoignent**.
3. Le moniteur passe à la diapo suivante **avec une touche** : **tous les téléphones changent en même temps**.
4. Il peut lire la diapo à voix haute (français, mooré…), puis lancer le chrono.
5. Un **retardataire** arrive **sur la diapo en cours**.
6. À la fin : **score de chaque élève** et **résultats de la classe** (questions les plus ratées).

### 7.2 Connexion

- Chaque élève utilise **sa propre data** ; pas besoin d'être sur le même réseau.
- Échanges très légers : « on est à la diapo 12 » d'un côté, les lettres de l'autre ; les images sont **déjà dans le téléphone**.
- Secours : **partage de connexion** du téléphone du moniteur.
- Une coupure n'arrête pas la session : l'élève se resynchronise au retour du réseau.
- Les examens en salle comptent pour **70 %** de la note de préparation.

## 8. Administration (MKD Studio)

### 8.1 Gestion des séries

- **Ajouter** une série : dépôt du PDF → extraction → fichier à vérifier → publication.
- **Ordre** des séries (glisser-déposer).
- **Mettre à jour** une question ou une image sans casser la progression des candidats.
- **Retirer** une série.

### 8.2 Réglages

| Réglage | Défaut |
| --- | --- |
| Chrono mode Apprendre | 15 s |
| Chrono mode Examen | 20 s |
| Chrono par série (exception) | — |
| Seuil du badge examen de série | **% réglable** (voir §16) |
| Questions de l'examen final | 30 |
| Seuil examen final | 25/30 (83 %) |
| Séries gratuites pour le public | 2 ou 3 |
| Module auto-école + mode salle | **Désactivé** · Simulation · Activé |
| Paiement | **Désactivé** · Simulation · Activé |

### 8.3 Clients et statistiques

- Candidats libres : codes, abonnements, paiements.
- Auto-écoles (quand le module est actif) : licences, codes, élèves actifs, facturation.
- Statistiques : candidats actifs, séries les plus ratées, taux de réussite, partages.

## 9. Contenu et données

### 9.1 Source

- Un PDF par série ; **le nombre de questions varie** d'une série à l'autre (ex. série 57 : page de titre + 40 questions).
- Diapos scannées des années 1980 : texte dans l'image, qualité faible (couleurs rosées, flou).
- 2 à 4 lettres par question, **une ou plusieurs bonnes réponses** (souvent A-D, parfois A-B-C).

### 9.2 Chaîne de préparation

```
PDF ──► Extraction (Claude) ──► Fichier Excel/Sheets ──► Vérification humaine ──► Publication
         • texte de l'énoncé         1 ligne = 1 question       • texte fidèle à la diapo
         • texte des réponses                                     • corrigé fusionné
         • photo recadrée                                         • explication relue
         • image améliorée                                        • panneau / indice vérifié
         • panneau ou indice                                      • image vérifiée
         • thème + explication proposés
```

- Le **texte est recopié tel quel** depuis la diapo (pas de reformulation pour l'instant).
- Les **corrigés existants** sont fusionnés automatiquement.

### 9.3 Amélioration des images

- Traitement **par lot** (Real-ESRGAN, gratuit, ou Topaz, payant) : résolution, bruit, couleurs.
- **Limite** : l'outil devine les détails et peut transformer un chiffre (70 → 10). **Chaque image est vérifiée.**
- L'image **d'origine est conservée** à côté de la version améliorée.

### 9.4 Fiche d'une question

| Champ | Rôle | Exemple (série 57, Q1) |
| --- | --- | --- |
| id | Identifiant stable | Q-000123 |
| serie / ordre | Série et position | Série 1, question 1 |
| source | Origine | PDF série 57, page 2 |
| enonce | Texte de la diapo | Ce panneau annonce le passage éventuel : |
| reponses A-D | Texte de chaque lettre | A : d'animaux domestiques · B : d'animaux sauvages |
| corrige | Lettre(s) juste(s), une ou plusieurs | B |
| explication | **Obligatoire**, commence par le panneau | Regarde ce panneau triangulaire avec un cerf : il annonce un passage d'animaux sauvages. |
| explication\_simple | Facultative, « Explique-moi autrement » | — |
| panneau / indice | Nom, signification, position | A15b « Passage d'animaux sauvages » — zone (x, y, l, h) |
| theme | Thème du code | Signalisation |
| categories\_permis | Catégories concernées | B (à vérifier) |
| image | Fichier rattaché, versionné | img-000123-v2.jpg |
| statut | Brouillon / vérifié / publié | Vérifié |

### 9.5 Séparation images / questions

- L'image est **un fichier rattaché**, avec **historique des versions** (date, origine, auteur).
- Remplacer une vieille diapo par une **photo prise au Burkina** ne change ni l'identifiant, ni la progression.
- Le jour venu : « Le système est à nous ; le volet images est à refaire avec vos droits. »

### 9.6 Thèmes (à ajuster)

Signalisation · Intersections et priorités · Dépassement · Vitesse · Arrêt et stationnement · Route et autoroute · Croisement et circulation · Usagers vulnérables · Conducteur (alcool, fatigue, médicaments) · Véhicule et équipements · Réglementation · Premiers secours

### 9.7 Catégories de permis et langues

- Chaque question porte une ou plusieurs **catégories de permis** ; ajouter moto ou poids lourd = **ajouter du contenu**, sans reconstruire. Liste officielle au Burkina **à vérifier**.
- Interface en français ; textes **externalisés** dès le départ pour le mooré, le dioula et d'autres langues.

## 10. Triche et connexion

### 10.1 Principe

**Un examen ne dépend jamais du réseau pendant qu'il se déroule.**

1. Au lancement, les questions sont **déjà dans le téléphone** (ou téléchargées et chiffrées).
2. Les réponses sont **enregistrées sur le téléphone** au fur et à mesure.
3. Elles sont **envoyées à la fin**, ou dès que le réseau revient.

### 10.2 Coupure de réseau ≠ triche

| Événement | Traitement |
| --- | --- |
| **Le réseau coupe** | L'examen continue normalement, rien n'est signalé |
| **Le candidat quitte l'app** | Le chrono continue ; la sortie est **enregistrée et signalée** (nombre et durée) |
| **L'app se ferme / le téléphone redémarre** | L'examen reprend où il en était, temps écoulé décompté ; c'est signalé |

### 10.3 Mesures anti-triche

- **Ordre et tirage différents** pour chaque candidat (examen final, tests).
- **Chrono continu**, pas de pause, pas de retour en arrière en examen.
- **Codes à usage unique** pour les tests d'entreprise.
- Les examens **en salle** pèsent le plus dans la note de préparation.
- Plus tard : **tablettes verrouillées** prêtées en salle.
- Limite assumée : à distance, on ne peut pas empêcher totalement l'aide d'un tiers.

## 11. Architecture technique

### 11.1 Vue d'ensemble

```
┌──────────────────────────┐        ┌──────────────────────────────┐
│  PWA candidat / moniteur │◄──────►│  Serveur Laravel (API)        │
│  • hors ligne (cache)    │  HTTPS │  • codes, résultats, partages │
│  • IndexedDB             │        │  • abonnements, facturation   │
│  • examens chiffrés      │◄──────►│  • Reverb (mode salle)        │
│  • file d'envoi          │   WS   │  • interrupteurs de modules   │
└──────────────────────────┘        └──────────────┬───────────────┘
                                                   │
                          ┌────────────────────────┼─────────────────────┐
                          ▼                        ▼                     ▼
                 Base de données           Stockage images        Mobile money
                 (questions, séries,       (versions, CDN)        (agrégateur)
                  codes, résultats)
```

### 11.2 Choix proposés (à confirmer)

| Élément | Proposition |
| --- | --- |
| Front | PWA légère (Svelte + Vite), service worker, IndexedDB (Dexie.js) |
| Back | **Laravel** (API, admin, abonnements, facturation) |
| Modules dormants | **Feature flags** côté serveur (désactivé / simulation / activé) |
| Temps réel (salle) | **Laravel Reverb** (WebSocket) |
| Base de données | MySQL ou PostgreSQL |
| Images | Stockage objet + CDN, versions conservées |
| Paiement | Agrégateur mobile money (Orange, Moov, Wave) acceptant un particulier ; mode simulation tant qu'il n'est pas branché |
| Notifications | Push web, SMS en secours si besoin |
| Play Store | TWA (`com.mkdstudio.*`), plus tard |

### 11.3 Exigences

| Exigence | Cible |
| --- | --- |
| Téléphones | Android d'entrée de gamme ; utilisable sur iPhone |
| Poids de l'app (hors contenu) | < 300 Ko |
| Contenu | \~2 Mo par série ; \~25 Mo pour 11 séries |
| Mode salle | Quelques Ko par session et par élève |
| Lisibilité | Texte ≥ 16 px, boutons ≥ 64 px |
| Disponibilité serveur | Les examens individuels n'en dépendent pas |

### 11.4 Qualité et reprise

- Code versionné sur **Git** ; **tests automatiques** sur correction, chrono, déblocage, seuils en %, note de préparation, facturation, interrupteurs de modules.
- **Documentation** à jour : architecture, base de données, API, déploiement.
- Un autre développeur doit pouvoir reprendre le projet **sans le porteur**.

## 12. Modèle économique et paiement

> Propositions à tester avant de fixer les prix. Ce sont des estimations, pas un conseil financier.

### 12.1 Stratégie

**Commencer par le candidat seul.** L'app gratuite au départ se fait connaître par le bouche-à-oreille ; l'abonnement public apporte les premiers revenus. Les auto-écoles viennent ensuite, quand le module est allumé : elles apportent des élèves d'un coup et un revenu régulier.

### 12.2 Tarifs proposés

| Offre | Prix proposé |
| --- | --- |
| Public — gratuit | 2 ou 3 premières séries |
| Public — semaine | 1 000 FCFA |
| Public — mois | 2 500 FCFA |
| Public — « Pass examen » | 5 000 FCFA pour 3 mois |
| Auto-école (module activé) | 1 500 FCFA par élève actif et par mois |
| Formule Révision (titulaires) | Moins chère que l'abonnement candidat (à fixer) |
| Test de recrutement chauffeur | 2 000 à 5 000 FCFA par test, ou forfait |
| Espace entreprise (flotte) | Abonnement mensuel par chauffeur (à fixer) |

### 12.3 Paiement sans entreprise immatriculée

- Aujourd'hui : **pas encore d'IFU ni de RCCM**.
- Étape 1 : un **agrégateur qui accepte un particulier** avec KYC (pièce d'identité), pour Orange Money, Moov Money et Wave. SasPay est à l'étude ; à comparer avec les autres agrégateurs ouest-africains sur ce critère.
- Étape 2 : création de l'entreprise, puis passage du compte au nom de l'entreprise.
- Tant que rien n'est branché : **paiement en simulation**, l'accès se débloque à la main ou par code.
- Le déblocage passe par le **code du candidat**, pas par un compte (le principe « pas de compte » reste vrai).

### 12.4 Exemple de revenus

- 300 abonnés publics au mois × 2 500 FCFA ≈ **750 000 FCFA / mois**
- 20 auto-écoles × 40 élèves × 1 500 FCFA ≈ **1 200 000 FCFA / mois** (une fois le module activé)
- Coûts principaux : hébergement, frais mobile money, support.

### 12.5 Autres sources possibles

Assurances (flottes formées) · programmes de sécurité routière (ONG, bailleurs) · licence ou cession à l'État.

## 13. Feuille de route

### 13.1 Jusqu'au lancement : une micro-version par mois

| Mois | Micro-version | Contenu |
| --- | --- | --- |
| Déc. 2026 | 0.1 — Série 57 test | 40 questions transcrites, explications, panneaux, image améliorée : **validation du format** |
| Janv. 2027 | 0.2 — 11 séries | Transcription, vérification, images de toutes les séries |
| Févr. 2027 | 0.3 — App de base | Mode Apprendre, panneau mis en avant, chrono, hors ligne |
| Mars 2027 | 0.4 — Examens | Parcours, examens de série, examen final, seuils en %, encouragements, révision des erreurs |
| Avr. 2027 | 0.5 — Premiers candidats | Diffusion gratuite à un petit cercle (amis, bouche-à-oreille), retours d'usage |
| Mai 2027 | 0.6 — Codes candidats | Serveur Laravel, codes, envoi des résultats au retour du réseau, partage et parrainage |
| Juin 2027 | 0.7 — Paiement | Abonnements publics, simulation puis agrégateur réel |
| Juil. 2027 | 0.8 — Module auto-école | Codes élèves, espace moniteur, note de préparation, facturation — **dormant** |
| Août–sept. 2027 | 0.9 — Mode salle | Sessions avec code, synchronisation — **dormant**, testé en simulation |
| Oct. 2027 | 0.95 — Finitions | Anti-triche, tests sur Android d'entrée de gamme |
| **Nov. 2027** | **1.0 — Lancement** | Lancement public |

Les étapes **avril** et **octobre** comptent le plus : ce sont les vrais utilisateurs qui montrent ce qui marche.

### 13.2 Après le lancement

| Version | Contenu |
| --- | --- |
| 1.x | **Activation** du module auto-école et du mode salle, avec 1 ou 2 auto-écoles amies |
| 2 | **Formule Révision** (titulaires) : séries sans verrou, test de niveau, quiz par thème |
| 2 | **Module pratique** : créneau, manœuvres, fiches de l'examen pratique, conseils de circulation au Burkina |
| 3 ou 4 | **Voix off** français, mooré, dioula ; gros bouton de lecture ; chrono après la lecture |
| 4+ | **Autres catégories de permis** ; **tests de recrutement** pour entreprises |
| Long terme | Espace entreprise, tablettes verrouillées, pays voisins, examen officiel avec l'État |
| Progressif | **Remplacement des diapos** par des photos prises au Burkina |

## 14. Juridique et propriété

> Points à faire vérifier par un juriste. Le porteur a choisi de **commencer par le produit** et de traiter ces sujets en parallèle.

| Sujet | Action |
| --- | --- |
| **Droits sur les diapos** | Les diapos portent « PROGRES AUTO-ECOLE » et « ECOLAUTO ». Obtenir un accord écrit de l'éditeur, ou remplacer progressivement par des photos propres. Le texte est recopié tel quel pour l'instant : la formulation peut aussi être protégée. |
| **Conformité au code burkinabè** | Certaines diapos viennent du code français. Faire valider par un **moniteur agréé** ; viser un partenariat avec l'**ONASER** / le ministère des Transports. |
| **Données personnelles** | Stocker le minimum (codes, pas de noms). Se renseigner auprès de la **CIL**. |
| **Entreprise** | Aujourd'hui en particulier (sans IFU ni RCCM). Créer la structure avant d'activer la facturation des auto-écoles ; **contrat type** auto-école. |
| **Marque** | Déposer « Trajectoire » (et « MKD Studio » si besoin) à l'**OAPI** **avant toute présentation publique**. |
| **Antériorité** | Historique Git, **dépôt daté** du projet (BBDA ou huissier). |
| **Présentations publiques** | Montrer le produit, jamais le code ni l'architecture détaillée ; **accord de confidentialité** avec les partenaires. |
| **Développeurs externes** | Contrat qui **cède les droits** sur le code au porteur / à son entreprise. |

Une idée seule n'est pas protégée ; le **code, le design et les textes originaux** le sont par le droit d'auteur.

## 15. Préparer une reprise, une vente ou une subvention

1. **Contenu propre** : chaque question vérifiée, avec source, thème, catégorie de permis et historique.
2. **Solidité technique** : code documenté, tests automatiques, déploiement reproductible, reprise possible sans le porteur.
3. **Preuve d'usage** : candidats actifs, partages, puis auto-écoles et **taux de réussite à l'examen officiel**.
4. **Propriété claire** : marque déposée, entreprise propriétaire du code, contrats de cession, images propres ou sous accord.
5. **Volet images séparé** : vendable sans les diapos de l'éditeur.

## 16. Points ouverts

1. **Seuil du badge d'examen de série en %** : 62 % (l'ancien 25/40) ou 83 % (comme l'examen final) ?
2. **Arrondi** du seuil quand la série a un nombre de questions qui ne tombe pas juste (ex. 83 % de 36 = 29,9 → 30 ?).
3. **Temps de lecture** avant le chrono : ajouté selon la longueur du texte, ou inclus dans le temps fixé ?
4. **Ordre des 11 séries** et numérotation ; **nombre de questions** de chacune.
5. **Format des fichiers de corrigés** existants.
6. **Catégorie de permis** des 11 séries et liste officielle des catégories au Burkina.
7. **Nombre de séries gratuites** (2 ou 3) et ce qui reste gratuit après (ex. mode Apprendre seul).
8. **Récompense de parrainage** (ex. une semaine offerte) : oui ou non ?
9. **« Explique-moi autrement »** : à faire pour le lancement ou plus tard ?
10. **Agrégateur de paiement** : lequel accepte un particulier avec KYC (SasPay ou autre) ?
11. **Date d'activation** du module auto-école et du mode salle.
12. **Seuil « élève prêt »** (60 ou 70 %), **validité d'un code élève**, **prorata** en cours de mois.
13. **Diapos inadaptées au Burkina** : garder, signaler ou retirer ?
14. **Prix définitifs** après test.

## 17. Critères d'acceptation du lancement (1.0)

**Contenu**

- [ ] 11 séries transcrites, corrigées, expliquées, avec panneau ou indice et image vérifiée.
- [ ] Chaque série a son propre nombre de questions ; les questions à plusieurs bonnes réponses sont corrigées juste.

**Candidat**

- [ ] Un nouveau candidat n'ouvre que la série 1 ; la suivante s'ouvre à la fin de l'apprentissage.
- [ ] L'examen de série s'ouvre à la fin de l'apprentissage ; le badge s'affiche au-dessus du seuil en %.
- [ ] L'examen final ne s'ouvre qu'après tous les examens de série ; il tire 30 questions au hasard ; réussite à 25/30.
- [ ] Après un examen final raté, l'app indique les séries d'origine des erreurs et les examens à refaire.
- [ ] Les modes Apprendre et Examen respectent correction, chrono et score.
- [ ] Le panneau (ou l'indice) est entouré et expliqué après chaque correction.
- [ ] Tout le parcours individuel marche hors ligne ; les résultats partent au retour du réseau.
- [ ] Le candidat peut partager l'app et un résultat en un geste.

**Paiement**

- [ ] Abonnement public payable par mobile money (ou en simulation si l'agrégateur n'est pas prêt) ; déblocage par code, sans compte.

**Modules dormants**

- [ ] Module auto-école et mode salle livrés, testés en simulation, activables depuis l'administration sans nouvelle mise à jour de l'app.

**Sécurité et qualité**

- [ ] Une coupure de réseau n'est pas signalée comme triche ; une sortie de l'app l'est.
- [ ] Testé sur un Android d'entrée de gamme avec de vrais candidats.
