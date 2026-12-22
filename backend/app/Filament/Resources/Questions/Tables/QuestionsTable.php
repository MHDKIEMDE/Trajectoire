<?php

namespace App\Filament\Resources\Questions\Tables;

use App\Enums\StatutQuestion;
use App\Filament\Resources\Questions\Actions\ActionsMiniTest;
use App\Filament\Resources\Questions\Actions\ActionsStatut;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class QuestionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['serie', 'theme', 'imageActive']))
            ->defaultSort(fn (Builder $query) => $query
                ->orderBy(
                    Serie::select('ordre')->whereColumn('series.id', 'questions.serie_id')
                )
                ->orderBy('questions.ordre'))
            ->columns([
                TextColumn::make('reference')
                    ->label('Réf.')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('serie.titre')
                    ->label('Série')
                    ->sortable(),
                TextColumn::make('ordre')
                    ->label('N°')
                    ->sortable(),
                ImageColumn::make('imageActive.chemin')
                    ->label('Image')
                    ->disk(QuestionImage::DISQUE)
                    ->imageHeight(48),
                TextColumn::make('enonce')
                    ->label('Énoncé')
                    ->limit(60)
                    ->tooltip(fn (Question $record): string => $record->enonce)
                    ->searchable(),
                TextColumn::make('corrige')
                    ->label('Corrigé')
                    ->state(fn (Question $record): string => implode('-', $record->corrige ?? []))
                    ->placeholder('—'),
                TextColumn::make('theme.nom')
                    ->label('Thème')
                    ->toggleable(),
                TextColumn::make('statut')
                    ->label('Statut')
                    ->badge()
                    ->sortable(),
                IconColumn::make('mini_test')
                    ->label('Mini-test')
                    ->boolean()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Modifiée le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('serie')
                    ->label('Série')
                    ->relationship('serie', 'titre', fn (Builder $query) => $query->orderBy('ordre'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('statut')
                    ->label('Statut')
                    ->options(StatutQuestion::class)
                    ->multiple(),
                SelectFilter::make('theme')
                    ->label('Thème')
                    ->relationship('theme', 'nom', fn (Builder $query) => $query->orderBy('ordre'))
                    ->preload(),
                Filter::make('sans_explication')
                    ->label('Sans explication')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->where(fn (Builder $q) => $q
                        ->whereNull('explication')
                        ->orWhereRaw("trim(explication) = ''"))),
                Filter::make('sans_image')
                    ->label('Sans image')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->whereDoesntHave('imageActive')),
                Filter::make('mini_test')
                    ->label('Dans le mini-test')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->where('mini_test', true)),
                SelectFilter::make('repere')
                    ->label('Panneau / indice')
                    ->options([
                        'panneau' => 'Avec panneau',
                        'indice' => 'Avec indice',
                        'aucun' => 'Ni panneau ni indice',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'panneau' => $query->whereNotNull('panneau_id'),
                        'indice' => $query->whereNotNull('indice')->where('indice', '!=', ''),
                        'aucun' => $query->whereNull('panneau_id')->where(fn (Builder $q) => $q->whereNull('indice')->orWhere('indice', '')),
                        default => $query,
                    }),
                TrashedFilter::make()
                    ->label('Supprimées'),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make(ActionsStatut::unitaires())
                    ->label('Statut')
                    ->tooltip('Changer le statut'),
                ActionGroup::make(ActionsMiniTest::unitaires())
                    ->label('Mini-test')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->tooltip('Mini-test public'),
            ])
            ->toolbarActions([
                ...ActionsStatut::groupees(),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
