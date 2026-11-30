<?php

namespace App\Observers;

use App\Models\CategoriePermis;
use App\Models\CategoriePermisQuestion;
use App\Models\Panneau;
use App\Models\Serie;
use App\Models\Theme;
use App\Services\VersionPaquet;
use Illuminate\Database\Eloquent\Model;

/**
 * Version du paquet (S2-1) : données liées recopiées dans le paquet
 * (série, panneau, thème, catégories de permis).
 */
class ContenuPaquetObserver
{
    /** Champs de la série recopiés dans le paquet. */
    private const CHAMPS_SERIE = ['titre', 'ordre', 'chrono_apprendre', 'chrono_examen'];

    public function updated(Model $modele): void
    {
        match (true) {
            $modele instanceof Serie && $modele->wasChanged(self::CHAMPS_SERIE) => VersionPaquet::incrementer($modele->id),
            $modele instanceof Panneau && $modele->wasChanged(['code', 'nom', 'signification', 'image']) => VersionPaquet::pourColonne('panneau_id', $modele->id),
            $modele instanceof Theme && $modele->wasChanged('nom') => VersionPaquet::pourColonne('theme_id', $modele->id),
            $modele instanceof CategoriePermis && $modele->wasChanged(['code', 'libelle']) => $this->pourCategorie($modele),
            default => null,
        };
    }

    public function created(Model $modele): void
    {
        if ($modele instanceof CategoriePermisQuestion) {
            VersionPaquet::siQuestionPubliee($modele->question_id);
        }
    }

    public function deleted(Model $modele): void
    {
        if ($modele instanceof CategoriePermisQuestion) {
            VersionPaquet::siQuestionPubliee($modele->question_id);
        }
    }

    private function pourCategorie(CategoriePermis $categorie): void
    {
        $categorie->questions()->pluck('questions.id')
            ->each(fn ($id) => VersionPaquet::siQuestionPubliee((int) $id));
    }
}
