"""Dessine les panneaux courants (création originale du projet, aucune image reprise).

    python3 contenu-original/panneaux/dessiner.py

Un dessin par code : images/trj-<code>.png, 600 x 600, fond transparent.
"""
import math
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

SORTIE = Path(__file__).parent / "images"
E, T = 4, 600  # suréchantillonnage, taille finale
ROUGE, BLEU, JAUNE, BLANC, NOIR = "#C1121F", "#1D4E9E", "#F6B81A", "#FFFFFF", "#14161A"
VERT = "#1F8A4C"
POLICE = "/System/Library/Fonts/Supplemental/Arial Bold.ttf"
DESSINS = {}


class Toile:
    def __init__(self):
        self.image = Image.new("RGBA", (T * E, T * E), (0, 0, 0, 0))
        self.d = ImageDraw.Draw(self.image)

    def rond(self, x, y, r, c):
        self.d.ellipse([(x - r) * E, (y - r) * E, (x + r) * E, (y + r) * E], fill=c)

    def poly(self, points, c, bord=0):
        points = [(x * E, y * E) for x, y in points]
        self.d.polygon(points, fill=c)
        if bord:
            self.trait([(x / E, y / E) for x, y in [*points, points[0]]], bord, c)

    def rect(self, x1, y1, x2, y2, c, arrondi=0):
        self.d.rounded_rectangle([x1 * E, y1 * E, x2 * E, y2 * E], arrondi * E, fill=c)

    def trait(self, points, epaisseur, c):
        """Ligne brisée à bouts ronds."""
        self.d.line([(x * E, y * E) for x, y in points], fill=c, width=int(epaisseur * E), joint="curve")
        for x, y in points:
            self.rond(x, y, epaisseur / 2, c)

    def anneau(self, x, y, r, epaisseur, c, debut=0, fin=360):
        self.d.arc([(x - r) * E, (y - r) * E, (x + r) * E, (y + r) * E], debut, fin, fill=c, width=int(epaisseur * E))

    def texte(self, x, y, mot, taille, c):
        self.d.text((x * E, y * E), mot, font=ImageFont.truetype(POLICE, taille * E), fill=c, anchor="mm")

    def pointe(self, x, y, angle, taille, c):
        """Pointe de flèche dont le bout est en (x, y) ; angle en degrés, 0 = droite, 90 = bas."""
        a = math.radians(angle)
        points = [(x, y)]
        for cote in (-1, 1):
            points.append((x - taille * math.cos(a) + cote * taille * 0.62 * math.sin(a),
                           y - taille * math.sin(a) - cote * taille * 0.62 * math.cos(a)))
        self.poly(points, c)


def dessin(code):
    def enregistrer(fonction):
        DESSINS[code] = fonction
        return fonction
    return enregistrer


# --- Supports -------------------------------------------------------------------------------------
def triangle(t):
    t.poly([(300, 62), (548, 492), (52, 492)], ROUGE, 50)
    t.poly([(300, 132), (490, 460), (110, 460)], BLANC, 14)


def interdiction(t):
    t.rond(300, 300, 285, ROUGE)
    t.rond(300, 300, 228, BLANC)


def obligation(t):
    t.rond(300, 300, 285, BLANC)
    t.rond(300, 300, 276, BLEU)


def carre(t):
    t.rect(20, 20, 580, 580, BLANC, 34)
    t.rect(32, 32, 568, 568, BLEU, 26)


def barre(t, c=ROUGE, largeur=44):
    t.trait([(144, 144), (456, 456)], largeur, c)


# --- Silhouettes ----------------------------------------------------------------------------------
def marcheur(t, x, y, e, c, sens=1):
    """Personne qui marche ; (x, y) = bassin, e = échelle."""
    p = lambda dx, dy: (x + sens * dx * e, y + dy * e)
    t.rond(*p(6, -112), 19 * e, c)
    t.trait([p(2, -76), p(-2, -4)], 36 * e, c)
    t.trait([p(0, -2), p(26, 40), p(34, 92)], 20 * e, c)
    t.trait([p(-4, -2), p(-20, 44), p(-46, 86)], 20 * e, c)
    t.trait([p(4, -78), p(34, -44), p(54, -30)], 14 * e, c)
    t.trait([p(0, -78), p(-32, -44), p(-40, -16)], 14 * e, c)


