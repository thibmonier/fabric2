<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-053 CA-5 : en-tête replié à 375 px. Toutes les phrases commencent par « sur l'en-tête mobile ».
final class EnteteMobileContext implements Context
{
    public function __construct(private readonly Navigateur $navigateur) {}

    #[When('sur l\'en-tête mobile, j\'ouvre :chemin')]
    public function jOuvre(string $chemin): void
    {
        $this->navigateur->appeler('GET', $chemin);
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut de ' . $chemin . '.');
    }

    #[Then('sur l\'en-tête mobile, la barre propose la recherche et le menu repliés')]
    public function laBarrePropose(): void
    {
        $this->boutonReplie('recherche-mobile');
        $this->boutonReplie('menu-mobile');
    }

    #[Then('sur l\'en-tête mobile, la barre ne propose que le menu')]
    public function laBarreNePropose(): void
    {
        $this->boutonReplie('menu-mobile');
        Verifier::egal(0, $this->page()->filter('[data-entete-mobile-bouton=recherche]')->count(), 'Aucun bouton de recherche.');
    }

    #[Then('sur l\'en-tête mobile, le thème, le profil et la fraîcheur sont dans le menu')]
    public function leMenuPorte(): void
    {
        foreach (['.coque__theme', '[data-utilisateur]', '.coque__donnees-fictives', 'a[href$="/mon-compte"]'] as $selecteur) {
            Verifier::vrai($this->page()->filter('#menu-mobile ' . $selecteur)->count() > 0, $selecteur . ' est dans le menu.');
        }
    }

    #[Then('sur l\'en-tête mobile, le champ de recherche est dans la zone liée au bouton de recherche')]
    public function leChampEstSousLIcone(): void
    {
        Verifier::vrai($this->page()->filter('#recherche-mobile input[type=search]')->count() > 0, 'Le champ est dans #recherche-mobile.');
    }

    #[Then('sur l\'en-tête mobile, le titre de la page est le premier titre après la barre')]
    public function leTitreSuitLaBarre(): void
    {
        Verifier::vrai($this->page()->filter('header.coque__entete + main h1, header.coque__entete ~ main h1')->count() > 0, 'Le titre de la page suit l\'en-tête.');
        Verifier::egal(0, $this->page()->filter('header.coque__entete h1, header.coque__entete h2')->count(), 'Aucun titre dans l\'en-tête.');
    }

    private function boutonReplie(string $cible): void
    {
        $bouton = $this->page()->filter('button[aria-controls="' . $cible . '"]');
        Verifier::egal(1, $bouton->count(), 'Un bouton commande #' . $cible . '.');
        Verifier::egal('false', $bouton->attr('aria-expanded'), '#' . $cible . ' est replié.');
        Verifier::vrai($this->page()->filter('#' . $cible)->count() > 0, '#' . $cible . ' existe.');
    }

    private function page(): Crawler
    {
        return new Crawler($this->navigateur->reponse()->getContent() ?: '');
    }
}
