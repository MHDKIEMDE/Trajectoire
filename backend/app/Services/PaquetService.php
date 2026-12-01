<?php

namespace App\Services;

use App\Enums\StatutQuestion;
use App\Enums\StatutSerie;
use App\Http\Resources\V1\PaquetSerieResource;
use App\Models\QuestionImage;
use App\Models\Serie;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Paquets de séries hors ligne (S2-1) : catalogue, contenu, ETag, taille.
 */
class PaquetService
{
    /**
     * Version du FORMAT JSON du paquet (pas du contenu) : à incrémenter si la structure
     * change, pour invalider tous les ETag déjà distribués.
     */
    public const FORMAT = 1;

    /**
     * Séries visibles par l'app : publiées, dans l'ordre du parcours, avec le nombre de questions publiées.
     *
     * @return Collection<int, Serie>
     */
    public function catalogue(): Collection
    {
        return Serie::query()
            ->where('statut', StatutSerie::Publiee)
            ->withCount(['questions as questions_publiees_count' => fn (Builder $q) => $q->where('statut', StatutQuestion::Publie)])
            ->orderBy('ordre') // unique : même tri que AccesContenu::position()
            ->get();
    }

    /**
     * Charge tout le contenu du paquet (questions publiées uniquement) en évitant le N+1.
     */
    public function charger(Serie $serie): Serie
    {
        return $serie->load([
            'questions' => fn (HasMany $q) => $q->where('statut', StatutQuestion::Publie)->orderBy('ordre'),
            'questions.theme',
            'questions.panneau',
            'questions.categoriesPermis',
            'questions.imageActive',
        ]);
    }

    /**
     * ETag fort, calculable sans charger les questions : id + version du contenu + version du format.
     */
    public function etag(Serie $serie): string
    {
        return sprintf('"paquet-%d-v%d-f%d"', $serie->id, $serie->version_paquet, self::FORMAT);
    }

    /**
     * ETag du catalogue : change dès qu'une série apparaît, disparaît, change d'ordre, de titre,
     * de nombre de questions ou de version de paquet (pas besoin de calculer les tailles).
     *
     * $contexte : ce qui varie selon le candidat (accès, abonnement), voir AccesContenu::empreinte().
     *
     * @param  Collection<int, Serie>  $series
     */
    public function etagCatalogue(Collection $series, string $contexte = ''): string
    {
        $empreinte = $series->map(fn (Serie $serie): string => implode('|', [
            $serie->id, $serie->ordre, $serie->titre, $serie->version_paquet, $serie->getAttribute('questions_publiees_count'),
        ]))->implode("\n");

        return '"catalogue-'.sha1(self::FORMAT."\n".$contexte."\n".$empreinte).'"';
    }

    /**
     * Taille approximative du téléchargement complet (JSON + images), mise en cache par version.
     *
     * @return array{json: int, images: int, total: int}
     */
    public function taille(Serie $serie): array
    {
        $cle = sprintf('paquet-taille:%d:%d:%d', $serie->id, $serie->version_paquet, self::FORMAT);

        return Cache::remember($cle, now()->addDay(), function () use ($serie): array {
            $charge = $this->charger(clone $serie);
            $json = strlen((string) json_encode((new PaquetSerieResource($charge))->resolve()));

            $disque = Storage::disk(QuestionImage::DISQUE);
            $images = 0;
            foreach ($charge->questions as $question) {
                if ($question->imageActive === null) {
                    continue;
                }

                try {
                    $images += (int) $disque->size($question->imageActive->chemin);
                } catch (Throwable) {
                    // Fichier absent (ex. diapos hors dépôt) : on l'ignore dans l'estimation.
                }
            }

            return ['json' => $json, 'images' => $images, 'total' => $json + $images];
        });
    }

    /**
     * Le client possède-t-il déjà cette version ? (If-None-Match, préfixe faible W/ toléré)
     */
    public function nonModifie(Request $request, string $etag): bool
    {
        foreach ($request->getETags() as $recu) {
            $recu = trim((string) preg_replace('/^W\//', '', trim($recu)));

            if ($recu === '*' || $recu === $etag) {
                return true;
            }
        }

        return false;
    }
}
