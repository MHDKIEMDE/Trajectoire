<?php

namespace App\Http\Resources\V1;

use App\Models\Serie;
use App\Services\PaquetService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Paquet hors ligne complet d'une série (S2-1). Ne contient que les questions publiées.
 *
 * @mixin Serie
 */
class PaquetSerieResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titre' => $this->titre,
            'ordre' => $this->ordre,
            'version_paquet' => $this->version_paquet,
            /** Version du format JSON (pas du contenu). */
            'format' => PaquetService::FORMAT,
            /** Secondes par question en mode Apprendre ; null = réglage global (GET /reglages). */
            'chrono_apprendre' => $this->chrono_apprendre,
            /** Secondes par question en examen ; null = réglage global (GET /reglages). */
            'chrono_examen' => $this->chrono_examen,
            'questions' => QuestionPaquetResource::collection($this->whenLoaded('questions')),
        ];
    }
}
