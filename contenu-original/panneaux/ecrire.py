"""Écrit le CSV d'import des panneaux : noms et significations originaux.

    python3 -I contenu-original/panneaux/ecrire.py
"""
import csv
from pathlib import Path

ICI = Path(__file__).parent
FAMILLES = {
    "Danger": [
        ("A1a", "Virage à droite", "La route tourne à droite. Ralentis avant le virage et reste bien sur ta droite."),
        ("A1b", "Virage à gauche", "La route tourne à gauche. Ralentis avant le virage et ne coupe pas la voie d'en face."),
        ("A1c", "Plusieurs virages, le premier à droite", "Des virages se suivent, et le premier tourne à droite. Garde une vitesse basse jusqu'au dernier."),
        ("A2b", "Dos-d'âne", "Un ralentisseur est posé sur la route. Freine avant de l'atteindre, pas dessus."),
        ("A3", "Route qui se rétrécit", "La route devient plus étroite des deux côtés. Ralentis et prépare-toi à croiser avec moins de place."),
        ("A4", "Route glissante", "Les pneus peuvent perdre leur adhérence, surtout sous la pluie. Roule doucement, sans coup de frein ni coup de volant."),
        ("A7", "Passage à niveau avec barrières", "Tu vas traverser une voie ferrée protégée par des barrières. Arrête-toi si elles sont baissées ou en mouvement."),
        ("A8", "Passage à niveau sans barrière", "Tu vas traverser une voie ferrée sans barrière. Ralentis, regarde et écoute des deux côtés avant de passer."),
        ("A13a", "Enfants", "Des enfants passent souvent ici, par exemple près d'une école. Ralentis : ils peuvent traverser en courant."),
        ("A13b", "Passage pour piétons annoncé", "Un passage pour piétons arrive. Ralentis et prépare-toi à laisser traverser."),
        ("A14", "Autre danger", "Un danger sans panneau spécial t'attend. Une plaque sous le panneau précise souvent lequel."),
        ("A15a1", "Animaux d'élevage", "Des bœufs, des moutons ou d'autres animaux d'élevage peuvent traverser. Ralentis et laisse passer le troupeau."),
        ("A17", "Feux tricolores annoncés", "Des feux tricolores arrivent. Ralentis pour pouvoir t'arrêter si le feu change."),
        ("A18", "Route à double sens", "À partir d'ici, des véhicules arrivent aussi en face. Reste à droite et dépasse avec prudence."),
    ],
    "Priorité": [
        ("AB1", "Priorité à droite", "Au prochain carrefour, tu laisses passer les véhicules qui viennent de ta droite."),
        ("AB2", "Priorité au prochain carrefour", "Tu as la priorité au prochain carrefour seulement. Reste attentif : un autre conducteur peut se tromper."),
        ("AB3a", "Cédez le passage", "Tu laisses passer les véhicules de la route que tu rejoins. Tu t'arrêtes seulement si quelqu'un arrive."),
        ("AB4", "Stop", "Tu t'arrêtes complètement, même si la route semble vide. Tu laisses passer, puis tu repars."),
        ("AB6", "Route prioritaire", "Tu as la priorité à tous les carrefours, jusqu'au panneau de fin de priorité."),
        ("AB7", "Fin de route prioritaire", "Ta priorité s'arrête ici. Au prochain carrefour, suis les panneaux ou applique la priorité à droite."),
        ("AB25", "Rond-point annoncé", "Un carrefour où l'on tourne autour d'une place arrive. Ralentis et prépare-toi à céder le passage."),
    ],
    "Interdiction": [
        ("B0", "Circulation interdite", "Aucun véhicule ne peut circuler ici, dans un sens comme dans l'autre."),
        ("B1", "Sens interdit", "Tu ne peux pas entrer de ce côté de la rue. Des véhicules peuvent arriver en face."),
        ("B2a", "Interdit de tourner à gauche", "Au prochain carrefour, tu ne peux pas tourner à gauche."),
        ("B2b", "Interdit de tourner à droite", "Au prochain carrefour, tu ne peux pas tourner à droite."),
        ("B3", "Interdit de dépasser", "Tu restes derrière les voitures et les autres véhicules à moteur. Un deux-roues peut être dépassé si tu as la place."),
        ("B6a1", "Stationnement interdit", "Tu ne peux pas te garer ici. Un arrêt très court, pour déposer quelqu'un, reste permis."),
        ("B6d", "Arrêt et stationnement interdits", "Tu ne peux ni te garer ni t'arrêter, même pour quelques secondes."),
        ("B9a", "Interdit aux piétons", "Les personnes à pied ne peuvent pas passer ici."),
        ("B9b", "Interdit aux vélos", "Les personnes à vélo ne peuvent pas passer ici."),
        ("B14", "Vitesse limitée", "Le nombre écrit est la vitesse à ne pas dépasser, en kilomètres par heure. Ici : 50 km/h."),
        ("B31", "Fin des interdictions", "Les interdictions annoncées avant pour les véhicules en mouvement s'arrêtent ici. Les règles normales reprennent."),
    ],
    "Obligation": [
        ("B21-1", "Obligation d'aller à droite", "Tu dois tourner à droite avant le panneau. Les autres directions sont interdites."),
        ("B21-2", "Obligation d'aller à gauche", "Tu dois tourner à gauche avant le panneau. Les autres directions sont interdites."),
        ("B21b", "Obligation d'aller tout droit", "Au prochain carrefour, tu continues tout droit. Tu ne peux pas tourner."),
        ("B22a", "Piste cyclable obligatoire", "Les vélos doivent rouler sur cette piste. Les voitures n'y circulent pas et ne s'y garent pas."),
    ],
    "Indication": [
        ("C1a", "Parking", "Tu peux garer ton véhicule ici. Regarde si une plaque donne des conditions."),
        ("C12", "Rue à sens unique", "Tous les véhicules roulent dans le même sens que toi. Personne ne doit arriver en face."),
        ("C13a", "Voie sans issue", "La rue est fermée au bout. Tu devras faire demi-tour pour ressortir."),
        ("C20a", "Passage pour piétons", "Le passage pour piétons est ici. Laisse traverser les personnes engagées ou qui vont s'engager."),
    ],
}

with open(ICI / "panneaux.csv", "w", newline="", encoding="utf-8") as fichier:
    w = csv.writer(fichier, lineterminator="\n")
    w.writerow(["code", "nom", "signification", "image", "famille"])
    total = 0
    for famille, panneaux in FAMILLES.items():
        for code, nom, signification in panneaux:
            assert (ICI / "images" / f"trj-{code}.png").is_file(), code
            w.writerow([code, nom, signification, f"trj-{code}.png", famille])
            total += 1
print(total, "panneaux")
