"""Écrit le CSV d'import du mini-test : 10 questions originales, à faire valider par un moniteur.

    python3 -I contenu-original/mini-test/ecrire.py
"""
import csv
from pathlib import Path

ICI = Path(__file__).parent
DECRET = "Décret n°2003-418 (Burkina Faso)"
COLONNES = ("reference,ordre,source,enonce,reponse_a,reponse_b,reponse_c,reponse_d,corrige,explication,"
            "explication_simple,panneau_code,panneau_nom,panneau_signification,indice,theme,categories,image").split(",")

# (source, énoncé, réponses, corrigé, explication, indice, thème, catégories, image)
Q = [
    (f"{DECRET}, art. 3", "Devant ce panneau, je dois :",
     ["ralentir, puis passer si la route est libre", "m'arrêter complètement, même si je ne vois personne",
      "klaxonner, puis passer", "laisser passer les véhicules de la route que je rejoins"], "B-D",
     "Le panneau rouge à huit côtés impose l'arrêt complet. Tu t'arrêtes, tu regardes des deux côtés, tu laisses passer, puis tu repars.",
     "Panneau rouge à huit côtés, avec le mot STOP.", "Intersections et priorités", "A,A1,B", "q01.png"),
    ("Signalisation : cédez le passage", "Ce panneau me demande :",
     ["de m'arrêter dans tous les cas", "de laisser passer les véhicules de la route que je rejoins",
      "de passer avant les autres"], "B",
     "Le triangle à la pointe en bas veut dire « cédez le passage ». Tu ralentis et tu laisses passer. L'arrêt n'est obligatoire que si quelqu'un arrive.",
     "Triangle blanc bordé de rouge, pointe en bas.", "Intersections et priorités", "A,A1,B", "q02.png"),
    ("Signalisation : sens interdit", "La rue derrière ce panneau est vide. Je peux y entrer :",
     ["oui, puisque personne n'arrive", "oui, si je suis à moto", "non"], "C",
     "Le disque rouge à barre blanche interdit l'entrée à tous les véhicules, motos comprises. Des véhicules peuvent arriver en face : prends une autre rue.",
     "Disque rouge avec une barre blanche horizontale.", "Signalisation", "A,A1,B", "q03.png"),
    (f"{DECRET}, art. 4 ; signalisation", "Devant ce panneau, je dépose un passager et je repars aussitôt, sans quitter le volant. C'est permis :",
     ["OUI", "NON"], "A",
     "Une seule barre rouge : le stationnement est interdit, mais un arrêt très court reste permis. Avec deux barres en croix, même l'arrêt est interdit.",
     "Disque bleu bordé de rouge, avec une seule barre.", "Arrêt et stationnement", "A,A1,B", "q04.png"),
    (f"{DECRET}, art. 3", "Je roule en agglomération et aucun panneau n'indique de vitesse. Je ne dois pas dépasser :",
     ["40 km/h", "50 km/h", "60 km/h", "90 km/h"], "B",
     "En agglomération, la vitesse maximale est de 50 km/h, sauf si un panneau indique autre chose. Près d'une école ou d'un marché, roule moins vite.",
     "En ville ou au village, sans panneau de vitesse.", "Vitesse", "A,A1,B", ""),
    (f"{DECRET}, art. 3", "Mon téléphone sonne pendant que je conduis. Je peux :",
     ["le prendre en main si la route est droite", "lire le message en roulant doucement",
      "le laisser sonner et rappeler une fois bien garé"], "C",
     "Tenir son téléphone en conduisant est interdit, même à petite vitesse. Tu regardes l'écran au lieu de la route. Gare-toi d'abord, puis rappelle.",
     "Téléphone qui sonne pendant la conduite.", "Conducteur (alcool, fatigue, médicaments)", "A,A1,B", ""),
    (f"{DECRET}, art. 3", "Je dépasse une personne à vélo. Entre elle et mon véhicule, je laisse au moins :",
     ["20 centimètres", "50 centimètres", "1 mètre"], "C",
     "Il faut au moins 1 mètre pour dépasser un piéton ou un deux-roues. Un cycliste peut s'écarter d'un coup pour éviter un trou ou du sable.",
     "Un vélo roule devant moi.", "Dépassement", "A,A1,B", ""),
    (f"{DECRET}, art. 3", "J'arrive à un carrefour sans panneau, sans feu et sans agent. Un véhicule arrive à ma droite :",
     ["je passe avant lui si je roule plus vite", "je le laisse passer", "le plus gros véhicule passe en premier"], "B",
     "Quand rien ne règle le carrefour, la priorité est à droite. La taille et la vitesse ne comptent pas : tu ralentis et tu laisses passer.",
     "Aucun panneau, aucun feu, aucun agent.", "Intersections et priorités", "A,A1,B", ""),
    (f"{DECRET}, art. 15", "Sur une moto de plus de 125 cm³, le casque est obligatoire pour :",
     ["la personne qui conduit", "la personne transportée", "personne, pour un trajet court en ville"], "A-B",
     "Le casque est obligatoire pour les deux : conducteur et passager. Une chute en ville peut tuer, même sur un trajet de quelques minutes.",
     "Deux personnes sur une moto.", "Véhicule et équipements", "A", ""),
    (f"{DECRET}, art. 42", "Je conduis une voiture et la police me contrôle. Parmi ces documents, je dois avoir :",
     ["mon permis de conduire", "la carte grise", "l'attestation d'assurance valable", "la facture d'achat de la voiture"], "A-B-C",
     "Il te faut le permis B, la carte grise et l'assurance en cours de validité, ainsi que le certificat de visite technique. La facture n'est pas demandée.",
     "Contrôle de police au bord de la route.", "Réglementation", "B", ""),
]

with open(ICI / "mini-test.csv", "w", newline="", encoding="utf-8") as fichier:
    w = csv.writer(fichier, lineterminator="\n")
    w.writerow(COLONNES)
    for ordre, (source, enonce, reponses, corrige, explication, indice, theme, categories, image) in enumerate(Q, 1):
        w.writerow(["", ordre, source, enonce, *reponses, *[""] * (4 - len(reponses)), corrige, explication,
                    "", "", "", "", indice, theme, categories, image])

print(len(Q), "questions")
