<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-025, API-01 : le bloc Synthèse et POST /api/v1/projets/{id}/points-hebdo/synthese rendent la même proposition et les mêmes refus.
final class SynthesePariteTest extends WebTestCase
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
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
    }

    protected function tearDown(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
    }

    public function testLEcranEtLApiRendentLeMemeTexte(): void
    {
        $api = $this->api();
        self::assertResponseStatusCodeSame(200);
        $this->client->disableReboot();
        $page = $this->ecran('proposerSynthese');

        self::assertSame($api['texte'], trim($page->filter('textarea#proposition')->text()));
        self::assertSame('Proposition, à valider', $api['libelle']);
    }

    public function testLePlafondEstRefuseParLesDeuxCanaux(): void
    {
        for ($i = 0; $i < 20; ++$i) {
            $this->connexion->insert('appel_ia', ['id' => Uuid::v7()->toRfc4122(), 'profil' => 'camille-cp', 'appele_le' => (HorlogeFigee::instant())->format('c'), 'taille_entree' => 10, 'duree_ms' => 1, 'resultat' => 'ok']);
        }

        $this->api();
        self::assertResponseStatusCodeSame(429);
        $page = $this->ecran('proposerSynthese');

        self::assertCount(1, $page->filter('[data-synthese-plafond]'));
        self::assertCount(0, $page->filter('[data-proposition]'));
        self::assertEquals(20, $this->connexion->fetchOne('SELECT COUNT(*) FROM appel_ia'));
    }

    public function testLaFonctionCoupeeEstRefuseeParLesDeuxCanaux(): void
    {
        $_SERVER['IA_ACTIVE'] = '0';

        $this->api();
        self::assertResponseStatusCodeSame(503);
        $this->client->request('GET', '/projets/' . $this->projet . '/point-hebdomadaire');

        self::assertSelectorNotExists('[data-proposer-synthese]');
        self::assertSelectorExists('[data-synthese-desactivee]');
    }

    /** @return array<string, mixed> */
    private function api(): array
    {
        $axes = array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable'], ['delais', 'perimetre_qualite', 'budget', 'relation_client']);
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $this->projet . '/points-hebdo/synthese', ['statutGlobal' => 'vert', 'cotations' => $axes], ['HTTP_ACCEPT' => 'application/json']);
        $corps = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertIsArray($corps);

        /** @var array<string, mixed> $corps */
        return $corps;
    }

    private function ecran(string $action): \Symfony\Component\DomCrawler\Crawler
    {
        $this->client->request('GET', '/projets/' . $this->projet . '/point-hebdomadaire');
        ComposantLive::appeler($this->client, $this->client->getCrawler(), $action, [], 'PointHebdo');

        return $this->client->getCrawler();
    }
}
