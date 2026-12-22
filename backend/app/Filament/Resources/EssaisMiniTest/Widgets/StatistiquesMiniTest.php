<?php

namespace App\Filament\Resources\EssaisMiniTest\Widgets;

use App\Services\EssaiMiniTestService;
use App\Services\MiniTestService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatistiquesMiniTest extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        $service = app(EssaiMiniTestService::class);
        $stats = $service->statistiques();
        $total = MiniTestService::NOMBRE_QUESTIONS;
        $taux = $stats['essais'] > 0 ? round($stats['reussis'] * 100 / $stats['essais']).' %' : '—';

        return [
            Stat::make('Utilisateurs', $stats['utilisateurs'])
                ->description("{$stats['essais']} essai(s)"),
            Stat::make('Essais réussis', $taux)
                ->description("{$stats['reussis']} réussi(s), à partir de {$service->bonnesReponsesRequises()} / {$total}"),
            Stat::make('Score moyen', $stats['score_moyen'] === null ? '—' : number_format($stats['score_moyen'], 1, ',')." / {$total}"),
            Stat::make('Question la plus ratée', $stats['plus_ratee'] ?? '—')
                ->description($stats['plus_ratee'] === null ? null : "Ratée {$stats['fois_ratee']} fois"),
        ];
    }
}
