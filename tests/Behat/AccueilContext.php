<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-035 : accueils du chef de projet et du directeur (KPI agrégés, tableau des projets, états vides). Les projets se créent avec les étapes de ListeProjetsContext.
final class AccueilContext implements Context
{
    public function __construct(private readonly Navigateur $navigateur) {}

    #[When('j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
    }

    #[Then('le titre de l\'accueil est :titre')]
    public function leTitreEst(string $titre): void
    {
        Verifier::egal($titre, $this->texte('[data-accueil] h1'), 'Titre de l\'accueil.');
    }

    #[Then('la carte :kpi affiche :valeur')]
    public function laCarteAffiche(string $kpi, string $valeur): void
    {
        Verifier::egal($valeur, $this->texte('[data-kpi=' . $kpi . '] .kpi__valeur'), 'Valeur de la carte ' . $kpi . '.');
    }

    #[Then('la carte :kpi n\'affiche aucune valeur')]
    public function laCarteNAfficheAucuneValeur(string $kpi): void
    {
        Verifier::egal(0, $this->page()->filter('[data-kpi=' . $kpi . '] .kpi__valeur')->count(), 'La carte ' . $kpi . ' n\'a pas de valeur.');
        Verifier::egal(1, $this->page()->filter('[data-kpi=' . $kpi . '] .kpi__absence')->count(), 'La carte ' . $kpi . ' dit son absence.');
    }

    #[Then('la carte :kpi dit :texte')]
    public function laCarteDit(string $kpi, string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-kpi=' . $kpi . ']'), $texte), \sprintf('La carte %s dit « %s » (obtenu « %s »).', $kpi, $texte, $this->texte('[data-kpi=' . $kpi . ']')));
    }

    #[Then('la section :section dit :texte')]
    public function laSectionDit(string $section, string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-' . $section . ']'), $texte), \sprintf('La section %s dit « %s ».', $section, $texte));
    }

    #[Then('la partie :nom de l\'accueil dit :texte')]
    public function laPartieDit(string $nom, string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-section=' . $nom . ']'), $texte), \sprintf('La partie %s dit « %s ».', $nom, $texte));
    }

    #[Then('l\'accueil n\'a pas la partie :nom')]
    public function lAccueilNAPasLaPartie(string $nom): void
    {
        Verifier::egal(0, $this->page()->filter('[data-section=' . $nom . ']')->count(), 'Partie ' . $nom . ' de l\'accueil.');
    }

    #[Then('la section :section ne contient aucune entrée')]
    public function laSectionEstVide(string $section): void
    {
        Verifier::egal(0, $this->page()->filter('[data-' . $section . '] li')->count(), 'Entrées de la section ' . $section . '.');
    }

    #[Then('le tableau :tableau compte :nombre projets')]
    public function leTableauCompte(string $tableau, int $nombre): void
    {
        Verifier::egal($nombre, $this->page()->filter('[data-' . $tableau . '] tbody tr')->count(), 'Projets du tableau ' . $tableau . '.');
    }

    #[Then('l\'accueil n\'a pas la carte :kpi')]
    public function laCarteEstAbsente(string $kpi): void
    {
        Verifier::egal(0, $this->page()->filter('[data-kpi=' . $kpi . ']')->count(), 'La carte ' . $kpi . ' est absente.');
    }

    private function texte(string $selecteur): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $this->page()->filter($selecteur)->first()->text()));
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
