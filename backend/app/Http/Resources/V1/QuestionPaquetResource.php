<?php

namespace App\Http\Resources\V1;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Question telle qu'embarquée dans le paquet (§9.4).
 *
 * Le corrigé est envoyé EN CLAIR : la correction se fait hors ligne sur le téléphone,
 * une obfuscation serait triviale à contourner (décision Scrum master, sprint 2).
 *
 * @mixin Question
 */
class QuestionPaquetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $image = $this->imageActive;
        $panneau = $this->panneau;

        return [
            /** Identifiant stable (ne change jamais, même si la question ou son image est modifiée). */
            'id' => $this->reference,
            'ordre' => $this->ordre,
            'enonce' => $this->enonce,
            /** Lettre => texte, ex. {"A": "…", "B": "…"} (2 à 4 lettres). */
            'reponses' => $this->reponses,
            /** Lettre(s) juste(s), triées, ex. ["A", "D"]. */
            'corrige' => $this->corrige ?? [],
            'explication' => $this->explication,
            'explication_simple' => $this->explication_simple,
            'theme' => [
                'id' => $this->theme->id,
                'nom' => $this->theme->nom,
            ],
            'panneau' => $panneau === null ? null : [
                'code' => $panneau->code,
                'nom' => $panneau->nom,
                'signification' => $panneau->signification,
            ],
            'indice' => $this->indice,
            /** Zone du panneau sur l'image, en % : {x, y, l, h}. */
            'zone' => $this->zone,
            'categories_permis' => $this->categoriesPermis->map(fn ($categorie): array => [
                'code' => $categorie->code,
                'libelle' => $categorie->libelle,
            ])->values()->all(),
            /** Image courante (version active) ; null si la question n'a pas encore d'image. */
            'image' => $image === null ? null : [
                'url' => url($image->url()), // absolue, même si le disque renvoie un chemin relatif
                'version' => $image->version,
            ],
        ];
    }
}
