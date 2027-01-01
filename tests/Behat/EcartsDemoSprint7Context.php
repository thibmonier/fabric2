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

// Étapes de US-051 : chiffres de la BU le 1er du mois, « À traiter », liste en jours entiers, poids des clients, texte des coûts, entrée « Staffing » du menu.
// Les phrases commencent par l'écran qu'elles concernent (« sur l'accueil du directeur », « sur le staffing du directeur », « sur le menu », …).
final class EcartsDemoSprint7Context implements Context
{
    private readonly BaseProjets $base;
    /** @var list<string> */
    private array $projets = [];

    public function __construct(private readonly Navigateur $navigateur, Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur l\'accueil du directeur, :jours jours de temps sont saisis le :jour')]
    public function desTempsSontSaisis(string $jours, string $jour): void
    {
        $date = (\DateTimeImmutable::createFromFormat('!d/m/Y', $jour) ?: throw new \LogicException('Date attendue : jj/mm/aaaa.'))->format('Y-m-d');
        $this->base->definirCoutProfil('dev', '300');
        $projet = $this->base->creerProjet(montantContrat: '100000');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, $this->base->creerLot($projet, '200'), $date, $jours);
    }

    #[When('sur l\'accueil du directeur, j\'ouvre la page d\'accueil de la BU')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
    }

    #[Then('sur l\'accueil du directeur, les tuiles de la BU portent la mention :mention')]
    public function lesTuilesPortentLaMention(string $mention): void
    {
        $repli = $this->page()->filter('[data-chiffres-bu-repli]');
        Verifier::egal(1, \count($repli), 'Mention de repli.');
        Verifier::vrai(str_contains($repli->text(), $mention), 'La mention dit « ' . $mention . ' » : ' . $repli->text());
    }

    #[Then('sur l\'accueil du directeur, la tuile :code de la BU n\'est pas « Non disponible »')]
    public function laTuileEstDisponible(string $code): void
    {
        Verifier::vrai(!str_contains($this->page()->filter('[data-chiffre-bu-tuile="' . $code . '"]')->text(), 'Non disponible'), 'La tuile ' . $code . ' a une valeur.');
    }

    #[Then('sur l\'accueil du directeur, l\'API des chiffres de la BU donne le mois :mois avec le repli :repli')]
    public function lApiDonneLeRepli(string $mois, string $repli): void
    {
        $this->navigateur->appeler('GET', '/api/v1/bu/chiffres');
        $donnees = $this->navigateur->reponseJson();
        Verifier::egal([$mois, $repli], [$donnees['mois'] ?? null, $donnees['repli'] ?? null], 'Mois et repli de l\'API.');
    }

    #[Then('sur le staffing du directeur, « À traiter » ne dit pas qu\'aucun profil :profil n\'est libre')]
    public function aTraiterNeContreditPasLeTableau(string $profil): void
    {
        $actions = $this->page()->filter('[data-ressources-actions] [data-action-besoin]');
        Verifier::vrai(\count($actions) >= 1, 'Une action de besoin est proposée.');
        Verifier::vrai(!str_contains($actions->text(), 'Aucun profil'), 'Aucune phrase « Aucun profil … libre » : ' . $actions->text());
        Verifier::vrai(str_contains($actions->text(), 'j libres'), 'Les jours libres du tableau sont dits : ' . $actions->text());
    }

    #[Then('sur le staffing du directeur, « À traiter » et le tableau des profils nomment la même fenêtre de semaines')]
    public function lesBlocsNommentLaMemeFenetre(): void
    {
        $fenetres = [];
        foreach (['titre-actions', 'titre-profils'] as $titre) {
            $texte = $this->page()->filter('section[aria-labelledby=' . $titre . ']')->text();
            Verifier::egal(1, preg_match('/S\d+ à S\d+/u', $texte, $trouve), 'Le bloc ' . $titre . ' nomme sa fenêtre de semaines : ' . $texte);
            $fenetres[] = $trouve[0] ?? '';
        }
        Verifier::egal($fenetres[0], $fenetres[1], 'Les deux blocs parlent de la même fenêtre.');
    }

    #[Given('sur la liste des projets, un projet de :vendu jours dont :consomme sont consommés et :reste restent à faire')]
    public function unProjetAvecUnReste(string $vendu, string $consomme, string $reste): void
    {
        $projet = $this->base->creerProjet('camille-cp', '100000', $vendu, '70000');
        $lot = $this->base->creerLot($projet, $vendu);
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', $consomme);
        $this->base->ajouterResteAFaire($lot, str_replace(',', '.', $reste));
        $this->projets[] = $projet;
    }

    #[When('sur la liste des projets, j\'ouvre la liste')]
    public function jOuvreLaListe(): void
    {
        $this->navigateur->appeler('GET', '/projets');
    }

    #[Then('sur la liste des projets, le reste se lit :reste et l\'atterrissage :atterrissage')]
    public function leResteSeLit(string $reste, string $atterrissage): void
    {
        $ligne = $this->page()->filter('[data-projet="' . $this->projets[0] . '"]');
        Verifier::egal([$reste, $atterrissage], [$ligne->filter('[data-reste]')->text(), $ligne->filter('[data-atterrissage]')->text()], 'Reste et atterrissage.');
    }

    #[Given('sur la finance, quatre clients sous contrat pèsent 42, 30, 18 et 10 % de l\'activité')]
    public function quatreClients(): void
    {
        foreach ([['Alpha', '42000'], ['Bêta', '30000'], ['Gamma', '18000'], ['Delta', '10000']] as [$nom, $montant]) {
            $this->base->creerProjet(montantContrat: $montant, clientId: $this->base->creerClient($nom));
        }
    }

    #[Then('sur la finance, la barre du premier client occupe :pourcent % d\'une échelle de 100')]
    public function laPremiereBarre(int $pourcent): void
    {
        $barre = $this->page()->filter('[data-finance-poids-ligne] progress.barre')->first();
        Verifier::egal(['100', (string) $pourcent], [$barre->attr('max'), $barre->attr('value')], 'Échelle et valeur de la première barre.');
    }

    #[Then('sur la finance, la somme des barres ne dépasse pas :maximum')]
    public function laSommeDesBarres(int $maximum): void
    {
        $somme = array_sum($this->page()->filter('[data-finance-poids-ligne] progress.barre')->each(static fn(Crawler $b): int => (int) $b->attr('value')));
        Verifier::vrai($somme <= $maximum, 'Somme des barres : ' . $somme);
    }

    #[Then('sur la finance, « les coûts sont réservés au directeur » n\'apparaît que sous la marge')]
    public function leTexteDesCoutsSousLaMargeSeulement(): void
    {
        $motif = 'les coûts sont réservés';
        Verifier::vrai(str_contains($this->page()->filter('[data-finance-tuile="marge"]')->text(), $motif), 'Le texte est sous la marge.');
        foreach (['[data-finance-tuile="ca_produit"]', '[data-finance-tuile="a_facturer"]', '[data-finance-graphique="ca"]'] as $bloc) {
            Verifier::vrai(!str_contains($this->page()->filter($bloc)->text(), $motif), 'Pas de texte des coûts sous ' . $bloc . '.');
        }
    }

    #[Given('sur le menu, Camille a :nombre projets et n\'en a consulté aucun')]
    public function camilleACesProjets(int $nombre): void
    {
        $this->projets = [];
        foreach (range(1, $nombre) as $ignore) {
            $this->projets[] = $this->base->creerProjet('camille-cp', '100000', '100');
        }
    }

    #[When('sur le menu, j\'ouvre l\'accueil')]
    public function jOuvreLAccueilDuMenu(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
    }

    #[Then('sur le menu, l\'entrée « Staffing » mène au staffing du premier projet')]
    public function staffingMeneAuPremier(): void
    {
        Verifier::egal('/projets/' . $this->premier() . '/staffing', $this->lien('Staffing'), 'Lien « Staffing ».');
    }

    #[Then('sur le menu, l\'entrée « Fiche projet » mène à la fiche du premier projet')]
    public function ficheMeneAuPremier(): void
    {
        Verifier::egal('/projets/' . $this->premier(), $this->lien('Fiche projet'), 'Lien « Fiche projet ».');
    }

    /** Le projet que le menu désigne : le premier par nom, ou à défaut le premier créé (noms générés identiques). */
    private function premier(): string
    {
        return $this->projets[0];
    }

    private function lien(string $libelle): string
    {
        $liens = $this->page()->filter('[data-menu-section="principale"] a')->reduce(static fn(Crawler $a): bool => trim($a->text()) === $libelle);
        Verifier::egal(1, $liens->count(), 'Une seule entrée « ' . $libelle . ' ».');

        return (string) $liens->attr('href');
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
