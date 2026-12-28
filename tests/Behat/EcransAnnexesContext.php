<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;

// Étapes de US-036 : les écrans annexes sont lus dans le HTML rendu par le serveur.
final readonly class EcransAnnexesContext implements Context
{
    public function __construct(private Navigateur $navigateur) {}

    #[Then('l\'écran Imports présente le dépôt et le tableau de suivi de la charte')]
    public function lEcranImportsPresente(): void
    {
        $page = $this->navigateur->client()->getCrawler();

        Verifier::egal(1, $page->filter('main .panneau form[enctype="multipart/form-data"]')->count(), 'Dépôt dans un panneau.');
        Verifier::egal(1, $page->filter('main .panneau table.table-donnees')->count(), 'Tableau de suivi.');
    }

    #[Then('chaque statut de la liste des imports porte une icône et un texte')]
    public function chaqueStatutPorteUneIconeEtUnTexte(): void
    {
        $statuts = $this->navigateur->client()->getCrawler()->filter('table.table-donnees tbody td.import-statut');

        Verifier::vrai($statuts->count() > 0, 'Aucun statut listé.');
        foreach ($statuts as $statut) {
            $cellule = new \Symfony\Component\DomCrawler\Crawler($statut);
            Verifier::egal(1, $cellule->filter('svg[aria-hidden="true"]')->count(), 'Icône du statut.');
            Verifier::vrai('' !== trim($cellule->text()), 'Texte du statut.');
        }
    }

    #[Then('le suivi est contenu dans le cadre Turbo :id')]
    public function leSuiviEstDansUnCadre(string $id): void
    {
        $cadre = $this->navigateur->client()->getCrawler()->filter(\sprintf('turbo-frame#%s', $id));

        Verifier::egal(1, $cadre->count(), 'Cadre Turbo.');
        Verifier::egal(1, $cadre->filter('[data-statut]')->count(), 'Statut dans le cadre.');
        Verifier::egal(1, $cadre->filter('#titre-anomalies')->count(), 'Anomalies dans le cadre.');
    }

    #[Then('le cadre de suivi se rafraîchit seul tant que l\'import est en cours')]
    public function leCadreSeRafraichit(): void
    {
        Verifier::egal(1, $this->navigateur->client()->getCrawler()->filter('turbo-frame#suivi-import[data-controller="suivi-import"] [data-suivi-termine="non"]')->count(), 'Rafraîchissement actif.');
    }

    #[Then('le cadre de suivi ne se rafraîchit plus')]
    public function leCadreNeSeRafraichitPlus(): void
    {
        Verifier::egal(0, $this->navigateur->client()->getCrawler()->filter('turbo-frame#suivi-import [data-suivi-termine="non"]')->count(), 'Marqueur d\'import en cours.');
        Verifier::egal(1, $this->navigateur->client()->getCrawler()->filter('turbo-frame#suivi-import [data-suivi-termine="oui"]')->count(), 'Marqueur d\'import terminé.');
    }

    #[Then('la page de connexion liste les profils avec avatar, rôle et « Continuer »')]
    public function laConnexionListeLesProfils(): void
    {
        $page = $this->navigateur->client()->getCrawler();

        Verifier::vrai($page->filter('fieldset form button[type="submit"] .avatar')->count() >= 3, 'Un avatar par profil.');
        Verifier::vrai(str_contains($page->filter('fieldset')->text(), 'Continuer'), 'Libellé Continuer.');
        Verifier::vrai(str_contains($page->filter('fieldset')->text(), 'Chef de projet'), 'Rôle du profil.');
    }

    #[Then('l\'accueil de l\'administration montre ses indicateurs et ses accès aux imports et aux correspondances')]
    public function lAccueilAdministration(): void
    {
        $page = $this->navigateur->client()->getCrawler();

        Verifier::egal('Administration', trim($page->filter('h1')->text()), 'Titre.');
        Verifier::egal(3, $page->filter('main .kpi')->count(), 'Trois indicateurs.');
        Verifier::egal(1, $page->filter('main a[href="/imports"]')->count(), 'Accès aux imports.');
        Verifier::egal(1, $page->filter('main a[href="/correspondances"]')->count(), 'Accès aux correspondances.');
    }
}
