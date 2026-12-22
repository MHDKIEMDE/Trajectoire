<?php

namespace App\Filament\Resources\EssaisMiniTest;

use App\Filament\Resources\EssaisMiniTest\Pages\ListEssaisMiniTest;
use App\Models\EssaiMiniTest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Suivi du mini-test public : lecture seule.
 */
class EssaiMiniTestResource extends Resource
{
    protected static ?string $model = EssaiMiniTest::class;

    protected static ?string $slug = 'mini-test';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Suivi';

    protected static ?string $navigationLabel = 'Mini-test';

    protected static ?string $modelLabel = 'essai du mini-test';

    protected static ?string $pluralModelLabel = 'essais du mini-test';

    public static function canCreate(): bool
    {
        return false; // les essais viennent de l'app
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('recu_le', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('visiteur'))
            ->columns([
                TextColumn::make('visiteur.numero')->label('Utilisateur'),
                TextColumn::make('score')
                    ->label('Score')
                    ->state(fn (EssaiMiniTest $record): string => "{$record->score} / {$record->total}")
                    ->sortable(),
                IconColumn::make('reussi')->label('Réussi')->boolean(),
                TextColumn::make('questions_ratees')
                    ->label('Questions ratées')
                    ->state(fn (EssaiMiniTest $record): string => implode(', ', $record->questionsRatees()))
                    ->placeholder('Aucune')
                    ->wrap(),
                TextColumn::make('recu_le')->label('Reçu le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('reussi')->label('Réussi'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEssaisMiniTest::route('/'),
        ];
    }
}
