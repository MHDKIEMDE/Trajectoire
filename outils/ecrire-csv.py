"""Écrit le CSV d'import d'une série à partir de sa transcription.

    python3 -I outils/ecrire-csv.py contenu/serie-55/questions.py contenu/serie-55/serie55.csv

questions.py (hors dépôt, dans contenu/) définit SERIE et Q, une liste de tuples
(ordre, enonce, [réponses A-D], corrige « A-C », explication, panneau_code, indice, theme).
Panneau et indice sont exclusifs ; un énoncé vide devient « Dans cette situation : ».
Image attendue : qNN.jpg (sortie de outils/preparer-serie.sh) ; catégorie B sauf CATEGORIES.
"""
import csv
import importlib.util
import sys

source, sortie = sys.argv[1], sys.argv[2]
spec = importlib.util.spec_from_file_location("questions", source)
donnees = importlib.util.module_from_spec(spec)
spec.loader.exec_module(donnees)

COLONNES = ("reference,ordre,source,enonce,reponse_a,reponse_b,reponse_c,reponse_d,corrige,explication,"
            "explication_simple,panneau_code,panneau_nom,panneau_signification,indice,theme,categories,image").split(",")

# Facultatif dans questions.py : CATEGORIES (défaut "B") et PAGES {ordre: page du PDF} (défaut ordre + 1).
categories = getattr(donnees, "CATEGORIES", "B")
pages = getattr(donnees, "PAGES", {})

with open(sortie, "w", newline="") as fichier:
    w = csv.writer(fichier, lineterminator="\n")
    w.writerow(COLONNES)
    for ordre, enonce, reponses, corrige, explication, panneau, indice, theme in donnees.Q:
        lettres = "ABCD"[:len(reponses)]
        assert all(l in lettres for l in corrige.split("-")), f"Q{ordre} : corrigé {corrige} hors des réponses"
        assert bool(panneau) != bool(indice), f"Q{ordre} : il faut un panneau OU un indice"
        reponses = reponses + [""] * (4 - len(reponses))
        w.writerow(["", ordre, f"PDF série {donnees.SERIE}, page {pages.get(ordre, ordre + 1)}", enonce or "Dans cette situation :",
                    *reponses, corrige, explication, "", panneau, "", "", indice, theme, categories, f"q{ordre:02d}.jpg"])

print(f"Série {donnees.SERIE} : {len(donnees.Q)} questions → {sortie}")
