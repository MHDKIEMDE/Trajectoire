<?php

namespace App\Filament\Resources\Series\Pages;

use App\Filament\Resources\Series\SerieResource;
use App\Models\Serie;
use Filament\Resources\Pages\CreateRecord;

class CreateSerie extends CreateRecord
{
    protected static string $resource = SerieResource::class;

    /**
     * La nouvelle série se place en fin de parcours ; on la déplace ensuite par glisser-déposer.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['ordre'] = Serie::prochainOrdre();

        return $data;
    }
}
