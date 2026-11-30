<?php

namespace App\Filament\Resources\Themes;

use App\Filament\Resources\Themes\Pages\ManageThemes;
use App\Models\Theme;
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

class ThemeResource extends Resource
{
    protected static ?string $model = Theme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Référentiels';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'thème';

    protected static ?string $pluralModelLabel = 'thèmes';

    protected static ?string $recordTitleAttribute = 'nom';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nom')
                    ->label('Nom')
                    ->required()
                    ->maxLength(255)
                    ->unique('themes', 'nom', ignoreRecord: true),
                TextInput::make('ordre')
                    ->label('Ordre d\'affichage')
                    ->integer()
                    ->minValue(0)
                    ->default(fn (): int => ((int) Theme::max('ordre')) + 1)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->modifyQueryUsing(fn ($query) => $query->withCount('questions'))
            ->columns([
                TextColumn::make('ordre')
                    ->label('Ordre')
                    ->sortable(),
                TextColumn::make('nom')
                    ->label('Nom')
                    ->searchable(),
                TextColumn::make('questions_count')
                    ->label('Questions')
                    ->numeric()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                // Un thème utilisé par des questions ne peut pas être supprimé (clé étrangère « restrict »).
                DeleteAction::make()
                    ->visible(fn (Theme $record): bool => ! $record->questions()->withTrashed()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageThemes::route('/'),
        ];
    }
}
