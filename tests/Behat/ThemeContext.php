<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;

// Étapes de US-021 : le thème est lu sur l'attribut data-theme du HTML rendu par le serveur, sans exécuter de JavaScript.
final readonly class ThemeContext implements Context
{
    public function __construct(private Navigateur $navigateur) {}

    #[Given('un système en mode sombre')]
    public function unSystemeEnModeSombre(): void
    {
        // Indication de préférence envoyée par le navigateur : l'application doit l'ignorer (CA-1).
        $this->navigateur->client()->setServerParameter('HTTP_SEC_CH_PREFERS_COLOR_SCHEME', 'dark');
    }

    #[Given('j\'ai choisi le thème sombre à l\'écran')]
    public function jAiChoisiLeThemeSombreALEcran(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
        $formulaire = $this->navigateur->client()->getCrawler()->filter('form[action="/preferences/theme"]')->selectButton('Thème sombre')->form();
        $this->navigateur->client()->submit($formulaire);
        Verifier::vrai($this->navigateur->reponse()->isRedirect(), 'Le choix du thème redirige vers la page courante.');
    }

    #[When('je choisis le thème :theme par l\'API')]
    public function jeChoisisLeThemeParLApi(string $theme): void
    {
        $this->navigateur->appeler('PUT', '/api/v1/moi/preferences', json: json_encode(['theme' => $theme], JSON_THROW_ON_ERROR));
    }

    #[When('j\'ouvre l\'écran :chemin')]
    public function jOuvreLEcran(string $chemin): void
    {
        $reponse = $this->navigateur->appeler('GET', $chemin);
        while ($reponse->isRedirect()) {
            $this->navigateur->client()->followRedirect();
            $reponse = $this->navigateur->reponse();
        }
        Verifier::egal(200, $reponse->getStatusCode(), 'Statut de l\'écran.');
    }

    #[Then('le thème appliqué dès le premier rendu est :theme')]
    public function leThemeAppliqueEst(string $theme): void
    {
        $attendu = match ($theme) {
            'clair' => 'light',
            'sombre' => 'dark',
            default => throw new \InvalidArgumentException(\sprintf('Thème « %s » inconnu.', $theme)),
        };

        Verifier::egal(1, preg_match('/^<html[^>]* data-theme="' . $attendu . '"/m', (string) $this->navigateur->reponse()->getContent()), 'Attribut data-theme du HTML rendu.');
    }
}
