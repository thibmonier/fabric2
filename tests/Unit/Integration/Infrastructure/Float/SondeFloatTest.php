<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Infrastructure\Float\ClientGetSeulement;
use App\Integration\Infrastructure\Float\SondeFloat;
use App\Shared\Domain\EtatSonde;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

// US-043 CA-3 et CA-4 : un seul GET, sans jamais écrire ni afficher le jeton ; aucun appel quand le connecteur n'est pas configuré.
final class SondeFloatTest extends TestCase
{
    private const string JETON = 'jeton-de-test-secret-123';

    /** @var list<array{method: string, url: string, headers: mixed}> */
    private array $requetes = [];

    public function testUnSeulGetDUneSeuleAllocationSuffitEtLeJetonNeSortPas(): void
    {
        $resultat = $this->sonde(new MockResponse('[]', ['http_code' => 200]))->sonder();

        self::assertSame(EtatSonde::Joignable, $resultat->etat);
        self::assertCount(1, $this->requetes);
        self::assertSame('GET', $this->requetes[0]['method']);
        self::assertStringContainsString('per-page=1', $this->requetes[0]['url']);
        self::assertStringNotContainsString(self::JETON, $resultat->libelle());
    }

    public function testUnJetonRefuseEstSignaleAvecLeStatut(): void
    {
        $resultat = $this->sonde(new MockResponse('{"message":"' . self::JETON . '"}', ['http_code' => 401]))->sonder();

        self::assertSame(EtatSonde::Refuse, $resultat->etat);
        self::assertSame('refusé (401)', $resultat->libelle());
        self::assertStringNotContainsString(self::JETON, $resultat->libelle());
    }

    public function testUneErreurDeTransportEstInjoignable(): void
    {
        $client = new MockHttpClient(static fn(): never => throw new TransportException('coupé ' . self::JETON));
        $resultat = (new SondeFloat(new ClientGetSeulement($client), self::JETON, 'contact@example.test'))->sonder();

        self::assertSame(EtatSonde::Injoignable, $resultat->etat);
        self::assertStringNotContainsString(self::JETON, $resultat->libelle());
    }

    public function testUneErreurDuServeurNeSeFaitPasPasserPourUnRefus(): void
    {
        $resultat = $this->sonde(new MockResponse('', ['http_code' => 503]))->sonder();

        self::assertSame(EtatSonde::Injoignable, $resultat->etat);
        self::assertSame('injoignable (503)', $resultat->libelle());
    }

    /** @return iterable<string, array{string, string}> */
    public static function nonConfigures(): iterable
    {
        yield 'sans jeton' => ['', 'contact@example.test'];
        yield 'jeton blanc' => ['  ', 'contact@example.test'];
        yield 'sans contact' => [self::JETON, ''];
    }

    #[DataProvider('nonConfigures')]
    public function testSansJetonOuSansContactAucunAppelNEstFait(string $jeton, string $contact): void
    {
        $client = new MockHttpClient(function (): MockResponse {
            self::fail('Aucun appel réseau attendu.');
        });

        $resultat = (new SondeFloat(new ClientGetSeulement($client), $jeton, $contact))->sonder();

        self::assertSame(EtatSonde::NonConfigure, $resultat->etat);
        self::assertSame('non configuré', $resultat->libelle());
    }

    private function sonde(MockResponse $reponse): SondeFloat
    {
        $this->requetes = [];
        $client = new MockHttpClient(function (string $methode, string $url, array $options) use ($reponse): MockResponse {
            $this->requetes[] = ['method' => $methode, 'url' => $url, 'headers' => $options['headers']];

            return $reponse;
        }, 'https://api.float.test/v3/');

        return new SondeFloat(new ClientGetSeulement($client), self::JETON, 'contact@example.test');
    }
}
