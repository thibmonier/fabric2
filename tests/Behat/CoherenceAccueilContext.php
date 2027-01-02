<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-059 : liens des tuiles de l'accueil vers leur dashboard. Toutes les phrases commencent par « sur la cohérence de l'accueil ».
final class CoherenceAccueilContext implements Context
{
    private ?int $statut = null;

    public function __construct(private readonly Navigateur $navigateur) {}

    #[When('sur la cohérence de l\'accueil, j\'ouvre l\'accueil du directeur')]
    public function jOuvreLAccueil(): void
    {
        $this->ouvrir('/accueil');
    }

    #[When('sur la cohérence de l\'accueil, je suis le lien de la tuile :tuile')]
    public function jeSuisLeLien(string $tuile): void
    {
        $this->ouvrir($this->lien($tuile));
    }

    #[Then('sur la cohérence de l\'accueil, la tuile :tuile renvoie vers :chemin')]
    public function laTuileRenvoie(string $tuile, string $chemin): void
    {
        Verifier::egal($chemin, parse_url($this->lien($tuile), PHP_URL_PATH), 'Lien de la tuile ' . $tuile . '.');
    }

    #[Then('sur la cohérence de l\'accueil, la tuile :tuile nomme son périmètre :texte')]
    public function laTuileNommeSonPerimetre(string $tuile, string $texte): void
    {
        $contenu = $this->page()->filter('[data-kpi=' . $tuile . ']')->text();
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('La tuile %s nomme son périmètre « %s » (obtenu « %s »).', $tuile, $texte, $contenu));
    }

    #[Then('sur la cohérence de l\'accueil, la tuile :tuile renvoie vers la section :ancre')]
    public function laTuileRenvoieVersLaSection(string $tuile, string $ancre): void
    {
        Verifier::egal($ancre, parse_url($this->lien($tuile), PHP_URL_FRAGMENT), 'Section visée par la tuile ' . $tuile . '.');
    }

    #[Then('sur la cohérence de l\'accueil, aucune tuile :tuile n\'est affichée')]
    public function aucuneTuile(string $tuile): void
    {
        Verifier::egal(0, $this->page()->filter('[data-kpi=' . $tuile . ']')->count(), 'Tuile ' . $tuile . ' absente.');
    }

    #[Then('sur la cohérence de l\'accueil, la page répond :statut')]
    public function laPageRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statut, 'Statut de la réponse.');
    }

    private function lien(string $tuile): string
    {
        $lien = $this->page()->filter('[data-kpi=' . $tuile . '] a.kpi__lien');
        Verifier::egal(1, $lien->count(), 'La tuile ' . $tuile . ' a un lien.');

        return (string) $lien->attr('href');
    }

    private function ouvrir(string $chemin): void
    {
        $this->navigateur->appeler('GET', $chemin);
        $this->statut = $this->navigateur->reponse()->getStatusCode();
    }

    private function page(): Crawler
    {
        return new Crawler($this->navigateur->reponse()->getContent() ?: '');
    }
}
