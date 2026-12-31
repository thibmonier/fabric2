<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Domain\AllocationFloat;
use App\Integration\Domain\FloatIndisponible;
use App\Integration\Domain\JetonFloatRefuse;
use App\Integration\Infrastructure\Float\ClientGetSeulement;
use App\Integration\Infrastructure\Float\FloatHttpAffectations;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

// Aucune requête réseau réelle : tout passe par MockHttpClient (US-024 CA-3, CA-5).
final class FloatHttpAffectationsTest extends TestCase
{
    private const string JETON = 'jeton-de-test-secret-123';

    /** @var list<array{method: string, url: string, headers: mixed}> */
    private array $requetes = [];

    public function testToutesLesPagesSontLues(): void
    {
        $source = $this->source([
            $this->page(200, 1, 3), $this->page(200, 2, 3), $this->page(50, 3, 3),
        ]);

        $allocations = iterator_to_array($source->allocations(), false);

        self::assertCount(450, $allocations);
        self::assertContainsOnlyInstancesOf(AllocationFloat::class, $allocations);
        self::assertCount(3, $this->requetes);
        self::assertStringContainsString('page=3', $this->requetes[2]['url']);
    }

    public function testLaLectureSArreteSansEnTeteDePaginationQuandLaPageEstIncomplete(): void
    {
        $source = $this->source([$this->page(200, 1, null), $this->page(12, 2, null)]);

        self::assertCount(212, iterator_to_array($source->allocations(), false));
        self::assertCount(2, $this->requetes);
    }

    // Sécurité 7 : une pagination qui ne finit pas échoue au lieu de tronquer l'import en silence.
    public function testUnePaginationSansFinEchoue(): void
    {
        $pages = [];
        for ($i = 1; $i <= 101; ++$i) {
            $pages[] = $this->page(1, $i, 5000);
        }

        $this->expectException(FloatIndisponible::class);
        try {
            iterator_to_array($this->source($pages)->allocations(), false);
        } finally {
            self::assertCount(100, $this->requetes);
        }
    }

    public function testUneReponseDemesureeEstRefusee(): void
    {
        $source = $this->source([new MockResponse(str_repeat(' ', 6 * 1024 * 1024) . '[]')]);

        $this->expectException(FloatIndisponible::class);
        iterator_to_array($source->allocations(), false);
    }

    public function testLeClientFloatABorneLaDureeTotaleDesRequetes(): void
    {
        /** @var array{framework: array{http_client: array{scoped_clients: array{'float.client': array{max_duration: int, max_redirects: int}}}}} $config */
        $config = \Symfony\Component\Yaml\Yaml::parseFile(\dirname(__DIR__, 5) . '/config/packages/framework.yaml');
        $client = $config['framework']['http_client']['scoped_clients']['float.client'];

        self::assertSame(60, $client['max_duration']);
        self::assertSame(0, $client['max_redirects']);
    }

    public function testLaRequeteEstEnLectureSeuleAvecJetonEtIdentification(): void
    {
        iterator_to_array($this->source([$this->page(1, 1, 1)])->allocations());

        self::assertSame('GET', $this->requetes[0]['method']);
        $entetes = $this->requetes[0]['headers'];
        self::assertIsArray($entetes);
        self::assertContains('Authorization: Bearer ' . self::JETON, $entetes);
        self::assertContains('User-Agent: fabric2 (contact@exemple.test)', $entetes);
    }

    public function testUnJetonRefuseEchoueProprementSansLeJeton(): void
    {
        $source = $this->source([new MockResponse('{"error":"unauthorized"}', ['http_code' => 401])]);

        try {
            iterator_to_array($source->allocations(), false);
            self::fail('Un 401 doit lever JetonFloatRefuse.');
        } catch (JetonFloatRefuse $erreur) {
            self::assertStringNotContainsString(self::JETON, $erreur->getMessage());
            self::assertStringNotContainsString(self::JETON, (string) $erreur);
            self::assertStringNotContainsString(self::JETON, $erreur->getTraceAsString());
        }
    }

    public function testUneErreurServeurEstUneIndisponibiliteSansLeJeton(): void
    {
        $source = $this->source([new MockResponse('oups', ['http_code' => 503])]);

        try {
            iterator_to_array($source->allocations(), false);
            self::fail('Un 503 doit lever FloatIndisponible.');
        } catch (FloatIndisponible $erreur) {
            self::assertStringNotContainsString(self::JETON, $erreur->getMessage());
        }
    }

    public function testUneReponseIllisibleEstUneIndisponibilite(): void
    {
        $source = $this->source([new MockResponse('pas du json')]);

        $this->expectException(FloatIndisponible::class);
        iterator_to_array($source->allocations(), false);
    }

    public function testUneAllocationIncompleteEstRefusee(): void
    {
        $source = $this->source([new MockResponse('[{"allocation_id": 1}]')]);

        $this->expectException(FloatIndisponible::class);
        iterator_to_array($source->allocations(), false);
    }

    /** @param list<MockResponse> $reponses */
    private function source(array $reponses): FloatHttpAffectations
    {
        $this->requetes = [];
        $suivantes = $reponses;
        $mock = new MockHttpClient(function (string $methode, string $url, array $options) use (&$suivantes): MockResponse {
            $this->requetes[] = ['method' => $methode, 'url' => $url, 'headers' => $options['headers']];

            return array_shift($suivantes) ?? throw new \LogicException('Requête non prévue.');
        }, 'https://api.float.test/v3/');

        return new FloatHttpAffectations(new ClientGetSeulement($mock), self::JETON, 'contact@exemple.test');
    }

    private function page(int $nombre, int $page, ?int $pages): MockResponse
    {
        $allocations = [];
        for ($i = 1; $i <= $nombre; ++$i) {
            $allocations[] = [
                'allocation_id' => $page * 1000 + $i, 'people_id' => 7, 'project_id' => 3,
                'start_date' => '2027-01-04', 'end_date' => '2027-01-08', 'hours' => 4, 'status' => 2,
            ];
        }
        $entetes = null === $pages ? [] : ['response_headers' => ['X-Pagination-Page-Count: ' . $pages, 'X-Pagination-Current-Page: ' . $page]];

        return new MockResponse(json_encode($allocations, \JSON_THROW_ON_ERROR), $entetes);
    }
}
