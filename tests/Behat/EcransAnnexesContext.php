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

        Verifier::egal(1, $page->filter('main .panneau[aria-labelledby=titre-depot] form[enctype="multipart/form-data"]')->count(), 'Dépôt dans un panneau (la carte Float CSV a le sien, US-067).');
        // Le panneau est ciblé par son titre : « Recalculs en échec » porte aussi un tableau quand un message échoué traîne en base (flaky : attendu 1, obtenu 2).
        Verifier::egal(1, $page->filter('main .panneau[aria-labelledby=titre-recents] table.table-donnees')->count(), 'Tableau de suivi.');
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
        Verifier::egal(1, $page->filter('main a[href="/imports"]:not(.coque__avertissement-lien)')->count(), 'Accès aux imports (hors bandeau des sources, US-068).');
        Verifier::egal(1, $page->filter('main a[href="/correspondances"]')->count(), 'Accès aux correspondances.');
    }

    // US-038 : les cinq écarts de la démonstration du sprint 3.

    #[Then('sur l\'écran Imports, le champ fichier est un bouton :libelle et le lot :nom est listé dans la colonne « Fichier »')]
    public function surLEcranImportsLeChampFichier(string $libelle, string $nom): void
    {
        $page = $this->navigateur->client()->getCrawler();

        Verifier::egal($libelle, trim($page->filter('label.fichier .fichier__parcourir')->text()), 'Bouton Parcourir.');
        Verifier::egal('Fichier', trim($page->filter('table.table-donnees thead th')->eq(3)->text()), 'Colonne Fichier.');
        Verifier::egal($nom, trim($page->filter('table.table-donnees tbody tr')->first()->filter('[data-fichier]')->text()), 'Nom du fichier du dernier lot.');
    }

    #[Then('sur l\'écran Correspondances, l\'identifiant inconnu :cle est listé avec « Rattacher » et son aide n\'est pas dans le libellé')]
    public function surLEcranCorrespondancesLIdentifiantEstListe(string $cle): void
    {
        $page = $this->navigateur->client()->getCrawler();
        $ligne = $page->filter('[data-identifiant-inconnu]');

        Verifier::egal(1, $ligne->count(), 'Une ligne par identifiant inconnu.');
        Verifier::vrai(str_contains($ligne->text(), $cle), 'Clé inconnue listée.');
        Verifier::egal(1, $ligne->filter('button[type="submit"]')->count(), 'Bouton Rattacher.');
        Verifier::egal(0, $page->filter('.champ #aide-interne')->count(), 'Aide du champ hors de son libellé.');
    }

    #[Then('sur l\'en-tête, la mention de fraîcheur indique l\'heure du dernier import')]
    public function surLEnteteLaMentionIndiqueLHeure(): void
    {
        $mention = trim($this->navigateur->client()->getCrawler()->filter('header.coque__entete .coque__donnees-fictives')->text());

        Verifier::vrai(1 === preg_match('#^Données fictives · import du \d{2}/\d{2} à \d{2}:\d{2}$#u', $mention), \sprintf('Mention de fraîcheur inattendue : « %s ».', $mention));
    }

    #[Then('sur l\'en-tête, la recherche de projets est :presence')]
    public function surLEnteteLaRecherche(string $presence): void
    {
        $nombre = $this->navigateur->client()->getCrawler()->filter('header.coque__entete form[role="search"]')->count();

        Verifier::egal('présente' === $presence ? 1 : 0, $nombre, 'Recherche de projets.');
    }

    #[Then('sur la liste des projets, aucun chef de projet n\'est affiché par son code de compte')]
    public function surLaListeAucunCodeDeCompte(): void
    {
        $texte = $this->navigateur->client()->getCrawler()->filter('[data-projets] tbody')->text();

        Verifier::egal(0, preg_match('/\b[a-z]+-(cp|dp)\b/', $texte), 'Code de compte affiché.');
    }

    #[Then('sur l\'accueil administrateur, « Identifiants à rattacher » porte un badge de statut et les boutons une flèche')]
    public function surLAccueilAdministrateur(): void
    {
        $page = $this->navigateur->client()->getCrawler();

        Verifier::vrai(str_contains($page->filter('main')->text(), 'Identifiants à rattacher'), 'Section Identifiants à rattacher.');
        Verifier::vrai($page->filter('.kpi .badge--a-surveiller svg[aria-hidden="true"]')->count() > 0, 'Badge de statut des identifiants.');
        Verifier::egal(2, $page->filter('main a.bouton--lien svg[aria-hidden="true"]')->count(), 'Flèche sur chaque bouton d\'accès.');
    }
}
