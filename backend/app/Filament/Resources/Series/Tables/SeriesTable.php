<?php

namespace App\Filament\Resources\Series\Tables;

use App\Enums\StatutSerie;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SeriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            // Glisser-déposer (S1-6) : l'écriture est faite par Serie::reordonner() (voir ListSeries).
            ->reorderable('ordre')
            ->paginated(false)
            ->columns([
                TextColumn::make('ordre')
                    ->label('Ordre')
                    ->sortable(),
                TextColumn::make('titre')
                    ->label('Titre')
                    ->searchable(),
                TextColumn::make('questions_count')
                    ->label('Questions')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('statut')
                    ->label('Statut')
                    ->badge()
                    ->sortable(),
                TextColumn::make('chrono_apprendre')
                    ->label('Chrono Apprendre')
                    ->formatStateUsing(fn (?int $state): string => $state ? "{$state} s" : 'Défaut')
                    ->placeholder('Défaut'),
                TextColumn::make('chrono_examen')
                    ->label('Chrono Examen')
                    ->formatStateUsing(fn (?int $state): string => $state ? "{$state} s" : 'Défaut')
                    ->placeholder('Défaut'),
                TextColumn::make('updated_at')
                    ->label('Modifiée le')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('statut')
                    ->label('Statut')
                    ->options(StatutSerie::class),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
