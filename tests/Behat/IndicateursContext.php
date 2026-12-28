<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-006 : projets construits en SQL (vendu, temps, reste à faire), lus sur la fiche (écran) et par l'API.
final class IndicateursContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];
    /** @var array<string, string> identifiant du lot unique du projet par nom */
    private array $lots = [];
    /** @var array<string, mixed> */
    private array $api = [];
    private ?Crawler $fiche = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('un projet :nom de :chef de :jours j vendus')]
    public function unProjetDeJoursVendus(string $nom, string $chef, string $jours): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef);
        $this->lots[$nom] = $this->base->creerLot($this->projets[$nom], $jours);
    }

    #[Given('un projet :nom de :chef sans aucun temps importé')]
    public function unProjetSansTemps(string $nom, string $chef): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef);
    }

    #[Given('le projet :nom a :jours j consommés')]
    public function leProjetAConsomme(string $nom, string $jours): void
    {
        $this->base->ajouterTemps($this->projet($nom), $this->lots[$nom] ?? null, '2026-01-05', $jours);
    }

    #[Given('le projet :nom a :jours j de reste à faire')]
    public function leProjetAUnResteAFaire(string $nom, string $jours): void
    {
        $this->base->ajouterResteAFaire($this->lots[$nom] ?? throw new \LogicException('Le projet n\'a pas de lot.'), $jours);
    }

    #[Given('le projet :nom a un budget révisé de :jours j')]
    public function leProjetAUnBudgetRevise(string $nom, string $jours): void
    {
        $this->connexion->update('projet', ['budget_jours_revise' => $jours], ['id' => $this->projet($nom)]);
    }

    #[When('j\'ouvre la fiche du projet :nom')]
    public function jOuvreLaFicheDuProjet(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom));
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    #[When('j\'appelle l\'API des indicateurs du projet :nom')]
    public function jAppelleLApiDesIndicateurs(string $nom): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->projet($nom) . '/indicateurs');
        if (200 === $this->navigateur->reponse()->getStatusCode()) {
            $this->api = $this->navigateur->reponseJson();
        }
    }

    #[Then('l\'indicateur :nom affiche :valeur')]
    public function lIndicateurAffiche(string $nom, string $valeur): void
    {
        Verifier::egal($valeur, trim($this->fiche()->filter('[data-indicateur=' . $nom . ']')->text()), 'Indicateur ' . $nom . '.');
    }

    #[Then('le détail de l\'atterrissage affiche la formule :formule')]
    public function leDetailAfficheLaFormule(string $formule): void
    {
        Verifier::egal($formule, $this->fiche()->filter('details[data-detail=atterrissage] [data-formule]')->text(), 'Formule affichée.');
    }

    #[Then('le détail de l\'atterrissage est identique à celui de l\'API')]
    public function leDetailEstIdentiqueALApi(): void
    {
        $atterrissage = $this->atterrissageApi();
        $detail = $this->fiche()->filter('details[data-detail=atterrissage]');
        Verifier::egal($atterrissage['formule'] ?? null, $detail->filter('[data-formule]')->text(), 'Formule.');
        foreach ((array) ($atterrissage['termes'] ?? []) as $terme => $valeur) {
            Verifier::egal(
                \is_string($valeur) ? number_format((float) $valeur, 2, ',', ' ') . ' j' : 'non saisi',
                $detail->filter('[data-terme=' . $terme . ']')->text(),
                'Terme ' . $terme . '.',
            );
        }
    }

    #[Then('l\'atterrissage de l\'API n\'est pas calculé')]
    public function lAtterrissageDeLApiNEstPasCalcule(): void
    {
        Verifier::egal(null, $this->atterrissageApi()['jours'] ?? null, 'Atterrissage de l\'API.');
    }

    /** @return array<string, mixed> */
    private function atterrissageApi(): array
    {
        $atterrissage = $this->api['atterrissage'] ?? null;
        Verifier::vrai(\is_array($atterrissage), 'L\'API renvoie l\'atterrissage.');

        /** @var array<string, mixed> $atterrissage */
        return $atterrissage;
    }

    private function projet(string $nom): string
    {
        return $this->projets[$nom] ?? throw new \LogicException(\sprintf('Projet « %s » inconnu du scénario.', $nom));
    }

    private function fiche(): Crawler
    {
        return $this->fiche ?? throw new \LogicException('Aucune fiche ouverte.');
    }
}
