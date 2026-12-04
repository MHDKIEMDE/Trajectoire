// Rend les pages d'un PDF en JPEG (pNN.jpg) via PDFKit.
// Usage : rendre-pdf <pdf> <dossier> <largeur> [premiere] [derniere]
import PDFKit
import AppKit

let a = CommandLine.arguments
let doc = PDFDocument(url: URL(fileURLWithPath: a[1]))!
let dossier = a[2]
let largeur = CGFloat(Double(a[3])!)
let premiere = a.count > 4 ? Int(a[4])! : 1
let derniere = a.count > 5 ? Int(a[5])! : doc.pageCount
for n in premiere...derniere {
    let page = doc.page(at: n - 1)!
    let r = page.bounds(for: .mediaBox)
    let echelle = largeur / r.width
    let taille = NSSize(width: largeur, height: (r.height * echelle).rounded())
    let img = page.thumbnail(of: taille, for: .mediaBox)
    let rep = NSBitmapImageRep(data: img.tiffRepresentation!)!
    let jpg = rep.representation(using: .jpeg, properties: [.compressionFactor: 0.85])!
    try! jpg.write(to: URL(fileURLWithPath: String(format: "%@/p%02d.jpg", dossier, n)))
}
print("ok \(doc.pageCount) pages")
