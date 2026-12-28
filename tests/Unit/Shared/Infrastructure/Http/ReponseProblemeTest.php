<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Http;

use App\Shared\Infrastructure\Http\ReponseProbleme;
use PHPUnit\Framework\TestCase;

final class ReponseProblemeTest extends TestCase
{
    public function testLeDetailAbsentEstOmis(): void
    {
        $reponse = ReponseProbleme::introuvable();

        self::assertSame(404, $reponse->getStatusCode());
        self::assertSame('application/problem+json', $reponse->headers->get('Content-Type'));
        self::assertJsonStringEqualsJsonString(
            '{"type":"/problemes/introuvable","title":"Ressource introuvable","status":404}',
            (string) $reponse->getContent(),
        );
    }

    public function testLeDetailPresentEstConserve(): void
    {
        $contenu = json_decode((string) ReponseProbleme::nonAuthentifie()->getContent(), true);

        self::assertIsArray($contenu);
        self::assertSame(401, $contenu['status']);
        self::assertArrayHasKey('detail', $contenu);
    }
}
