// Prépare l'image d'une question à partir d'une page de PDF rendue à 1367 px de large
// (rendre-pdf) : recadre la diapo et efface les cadres rouges qui entourent les
// lettres du corrigé, pour que l'image montrée au candidat ne donne pas la réponse.
//
// Détection : pixels rouge/rose dans le quart droit (colonne des lettres A-D),
// regroupés en composantes ; on garde celles qui ont la forme d'un contour de
// rectangle (30-68 px de large, 30-260 de haut, peu remplies). Toute la boîte du
// cadre est effacée sauf le cœur clair des lettres, puis repeinte avec la moyenne
// des pixels sombres voisins (le surlignage du corrigé disparaît aussi).
//
// Usage : nettoyer-diapo <page.jpg> <sortie.jpg>
// Affiche les cadres trouvés (« AUCUN » = page à vérifier à l'œil).
import AppKit

let args = CommandLine.arguments
guard args.count == 3 else {
    FileHandle.standardError.write("Usage : nettoyer-diapo <page.jpg> <sortie.jpg>\n".data(using: .utf8)!)
    exit(2)
}

// Cadre de la diapo dans la page rendue (identique sur les PDF Progrès Auto-École).
let x0 = 98, y0 = 40, cw = 1170, ch = 881

// Lecture en RGBA 8 bits dans un tampon connu (accès direct, rapide).
let source = NSImage(contentsOfFile: args[1])!
var rect = NSRect(x: 0, y: 0, width: source.size.width, height: source.size.height)
let cgSource = source.cgImage(forProposedRect: &rect, context: nil, hints: nil)!
let pw = cgSource.width, ph = cgSource.height
var octets = [UInt8](repeating: 0, count: pw * ph * 4)
let espace = CGColorSpaceCreateDeviceRGB()
octets.withUnsafeMutableBytes { tampon in
    let ctx = CGContext(data: tampon.baseAddress, width: pw, height: ph, bitsPerComponent: 8,
                        bytesPerRow: pw * 4, space: espace,
                        bitmapInfo: CGImageAlphaInfo.noneSkipLast.rawValue)!
    ctx.draw(cgSource, in: CGRect(x: 0, y: 0, width: pw, height: ph))
}

var r = [Int](repeating: 0, count: cw * ch), g = r, b = r
for y in 0..<ch { for x in 0..<cw {
    let k = ((y0 + y) * pw + (x0 + x)) * 4
    let i = y * cw + x
    r[i] = Int(octets[k]); g[i] = Int(octets[k + 1]); b[i] = Int(octets[k + 2])
}}
func somme(_ i: Int) -> Int { r[i] + g[i] + b[i] }

var rouge = [Bool](repeating: false, count: cw * ch)
for y in 0..<ch { for x in (cw * 3 / 4)..<cw {
    let i = y * cw + x
    rouge[i] = r[i] > 110 && r[i] - g[i] > 50 && b[i] > 45 && r[i] - b[i] < 130
}}

// Composantes connexes (8 voisins) des pixels rouges ; on garde les contours de rectangle.
var etiquette = [Int](repeating: 0, count: cw * ch)
var n = 0
var boites: [(Int, Int, Int, Int)] = []
var cadres: [String] = []
for depart in 0..<(cw * ch) where rouge[depart] && etiquette[depart] == 0 {
    n += 1
    var pile = [depart]
    etiquette[depart] = n
    var minx = cw, maxx = 0, miny = ch, maxy = 0, compte = 0
    while let j = pile.popLast() {
        let x = j % cw, y = j / cw
        compte += 1
        minx = min(minx, x); maxx = max(maxx, x); miny = min(miny, y); maxy = max(maxy, y)
        for dy in -1...1 { for dx in -1...1 {
            let xx = x + dx, yy = y + dy
            guard xx >= 0, xx < cw, yy >= 0, yy < ch else { continue }
            let k = yy * cw + xx
            if rouge[k] && etiquette[k] == 0 { etiquette[k] = n; pile.append(k) }
        }}
    }
    let w = maxx - minx + 1, h = maxy - miny + 1
    // Les réponses ne sont jamais dans le tiers haut de la diapo (photo).
    guard miny >= ch * 37 / 100 && w >= 30 && w <= 68 && h >= 30 && h <= 260 && Double(compte) < 0.45 * Double(w * h) else { continue }
    // Un cadre de corrigé entoure une lettre claire : on exige des pixels clairs au
    // centre (écarte les objets rouges des photos : toits, panneaux, affiches).
    var clairs = 0, interieur = 0
    for y in (miny + 6)..<max(miny + 7, maxy - 5) { for x in (minx + 6)..<max(minx + 7, maxx - 5) {
        interieur += 1
        if somme(y * cw + x) > 330 { clairs += 1 }
    }}
    // Il se trouve dans le bandeau de texte : fond sombre juste à sa gauche
    // (pointillés et texte des réponses), contrairement à une photo.
    var sombres = 0, bande = 0
    for y in miny...maxy { for x in max(0, minx - 160)..<max(0, minx - 10) {
        bande += 1
        if somme(y * cw + x) < 200 { sombres += 1 }
    }}
    if Double(clairs) >= 0.08 * Double(interieur) && Double(sombres) >= 0.6 * Double(max(1, bande)) {
        boites.append((minx - 4, miny - 4, maxx + 4, maxy + 4))
        cadres.append("\(minx),\(miny) \(w)x\(h)")
    }
}

