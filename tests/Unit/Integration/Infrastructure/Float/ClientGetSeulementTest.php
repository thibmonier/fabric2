<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Domain\VerbeInterdit;
use App\Integration\Infrastructure\Float\ClientGetSeulement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

// US-024 CA-4 : tout verbe autre que GET est bloqué avant l'envoi.
final class ClientGetSeulementTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function verbesInterdits(): iterable
    {
        foreach (['POST', 'PUT', 'PATCH', 'DELETE', 'post', 'HEAD', 'OPTIONS'] as $verbe) {
            yield $verbe => [$verbe];
        }
    }

    #[DataProvider('verbesInterdits')]
    public function testUnVerbeAutreQueGetEstBloqueAvantTouteRequete(string $verbe): void
    {
        $envoyees = 0;
        $client = new ClientGetSeulement(new MockHttpClient(static function () use (&$envoyees): MockResponse {
            ++$envoyees;

            return new MockResponse('[]');
        }, 'https://api.float.test/v3/'));

        $erreur = null;
        try {
            $client->request($verbe, 'allocations');
        } catch (\Throwable $levee) {
            $erreur = $levee;
        }

        self::assertInstanceOf(VerbeInterdit::class, $erreur);
        self::assertSame(0, $envoyees, 'Aucune requête ne doit atteindre le transport.');
    }

    public function testGetPasseJusquAuTransport(): void
    {
        $client = new ClientGetSeulement(new MockHttpClient(new MockResponse('[]'), 'https://api.float.test/v3/'));

        self::assertSame('[]', $client->request('GET', 'allocations')->getContent());
    }

    public function testLeClientDeriveParWithOptionsResteEnLectureSeule(): void
    {
        $client = (new ClientGetSeulement(new MockHttpClient(new MockResponse('[]'), 'https://api.float.test/v3/')))->withOptions(['timeout' => 5]);

        $this->expectException(VerbeInterdit::class);
        $client->request('DELETE', 'allocations/1');
    }
}
