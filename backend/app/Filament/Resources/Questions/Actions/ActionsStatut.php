<?php

namespace App\Filament\Resources\Questions\Actions;

use App\Enums\StatutQuestion;
use App\Exceptions\QuestionIncoherenteException;
use App\Exceptions\TransitionStatutInterditeException;
use App\Models\Question;
use App\Services\WorkflowQuestion;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Actions du workflow de statut (S1-5) : brouillon → vérifié → publié.
 * Les règles sont dans WorkflowQuestion ; ici on ne fait qu'afficher les refus de façon lisible.
 */
class ActionsStatut
{
    private const ACTIONS = [
        'marquerVerifiee' => [StatutQuestion::Verifie, 'Marquer vérifiée', Heroicon::OutlinedCheckCircle, 'warning', 'marquée(s) vérifiée(s)'],
        'publier' => [StatutQuestion::Publie, 'Publier', Heroicon::OutlinedRocketLaunch, 'success', 'publiée(s)'],
        'repasserBrouillon' => [StatutQuestion::Brouillon, 'Repasser en brouillon', Heroicon::OutlinedPencilSquare, 'gray', 'repassée(s) en brouillon'],
    ];

    /**
     * @return list<Action>
     */
    public static function unitaires(): array
    {
        return array_map(self::unitaire(...), array_keys(self::ACTIONS));
    }

    /**
     * @return list<BulkAction>
     */
    public static function groupees(): array
    {
        return array_map(self::groupee(...), array_keys(self::ACTIONS));
    }

    public static function unitaire(string $nom): Action
    {
        [$cible, $libelle, $icone, $couleur] = self::ACTIONS[$nom];

        return Action::make($nom)
            ->label($libelle)
            ->icon($icone)
            ->color($couleur)
            // Visible tant que la question n'a pas déjà ce statut ; un passage interdit est refusé avec un message.
            ->visible(fn (Question $record): bool => $record->statut !== $cible)
            ->requiresConfirmation($cible === StatutQuestion::Brouillon)
            ->action(function (Question $record, $livewire) use ($cible, $libelle): void {
                $refus = self::appliquer($record, $cible);

                if ($refus !== null) {
                    Notification::make()
                        ->danger()
                        ->title("« {$libelle} » refusé")
                        ->body($refus)
                        ->persistent()
                        ->send();

                    return;
                }

                if ($livewire instanceof EditRecord) {
                    $livewire->refreshFormData(['statut']);
                }

                Notification::make()
                    ->success()
                    ->title("{$record->reference} : {$cible->libelle()}.")
                    ->send();
            });
    }

    public static function groupee(string $nom): BulkAction
    {
        [$cible, $libelle, $icone, $couleur, $participe] = self::ACTIONS[$nom];

        return BulkAction::make($nom)
            ->label($libelle)
            ->icon($icone)
            ->color($couleur)
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records) use ($cible, $libelle, $participe): void {
                $reussites = 0;
                $refus = [];

                foreach ($records as $question) {
                    /** @var Question $question */
                    $raison = self::appliquer($question, $cible);
                    $raison === null ? $reussites++ : $refus[] = $raison;
                }

                if ($refus === []) {
                    Notification::make()
                        ->success()
                        ->title("{$reussites} question(s) {$participe}.")
                        ->send();

                    return;
                }

                $lignes = collect($refus)->take(10)->map(fn (string $r): string => '• '.e($r));
                if (count($refus) > 10) {
                    $lignes->push('… et '.(count($refus) - 10).' autre(s).');
                }

                Notification::make()
                    ->{$reussites > 0 ? 'warning' : 'danger'}()
                    ->title("« {$libelle} » : {$reussites} réussie(s), ".count($refus).' refusée(s)')
                    ->body(new HtmlString($lignes->implode('<br>')))
                    ->persistent()
                    ->send();
            });
    }

    /**
     * @return string|null Raison du refus, ou null si le statut a été appliqué.
     */
    private static function appliquer(Question $question, StatutQuestion $cible): ?string
    {
        try {
            app(WorkflowQuestion::class)->passerA($question, $cible);
        } catch (TransitionStatutInterditeException $e) {
            return $e->getMessage();
        } catch (QuestionIncoherenteException $e) {
            $question->refresh();

            return $e->getMessage();
        }

        return null;
    }
}
