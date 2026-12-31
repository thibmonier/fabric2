<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Domain\Ia\AssistantRedaction;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use App\Tests\Support\Projet\IaEnMemoire;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-025 : bloc « 4. Synthèse » du point hebdomadaire (Live Component PointHebdo), mêmes handlers que l'API ; six états de la maquette.
final class SyntheseEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private Connection $connexion;
    private string $projet;

    protected function setUp(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->projet = (new BaseProjets($this->connexion))->creerProjet('camille-cp', '94500', '135');
    }

    protected function tearDown(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
    }

    public function testAvantLaDemandeLeBoutonEtLeCompteurSontAffiches(): void
    {
        $this->ouvrir();

        $page = $this->client->getCrawler();
        self::assertContains('4. Synthèse', $page->filter('h2')->each(static fn($h): string => trim($h->text())));
        self::assertCount(1, $page->filter('[data-proposer-synthese]:not([disabled])'));
        self::assertStringContainsString('0 proposition demandée aujourd’hui sur 20', $page->filter('[data-compteur-synthese]')->text());
        self::assertCount(0, $page->filter('[data-proposition]'));
        self::assertCount(1, $page->filter('textarea#synthese'));
        self::assertCount(1, $page->filter('[data-chargement-synthese] [data-annonce-synthese]'));
        self::assertCount(2, $page->filter('[data-chargement-synthese] [hidden]:not([data-annonce-synthese])'));
    }

    public function testLaPropositionEstAReliredEtRienNEstEnregistre(): void
    {
        $this->ouvrir();

        $this->appeler('proposerSynthese', ['synthese' => '']);

        self::assertResponseIsSuccessful();
        $page = $this->client->getCrawler();
        self::assertStringContainsString('Proposition générée, à relire', $page->filter('[data-proposition-etiquette]')->text());
        self::assertStringContainsString('Proposition simulée', trim($page->filter('textarea#proposition')->text()));
        self::assertCount(1, $page->filter('[data-utiliser-proposition]'));
        self::assertCount(1, $page->filter('[data-ignorer-proposition]'));
        self::assertSame(0, $this->compter('point_hebdo'));
        self::assertSame(1, $this->compter('appel_ia'));
    }

    public function testUtiliserLaPropositionLaCopieDansLaSyntheseDuPoint(): void
    {
        $this->ouvrir();
        $this->appeler('proposerSynthese', []);

        $this->appeler('utiliserProposition', ['proposition' => 'Texte relu et corrigé par la cheffe de projet.']);

        $page = $this->client->getCrawler();
        self::assertSame('Texte relu et corrigé par la cheffe de projet.', trim($page->filter('textarea#synthese')->text()));
        self::assertCount(0, $page->filter('[data-proposition]'));
        self::assertSame(0, $this->compter('point_hebdo'));

        $this->appeler('publier', ['synthese' => 'Texte relu et corrigé par la cheffe de projet.']);
        self::assertSame('Texte relu et corrigé par la cheffe de projet.', $this->connexion->fetchOne('SELECT synthese FROM point_hebdo'));
        self::assertSame('camille-cp', $this->connexion->fetchOne('SELECT saisi_par FROM point_hebdo'));
    }

    public function testIgnorerLaPropositionLaisseLaSyntheseTelleQuelle(): void
    {
        $this->ouvrir();
        $this->appeler('proposerSynthese', ['synthese' => 'Ma note']);

        $this->appeler('ignorerProposition', []);

        $page = $this->client->getCrawler();
        self::assertCount(0, $page->filter('[data-proposition]'));
        self::assertSame('Ma note', trim($page->filter('textarea#synthese')->text()));
    }

    public function testLePlafondAtteintDesactiveLeBoutonEtLeDit(): void
    {
        for ($i = 0; $i < 20; ++$i) {
            $this->connexion->insert('appel_ia', ['id' => Uuid::v7()->toRfc4122(), 'profil' => 'camille-cp', 'appele_le' => (HorlogeFigee::instant())->format('c'), 'taille_entree' => 10, 'duree_ms' => 1, 'resultat' => 'ok']);
        }
        $this->ouvrir();

        $page = $this->client->getCrawler();
        self::assertStringContainsString('Plafond atteint : 20 propositions demandées aujourd’hui.', $page->filter('[data-synthese-plafond]')->text());
        self::assertCount(1, $page->filter('[data-proposer-synthese][disabled]'));
        self::assertCount(1, $page->filter('textarea#synthese'));
    }

    public function testLePlafondAtteintEnCoursDeSaisieEstAnnonce(): void
    {
        $this->ouvrir();
        for ($i = 0; $i < 20; ++$i) {
            $this->connexion->insert('appel_ia', ['id' => Uuid::v7()->toRfc4122(), 'profil' => 'camille-cp', 'appele_le' => (HorlogeFigee::instant())->format('c'), 'taille_entree' => 10, 'duree_ms' => 1, 'resultat' => 'ok']);
        }

        $this->appeler('proposerSynthese', []);

        self::assertCount(1, $this->client->getCrawler()->filter('[data-synthese-plafond]'));
        self::assertCount(0, $this->client->getCrawler()->filter('[data-proposition]'));
    }

    public function testUnFournisseurIndisponibleDitQueLePointNEstPasModifie(): void
    {
        $this->client->disableReboot();
        $panne = new IaEnMemoire();
        $panne->enPanne = true;
        self::getContainer()->set(AssistantRedaction::class, $panne);
        $this->ouvrir();

        $this->appeler('proposerSynthese', ['synthese' => 'Ma note']);

        $page = $this->client->getCrawler();
        self::assertStringContainsString('La proposition est momentanément indisponible.', $page->filter('[data-synthese-indisponible]')->text());
        self::assertSame('Ma note', trim($page->filter('textarea#synthese')->text()));
        self::assertStringContainsString('Réessayer', $page->filter('[data-proposer-synthese]')->text());
        self::assertSame(0, $this->compter('point_hebdo'));
    }

    // Sécurité 2 : la violation du domaine s'affiche sur le champ de l'écran qui porte le texte (le champ « synthese » de l'écran est « notes » côté domaine).
    public function testUneJustificationDePlusDeDeuxMilleCaracteresEstSignaleeSurLeChamp(): void
    {
        $this->ouvrir();

        $this->appeler('proposerSynthese', ['justification' => str_repeat('a', 2001)]);

        $page = $this->client->getCrawler();
        self::assertStringContainsString('2000', $page->filter('[data-erreur="justification"]')->text());
        self::assertCount(0, $page->filter('[data-proposition]'));
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testUneSyntheseDePlusDeDeuxMilleCaracteresEstSignaleeSurLeChampSynthese(): void
    {
        $this->ouvrir();

        $this->appeler('proposerSynthese', ['synthese' => str_repeat('a', 2001)]);

        $page = $this->client->getCrawler();
        self::assertStringContainsString('2000', $page->filter('[data-erreur="synthese"]')->text());
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testFonctionCoupeeSansBoutonAvecSonMessage(): void
    {
        $_SERVER['IA_ACTIVE'] = '0';
        $this->ouvrir();

        $page = $this->client->getCrawler();
        self::assertCount(0, $page->filter('[data-proposer-synthese]'));
        self::assertStringContainsString('La proposition de synthèse est désactivée sur cette instance', $page->filter('[data-synthese-desactivee]')->text());
        self::assertCount(1, $page->filter('textarea#synthese'));
    }

    // Audit UX 2 et 3 : région d'annonce présente en permanence, focus sur la proposition, mention fidèle au pseudonymiseur.
    public function testLaRegionDAnnonceEstPermanenteEtHorsDeToutConteneurMasque(): void
    {
        $this->ouvrir();

        $page = $this->client->getCrawler();
        self::assertCount(1, $page->filter('[data-annonce-synthese][aria-live=polite]'));
        self::assertCount(0, $page->filter('[hidden] [data-annonce-synthese]'));
        self::assertCount(0, $page->filter('[aria-busy=true]'));
    }

    public function testLeFocusVaALaPropositionDesQuElleApparait(): void
    {
        $this->ouvrir();
        $this->appeler('proposerSynthese', []);

        $page = $this->client->getCrawler();
        self::assertCount(1, $page->filter('[data-controller~=focus-auto] #proposition'));
        self::assertSame('-1', $page->filter('[data-controller~=focus-auto] #proposition')->attr('tabindex') ?? '-1');
    }

    public function testLaMentionDecritCeQueFaitLePseudonymiseur(): void
    {
        $this->ouvrir();

        $texte = $this->client->getCrawler()->filter('[data-compteur-synthese]')->text();
        self::assertStringNotContainsString('Jamais de nom', $texte);
        self::assertStringContainsString('noms de personnes connues remplacés par un code', $texte);
        self::assertStringContainsString('relisez avant de demander', $texte);
    }

    public function testLesChampsLibresSontBornesA2000Caracteres(): void
    {
        $this->ouvrir();

        $page = $this->client->getCrawler();
        self::assertSame('2000', $page->filter('textarea#justification')->attr('maxlength'));
        self::assertSame('2000', $page->filter('textarea#synthese')->attr('maxlength'));
    }

    public function testAucunStyleEnLigne(): void
    {
        $this->ouvrir();

        self::assertStringNotContainsString('style=', (string) $this->client->getResponse()->getContent());
    }

    /** @param array<string, string> $modifies */
    private function appeler(string $action, array $modifies): void
    {
        ComposantLive::appeler($this->client, $this->client->getCrawler(), $action, $modifies, 'PointHebdo');
    }

    private function compter(string $table): int
    {
        $n = $this->connexion->fetchOne('SELECT COUNT(*) FROM ' . $table);
        self::assertTrue(\is_int($n) || \is_string($n));

        return (int) $n;
    }

    private function ouvrir(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $this->client->request('GET', '/projets/' . $this->projet . '/point-hebdomadaire');
        self::assertResponseIsSuccessful();
    }
}
