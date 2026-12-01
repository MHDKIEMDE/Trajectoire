<?php

namespace App\Filament\Resources\Paiements\Pages;

use App\Filament\Resources\Paiements\PaiementResource;
use App\Models\Candidat;
use App\Models\Offre;
use App\Models\User;
use App\Services\AbonnementService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ListPaiements extends ListRecords
{
    protected static string $resource = PaiementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->actionDebloquer(),
        ];
    }

    /**
     * Déblocage par code (pilote manuel, §12.3) : l'équipe a reçu l'argent hors de l'app.
     */
    private function actionDebloquer(): Action
    {
        return Action::make('debloquer')
            ->label('Débloquer un candidat')
            ->icon(Heroicon::OutlinedLockOpen)
            ->modalDescription('À utiliser après avoir reçu le paiement mobile money. L\'abonnement s\'ajoute à celui en cours.')
            ->schema([
                TextInput::make('code')
                    ->label('Code du candidat')
                    ->placeholder('TRJ-7K4M-2P')
                    ->required()
                    ->rule(fn (): Closure => function (string $attribut, mixed $valeur, Closure $echec): void {
                        $code = Candidat::normaliserCode($valeur);
                        if ($code === null || ! Candidat::query()->where('code', $code)->exists()) {
                            $echec('Aucun candidat avec ce code.');
                        }
                    }),
                Select::make('offre_id')
                    ->label('Offre')
                    ->options(fn (): array => Offre::query()->proposees()->get()
                        ->mapWithKeys(fn (Offre $offre): array => [$offre->id => "{$offre->nom} — {$offre->prix_fcfa} FCFA, {$offre->duree_jours} j"])
                        ->all())
                    ->required(),
                TextInput::make('montant_fcfa')
                    ->label('Montant reçu (FCFA)')
                    ->helperText('Laisser vide si c\'est le prix de l\'offre.')
                    ->integer()
                    ->minValue(0),
                TextInput::make('reference_externe')
                    ->label('N° de transaction mobile money')
                    ->maxLength(100)
                    ->rule(Rule::unique('paiements', 'reference_externe')->where('pilote', 'manuel')),
                Textarea::make('note')->label('Note')->maxLength(500),
            ])
            ->action(function (array $data): void {
                /** @var User $admin */
                $admin = Auth::user();
                $candidat = Candidat::query()->where('code', Candidat::normaliserCode($data['code']))->firstOrFail();
                $offre = Offre::query()->findOrFail($data['offre_id']);

                $paiement = app(AbonnementService::class)->debloquerManuellement(
                    $candidat,
                    $offre,
                    $admin,
                    filled($data['montant_fcfa'] ?? null) ? (int) $data['montant_fcfa'] : null,
                    filled($data['reference_externe'] ?? null) ? $data['reference_externe'] : null,
                    filled($data['note'] ?? null) ? $data['note'] : null,
                );

                Notification::make()
                    ->success()
                    ->title("{$candidat->code} débloqué")
                    ->body("Abonné jusqu'au {$paiement->abonne_jusqu_au_apres?->format('d/m/Y')} (référence {$paiement->reference}).")
                    ->send();
            });
    }
}
