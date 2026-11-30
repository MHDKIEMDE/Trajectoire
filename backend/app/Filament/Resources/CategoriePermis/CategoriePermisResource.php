<?php

namespace App\Filament\Resources\CategoriePermis;

use App\Filament\Resources\CategoriePermis\Pages\ManageCategoriePermis;
use App\Models\CategoriePermis;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CategoriePermisResource extends Resource
{
    protected static ?string $model = CategoriePermis::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Référentiels';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'catégorie de permis';

    protected static ?string $pluralModelLabel = 'catégories de permis';

    protected static ?string $slug = 'categories-permis';

    protected static ?string $recordTitleAttribute = 'libelle';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Code')
                    ->placeholder('B')
                    ->required()
                    ->maxLength(10)
                    ->unique('categories_permis', 'code', ignoreRecord: true),
                TextInput::make('libelle')
                    ->label('Libellé')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->modifyQueryUsing(fn ($query) => $query->withCount('questions'))
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('libelle')
                    ->label('Libellé')
                    ->searchable(),
                TextColumn::make('questions_count')
                    ->label('Questions')
                    ->numeric()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                // Supprimer une catégorie utilisée détacherait silencieusement ses questions : on l'interdit.
                DeleteAction::make()
                    ->visible(fn (CategoriePermis $record): bool => ! $record->questions()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCategoriePermis::route('/'),
        ];
    }
}
