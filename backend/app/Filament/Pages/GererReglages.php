<?php

namespace App\Filament\Pages;

use App\Enums\CleReglage;
use App\Enums\EtatModule;
use App\Enums\ModuleDormant;
use App\Services\ModulesDormants;
use App\Services\Reglages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Page « Réglages » (§8.2, S2-4/S2-5) : chronos, seuils, examen final, séries gratuites
 * et interrupteurs des modules dormants. L'accès admin est garanti par le panneau (User::canAccessPanel).
 *
 * @property-read Schema $form
 */
class GererReglages extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Paramètres';

    protected static ?string $navigationLabel = 'Réglages';

    protected static ?string $title = 'Réglages';

    protected static ?string $slug = 'reglages';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(Reglages $reglages, ModulesDormants $modules): void
    {
        $this->form->fill([
            ...$reglages->tous(),
            'modules' => array_map(fn (EtatModule $etat): string => $etat->value, $modules->tous()),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Chronos')
                    ->description('Temps par question, en secondes (5 à 60). Une série peut avoir sa propre exception.')
                    ->columns(2)
                    ->schema([
                        self::entier(CleReglage::ChronoApprendre)->suffix('s'),
                        self::entier(CleReglage::ChronoExamen)->suffix('s'),
                    ]),
                Section::make('Seuils de réussite')
                    ->description('En pourcentage (0 à 100, au centième). Le nombre de bonnes réponses requis dépend du nombre de questions de la série.')
                    ->columns(2)
                    ->schema([
                        self::pourcentage(CleReglage::SeuilBadgeSerie)
                            ->helperText('Décision PO : 83 % (comme l\'examen final).'),
                        self::pourcentage(CleReglage::SeuilExamenFinal)
                            ->helperText('83 % = 25/30.'),
                        Radio::make(CleReglage::ModeArrondi->value)
                            ->label(CleReglage::ModeArrondi->libelle())
                            ->options(CleReglage::ModeArrondi->options())
                            ->rules(CleReglage::ModeArrondi->regles())
                            ->required()
                            ->columnSpanFull(),
                    ]),
                Section::make('Examen final et offre gratuite')
                    ->columns(2)
                    ->schema([
                        self::entier(CleReglage::ExamenFinalQuestions)->suffix('questions'),
                        self::entier(CleReglage::SeriesGratuites)
                            ->suffix('séries')
                            ->helperText('Décision PO : 3 séries gratuites.'),
                    ]),
                Section::make('Mini-test public')
                    ->schema([
                        Textarea::make(CleReglage::MessageMiniTest->value)
                            ->label(CleReglage::MessageMiniTest->libelle())
                            ->helperText('Affiché avec le score, réussi ou non.')
                            ->rules(CleReglage::MessageMiniTest->regles())
                            ->rows(3)
                            ->required(),
                    ]),
                Section::make('Modules dormants')
                    ->description('Simulation : fausse auto-école, faux élèves, faux paiements, pour les tests et démonstrations.')
                    ->statePath('modules')
                    ->schema(array_map(
                        fn (ModuleDormant $module): ToggleButtons => ToggleButtons::make($module->value)
                            ->label($module->libelle())
                            ->helperText($module->description())
                            ->options(EtatModule::class)
                            ->inline()
                            ->required(),
                        ModuleDormant::cases(),
                    )),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Enregistrer')
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(Reglages $reglages, ModulesDormants $modules): void
    {
        $donnees = $this->form->getState();
        $etats = $donnees['modules'] ?? [];
        unset($donnees['modules']);

        $versEtat = fn (mixed $etat): EtatModule => $etat instanceof EtatModule ? $etat : EtatModule::from($etat ?? EtatModule::Desactive->value);
        $salle = $versEtat($etats[ModuleDormant::ModuleSalle->value] ?? null);
        $autoEcole = $versEtat($etats[ModuleDormant::ModuleAutoEcole->value] ?? null);

        // Vérifié avant toute écriture : rien n'est enregistré si la combinaison est refusée.
        if ($salle->rang() > $autoEcole->rang()) {
            throw ValidationException::withMessages([
                'data.modules.'.ModuleDormant::ModuleSalle->value => "Le mode salle dépend du module auto-école : il ne peut pas être « {$salle->libelle()} » quand l'auto-école est « {$autoEcole->libelle()} ».",
            ]);
        }

        $reglages->definirPlusieurs($donnees);

        // Auto-école avant salle (ordre des cas de l'enum) : la dépendance est respectée.
        foreach (ModuleDormant::cases() as $module) {
            $modules->definir($module, $versEtat($etats[$module->value] ?? null));
        }

        Notification::make()->title('Réglages enregistrés')->success()->send();
    }

    private static function entier(CleReglage $cle): TextInput
    {
        return TextInput::make($cle->value)
            ->label($cle->libelle())
            ->integer()
            ->rules($cle->regles())
            ->required();
    }

    private static function pourcentage(CleReglage $cle): TextInput
    {
        return TextInput::make($cle->value)
            ->label($cle->libelle())
            ->numeric()
            ->step(0.01)
            ->minValue(0)
            ->maxValue(100)
            ->suffix('%')
            ->rules($cle->regles())
            ->required();
    }
}