def velo(t, x, y, e, c):
    p = lambda dx, dy: (x + dx * e, y + dy * e)
    for dx in (-88, 88):
        t.anneau(*p(dx, 40), 62 * e, 13 * e, c)
    t.trait([p(-88, 40), p(-46, -40), p(50, -40), p(-4, 40), p(-88, 40)], 12 * e, c)
    t.trait([p(-4, 40), p(-54, -62)], 12 * e, c)
    t.trait([p(88, 40), p(44, -72), p(72, -84)], 12 * e, c)
    t.trait([p(-76, -64), p(-34, -64)], 15 * e, c)


def voiture(t, x, y, e, c):
    """Voiture vue de l'arrière."""
    p = lambda dx, dy: (x + dx * e, y + dy * e)
    t.poly([p(-34, -52), p(34, -52), p(48, -6), p(-48, -6)], c, 10 * e)
    t.rect(*p(-60, -8), *p(60, 40), c, 10 * e)
    t.rect(*p(-54, 30), *p(-28, 62), c, 5 * e)
    t.rect(*p(28, 30), *p(54, 62), c, 5 * e)
    t.poly([p(-27, -44), p(27, -44), p(36, -12), p(-36, -12)], BLANC)
    t.rond(*p(-42, 14), 8 * e, BLANC)
    t.rond(*p(42, 14), 8 * e, BLANC)


# --- Danger ---------------------------------------------------------------------------------------
@dessin("A1a")
def _(t, m=1):
    triangle(t)
    x = lambda v: 300 + m * v
    t.trait([(x(-30), 440), (x(-32), 360), (x(-22), 305), (x(8), 268)], 38, NOIR)
    t.pointe(x(48), 226, -45 if m == 1 else -135, 82, NOIR)


@dessin("A1b")
def _(t):
    DESSINS["A1a"](t, -1)


@dessin("A1c")
def _(t):
    triangle(t)
    t.trait([(286, 442), (286, 412), (330, 362), (330, 336), (284, 296), (284, 262)], 36, NOIR)
    t.pointe(284, 206, -90, 66, NOIR)


@dessin("A2b")
def _(t):
    triangle(t)
    t.d.pieslice([200 * E, 316 * E, 400 * E, 516 * E], 180, 360, fill=NOIR)
    t.rect(148, 412, 452, 434, NOIR)


@dessin("A3")
def _(t):
    triangle(t)
    for m in (-1, 1):
        x = lambda v: 300 + m * v
        t.trait([(x(84), 436), (x(84), 380), (x(36), 318), (x(36), 236)], 26, NOIR)


@dessin("A4")
def _(t):
    triangle(t)
    voiture(t, 300, 304, 0.95, NOIR)
    for dx in (-44, 44):
        t.trait([(300 + dx, 382), (300 + dx + 26, 402), (300 + dx - 18, 424), (300 + dx + 12, 446)], 13, NOIR)


@dessin("A7")
def _(t):
    triangle(t)
    for x in (196, 262, 338, 404):
        t.rect(x - 11, 326, x + 11, 440, NOIR)
    for y in (350, 400):
        t.rect(172, y, 428, y + 18, NOIR)


@dessin("A8")
def _(t):
    triangle(t)
    t.rect(196, 334, 340, 392, NOIR, 8)
    t.rect(334, 286, 404, 392, NOIR, 6)
    t.rect(350, 304, 388, 336, BLANC)
    t.poly([(218, 286), (252, 286), (246, 338), (224, 338)], NOIR)
    for x in (222, 280, 372):
        t.rond(x, 408, 24, NOIR)
        t.rond(x, 408, 8, BLANC)
    for x, y, r in ((246, 262, 15), (274, 244, 18), (306, 232, 14)):
        t.rond(x, y, r, NOIR)
    t.rect(170, 434, 430, 446, NOIR)


