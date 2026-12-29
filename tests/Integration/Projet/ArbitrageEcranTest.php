<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageRepository;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-015 : composants DemandeArbitrage (fiche projet) et ReponseArbitrage (accueil du directeur), mêmes droits que l'API.
final class ArbitrageEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testLeChefDeProjetEnvoieUneDemandeCompleteEtLaVoitEnAttente(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirFiche('camille-cp', $projet);
        self::assertSelectorExists('form[data-demande-arbitrage]');

        $this->demander(['cause' => 'Réduire ou prolonger ?', 'optionA' => 'Réduire', 'optionB' => 'Prolonger', 'echeance' => '05/02/2027']);

        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->base->nombreArbitrages());
        $carte = $this->client->getCrawler()->filter('[data-arbitrage]')->first();
        self::assertSame('ouverte', $carte->attr('data-arbitrage'));
        self::assertStringContainsString('En attente', $carte->text());
        self::assertStringContainsString('Échéance souhaitée : 05/02', $carte->text());
        self::assertStringContainsString('Option A : Réduire', $carte->text());
        self::assertStringContainsString('Camille', $carte->text());
        self::assertSame('', $this->client->getCrawler()->filter('textarea')->text(), 'Le formulaire est vidé après l\'envoi.');
    }

    public function testUneDemandeIncompleteAfficheUnMessageParChampManquantSansRienEnregistrer(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirFiche('camille-cp', $projet);

        $this->demander(['cause' => '', 'optionA' => 'Réduire', 'optionB' => '', 'echeance' => '']);

        self::assertResponseIsSuccessful();
        self::assertSame(0, $this->base->nombreArbitrages());
        $page = $this->client->getCrawler();
        foreach (['cause' => 'textarea[data-champ-cause]', 'options' => 'input[data-champ-option-b]', 'echeance' => 'input[data-champ-echeance]'] as $champ => $selecteur) {
            $noeud = $page->filter($selecteur);
            self::assertSame('true', $noeud->attr('aria-invalid'), $champ);
            self::assertSame('alert', $page->filter('#' . $noeud->attr('aria-describedby'))->attr('role'), $champ);
        }
        self::assertStringContainsString('Il manque l\'échéance', $page->filter('#erreur-echeance-arbitrage')->text());
    }

    public function testLeChefDeProjetRetireUneDemandeNonTranchee(): void
    {
        $projet = $this->base->creerProjet();
        $this->demandeOuverte($projet, 'Quoi ?', '2027-02-05');
        $this->ouvrirFiche('camille-cp', $projet);

        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'retirer', [], 'DemandeArbitrage', ['arbitrage' => $this->idUnique()]);

        self::assertResponseIsSuccessful();
        self::assertCount(0, $this->client->getCrawler()->filter('[data-arbitrage]'));
        self::assertSame('retiree', $this->connexion->fetchOne('SELECT statut FROM arbitrage'));
    }

    public function testLeDirecteurVoitLesDemandesDeLaFicheSansFormulaireNiRetrait(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->demandeOuverte($projet, 'Quoi ?', '2027-02-05');
        $this->ouvrirFiche('dominique-dp', $projet);

        self::assertSelectorExists('[data-arbitrage=ouverte]');
        self::assertSelectorNotExists('form[data-demande-arbitrage]');
        self::assertSelectorNotExists('[data-retirer-arbitrage]');
    }

    public function testUneDemandeTrancheeMontreLOptionRetenueLaReponseSonAuteurEtLaDate(): void
    {
        $projet = $this->base->creerProjet();
        $arbitrage = $this->demandeOuverte($projet, 'Livrer avant ou après ?', '2027-02-05', ['Avant', 'Après']);
        $this->arbitrages()->enregistrer($arbitrage->trancher(2, 'Pas de nouveau lot avant la recette.', 'dominique-dp', new \DateTimeImmutable('2026-12-29T09:00:00+01:00')));
        $this->ouvrirFiche('camille-cp', $projet);

        $texte = $this->client->getCrawler()->filter('[data-arbitrage=tranchee]')->text();

        self::assertStringContainsString('Tranché', $texte);
        self::assertStringContainsString('Option retenue : Après', $texte);
        self::assertStringContainsString('Pas de nouveau lot avant la recette.', $texte);
        self::assertStringContainsString('Dominique', $texte);
        self::assertStringContainsString('29/12', $texte);
    }

    public function testUneDemandeEnRetardResteOuverteEtLeDitEnTexte(): void
    {
        $projet = $this->base->creerProjet();
        $this->demandeOuverte($projet, 'Quoi ?', '2020-01-14');
        $this->ouvrirFiche('camille-cp', $projet);

        self::assertStringContainsString('En retard', $this->client->getCrawler()->filter('[data-arbitrage=ouverte]')->text());
    }

    public function testLAccueilDuDirecteurListeLesDemandesOuvertesLaPlusProcheEnPremier(): void
    {
        $alpha = $this->base->creerProjet('alex-cp');
        $bravo = $this->base->creerProjet('camille-cp');
        $this->demandeOuverte($alpha, 'Plus tard ?', '2037-03-01');
        $this->demandeOuverte($bravo, 'Déjà en retard ?', '2020-01-14');

        $this->ouvrirAccueil('dominique-dp');

        $demandes = $this->client->getCrawler()->filter('[data-section=arbitrages] [data-demande]');
        self::assertCount(2, $demandes);
        self::assertStringContainsString('Déjà en retard ?', $demandes->first()->text());
        self::assertStringContainsString('En retard depuis le 14/01', $demandes->first()->text());
        self::assertStringContainsString('Avant le 01/03', $demandes->last()->text());
        self::assertStringContainsString('2', $this->client->getCrawler()->filter('[data-kpi=decisions]')->text());
        self::assertSelectorExists('[data-section=arbitrages] a[href="/projets/' . $bravo . '"]');
    }

    public function testSansDemandeOuverteLAccueilLeDitEtLeKpiMontreZero(): void
    {
        $this->base->creerProjet();

        $this->ouvrirAccueil('dominique-dp');

        self::assertSelectorTextContains('[data-section=arbitrages]', 'Aucune demande');
        self::assertSame('0', trim($this->client->getCrawler()->filter('[data-kpi=decisions] .kpi__valeur')->text()));
    }

    public function testLeDirecteurTrancheDepuisSonAccueil(): void
    {
        $projet = $this->base->creerProjet();
        $this->demandeOuverte($projet, 'Quoi ?', '2037-03-01', ['Réduire', 'Prolonger']);
        $this->ouvrirAccueil('dominique-dp');

        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'repondre', ['option' => '2', 'commentaire' => 'Après la recette'], 'ReponseArbitrage');

        self::assertResponseIsSuccessful();
        $ligne = $this->connexion->fetchAssociative('SELECT statut, option_retenue, reponse, repondu_par FROM arbitrage');
        self::assertSame(['tranchee', 2, 'Après la recette', 'dominique-dp'], \is_array($ligne) ? array_values($ligne) : null);
        self::assertSelectorTextContains('[data-reponse-enregistree]', 'Dominique');
    }

    public function testLeDirecteurDoitChoisirUneOption(): void
    {
        $projet = $this->base->creerProjet();
        $this->demandeOuverte($projet, 'Quoi ?', '2037-03-01');
        $this->ouvrirAccueil('dominique-dp');

        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'repondre', ['option' => '', 'commentaire' => ''], 'ReponseArbitrage');

        self::assertSame('ouverte', $this->connexion->fetchOne('SELECT statut FROM arbitrage'));
        self::assertSelectorExists('fieldset [role=alert]');
    }

    public function testLeChefDeProjetNePeutPasRepondreMemeAvecLeComposantDuDirecteur(): void
    {
        $projet = $this->base->creerProjet();
        $this->demandeOuverte($projet, 'Quoi ?', '2037-03-01');
        $this->ouvrirAccueil('dominique-dp');
        $accueilDuDirecteur = $this->client->getCrawler();

        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        ComposantLive::appeler($this->client, $accueilDuDirecteur, 'repondre', ['option' => '1'], 'ReponseArbitrage');

        self::assertResponseStatusCodeSame(403);
        self::assertSame('ouverte', $this->connexion->fetchOne('SELECT statut FROM arbitrage'));
    }

    public function testLeChefDeProjetNeVoitPasLeBlocDesArbitragesSurSonAccueil(): void
    {
        $this->ouvrirAccueil('camille-cp');

        self::assertSelectorNotExists('[data-section=arbitrages]');
    }

    public function testLeComposantDUnProjetAutreQueLeSienEstRefuseAuChefDeProjet(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->ouvrirFiche('dominique-dp', $projet);
        $page = $this->client->getCrawler();

        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        ComposantLive::appeler($this->client, $page, 'envoyer', ['cause' => 'Intrusion', 'optionA' => 'A', 'optionB' => 'B', 'echeance' => '05/02/2037'], 'DemandeArbitrage');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->base->nombreArbitrages());
    }

    /** @param array<string, string> $modifies */
    private function demander(array $modifies): void
    {
        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'envoyer', $modifies, 'DemandeArbitrage');
    }

    /** @param list<string> $options */
    private function demandeOuverte(string $projet, string $cause, string $echeance, array $options = ['A', 'B']): Arbitrage
    {
        $arbitrage = Arbitrage::demander($this->arbitrages()->identifiantSuivant(), $projet, $cause, $options, new \DateTimeImmutable($echeance, new \DateTimeZone('Europe/Paris')), 'camille-cp', new \DateTimeImmutable('2026-12-15T09:00:00+01:00'));
        $this->arbitrages()->ajouter($arbitrage);

        return $arbitrage;
    }

    private function idUnique(): string
    {
        $id = $this->connexion->fetchOne('SELECT id FROM arbitrage');

        return \is_string($id) ? $id : throw new \UnexpectedValueException('Une demande attendue.');
    }

    private function arbitrages(): ArbitrageRepository
    {
        /** @var ArbitrageRepository */
        return self::getContainer()->get('test.' . ArbitrageRepository::class);
    }

    private function ouvrirFiche(string $profil, string $projet): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $projet);
        self::assertResponseIsSuccessful();
    }

    private function ouvrirAccueil(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/accueil');
        self::assertResponseIsSuccessful();
    }
}
