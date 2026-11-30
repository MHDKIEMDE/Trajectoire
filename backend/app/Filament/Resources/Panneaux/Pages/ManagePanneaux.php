<?php

namespace App\Filament\Resources\Panneaux\Pages;

use App\Filament\Resources\Panneaux\PanneauResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePanneaux extends ManageRecords
{
    protected static string $resource = PanneauResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
