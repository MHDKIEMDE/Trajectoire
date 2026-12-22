"""Dessine les panneaux du mini-test (création originale du projet, aucune image reprise).

    python3 contenu-original/mini-test/dessiner.py
"""
import math
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

SORTIE = Path(__file__).parent / "images"
E = 3  # suréchantillonnage, pour des bords lisses
L, H = 900, 675
CX, CY = 450, 270
ROUGE, BLEU, BLANC, GRIS = "#C1121F", "#1D4E9E", "#FFFFFF", "#8A8F98"


def fond():
    image = Image.new("RGB", (L * E, H * E), "#DCEBF5")
    d = ImageDraw.Draw(image)
    d.rectangle([0, 560 * E, L * E, H * E], fill="#C98F5A")  # latérite
    d.rectangle([(CX - 11) * E, CY * E, (CX + 11) * E, 600 * E], fill=GRIS)
    return image, d


def disque(d, rayon, couleur):
    d.ellipse([(CX - rayon) * E, (CY - rayon) * E, (CX + rayon) * E, (CY + rayon) * E], fill=couleur)


def polygone(d, points, couleur):
    d.polygon([(x * E, y * E) for x, y in points], fill=couleur)


def enregistrer(image, nom):
    image.resize((L, H), Image.LANCZOS).save(SORTIE / nom, optimize=True)


def stop():
    image, d = fond()
    for rayon, couleur in ((205, BLANC), (192, ROUGE)):
        polygone(d, [(CX + rayon * math.cos(math.radians(22.5 + 45 * i)),
                      CY + rayon * math.sin(math.radians(22.5 + 45 * i))) for i in range(8)], couleur)
    police = ImageFont.truetype("/System/Library/Fonts/Supplemental/Arial Bold.ttf", 122 * E)
    d.text((CX * E, CY * E), "STOP", font=police, fill=BLANC, anchor="mm")
    enregistrer(image, "q01.png")


def cedez():
    image, d = fond()
    for rayon, couleur in ((225, ROUGE), (150, BLANC)):
        polygone(d, [(CX + rayon * math.cos(math.radians(90 + 120 * i)),
                      CY - 30 + rayon * math.sin(math.radians(90 + 120 * i))) for i in range(3)], couleur)
    enregistrer(image, "q02.png")


def sens_interdit():
    image, d = fond()
    disque(d, 200, BLANC)
    disque(d, 190, ROUGE)
    d.rectangle([(CX - 140) * E, (CY - 32) * E, (CX + 140) * E, (CY + 32) * E], fill=BLANC)
    enregistrer(image, "q03.png")


def stationnement_interdit():
    image, d = fond()
    disque(d, 200, ROUGE)
    disque(d, 158, BLEU)
    c = 165 / math.sqrt(2)
    d.line([(CX - c) * E, (CY - c) * E, (CX + c) * E, (CY + c) * E], fill=ROUGE, width=40 * E)
    enregistrer(image, "q04.png")


SORTIE.mkdir(exist_ok=True)
for dessin in (stop, cedez, sens_interdit, stationnement_interdit):
    dessin()
