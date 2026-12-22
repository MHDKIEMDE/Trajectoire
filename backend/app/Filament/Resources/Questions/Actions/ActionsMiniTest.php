<?php

namespace App\Filament\Resources\Questions\Actions;

use App\Exceptions\MiniTestException;
use App\Models\Question;
use App\Services\MiniTestService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Choix des questions du mini-test public. Les règles sont dans MiniTestService.
 */
class ActionsMiniTest
{
    /**
     * @return list<Action>
     */
    public static function unitaires(): array
    {
        return [
            Action::make('ajouterMiniTest')
                ->label('Ajouter au mini-test')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->visible(fn (Question $record): bool => ! $record->mini_test)
                ->action(function (Question $record): void {
                    try {
                        app(MiniTestService::class)->ajouter($record);
                    } catch (MiniTestException $e) {
                        Notification::make()
                            ->danger()
                            ->title('Ajout au mini-test refusé')
                            ->body($e->getMessage())
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()->success()->title("{$record->reference} ajoutée au mini-test.")->send();
                }),
            Action::make('retirerMiniTest')
                ->label('Retirer du mini-test')
                ->icon(Heroicon::OutlinedMinusCircle)
                ->visible(fn (Question $record): bool => $record->mini_test)
                ->action(function (Question $record): void {
                    app(MiniTestService::class)->retirer($record);

                    Notification::make()->success()->title("{$record->reference} retirée du mini-test.")->send();
                }),
        ];
    }
}
