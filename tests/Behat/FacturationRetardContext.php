<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-039 : carte « Facturation en retard » de l'accueil du directeur.
// Toutes les phrases commencent par « sur l'accueil du directeur » : elles ne se confondent pas avec celles des autres écrans.
final class FacturationRetardContext implements Context
{
    private const string CARTE = '[data-kpi=facturation-retard]';

    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];
    /** @var array<string, string> identifiant de l'échéance par projet et libellé */
    private array $echeances = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur l\'accueil du directeur, le projet :nom de :chef existe')]
    public function leProjetExiste(string $nom, string $chef): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $this->projets[$nom]]);
    }

    #[Given('sur l\'accueil du directeur, le projet :nom a une échéance :libelle de :montant € non facturée depuis :jours jours, en alerte')]
    public function leProjetAUneEcheanceEnAlerte(string $nom, string $libelle, string $montant, int $jours): void
    {
        $projet = $this->projets[$nom] ?? throw new \LogicException('Projet inconnu : ' . $nom);
        $id = $this->base->ajouterEcheance($projet, $libelle, (HorlogeFigee::relatif('today -' . $jours . ' days'))->format('Y-m-d'), $montant);
        $this->base->ouvrirAlerteEcheance($projet, $id);
        $this->echeances[$nom . '/' . $libelle] = $id;
    }

    #[When('sur l\'accueil du directeur, l\'échéance :libelle du projet :nom vient d\'être facturée')]
    public function lEcheanceVientDEtreFacturee(string $libelle, string $nom): void
    {
        $this->base->marquerFacturee($this->echeances[$nom . '/' . $libelle] ?? throw new \LogicException('Échéance inconnue : ' . $libelle));
    }

    #[When('sur l\'accueil du directeur, j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut de l\'accueil.');
    }

    #[Then('sur l\'accueil du directeur, la carte dit :texte')]
    public function laCarteDit(string $texte): void
    {
        $carte = $this->texte();
        Verifier::vrai(str_contains($carte, $texte), \sprintf('La carte dit « %s » (obtenu « %s »).', $texte, $carte));
    }

    #[Then('sur l\'accueil du directeur, la carte ne dit pas :texte')]
    public function laCarteNeDitPas(string $texte): void
    {
        Verifier::vrai(!str_contains($this->texte(), $texte), \sprintf('La carte ne dit pas « %s ».', $texte));
    }

    #[Then('sur l\'accueil du directeur, la carte mène à l\'échéancier du projet :nom')]
    public function laCarteMeneALEcheancier(string $nom): void
    {
        $lien = $this->page()->filter(self::CARTE . ' a');
        Verifier::egal(1, $lien->count(), 'Lien de la carte.');
        Verifier::egal('/projets/' . $this->projets[$nom] . '#titre-echeancier', $lien->attr('href'), 'Destination du lien.');
    }

    #[Then('sur l\'accueil du directeur, la carte n\'est pas affichée')]
    public function laCarteNEstPasAffichee(): void
    {
        Verifier::egal(0, $this->page()->filter(self::CARTE)->count(), 'La carte Facturation en retard est absente.');
    }

    private function texte(): string
    {
        $carte = $this->page()->filter(self::CARTE);
        Verifier::egal(1, $carte->count(), 'La carte Facturation en retard est affichée.');

        return trim((string) preg_replace('/\s+/u', ' ', $carte->text()));
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
