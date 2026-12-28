<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Infrastructure\Security\EntreeAcces;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class EntreeAccesTest extends TestCase
{
    public function testLApiSansSessionRecoitUn401ProblemJson(): void
    {
        $reponse = (new EntreeAcces(true))->start(Request::create('/api/v1/moi'));

        self::assertSame(401, $reponse->getStatusCode());
        self::assertSame('application/problem+json', $reponse->headers->get('Content-Type'));
        self::assertStringContainsString('/problemes/non-authentifie', (string) $reponse->getContent());
    }

    public function testLEcranSansSessionEstRenvoyeVersLaConnexion(): void
    {
        $reponse = (new EntreeAcces(true))->start(Request::create('/accueil'));

        self::assertSame(302, $reponse->getStatusCode());
        self::assertSame('/connexion', $reponse->headers->get('Location'));
    }

    public function testSansPageDeConnexionLEcranRecoitAussiUn401(): void
    {
        $reponse = (new EntreeAcces(false))->start(Request::create('/accueil'));

        self::assertSame(401, $reponse->getStatusCode());
    }
}
