<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SanteTest extends WebTestCase
{
    public function testLaSanteRepondSansSession(): void
    {
        $client = self::createClient();

        $client->request('GET', '/sante');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');
        self::assertJsonStringEqualsJsonString('{"statut":"ok"}', (string) $client->getResponse()->getContent());
    }

    public function testLesEnTetesDeSecuriteSontPosees(): void
    {
        $client = self::createClient();

        $client->request('GET', '/sante');

        self::assertResponseHeaderSame('x-content-type-options', 'nosniff');
        self::assertResponseHeaderSame('x-frame-options', 'DENY');
        self::assertResponseHeaderSame('referrer-policy', 'strict-origin-when-cross-origin');
        self::assertResponseHeaderSame('cross-origin-opener-policy', 'same-origin');
        self::assertResponseHeaderSame('cross-origin-resource-policy', 'same-origin');
        self::assertResponseHeaderSame('permissions-policy', 'camera=(), microphone=(), geolocation=()');
        self::assertStringContainsString("default-src 'self'", (string) $client->getResponse()->headers->get('content-security-policy'));
        self::assertStringContainsString("frame-ancestors 'none'", (string) $client->getResponse()->headers->get('content-security-policy'));
    }

    public function testHstsNEstPoseQueSurHttps(): void
    {
        $client = self::createClient();

        $client->request('GET', '/sante');
        self::assertResponseNotHasHeader('strict-transport-security');

        $client->request('GET', '/sante', server: ['HTTPS' => 'on']);
        self::assertResponseHeaderSame('strict-transport-security', 'max-age=31536000; includeSubDomains');
    }
}