// Masque : toute la boîte du cadre, sauf le cœur clair (et le halo) des lettres.
var masque = [Bool](repeating: false, count: cw * ch)
for (bx0, by0, bx1, by1) in boites {
    for y in max(0, by0)...min(ch - 1, by1) { for x in max(0, bx0)...min(cw - 1, bx1) {
        let i = y * cw + x
        if rouge[i] || somme(i) < 250 { masque[i] = true }
    }}
    // Bords anticrénelés et morceaux de cadre détachés (diapos bleutées) : pixels
    // rosés jusqu'à 12 px autour de la boîte. Les lettres (blanches ou cyan) ne sont
    // pas rosées.
    for y in max(0, by0 - 8)...min(ch - 1, by1 + 8) { for x in max(0, bx0 - 8)...min(cw - 1, bx1 + 8) {
        let i = y * cw + x
        if r[i] > 70 && r[i] - g[i] > 25 && r[i] >= b[i] - 30 { masque[i] = true }
    }}
}

// Remplissage : moyenne des pixels sombres non masqués du voisinage (rayon croissant).
var rr = r, gg = g, bb = b
for y in 0..<ch { for x in 0..<cw where masque[y * cw + x] {
    var rayon = 6
    while rayon <= 120 {
        var sr = 0, sg = 0, sb = 0, sn = 0
        for dy in -rayon...rayon { for dx in -rayon...rayon {
            let yy = y + dy, xx = x + dx
            guard yy >= 0, yy < ch, xx >= 0, xx < cw else { continue }
            let k = yy * cw + xx
            if !masque[k] && !rouge[k] && somme(k) < 200 { sr += r[k]; sg += g[k]; sb += b[k]; sn += 1 }
        }}
        if sn >= 8 {
            let i = y * cw + x
            rr[i] = sr / sn; gg[i] = sg / sn; bb[i] = sb / sn
            break
        }
        rayon += 6
    }
}}

let sortie = NSBitmapImageRep(bitmapDataPlanes: nil, pixelsWide: cw, pixelsHigh: ch, bitsPerSample: 8,
                              samplesPerPixel: 3, hasAlpha: false, isPlanar: false,
                              colorSpaceName: .deviceRGB, bytesPerRow: cw * 3, bitsPerPixel: 24)!
let dst = sortie.bitmapData!
for i in 0..<(cw * ch) {
    dst[i * 3] = UInt8(rr[i]); dst[i * 3 + 1] = UInt8(gg[i]); dst[i * 3 + 2] = UInt8(bb[i])
}
try! sortie.representation(using: .jpeg, properties: [.compressionFactor: 0.85])!
    .write(to: URL(fileURLWithPath: args[2]))
// Contrôle : pixels encore rose vif dans la colonne des lettres, là où sont les
// réponses (bas de la diapo, ou autour d'un cadre trouvé) ; hors cartouche
// « PROGRES AUTO-ECOLE » (son texte rouge est tout en bas à droite).
var zone = [Bool](repeating: false, count: cw * ch)
for y in (ch * 6 / 10)..<(ch - 80) { for x in (cw * 3 / 4)..<cw { zone[y * cw + x] = true } }
for (bx0, by0, bx1, by1) in boites {
    for y in max(0, by0 - 15)...min(ch - 1, by1 + 15) { for x in max(0, bx0 - 15)...min(cw - 1, bx1 + 15) {
        zone[y * cw + x] = true
    }}
}
var restes = 0
for i in 0..<(cw * ch) where zone[i] && rr[i] > 150 && rr[i] - gg[i] > 70 && bb[i] > 60 { restes += 1 }
let alerte = restes > 20 ? " — ATTENTION : \(restes) px rosés restants, vérifier à l'œil" : ""
print("\((args[1] as NSString).lastPathComponent): cadres \(cadres.isEmpty ? "AUCUN" : cadres.joined(separator: " | "))\(alerte)")
