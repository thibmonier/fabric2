<?php

declare(strict_types=1);

namespace App\Tests\Integration\Acces;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

// Le stockage de session est factice en test : on vérifie ici la configuration réelle, ce que les scénarios ne voient pas.
final class SessionConfigurationTest extends KernelTestCase
{
    public function testLeCookieDeSessionEstDurci(): void
    {
        /** @var array<string, mixed> $options */
        $options = self::getContainer()->getParameter('session.storage.options');

        self::assertSame('FABRIQUE_SESSION', $options['name']);
        self::assertTrue($options['cookie_secure']);
        self::assertTrue($options['cookie_httponly']);
        self::assertSame('lax', $options['cookie_samesite']);
        self::assertSame(0, $options['cookie_lifetime']);
    }

    public function testLaSessionExpireApres30MinutesDInactivite(): void
    {
        /** @var array<string, mixed> $options */
        $options = self::getContainer()->getParameter('session.storage.options');

        self::assertSame(1800, $options['gc_maxlifetime']);
    }
}
