<?php

namespace App\Filament\Resources\Series\Pages;

use App\Filament\Resources\Series\SerieResource;
use App\Models\Serie;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSerie extends EditRecord
{
    protected static string $resource = SerieResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Une série qui contient des questions se « retire » (statut), elle ne se supprime pas.
            DeleteAction::make()
                ->visible(fn (Serie $record): bool => ! $record->questions()->withTrashed()->exists()),
        ];
    }
}
