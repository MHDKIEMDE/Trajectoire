<?php

namespace App\Services;

use App\Enums\StatutQuestion;
use App\Enums\StatutSerie;
use App\Exceptions\MiniTestException;
use App\Models\Question;
use App\Models\Serie;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Mini-test public : 10 questions fixes, choisies dans l'admin, accessibles sans code candidat.
 *
 * Seules les questions publiées d'une série publiée peuvent en faire partie. Une question
 * dépubliée quitte le mini-test (garde-fou dans Question::booted()).
 */
class MiniTestService
{
    public const NOMBRE_QUESTIONS = 10;

    /**
     * Les 10 questions du mini-test, ou une collection vide tant qu'il est incomplet.
     *
     * @return Collection<int, Question>
     */
    public function questions(): Collection
    {
        $questions = $this->visibles()
            ->with(['theme', 'panneau', 'categoriesPermis', 'imageActive'])
            ->orderBy(Serie::select('ordre')->whereColumn('series.id', 'questions.serie_id'))
            ->orderBy('questions.ordre')
            ->limit(self::NOMBRE_QUESTIONS)
            ->get();

        return $questions->count() === self::NOMBRE_QUESTIONS ? $questions : new Collection;
    }

    /**
     * Nombre de questions choisies que l'app peut réellement montrer.
     */
    public function nombreVisibles(): int
    {
        return $this->visibles()->count();
    }

    /**
     * Raison pour laquelle la question ne peut pas être ajoutée (null = autorisée).
     */
    public function refus(Question $question): ?string
    {
        return match (true) {
            $question->mini_test => null,
            $question->trashed() => "{$question->reference} est supprimée.",
            $question->statut !== StatutQuestion::Publie => "{$question->reference} doit d'abord être publiée.",
            $question->serie->statut !== StatutSerie::Publiee => "{$question->reference} appartient à une série non publiée.",
            Question::where('mini_test', true)->count() >= self::NOMBRE_QUESTIONS => 'Le mini-test contient déjà '.self::NOMBRE_QUESTIONS.' questions : retirez-en une avant.',
            default => null,
        };
    }

    /**
     * @throws MiniTestException
     */
    public function ajouter(Question $question): void
    {
        $refus = $this->refus($question);

        if ($refus !== null) {
            throw new MiniTestException($refus);
        }

        $question->mini_test = true;
        $question->save();
    }

    public function retirer(Question $question): void
    {
        $question->mini_test = false;
        $question->save();
    }

    /**
     * @return Builder<Question>
     */
    private function visibles(): Builder
    {
        return Question::query()
            ->where('mini_test', true)
            ->where('statut', StatutQuestion::Publie)
            ->whereHas('serie', fn (Builder $q) => $q->where('statut', StatutSerie::Publiee));
    }
}
