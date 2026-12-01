<?php

namespace App\Filament\Resources\Offres;

use App\Filament\Resources\Offres\Pages\ManageOffres;
use App\Models\Offre;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Offres d'abonnement public (S3-2) : nom, accroche, prix, durée en jours, mise en avant.
 */
class OffreResource extends Resource
{
    protected static ?string $model = Offre::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Abonnements';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'offre';

    protected static ?string $pluralModelLabel = 'offres';

    protected static ?string $recordTitleAttribute = 'nom';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nom')
                    ->label('Nom affiché')
                    ->helperText('Durée en jours dans le nom : « Pass 7 jours », plus clair que « semaine ».')
                    ->required()
                    ->maxLength(60),
                TextInput::make('code')
                    ->label('Code technique')
                    ->helperText('Utilisé par l\'app. Ne plus le changer une fois l\'offre en vente.')
                    ->required()
                    ->alphaDash()
                    ->maxLength(40)
                    ->unique('offres', 'code', ignoreRecord: true),
                TextInput::make('accroche')
                    ->label('Phrase sous le nom')
                    ->maxLength(120)
                    ->columnSpanFull(),
                TextInput::make('prix_fcfa')
                    ->label('Prix (FCFA)')
                    ->integer()
                    ->minValue(100)
                    ->maxValue(1000000)
                    ->required(),
                TextInput::make('duree_jours')
                    ->label('Durée (jours)')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(730)
                    ->required(),
                TextInput::make('ordre')
                    ->label('Ordre d\'affichage')
                    ->integer()
                    ->minValue(0)
                    ->default(fn (): int => ((int) Offre::max('ordre')) + 1)
                    ->required(),
                Toggle::make('mise_en_avant')
                    ->label('Mettre en avant (⭐)'),
                Toggle::make('active')
                    ->label('Proposée dans l\'app')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->columns([
                TextColumn::make('ordre')->label('Ordre')->sortable(),
                TextColumn::make('nom')->label('Nom')->searchable()
                    ->description(fn (Offre $record): ?string => $record->accroche),
                TextColumn::make('prix_fcfa')->label('Prix')->suffix(' FCFA')->numeric(thousandsSeparator: ' '),
                TextColumn::make('duree_jours')->label('Durée')->suffix(' j'),
                TextColumn::make('prix_par_jour')->label('Par jour')
                    ->state(fn (Offre $record): string => $record->prixParJour().' FCFA'),
                IconColumn::make('mise_en_avant')->label('⭐')->boolean(),
                IconColumn::make('active')->label('Proposée')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                // Une offre déjà achetée se désactive, elle ne se supprime pas.
                DeleteAction::make()
                    ->visible(fn (Offre $record): bool => ! $record->paiements()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOffres::route('/'),
        ];
    }
}
