<?php

namespace App\Filament\Widgets;

use App\Enums\StatutQuestion;
use App\Enums\StatutSerie;
use App\Filament\Resources\Questions\QuestionResource;
use App\Filament\Resources\Series\SerieResource;
use App\Models\Question;
use App\Models\Serie;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * État du contenu : questions par statut, séries, questions sans image.
 */
class StatistiquesContenu extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Contenu';

    protected function getStats(): array
    {
        /** @var array<string, int> $parStatut */
        $parStatut = Question::query()
            ->selectRaw('statut, count(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut')
            ->map(fn ($total): int => (int) $total)
            ->all();

        $series = Serie::query()->count();
        $seriesPubliees = Serie::query()->where('statut', StatutSerie::Publiee)->count();
        $sansImage = Question::query()->whereDoesntHave('imageActive')->count();

        $urlQuestions = fn (array $filtres): string => QuestionResource::getUrl('index', ['filters' => $filtres]);

        $stats = [];
        foreach (StatutQuestion::cases() as $statut) {
            $stats[] = Stat::make("Questions — {$statut->libelle()}", $parStatut[$statut->value] ?? 0)
                ->color($statut->getColor())
                ->icon(Heroicon::OutlinedQuestionMarkCircle)
                ->url($urlQuestions(['statut' => ['values' => [$statut->value]]]));
        }

        $stats[] = Stat::make('Séries', $series)
            ->description("{$seriesPubliees} publiée(s)")
            ->icon(Heroicon::OutlinedRectangleStack)
            ->url(SerieResource::getUrl('index'));

        $stats[] = Stat::make('Questions sans image', $sansImage)
            ->color($sansImage > 0 ? 'danger' : 'success')
            ->icon(Heroicon::OutlinedPhoto)
            ->url($urlQuestions(['sans_image' => ['isActive' => true]]));

        return $stats;
    }
}
