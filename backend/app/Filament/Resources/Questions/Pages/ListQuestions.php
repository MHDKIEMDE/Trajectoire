<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Filament\Resources\Questions\QuestionResource;
use App\Services\MiniTestService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQuestions extends ListRecords
{
    protected static string $resource = QuestionResource::class;

    public function getSubheading(): string
    {
        $visibles = app(MiniTestService::class)->nombreVisibles();
        $total = MiniTestService::NOMBRE_QUESTIONS;

        return "Mini-test public : {$visibles} / {$total} questions prêtes".($visibles < $total ? ' (non disponible dans l\'app).' : '.');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
