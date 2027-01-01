<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\ResultatControle;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-055 (échéances et dernier contrôle sur les accueils sans alerte) et US-056 (bandeau « contrôle en retard » de l'administrateur) ; horloge figée au 16/12/2026 à 10:00.
final class AccueilsAlertesEcheancesEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private Connection $connexion;
    private BaseProjets $base;
    private string $projet;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
        $this->projet = $this->base->creerProjet('camille-cp');
        $this->pointFait($this->projet);
    }

    public function testLeChefDeProjetSansAlerteVoitSesEcheancesAvecDateTypeProjetEtLibelle(): void
    {
        $this->base->creerJalon($this->projet, HorlogeFigee::jour('+5 days'), 'Recette usager');
        $this->base->ajouterEcheance($this->projet, 'Facture de la recette', HorlogeFigee::jour('+12 days'), '14400.00');

        $this->ouvrir('camille-cp');

        $lignes = $this->client->getCrawler()->filter('[data-echeances] [data-echeance]')->each(static fn($n): string => trim((string) preg_replace('/\s+/u', ' ', $n->text())));
        self::assertCount(2, $lignes);
        self::assertStringContainsString('21/12', $lignes[0]);
        self::assertStringContainsString('Jalon', $lignes[0]);
        self::assertStringContainsString('Recette usager', $lignes[0]);
        self::assertStringContainsString('Projet 1', $lignes[0]);
        self::assertStringContainsString('Facturation', $lignes[1]);
        self::assertSelectorTextContains('[data-alertes]', 'Aucune alerte');
    }

    public function testSansEcheanceLaCarteDitQuAucuneNeTombeDansLesTrenteJours(): void
    {
        $this->ouvrir('camille-cp');

        self::assertSelectorTextContains('[data-echeances-vide]', 'Aucune échéance dans les 30 jours');
    }

    public function testLeDernierControleDitAujourdHuiALHeure(): void
    {
        $this->enregistrer('2026-12-16T09:00:00+01:00', ResultatControle::Reussi);

        $this->ouvrir('camille-cp');

        self::assertSelectorTextContains('[data-dernier-controle]', 'Dernier contrôle des alertes : aujourd\'hui à 09:00');
    }

    public function testLeDernierControleDitLaDateQuandIlNEstPasDuJour(): void
    {
        $this->enregistrer('2026-12-15T08:30:00+01:00', ResultatControle::Reussi);

        $this->ouvrir('camille-cp');

        self::assertSelectorTextContains('[data-dernier-controle]', 'Dernier contrôle des alertes : le 15/12 à 08:30');
    }

    public function testLeChefDeProjetNeVoitQueLHorodatageDuControlePartiel(): void
    {
        $this->enregistrer('2026-12-16T09:00:00+01:00', ResultatControle::Partiel);

        $this->ouvrir('camille-cp');

        self::assertSelectorTextContains('[data-dernier-controle]', 'Dernier contrôle des alertes : aujourd\'hui à 09:00');
        self::assertSelectorTextNotContains('[data-dernier-controle]', 'partiel');
        self::assertSelectorTextNotContains('[data-dernier-controle]', 'non évalué');
    }

    public function testLeDirecteurVoitQueLeControleEstPartielEtCombienDeProjetsOntEchoue(): void
    {
        $this->enregistrer('2026-12-16T09:00:00+01:00', ResultatControle::Partiel);

        $this->ouvrir('dominique-dp');

        self::assertSelectorTextContains('[data-dernier-controle]', 'partiel : 1 projet(s) non évalué(s)');
    }

    public function testSansControleEnregistreLaLigneLeDitSansDateInventee(): void
    {
        $this->ouvrir('camille-cp');

        self::assertSelectorTextContains('[data-dernier-controle]', 'Aucun contrôle des alertes enregistré');
    }

    public function testLesEcheancesEtLeControleNeSontPasUnEspaceVideQuandDesAlertesExistent(): void
    {
        (new BaseAlertes($this->connexion))->ouvrir($this->projet, 'derive_budget', 'orange', '2026-12-10');

        $this->ouvrir('camille-cp');

        self::assertSelectorNotExists('[data-dernier-controle]');
        self::assertSelectorTextNotContains('[data-alertes]', 'Aucune alerte');
    }

    public function testLeDirecteurVoitLesMemesEcheancesEtLeMemeDernierControle(): void
    {
        $this->base->creerJalon($this->projet, HorlogeFigee::jour('+5 days'), 'Recette usager');
        $this->enregistrer('2026-12-16T09:00:00+01:00', ResultatControle::Reussi);

        $this->ouvrir('dominique-dp');

        self::assertSelectorTextContains('[data-accueil=DP] [data-echeances] [data-echeance]', 'Recette usager');
        self::assertSelectorTextContains('[data-accueil=DP] [data-dernier-controle]', 'Dernier contrôle des alertes : aujourd\'hui à 09:00');
        self::assertSelectorTextContains('[data-accueil=DP] [data-alertes]', 'Aucune alerte');
    }

    public function testLAdministrateurVoitUnBandeauQuandLeDernierControleReussiAVingtCinqHeures(): void
    {
        $this->enregistrer('2026-12-15T09:00:00+01:00', ResultatControle::Reussi);

        $this->ouvrir('admin');

        $bandeau = $this->client->getCrawler()->filter('[data-controle-en-retard]');
        self::assertCount(1, $bandeau);
        self::assertSame('alert', $bandeau->attr('role'));
        self::assertStringContainsString('Aucun contrôle des alertes depuis 25 h', $bandeau->text());
        self::assertStringContainsString('15/12 à 09:00', $bandeau->text());
        self::assertStringContainsString('scheduler_default', $bandeau->text());
    }

    public function testLAdministrateurNeVoitPasDeBandeauQuandLeControleARecemmentTourne(): void
    {
        $this->enregistrer('2026-12-16T08:00:00+01:00', ResultatControle::Reussi);

        $this->ouvrir('admin');

        self::assertSelectorNotExists('[data-controle-en-retard]');
    }

    public function testSansAucunControleLeBandeauLeDitSansDureeInventee(): void
    {
        $this->ouvrir('admin');

        self::assertSelectorTextContains('[data-controle-en-retard]', 'Aucun contrôle des alertes enregistré');
        self::assertSelectorTextNotContains('[data-controle-en-retard]', 'depuis');
        self::assertSame(1, substr_count((string) $this->client->getCrawler()->filter('[data-controle-en-retard]')->text(), 'Aucun contrôle des alertes enregistré'), 'Le titre et le corps ne se répètent pas.');
    }

    public function testLeChefDeProjetNeVoitJamaisLeBandeau(): void
    {
        $this->enregistrer('2026-12-01T09:00:00+01:00', ResultatControle::Reussi);

        $this->ouvrir('camille-cp');

        self::assertSelectorNotExists('[data-controle-en-retard]');
    }

    private function enregistrer(string $termine, ResultatControle $resultat): void
    {
        $depot = self::getContainer()->get(ControlesAlertesRepository::class);
        $fin = new \DateTimeImmutable($termine);
        $depot->enregistrer(new ControleAlertes($depot->identifiantSuivant(), $fin->modify('-5 seconds'), $fin, 3, ResultatControle::Reussi === $resultat ? 0 : 1, $resultat));
    }

    /** Le point de la semaine est fait : l'échéance « point hebdomadaire » n'entre pas dans le cas testé. */
    private function pointFait(string $projet): void
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', ['id' => $id, 'projet_id' => $projet, 'semaine' => HorlogeFigee::lundi()->format('Y-m-d'), 'statut_global' => 'vert', 'statut_affiche' => 'vert', 'saisi_par' => 'camille-cp', 'saisi_le' => HorlogeFigee::instant()->format('Y-m-d\TH:i:sP')]);
        foreach (['delais', 'perimetre_qualite', 'budget', 'relation_client'] as $axe) {
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable']);
        }
    }

    private function ouvrir(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
        $this->client->request('GET', '/accueil');
        self::assertResponseIsSuccessful();
    }
}
