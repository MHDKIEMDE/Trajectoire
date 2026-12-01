<?php

namespace App\Filament\Resources\Paiements;

use App\Enums\PilotePaiement;
use App\Enums\StatutPaiement;
use App\Filament\Resources\Paiements\Pages\ListPaiements;
use App\Models\Paiement;
use App\Models\User;
use App\Services\AbonnementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use UnitEnum;

/**
 * Paiements (S3-5) : lecture seule, sauf la confirmation d'un encaissement.
 * Les paiements ne sont jamais modifiés ni supprimés à la main (traçabilité).
 */
class PaiementResource extends Resource
{
    protected static ?string $model = Paiement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Abonnements';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'paiement';

    protected static ?string $pluralModelLabel = 'paiements';

    protected static ?string $recordTitleAttribute = 'reference';

    public static function canCreate(): bool
    {
        return false; // création par l'app, ou via « Débloquer un candidat »
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['candidat', 'admin']))
            ->columns([
                TextColumn::make('created_at')->label('Créé le')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('reference')->label('Référence')->searchable()->copyable(),
                TextColumn::make('candidat.code')->label('Candidat')->searchable(),
                TextColumn::make('offre_nom')->label('Offre'),
                TextColumn::make('montant_fcfa')->label('Montant')->suffix(' FCFA')->numeric(thousandsSeparator: ' '),
                TextColumn::make('pilote')->label('Pilote')->badge(),
                TextColumn::make('statut')->label('Statut')->badge(),
                TextColumn::make('reference_externe')->label('Transaction')->placeholder('—')->searchable(),
                TextColumn::make('abonne_jusqu_au_apres')->label('Abonné jusqu\'au')->date('d/m/Y')->placeholder('—'),
                TextColumn::make('admin.name')->label('Par')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('statut')->label('Statut')->options(StatutPaiement::class),
                SelectFilter::make('pilote')->label('Pilote')->options(PilotePaiement::class),
            ])
            ->recordActions([
                self::actionConfirmer(),
            ]);
    }

    /**
     * Confirmer un encaissement reçu (mobile money vérifié par l'équipe).
     */
    public static function actionConfirmer(): Action
    {
        return Action::make('confirmer')
            ->label('Confirmer l\'encaissement')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (Paiement $record): bool => $record->statut !== StatutPaiement::Confirme)
            ->modalDescription(fn (Paiement $record): string => "Vérifie que {$record->montant_fcfa} FCFA ont bien été reçus avec la référence {$record->reference}. "
                ."L'abonnement du candidat sera prolongé de {$record->duree_jours} jours.")
            ->schema([
                TextInput::make('reference_externe')
                    ->label('N° de transaction mobile money')
                    ->maxLength(100)
                    ->rule(fn (Paiement $record) => Rule::unique('paiements', 'reference_externe')
                        ->where('pilote', $record->pilote->value)
                        ->ignore($record->id)),
                Textarea::make('note')->label('Note')->maxLength(500),
            ])
            ->action(function (Paiement $record, array $data): void {
                /** @var User $admin */
                $admin = Auth::user();
                $paiement = app(AbonnementService::class)->confirmer(
                    $record,
                    filled($data['reference_externe'] ?? null) ? $data['reference_externe'] : null,
                    $admin,
                    filled($data['note'] ?? null) ? $data['note'] : null,
                );

                Notification::make()
                    ->success()
                    ->title('Encaissement confirmé')
                    ->body("Abonné jusqu'au {$paiement->abonne_jusqu_au_apres?->format('d/m/Y')}.")
                    ->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaiements::route('/'),
        ];
    }
}
