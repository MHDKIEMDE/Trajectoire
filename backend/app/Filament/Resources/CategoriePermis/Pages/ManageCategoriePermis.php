<?php

namespace App\Filament\Resources\CategoriePermis\Pages;

use App\Filament\Resources\CategoriePermis\CategoriePermisResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCategoriePermis extends ManageRecords
{
    protected static string $resource = CategoriePermisResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
