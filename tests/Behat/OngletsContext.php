<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Projet\Presentation\Web\OngletProjet;
use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-064 : la barre d'onglets de la fiche projet lue dans le HTML de la dernière réponse.
final class OngletsContext implements Context
{
    private const BARRE = 'nav[aria-label="Sections du projet"]';

    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];

    public function __construct(private readonly Navigateur $navigateur, Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur les onglets du projet, le projet :nom de :chef')]
    public function leProjet(string $nom, string $chef): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef, '100000', '135');
    }

    #[When('sur les onglets du projet, j\'ouvre l\'onglet :onglet du projet :nom')]
    public function jOuvreLOnglet(string $onglet, string $nom): void
    {
        $this->navigateur->appeler('GET', $this->adresse($onglet, $nom));
    }

    #[When('sur les onglets du projet, je choisis l\'onglet :onglet dans la barre')]
    public function jeChoisisLOnglet(string $onglet): void
    {
        $lien = $this->barre()->filter('a')->reduce(static fn(Crawler $n): bool => $onglet === trim($n->text()));
        Verifier::egal(1, \count($lien), 'Un lien « ' . $onglet . ' » dans la barre.');
        $this->navigateur->appeler('GET', (string) $lien->attr('href'));
    }

    #[Then('sur les onglets du projet, la barre montre dans l\'ordre :liste')]
    public function laBarreMontre(string $liste): void
    {
        $libelles = $this->barre()->filter('a')->each(static fn(Crawler $n): string => trim($n->text()));
        Verifier::egal(explode(', ', $liste), $libelles, 'Onglets de la barre.');
    }

    #[Then('sur les onglets du projet, l\'onglet courant est :onglet, marqué par aria-current')]
    public function lOngletCourantEst(string $onglet): void
    {
        $courant = $this->barre()->filter('a[aria-current="page"]');
        Verifier::egal(1, \count($courant), 'Un seul onglet courant.');
        Verifier::egal($onglet, trim($courant->text()), 'L\'onglet courant est nommé en toutes lettres.');
    }

    #[Then('sur les onglets du projet, la page s\'intitule :titre')]
    public function laPageSIntitule(string $titre): void
    {
        Verifier::vrai(str_contains($this->page()->filter('h1')->text(), $titre), 'Le titre contient « ' . $titre . ' ».');
    }

    #[Then('sur les onglets du projet, le fil d\'Ariane nomme :nom')]
    public function leFilNomme(string $nom): void
    {
        Verifier::egal($nom, trim($this->page()->filter('nav[aria-label="Fil d’Ariane"] [aria-current="page"]')->text()), 'Fin du fil d\'Ariane.');
    }

    #[Then('sur les onglets du projet, le fil d\'Ariane s\'arrête sur le nom du projet')]
    public function leFilSArreteSurLeProjet(): void
    {
        $fin = trim($this->page()->filter('nav[aria-label="Fil d’Ariane"] [aria-current="page"]')->text());
        Verifier::vrai(str_starts_with(trim($this->page()->filter('h1')->text()), $fin), 'Le titre commence par « ' . $fin . ' ».');
    }

    #[Then('sur les onglets du projet, ni bouton « Voir le détail des temps » ni menu contextuel ne sont affichés')]
    public function aucunBoutonNiMenu(): void
    {
        Verifier::vrai(!str_contains($this->page()->text(), 'Voir le détail des temps'), 'Le bouton des temps a disparu.');
        Verifier::egal(0, \count($this->page()->filter('.fiche__liens a[data-sous-ecran="temps"], .fiche [role="menu"], .fiche details.menu-contextuel')), 'Aucun menu contextuel.');
    }

    #[Then('sur les onglets du projet, la barre se parcourt aux flèches et Turbo la navigue sans rechargement')]
    public function flechesEtTurbo(): void
    {
        $barre = $this->barre();
        Verifier::egal('onglets', $barre->attr('data-controller'), 'Contrôleur Stimulus des onglets.');
        Verifier::vrai(str_contains((string) $barre->attr('data-action'), 'keydown->onglets#touche'), 'Touches fléchées branchées.');
        Verifier::egal(0, \count($this->page()->filter('[data-turbo="false"] ' . self::BARRE . ', ' . self::BARRE . '[data-turbo="false"], ' . self::BARRE . ' [data-turbo="false"]')), 'Turbo Drive n\'est pas désactivé sur la barre.');
    }

    #[Then('sur les onglets du projet, l\'accès aux cinq onglets du projet :nom est refusé avec 404')]
    public function refuseAvec404(string $nom): void
    {
        foreach (OngletProjet::cases() as $onglet) {
            $this->navigateur->appeler('GET', $this->adresse($onglet->libelle(), $nom));
            Verifier::egal(404, $this->navigateur->reponse()->getStatusCode(), 'Statut de l\'onglet ' . $onglet->libelle() . '.');
        }
    }

    private function adresse(string $libelle, string $nom): string
    {
        foreach (OngletProjet::cases() as $onglet) {
            if ($onglet->libelle() === $libelle) {
                return '/projets/' . $this->projets[$nom] . (OngletProjet::Synthese === $onglet ? '' : '/' . $onglet->value);
            }
        }

        throw new \LogicException('Onglet inconnu : ' . $libelle);
    }

    private function barre(): Crawler
    {
        $barre = $this->page()->filter(self::BARRE);
        Verifier::egal(1, \count($barre), 'Une barre d\'onglets.');

        return $barre;
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
