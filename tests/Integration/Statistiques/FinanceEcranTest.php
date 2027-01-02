<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-048 : écran /finance (CA-1 à CA-6) : mêmes handler et droit que l'API, marges absentes quand les coûts sont masqués.
final class FinanceEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private string $projet;

    protected function tearDown(): void
    {
        HorlogeFigee::degeler();
        parent::tearDown();
    }

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testCA1LeDirecteurVoitLesCinqTuilesLesDeuxGraphiquesEtLeTableau(): void
    {
        $this->peupler();
        $this->ouvrir('dominique-dp');

        $this->client->request('GET', '/finance');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Finance');
        foreach (['ca_produit', 'marge', 'carnet', 'a_facturer', 'retard'] as $tuile) {
            self::assertSelectorExists('[data-finance-tuile="' . $tuile . '"]', $tuile);
        }
        self::assertSelectorTextContains('[data-finance-tuile="marge"]', '39,0 %');
        self::assertSelectorTextContains('[data-finance-tuile="a_facturer"]', 'avance');
        self::assertSelectorTextContains('[data-finance-tuile="carnet"]', '200 jours signés');
        self::assertSelectorExists('[data-finance-graphique="ca"]');
        self::assertSelectorExists('[data-finance-graphique="echeancier"]');
        self::assertSelectorExists('[data-finance-projets]');
        self::assertSelectorTextContains('.coque__lien[aria-current="page"]', 'Finance');
    }

    public function testCA3LeTableauRenvoieChaqueLigneVersLaFicheProjetEtDonneLeTotalDeLaMargePerdue(): void
    {
        $this->peupler();
        $this->ouvrir('dominique-dp');

        $crawler = $this->client->request('GET', '/finance');

        self::assertSame('/projets/' . $this->projet, $crawler->filter('[data-finance-projet="' . $this->projet . '"] a')->attr('href'));
        self::assertSelectorTextContains('[data-finance-total]', '1,0 k€');
        self::assertSelectorTextContains('[data-finance-projet] [data-finance-marge]', '39,0 %');
        self::assertSelectorExists('th[aria-sort="descending"]');
    }

    public function testLaListeDesProjetsSousLeurMargeVendueDitQuandAucunProjetNEstSousSaMarge(): void
    {
        $this->peupler('100');
        $this->ouvrir('dominique-dp');

        $this->client->request('GET', '/finance');

        self::assertSelectorNotExists('[data-sous-marge-projet]');
        self::assertSelectorTextContains('[data-sous-marge-vide]', 'Aucun projet sous sa marge vendue');
        self::assertSelectorTextContains('[data-sous-marge-tuile=projets_sous_marge]', '0 sur 1');
    }

    public function testLaListeDesProjetsSousLeurMargeVendueEstMasqueeSansLesCouts(): void
    {
        $this->peupler();
        $this->ouvrir('admin');

        $this->client->request('GET', '/finance');

        self::assertSelectorExists('[data-sous-marge-masque]');
        self::assertSelectorTextContains('[data-sous-marge-masque]', 'La liste est masquée');
        self::assertSelectorNotExists('[data-sous-marge-projet]');
        self::assertSelectorTextContains('[data-sous-marge-tuile=marge_perdue]', 'Masquée');
        self::assertSelectorTextContains('[data-sous-marge-tuile=projets_sous_marge]', 'Masqué');
        self::assertSelectorTextContains('[data-sous-marge-tuile=critiques]', 'Masquée');
        self::assertSelectorNotExists('[data-sous-marge-tuile=critiques] .kpi__valeur');
    }

    public function testCA4LesFiltresSontConservesDansLAdresseEtLePeriodeEstChoisie(): void
    {
        // Mi-trimestre : le mois dernier appartient au trimestre en cours, quel que soit le jour réel (au 1er janvier il serait hors période).
        HorlogeFigee::figer('2026-11-18T10:00:00+01:00');
        $this->peupler();
        $this->ouvrir('dominique-dp');

        $crawler = $this->client->request('GET', '/finance?periode=trimestre&type=forfait');

        self::assertResponseIsSuccessful();
        self::assertSame('trimestre', $crawler->filter('select[name="periode"] option[selected]')->attr('value'));
        self::assertSame('forfait', $crawler->filter('select[name="type"] option[selected]')->attr('value'));
        self::assertStringContainsString('periode=trimestre', (string) $crawler->filter('th a.table-donnees__tri')->first()->attr('href'));
    }

    public function testUnFiltreHorsDesListesAfficheLaPageAvecUnMessageEtLesFiltresReinitialisables(): void
    {
        $this->ouvrir('dominique-dp');

        $this->client->request('GET', '/finance?periode=siecle');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-filtre-inconnu][role=alert]', 'Période inconnue');
        self::assertSelectorExists('[data-filtre-inconnu] a[data-reinitialiser][href="/finance"]');
    }

    public function testCA5LesCoutsMasquesALAdministrateurNeLaissentAucuneMarge(): void
    {
        $this->peupler();
        $this->ouvrir('admin');

        $this->client->request('GET', '/finance');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-finance-tuile="marge"]', 'Masquée');
        self::assertSelectorNotExists('[data-finance-marge]');
        self::assertSelectorNotExists('[data-finance-total]');
        self::assertSelectorExists('[data-finance-masque]');
        $page = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('39,0', $page);
        self::assertStringNotContainsString('perdus', $page);
    }

    public function testLeCaProduitEstMasqueALAdministrateurSurLEcranSansAucuneTrace(): void
    {
        $this->peupler();
        $this->ouvrir('admin');

        $crawler = $this->client->request('GET', '/finance');

        self::assertResponseIsSuccessful();
        foreach (['ca_produit', 'a_facturer'] as $tuile) {
            self::assertSelectorTextContains('[data-finance-tuile="' . $tuile . '"]', 'Masqué');
        }
        self::assertSelectorExists('[data-finance-graphique="ca"] [data-finance-motif-ca]');
        self::assertSelectorNotExists('[data-finance-graphique="ca"] [data-controller="graphique"]');
        self::assertSelectorExists('[data-finance-graphique="echeancier"] [data-controller="graphique"]');
        self::assertCount(0, $crawler->filter('[data-finance-projets] [data-label="Produit"], [data-finance-projets] [data-label="Reste à facturer"]'));
        self::assertSelectorExists('[data-finance-projets] [data-label="Facturé"]');
        $page = (string) $this->client->getResponse()->getContent();
        foreach (['10,0 k€', '10 000', '10000', 'Avance de', 'avance de facturation', 'dans la cible', 'cible de 240', 'Cible de', 'data-graphique-options-value="{&quot;type&quot;:&quot;colonnes&quot;,&quot;titre&quot;:&quot;CA produit'] as $trace) {
            self::assertStringNotContainsString($trace, $page, $trace);
        }
    }

    // US-051 CA-5 : « les coûts sont réservés au directeur » ne s'écrit que sous la marge ; le CA produit, qui n'est pas un coût, a son propre motif.
    public function testLeMotifDesCoutsNeSEcritPasSousLeCaProduit(): void
    {
        $this->peupler();
        $this->ouvrir('admin');

        $this->client->request('GET', '/finance');

        self::assertSelectorTextContains('[data-finance-tuile="marge"]', 'les coûts sont réservés au directeur');
        foreach (['[data-finance-tuile="ca_produit"]', '[data-finance-tuile="a_facturer"]', '[data-finance-graphique="ca"]'] as $bloc) {
            self::assertSelectorExists($bloc);
            self::assertStringNotContainsString('les coûts sont réservés', $this->client->getCrawler()->filter($bloc)->text(), $bloc);
            self::assertStringContainsString('le CA produit est réservé au directeur', $this->client->getCrawler()->filter($bloc)->text(), $bloc);
        }
    }

    public function testLeDirecteurVoitLeCaProduitLaCibleEtLeResteAFacturer(): void
    {
        $this->peupler();
        $this->ouvrir('dominique-dp');

        $this->client->request('GET', '/finance');

        self::assertSelectorTextContains('[data-finance-tuile="a_facturer"]', 'avance');
        self::assertSelectorNotExists('[data-finance-motif-ca]');
        self::assertSelectorExists('[data-finance-graphique="ca"] [data-controller="graphique"]');
        self::assertSelectorTextContains('[data-finance-projets] [data-label="Produit"]', '10,0 k€');
        self::assertSelectorTextContains('[data-finance-projets] [data-label="Reste à facturer"]', 'Avance de 2,0 k€');
    }

    public function testCA6LeChefDeProjetEstRefuseEtNeVoitPasLEntreeDuMenu(): void
    {
        $this->ouvrir('camille-cp');

        $this->client->request('GET', '/finance');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/accueil');

        self::assertSelectorNotExists('a[href="/finance"]');
    }

    public function testSansDonneeLEcranDitNonDisponibleEtNInventeAucunChiffre(): void
    {
        $this->ouvrir('dominique-dp');

        $this->client->request('GET', '/finance');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-finance-tuile="ca_produit"]', 'Non disponible');
        self::assertSelectorTextContains('[data-finance-tuile="carnet"]', 'Non disponible');
        self::assertSelectorExists('[data-finance-vide]');
    }

    // US-053 CA-6 : l'administrateur (coûts masqués) voit, comme le directeur, l'état « Aucune donnée à afficher » quand la période est vide.
    public function testSansDonneeL_administrateurVoitAussiLEtatVide(): void
    {
        $this->ouvrir('admin');

        $this->client->request('GET', '/finance');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-finance-vide]');
        self::assertSelectorTextContains('[data-finance-vide]', 'Aucune donnée à afficher');
        self::assertSelectorNotExists('[data-finance-graphique]');
    }

    public function testLesFacturesAEmettreMontrentLeProjetLaDateLeMontantEtLeRetardEnToutesLettres(): void
    {
        $this->peupler();
        $this->ouvrir('dominique-dp');

        $crawler = $this->client->request('GET', '/finance');

        $lignes = $crawler->filter('[data-finance-a-emettre] [data-finance-a-emettre-ligne]');
        self::assertCount(2, $lignes);
        $retard = $lignes->eq(0)->text();
        self::assertStringContainsString('◆', $retard);
        self::assertStringContainsString('8 jours de retard', $retard);
        self::assertStringContainsString('14 400 €', $retard);
        self::assertStringContainsString(HorlogeFigee::relatif('-8 days')->format('d/m'), $retard);
        self::assertStringNotContainsString('retard', $lignes->eq(1)->text());
        self::assertStringContainsString('28 350 €', $lignes->eq(1)->text());
    }

    public function testLePoidsDesClientsDitLeNombreLaPartCumuleeEtChaquePourcentageEnTexte(): void
    {
        $this->peupler();
        $autre = $this->base->creerClient('Banque du Littoral');
        $this->base->creerProjet(montantContrat: '100000', clientId: $autre);
        $this->ouvrir('dominique-dp');

        $crawler = $this->client->request('GET', '/finance');

        self::assertSelectorTextContains('[data-finance-poids]', '2 clients font 100 % de l’activité');
        $lignes = $crawler->filter('[data-finance-poids-ligne]');
        self::assertCount(2, $lignes);
        self::assertStringContainsString('50 %', $lignes->eq(0)->text());
        self::assertSelectorExists('[data-finance-poids-ligne] progress.barre[value="50"]');
    }

    // US-051 CA-4 : les barres sont à l'échelle de 100 % de l'activité (la première occupe sa part), plus relatives à la première.
    public function testLesBarresDuPoidsDesClientsSontALEchelleDeCentPourCent(): void
    {
        foreach ([['Alpha', '42000'], ['Bêta', '30000'], ['Gamma', '18000'], ['Delta', '10000']] as [$nom, $montant]) {
            $this->base->creerProjet(montantContrat: $montant, clientId: $this->base->creerClient($nom));
        }
        $this->ouvrir('dominique-dp');

        $crawler = $this->client->request('GET', '/finance');

        $barres = $crawler->filter('[data-finance-poids-ligne] progress.barre');
        self::assertSame(['100', '100', '100', '100'], $barres->each(static fn($b): string => (string) $b->attr('max')));
        self::assertSame(['42', '30', '18', '10'], $barres->each(static fn($b): string => (string) $b->attr('value')));
    }

    public function testSansEcheanceNiContratActifLesDeuxBlocsDisentLeurEtatVide(): void
    {
        $this->ouvrir('dominique-dp');

        $this->client->request('GET', '/finance');

        self::assertSelectorTextContains('[data-finance-a-emettre]', 'Aucune échéance importée.');
        self::assertSelectorTextContains('[data-finance-poids]', 'Aucun contrat actif importé.');
    }

    public function testAucuneBaliseNePorteDeStyleEnLigne(): void
    {
        $this->peupler();
        $this->ouvrir('dominique-dp');

        $this->client->request('GET', '/finance');

        self::assertStringNotContainsString(' style=', (string) $this->client->getResponse()->getContent());
    }

    /** Un projet de 100 000 € : 20 jours produits le premier lundi du mois dernier (10 000 €), 12 000 € facturés (2 000 € d'avance), marge à terminaison 39 % pour 40 % vendus. */
    /** @param string $coutJournalier 300 € : le projet finit sous sa marge vendue ; 100 € : au-dessus. */
    private function peupler(string $coutJournalier = '300'): void
    {
        $this->base->definirCoutProfil('dev', $coutJournalier);
        $this->projet = $this->base->creerProjet(montantContrat: '100000', coutPrevu: '60000', achats: '1000');
        $lot = $this->base->creerLot($this->projet, '200');
        $lundi = (HorlogeFigee::relatif('first day of last month'))->modify('first monday of this month')->format('Y-m-d');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $this->projet, $lot, $lundi, '20');
        $this->base->ajouterEcheance($this->projet, 'Jalon 1', $lundi, '12000', 'facturee', $lundi);
        $this->base->ajouterEcheance($this->projet, 'Jalon en retard', HorlogeFigee::jour('-8 days'), '14400');
        $this->base->ajouterEcheance($this->projet, 'Jalon à venir', HorlogeFigee::jour('+20 days'), '28350', 'prevue');
        self::getContainer()->get(Connection::class)->insert('fait_quotidien_projet', ['projet_id' => $this->projet, 'jour' => $lundi, 'consomme_jours' => '20', 'raf_jours' => '180', 'statut_calcule' => 'complet']);
    }

    private function ouvrir(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
