<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;

// Étapes de US-037 : l'écran Mon compte est lu dans le HTML rendu par le serveur.
final readonly class MonCompteContext implements Context
{
    public function __construct(private Navigateur $navigateur) {}

    #[When('j\'ouvre :entree depuis le menu utilisateur')]
    public function jOuvreDepuisLeMenu(string $entree): void
    {
        $lien = $this->navigateur->client()->getCrawler()->filter('header.coque__entete details .coque__menu-item')->reduce(static fn($n): bool => $entree === trim($n->text()));
        Verifier::egal(1, $lien->count(), \sprintf('Entrée « %s » du menu utilisateur.', $entree));

        $this->navigateur->client()->click($lien->link());
    }

    #[When('je choisis le thème sombre depuis Mon compte')]
    public function jeChoisisLeThemeSombre(): void
    {
        $formulaire = $this->navigateur->client()->getCrawler()->filter('main form[action="/preferences/theme"] button[value=sombre]')->form();
        $this->navigateur->client()->submit($formulaire);
        $this->navigateur->client()->followRedirect();
    }

    #[Then('l\'écran Mon compte affiche le nom :nom, le rôle :role, le mode :mode et le thème :theme')]
    public function lEcranAffiche(string $nom, string $role, string $mode, string $theme): void
    {
        $page = $this->navigateur->client()->getCrawler();

        Verifier::egal('Mon compte', trim($page->filter('h1')->text()), 'Titre.');
        Verifier::egal($nom, trim($page->filter('main [data-compte-nom]')->text()), 'Nom.');
        Verifier::egal($role, trim($page->filter('main [data-compte-role]')->text()), 'Rôle.');
        Verifier::egal($mode, trim($page->filter('main [data-compte-mode]')->text()), 'Mode de connexion.');
        Verifier::egal($theme, trim($page->filter('main [data-compte-theme]')->text()), 'Thème.');
    }

    #[Then('l\'écran Mon compte affiche le thème :theme')]
    public function lEcranAfficheLeTheme(string $theme): void
    {
        Verifier::egal($theme, trim($this->navigateur->client()->getCrawler()->filter('main [data-compte-theme]')->text()), 'Thème.');
    }

    #[Then('l\'écran Mon compte ne propose ni mot de passe ni e-mail')]
    public function lEcranNeProposeNiMotDePasseNiEmail(): void
    {
        Verifier::egal(0, $this->navigateur->client()->getCrawler()->filter('main input[type="password"], main input[type="email"]')->count(), 'Champs d\'identifiants.');
    }
}
