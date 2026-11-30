<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('redirige vers la connexion sans être connecté', function (string $url) {
    $this->get($url)->assertRedirect('/admin/login');
})->with(['/admin', '/admin/questions', '/admin/series', '/admin/themes', '/admin/panneaux', '/admin/categories-permis']);

it('refuse un utilisateur connecté qui n\'est pas admin', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/questions')
        ->assertForbidden();
});

it('affiche toutes les pages de l\'admin à un admin', function (string $url) {
    $this->actingAs(User::factory()->admin()->create())
        ->get($url)
        ->assertOk();
})->with(['/admin', '/admin/questions', '/admin/questions/create', '/admin/series', '/admin/series/create', '/admin/themes', '/admin/panneaux', '/admin/categories-permis']);

it('crée un compte admin avec un mot de passe généré affiché une seule fois', function () {
    $this->artisan('trajectoire:admin', ['email' => 'Admin@Trajectoire.test'])
        ->expectsOutputToContain('Compte admin créé : admin@trajectoire.test')
        ->expectsOutputToContain('affiché une seule fois')
        ->assertSuccessful();

    $admin = User::where('email', 'admin@trajectoire.test')->firstOrFail();
    expect($admin->est_admin)->toBeTrue()
        ->and($admin->password)->not->toBeEmpty();
});

it('promeut un compte existant sans changer son mot de passe', function () {
    $utilisateur = User::factory()->create(['email' => 'moniteur@trajectoire.test']);
    $ancien = $utilisateur->password;

    $this->artisan('trajectoire:admin', ['email' => 'moniteur@trajectoire.test'])
        ->expectsOutputToContain('mot de passe inchangé')
        ->assertSuccessful();

    $utilisateur->refresh();
    expect($utilisateur->est_admin)->toBeTrue()
        ->and($utilisateur->password)->toBe($ancien);
});

it('accepte un mot de passe saisi au clavier', function () {
    $this->artisan('trajectoire:admin', ['email' => 'po@trajectoire.test', '--demander' => true])
        ->expectsQuestion('Mot de passe (12 caractères minimum)', 'un-secret-solide')
        ->expectsQuestion('Confirmez le mot de passe', 'un-secret-solide')
        ->assertSuccessful();

    expect(Hash::check('un-secret-solide', User::where('email', 'po@trajectoire.test')->value('password')))->toBeTrue();
});

it('refuse une adresse e-mail invalide', function () {
    $this->artisan('trajectoire:admin', ['email' => 'pas-un-email'])->assertFailed();

    expect(User::count())->toBe(0);
});
