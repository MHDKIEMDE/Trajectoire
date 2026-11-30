<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Filament\Resources\Questions\Actions\ActionsStatut;
use App\Filament\Resources\Questions\Concerns\EnregistreQuestion;
use App\Filament\Resources\Questions\QuestionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditQuestion extends EditRecord
{
    use EnregistreQuestion;

    protected static string $resource = QuestionResource::class;

    public function getTitle(): string
    {
        return 'Question '.$this->getRecord()->getAttribute('reference');
    }

    protected function getHeaderActions(): array
    {
        return [
            ...ActionsStatut::unitaires(),
            // Suppression « douce » uniquement : l'historique d'images est conservé (§9.3).
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->normaliserQuestion($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->enregistrerSansIncoherence(fn (): Model => parent::handleRecordUpdate($record, $data));
    }
}
