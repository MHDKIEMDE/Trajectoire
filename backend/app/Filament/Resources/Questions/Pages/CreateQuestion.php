<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Filament\Resources\Questions\Concerns\EnregistreQuestion;
use App\Filament\Resources\Questions\QuestionResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateQuestion extends CreateRecord
{
    use EnregistreQuestion;

    protected static string $resource = QuestionResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->normaliserQuestion($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->enregistrerSansIncoherence(fn (): Model => parent::handleRecordCreation($data));
    }

    protected function getRedirectUrl(): string
    {
        // On reste sur la fiche pour pouvoir ajouter l'image tout de suite.
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
