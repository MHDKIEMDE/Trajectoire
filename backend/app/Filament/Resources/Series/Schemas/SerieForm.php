<?php

namespace App\Filament\Resources\Series\Schemas;

use App\Enums\StatutSerie;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SerieForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Série')
                    ->columns(2)
                    ->schema([
                        TextInput::make('titre')
                            ->label('Titre')
                            ->required()
                            ->maxLength(255),
                        Select::make('statut')
                            ->label('Statut')
                            ->options(StatutSerie::class)
                            ->default(StatutSerie::Brouillon)
                            ->required(),
                    ]),
                Section::make('Chronos (§8.2)')
                    ->description('Exception pour cette série, en secondes (5 à 60). Laisser vide pour utiliser le réglage global.')
                    ->columns(2)
                    ->schema([
                        self::chrono('chrono_apprendre', 'Chrono mode Apprendre', 'Défaut global : 15 s'),
                        self::chrono('chrono_examen', 'Chrono mode Examen', 'Défaut global : 20 s'),
                    ]),
            ]);
    }

    private static function chrono(string $champ, string $libelle, string $aide): TextInput
    {
        return TextInput::make($champ)
            ->label($libelle)
            ->integer()
            ->minValue(5)
            ->maxValue(60)
            ->suffix('s')
            ->placeholder('Défaut global')
            ->helperText($aide)
            ->nullable();
    }
}
