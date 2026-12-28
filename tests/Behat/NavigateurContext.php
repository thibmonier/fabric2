<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;

// Étapes HTTP génériques, sans connaissance du métier.
final readonly class NavigateurContext implements Context
{
    public function __construct(private Navigateur $navigateur) {}

    #[Given('l\'environnement :environnement')]
    public function lEnvironnement(string $environnement): void
    {
        $this->navigateur->utiliserEnvironnement($environnement);
    }

    #[When('j\'appelle :methode :chemin')]
    public function jAppelle(string $methode, string $chemin): void
    {
        $this->navigateur->appeler($methode, $chemin);
    }

    #[Then('la réponse a le statut :statut')]
    public function laReponseALeStatut(int $statut): void
    {
        Verifier::egal($statut, $this->navigateur->reponse()->getStatusCode(), 'Statut HTTP.');
    }

    #[Then('la réponse est au format :format')]
    public function laReponseEstAuFormat(string $format): void
    {
        Verifier::vrai(str_starts_with((string) $this->navigateur->reponse()->headers->get('Content-Type'), $format), \sprintf('Format %s attendu.', $format));
    }

    #[Then('la réponse JSON contient :cle égal à :valeur')]
    public function laReponseJsonContient(string $cle, string $valeur): void
    {
        $donnees = $this->navigateur->reponseJson();

        Verifier::vrai(\array_key_exists($cle, $donnees), \sprintf('Clé « %s » absente.', $cle));
        Verifier::egal($valeur, \is_scalar($donnees[$cle]) ? (string) $donnees[$cle] : null, $cle);
    }
}
