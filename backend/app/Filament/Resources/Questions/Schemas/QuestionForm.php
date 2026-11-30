<?php

namespace App\Filament\Resources\Questions\Schemas;

use App\Enums\Lettre;
use App\Enums\StatutQuestion;
use App\Filament\Resources\Panneaux\Schemas\PanneauFormulaire;
use App\Models\Panneau;
use App\Models\Question;
use App\Services\WorkflowQuestion;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

/**
 * Fiche d'une question (§9.4). La cohérence réponses / corrigé / zone est garantie par le modèle
 * (CoherenceQuestion) ; les pages Create/Edit convertissent ses erreurs en erreurs de formulaire.
 */
class QuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Identification')
                    ->columns(3)
                    ->schema([
                        Select::make('serie_id')
                            ->label('Série')
                            ->relationship('serie', 'titre', fn ($query) => $query->orderBy('ordre'))
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('ordre')
                            ->label('Ordre dans la série')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(32767)
                            ->required()
                            ->rule(fn (Get $get, ?Question $record) => Rule::unique('questions', 'ordre')
                                ->where('serie_id', $get('serie_id'))
                                ->ignore($record?->getKey()))
                            ->validationMessages(['unique' => 'Cette position est déjà occupée dans la série.']),
                        TextInput::make('source')
                            ->label('Source')
                            ->placeholder('PDF série 57, page 2')
                            ->maxLength(255),
                    ]),

                Section::make('Question')
                    ->schema([
                        Textarea::make('enonce')
                            ->label('Énoncé (texte de la diapo, tel quel)')
                            ->required()
                            ->rows(2),
                        Grid::make(2)->schema(array_map(
                            fn (Lettre $lettre): TextInput => TextInput::make("reponses.{$lettre->value}")
                                ->label("Réponse {$lettre->value}")
                                ->required(in_array($lettre, [Lettre::A, Lettre::B], true))
                                ->placeholder(in_array($lettre, [Lettre::C, Lettre::D], true) ? 'Facultative' : null)
                                ->maxLength(1000),
                            Lettre::cases(),
                        )),
                        CheckboxList::make('corrige')
                            ->label('Corrigé (toutes les bonnes lettres)')
                            ->options(array_combine(Lettre::valeurs(), Lettre::valeurs()))
                            ->columns(4)
                            ->required()
                            ->validationMessages(['required' => 'Cochez au moins une bonne réponse.']),
                    ]),

                Section::make('Explications')
                    ->schema([
                        Textarea::make('explication')
                            ->label('Explication (obligatoire, commence par le panneau)')
                            ->required()
                            ->rows(3),
                        Textarea::make('explication_simple')
                            ->label('Explication simple (« Explique-moi autrement »)')
                            ->rows(2),
                    ]),

                Section::make('Classement')
                    ->columns(2)
                    ->schema([
                        Select::make('theme_id')
                            ->label('Thème')
                            ->relationship('theme', 'nom', fn ($query) => $query->orderBy('ordre'))
                            ->preload()
                            ->required(),
                        Select::make('categoriesPermis')
                            ->label('Catégories de permis')
                            ->relationship('categoriesPermis', 'libelle')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->code} — {$record->libelle}")
                            ->multiple()
                            ->preload(),
                    ]),

                Section::make('Panneau ou indice')
                    ->description('Renseignez un panneau OU un indice, et la zone où il se trouve sur l\'image (en % de la largeur / hauteur).')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('panneau_id')
                                ->label('Panneau')
                                ->relationship('panneau', 'code')
                                ->getOptionLabelFromRecordUsing(fn (Panneau $record): string => "{$record->code} — {$record->nom}")
                                ->searchable(['code', 'nom'])
                                ->preload()
                                ->live()
                                ->createOptionForm(PanneauFormulaire::composants())
                                ->createOptionModalHeading('Nouveau panneau'),
                            Textarea::make('indice')
                                ->label('Indice (si pas de panneau)')
                                ->rows(2)
                                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    if (filled($value) && filled($get('panneau_id'))) {
                                        $fail('Choisissez un panneau OU un indice, pas les deux.');
                                    }
                                }),
                        ]),
                        Grid::make(4)->schema(array_map(
                            fn (string $cle, string $libelle): TextInput => TextInput::make("zone.{$cle}")
                                ->label($libelle)
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->suffix('%'),
                            ['x', 'y', 'l', 'h'],
                            ['x (gauche)', 'y (haut)', 'l (largeur)', 'h (hauteur)'],
                        )),
                    ]),

                Section::make('Statut')
                    ->schema([
                        Select::make('statut')
                            ->label('Statut')
                            ->options(StatutQuestion::class)
                            ->default(StatutQuestion::Brouillon)
                            ->required()
                            ->helperText('Brouillon → Vérifié → Publié. Une question ne peut être publiée qu\'après vérification.')
                            ->rule(fn (?Question $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                $cible = $value instanceof StatutQuestion ? $value : StatutQuestion::tryFrom((string) $value);

                                if ($cible === null) {
                                    return;
                                }

                                $refus = $record === null
                                    ? ($cible === StatutQuestion::Publie ? 'Une nouvelle question ne peut pas être publiée directement : enregistrez-la, vérifiez-la, puis publiez-la.' : null)
                                    : app(WorkflowQuestion::class)->refus($record, $cible);

                                if ($refus !== null) {
                                    $fail($refus);
                                }
                            }),
                    ]),
            ]);
    }
}
