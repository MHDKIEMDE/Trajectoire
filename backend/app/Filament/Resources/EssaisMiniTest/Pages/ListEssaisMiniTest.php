<?php

namespace App\Filament\Resources\EssaisMiniTest\Pages;

use App\Filament\Resources\EssaisMiniTest\EssaiMiniTestResource;
use App\Filament\Resources\EssaisMiniTest\Widgets\StatistiquesMiniTest;
use Filament\Resources\Pages\ListRecords;

class ListEssaisMiniTest extends ListRecords
{
    protected static string $resource = EssaiMiniTestResource::class;

    protected static ?string $title = 'Suivi du mini-test';

    protected function getHeaderWidgets(): array
    {
        return [StatistiquesMiniTest::class];
    }
}
