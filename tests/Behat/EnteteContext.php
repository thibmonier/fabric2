<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;

// Étapes de US-029 : l'en-tête est lu dans le HTML rendu ; Échap et le focus sont câblés par le contrôleur Stimulus, vérifié à sa source.
final readonly class EnteteContext implements Context
{
    private const string ENTETE = 'header.coque__entete';

    public function __construct(private Navigateur $navigateur) {}

    #[Then('l\'en-tête propose la recherche, la mention :mention et le sélecteur de thème :options')]
    public function lEntetePropose(string $mention, string $options): void
    {
        $page = $this->navigateur->client()->getCrawler();

        Verifier::egal(1, $page->filter(self::ENTETE . ' form[role="search"] input[type="search"][name="q"]')->count(), 'Champ de recherche.');
        Verifier::egal($mention, trim($page->filter(self::ENTETE . ' .coque__donnees-fictives')->text()), 'Mention de fraîcheur.');
        Verifier::egal(array_map(trim(...), explode(',', $options)), $page->filter(self::ENTETE . ' form.coque__theme button')->each(static fn($b): string => trim($b->text())), 'Options du thème.');
    }

    #[Then('l\'en-tête montre l\'avatar :initiales, le nom :nom et le rôle :role')]
    public function lEnteteMontre(string $initiales, string $nom, string $role): void
    {
        $page = $this->navigateur->client()->getCrawler();

        Verifier::egal($initiales, trim($page->filter(self::ENTETE . ' [data-avatar]')->text()), 'Avatar.');
        Verifier::egal($nom, trim($page->filter(self::ENTETE . ' [data-utilisateur]')->text()), 'Nom.');
        Verifier::egal($role, trim($page->filter(self::ENTETE . ' [data-role]')->text()), 'Rôle.');
    }

    #[Then('le menu utilisateur propose :libelles')]
    public function leMenuPropose(string $libelles): void
    {
        $entrees = $this->navigateur->client()->getCrawler()->filter(self::ENTETE . ' details .coque__menu-item')->each(static fn($n): string => trim($n->text()));

        Verifier::egal(array_map(trim(...), explode(',', $libelles)), $entrees, 'Entrées du menu utilisateur.');
    }

    #[Then('le menu utilisateur se ferme avec Échap et rend le focus à son bouton')]
    public function leMenuSeFermeAvecEchap(): void
    {
        $menu = $this->navigateur->client()->getCrawler()->filter(self::ENTETE . ' details[data-controller="menu-utilisateur"]');
        $source = (string) file_get_contents(__DIR__ . '/../../assets/controllers/menu_utilisateur_controller.js');

        Verifier::egal(1, $menu->count(), 'Menu piloté par le contrôleur menu-utilisateur.');
        Verifier::vrai(str_contains((string) $menu->attr('data-action'), 'keydown->menu-utilisateur#toucheEnfoncee'), 'Touche enfoncée écoutée.');
        Verifier::vrai(1 === preg_match('/Escape.*?this\.replier\(\).*?summary.*?\.focus\(\)/s', $source), 'Échap ferme le menu puis rend le focus au bouton.');
    }

    #[Then('la recherche envoie le terme au paramètre :parametre de :chemin en GET')]
    public function laRechercheEnvoieLeTerme(string $parametre, string $chemin): void
    {
        $formulaire = $this->navigateur->client()->getCrawler()->filter(self::ENTETE . ' form[role="search"]');

        Verifier::egal('get', strtolower((string) $formulaire->attr('method')), 'Méthode.');
        Verifier::egal($chemin, $formulaire->attr('action'), 'Destination.');
        Verifier::egal(1, $formulaire->filter(\sprintf('input[name="%s"]', $parametre))->count(), 'Paramètre de recherche.');
    }
}