@dessin("A13a")
def _(t):
    triangle(t)
    marcheur(t, 252, 346, 0.98, NOIR)
    marcheur(t, 352, 372, 0.74, NOIR)


@dessin("A13b")
def _(t):
    triangle(t)
    for i in range(5):
        x = 166 + i * 58
        t.poly([(x, 446), (x + 34, 446), (x + 42, 416), (x + 14, 416)], NOIR)
    marcheur(t, 298, 324, 0.96, NOIR)


@dessin("A14")
def _(t):
    triangle(t)
    t.poly([(272, 200), (328, 200), (315, 366), (285, 366)], NOIR, 14)
    t.rond(300, 420, 27, NOIR)


@dessin("A15a1")
def _(t):
    triangle(t)
    t.rect(212, 306, 372, 376, NOIR, 22)
    t.poly([(346, 312), (372, 280), (418, 290), (426, 318), (392, 334), (370, 362)], NOIR, 8)
    t.trait([(378, 282), (386, 258), (400, 252)], 9, NOIR)
    t.trait([(364, 286), (350, 274)], 10, NOIR)
    for x in (226, 252, 332, 356):
        t.trait([(x, 366), (x, 432)], 17, NOIR)
    t.trait([(216, 318), (196, 336), (194, 384)], 9, NOIR)
    t.rond(276, 382, 14, NOIR)


@dessin("A17")
def _(t):
    triangle(t)
    t.rect(256, 214, 344, 438, NOIR, 20)
    for y, c in ((254, ROUGE), (326, JAUNE), (398, VERT)):
        t.rond(300, y, 29, c)


@dessin("A18")
def _(t):
    triangle(t)
    t.trait([(262, 290), (262, 420)], 28, NOIR)
    t.pointe(262, 440, 90, 66, NOIR)
    t.trait([(338, 420), (338, 290)], 28, NOIR)
    t.pointe(338, 246, -90, 66, NOIR)


# --- Priorités ------------------------------------------------------------------------------------
@dessin("AB1")
def _(t):
    triangle(t)
    t.trait([(226, 276), (374, 424)], 40, NOIR)
    t.trait([(374, 276), (226, 424)], 40, NOIR)


@dessin("AB2")
def _(t):
    triangle(t)
    t.rect(280, 262, 320, 442, NOIR)
    t.pointe(300, 192, -90, 86, NOIR)
    t.rect(212, 348, 388, 368, NOIR)


@dessin("AB3a")
def _(t):
    t.poly([(300, 538), (548, 108), (52, 108)], ROUGE, 50)
    t.poly([(300, 436), (468, 144), (132, 144)], BLANC, 14)


@dessin("AB4")
def _(t):
    for r, c in ((300, BLANC), (286, ROUGE)):
        t.poly([(300 + r * math.cos(math.radians(22.5 + 45 * i)), 300 + r * math.sin(math.radians(22.5 + 45 * i)))
                for i in range(8)], c)
    t.texte(300, 300, "STOP", 176, BLANC)


@dessin("AB6")
def _(t):
    for r, c in ((292, NOIR), (284, BLANC), (190, JAUNE)):
        t.poly([(300, 300 - r), (300 + r, 300), (300, 300 + r), (300 - r, 300)], c)


@dessin("AB7")
def _(t):
    DESSINS["AB6"](t)
    t.poly([(140, 420), (180, 460), (460, 180), (420, 140)], NOIR)


@dessin("AB25")
def _(t):
    triangle(t)
    for debut in (-80, 40, 160):
        # Sens inverse des aiguilles d'une montre : la pointe est au début de l'arc.
        t.anneau(300, 350, 86, 25, NOIR, debut, debut + 72)
        a = math.radians(debut)
        x, y = 300 + 74 * math.cos(a), 350 + 74 * math.sin(a)
        t.pointe(x + 36 * math.sin(a), y - 36 * math.cos(a), debut - 90, 58, NOIR)


