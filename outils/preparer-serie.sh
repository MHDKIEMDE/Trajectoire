#!/bin/sh
# Prépare les images d'une série à partir de son PDF (diapos Progrès Auto-École).
#
#   outils/preparer-serie.sh contenu/sources/serie-55.pdf contenu/serie-55 [dossier-pages]
#
# - rend chaque page en JPEG (page N+1 = question N, la page 1 est le titre) ;
# - écrit les images nettoyées (recadrées, cadres rouges du corrigé effacés)
#   dans <sortie>/images/qNN.jpg ;
# - garde les pages brutes (avec les cadres : c'est là qu'on lit le corrigé)
#   dans [dossier-pages], par défaut <sortie>/pages/ (hors dépôt, comme contenu/).
# Une ligne « AUCUN » = pas de cadre trouvé : page à vérifier à l'œil.
set -eu

pdf=$1
sortie=$2
pages=${3:-$sortie/pages}
outils=$(cd "$(dirname "$0")" && pwd)
bin=$outils/.bin

mkdir -p "$bin" "$pages" "$sortie/images"
for outil in rendre-pdf nettoyer-diapo; do
    if [ ! -x "$bin/$outil" ] || [ "$outils/$outil.swift" -nt "$bin/$outil" ]; then
        swiftc -O "$outils/$outil.swift" -o "$bin/$outil"
    fi
done

"$bin/rendre-pdf" "$pdf" "$pages" 1367

for page in "$pages"/p*.jpg; do
    num=$(basename "$page" .jpg | sed 's/^p0*//')
    [ "$num" -le 1 ] && continue
    "$bin/nettoyer-diapo" "$page" "$sortie/images/$(printf 'q%02d' $((num - 1))).jpg"
done
