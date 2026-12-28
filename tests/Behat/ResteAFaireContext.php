<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-007 : saisie du reste à faire par le Live Component (protocole HTTP réel) et par l'API.
final class ResteAFaireContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    /** @var array<string, string> */
    private array $lots = [];
    private ?Crawler $fiche = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('un projet :nom de :chef avec un lot et :jours j consommés')]
    public function unProjetAvecUnLot(string $nom, string $chef, string $jours): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef, '94500', '135');
        $this->lots[$nom] = $this->base->creerLot($this->projets[$nom], '135');
        $this->base->ajouterTemps($this->projets[$nom], $this->lots[$nom], '2026-01-05', $jours);
    }

    #[When('je saisis à l\'écran un reste à faire de :jours j sur le lot du projet :nom')]
    public function jeSaisisALEcran(string $jours, string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom));
        ComposantLive::appeler($this->navigateur->client(), $this->navigateur->client()->getCrawler(), 'saisir', ['jours' => $jours, 'commentaire' => '']);
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    #[When('j\'appelle POST /api/v1/lots/{id}/restes-a-faire du projet :nom avec :jours j')]
    public function jAppelleLApi(string $nom, string $jours): void
    {
        $this->navigateur->appeler('POST', '/api/v1/lots/' . $this->lot($nom) . '/restes-a-faire', json: json_encode(['jours' => $jours], JSON_THROW_ON_ERROR));
    }

    #[When('j\'affiche la fiche du projet :nom')]
    public function jOuvreLaFiche(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom));
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    #[Then('la saisie est historisée avec l\'auteur :auteur et une date')]
    public function laSaisieEstHistorisee(string $auteur): void
    {
        $ligne = $this->connexion->fetchAssociative('SELECT saisi_par, saisi_le FROM reste_a_faire');
        Verifier::vrai(\is_array($ligne), 'Une saisie est enregistrée.');
        Verifier::egal($auteur, \is_array($ligne) ? $ligne['saisi_par'] : null, 'Auteur de la saisie.');
        Verifier::vrai(\is_array($ligne) && \is_string($ligne['saisi_le']) && '' !== $ligne['saisi_le'], 'Date de la saisie.');
    }

    #[Then('la fiche du projet :nom affiche l\'atterrissage :valeur')]
    public function laFicheAfficheLAtterrissage(string $nom, string $valeur): void
    {
        $this->jOuvreLaFiche($nom);
        Verifier::egal($valeur, trim($this->fiche()->filter('[data-indicateur=atterrissage]')->text()), 'Atterrissage affiché.');
    }

    #[Then('l\'historique du lot affiche :a, :b, :c')]
    public function lHistoriqueAffiche(string $a, string $b, string $c): void
    {
        $valeurs = $this->fiche()->filter('[data-historique] [data-saisie-jours]')->each(static fn(Crawler $n): string => trim($n->text()));
        Verifier::egal([$a, $b, $c], $valeurs, 'Historique du lot.');
    }

    #[Then(':nombre saisie(s) est/sont conservée(s) sans écrasement')]
    public function desSaisiesSontConservees(int $nombre): void
    {
        Verifier::egal($nombre, (int) $this->connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire'), 'Saisies conservées.');
    }

    #[Then('les :nombre saisies enregistrées sont identiques')]
    public function lesSaisiesSontIdentiques(int $nombre): void
    {
        $lignes = $this->connexion->fetchAllAssociative('SELECT lot_id, profil_code, jours, commentaire, saisi_par FROM reste_a_faire');
        Verifier::egal($nombre, \count($lignes), 'Saisies enregistrées.');
        Verifier::egal($lignes[0], $lignes[1], 'Saisie écran et saisie API.');
    }

    #[Then('le champ :champ affiche un message d\'erreur')]
    public function leChampAfficheUnMessage(string $champ): void
    {
        $page = $this->fiche();
        $entree = $page->filter('input[name=' . $champ . ']');
        Verifier::egal('true', $entree->attr('aria-invalid'), 'Champ invalide.');
        Verifier::vrai(\count($page->filter('#' . $entree->attr('aria-describedby'))) > 0, 'Message lié au champ.');
    }

    private function projet(string $nom): string
    {
        return $this->projets[$nom] ?? throw new \LogicException(\sprintf('Projet « %s » inconnu du scénario.', $nom));
    }

    private function lot(string $nom): string
    {
        return $this->lots[$nom] ?? throw new \LogicException(\sprintf('Lot du projet « %s » inconnu du scénario.', $nom));
    }

    private function fiche(): Crawler
    {
        return $this->fiche ?? throw new \LogicException('Aucune fiche ouverte.');
    }
}