# --- Interdictions --------------------------------------------------------------------------------
@dessin("B0")
def _(t):
    interdiction(t)


@dessin("B1")
def _(t):
    t.rond(300, 300, 290, BLANC)
    t.rond(300, 300, 278, ROUGE)
    t.rect(98, 252, 502, 348, BLANC)


@dessin("B2a")
def _(t, m=1):
    interdiction(t)
    x = lambda v: 300 + m * v
    t.trait([(x(54), 440), (x(54), 262), (x(-40), 262)], 42, NOIR)
    t.pointe(x(-128), 262, 180 if m == 1 else 0, 100, NOIR)
    t.trait([(x(-156), 144), (x(156), 456)], 40, ROUGE)


@dessin("B2b")
def _(t):
    DESSINS["B2a"](t, -1)


@dessin("B3")
def _(t):
    interdiction(t)
    voiture(t, 218, 300, 1.12, ROUGE)
    voiture(t, 382, 300, 1.12, NOIR)


@dessin("B6a1")
def _(t):
    t.rond(300, 300, 285, ROUGE)
    t.rond(300, 300, 226, BLEU)
    barre(t, ROUGE, 56)


@dessin("B6d")
def _(t):
    DESSINS["B6a1"](t)
    t.trait([(456, 144), (144, 456)], 56, ROUGE)


@dessin("B9a")
def _(t):
    interdiction(t)
    marcheur(t, 300, 330, 1.45, NOIR)


@dessin("B9b")
def _(t):
    interdiction(t)
    velo(t, 300, 306, 1.12, NOIR)


@dessin("B14")
def _(t):
    interdiction(t)
    t.texte(300, 304, "50", 250, NOIR)


@dessin("B31")
def _(t):
    t.rond(300, 300, 285, NOIR)
    t.rond(300, 300, 274, BLANC)
    for d in (-44, -22, 0, 22, 44):
        t.d.line([((118 + d) * E, (482 + d) * E), ((482 + d) * E, (118 + d) * E)], fill=NOIR, width=11 * E)


# --- Obligations ----------------------------------------------------------------------------------
@dessin("B21-1")
def _(t, m=1):
    obligation(t)
    x = lambda v: 300 + m * v
    t.trait([(x(-150), 300), (x(70), 300)], 62, BLANC)
    t.pointe(x(196), 300, 0 if m == 1 else 180, 148, BLANC)


@dessin("B21-2")
def _(t):
    DESSINS["B21-1"](t, -1)


@dessin("B21b")
def _(t):
    obligation(t)
    t.trait([(300, 450), (300, 230)], 62, BLANC)
    t.pointe(300, 104, -90, 148, BLANC)


@dessin("B22a")
def _(t):
    obligation(t)
    velo(t, 300, 306, 1.24, BLANC)


# --- Indications ----------------------------------------------------------------------------------
@dessin("C1a")
def _(t):
    carre(t)
    t.texte(306, 304, "P", 430, BLANC)


@dessin("C12")
def _(t):
    carre(t)
    t.rect(262, 220, 338, 510, BLANC)
    t.pointe(300, 84, -90, 168, BLANC)


@dessin("C13a")
def _(t):
    carre(t)
    t.rect(262, 210, 338, 510, BLANC)
    t.rect(168, 112, 432, 204, BLANC)
    t.rect(180, 124, 420, 192, ROUGE)


@dessin("C20a")
def _(t):
    carre(t)
    t.poly([(300, 88), (520, 484), (80, 484)], BLANC, 10)
    for i in range(5):
        x = 142 + i * 64
        t.poly([(x, 470), (x + 38, 470), (x + 48, 434), (x + 18, 434)], NOIR)
    marcheur(t, 300, 324, 1.08, NOIR)


if __name__ == "__main__":
    SORTIE.mkdir(exist_ok=True)
    for code, fonction in DESSINS.items():
        toile = Toile()
        fonction(toile)
        toile.image.resize((T, T), Image.LANCZOS).save(SORTIE / f"trj-{code}.png", optimize=True)
    print(len(DESSINS), "dessins")
