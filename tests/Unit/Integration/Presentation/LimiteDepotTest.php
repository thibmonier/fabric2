<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Presentation;

use App\Integration\Presentation\LimiteDepot;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

// Story: US-002 : le dépôt d'un fichier est limité par adresse (une démo publique ne doit pas être saturée d'imports).
final class LimiteDepotTest extends TestCase
{
    public function testLeTroisiemeDepotDeLaMinuteEstRefuseAvecUnRetryAfter(): void
    {
        $limite = new LimiteDepot(new RateLimiterFactory(['id' => 'depot', 'policy' => 'sliding_window', 'limit' => 2, 'interval' => '1 minute'], new InMemoryStorage()));
        $requete = Request::create('/imports', 'POST', server: ['REMOTE_ADDR' => '203.0.113.1']);
        $limite->exiger($requete);
        $limite->exiger($requete);

        try {
            $limite->exiger($requete);
            self::fail('Le dépôt aurait dû être refusé.');
        } catch (TooManyRequestsHttpException $erreur) {
            self::assertSame(429, $erreur->getStatusCode());
            self::assertArrayHasKey('Retry-After', $erreur->getHeaders());
        }

        $limite->exiger(Request::create('/imports', 'POST', server: ['REMOTE_ADDR' => '203.0.113.2']));
    }
}
