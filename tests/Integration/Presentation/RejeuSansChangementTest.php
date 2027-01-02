<?php

declare(strict_types=1);

namespace App\Tests\Integration\Presentation;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

// US-067 : le message de rejeu s'accorde au nombre d'affectations déjà connues.
final class RejeuSansChangementTest extends KernelTestCase
{
    /** @return iterable<string, array{int, string}> */
    public static function nombres(): iterable
    {
        yield 'une affectation' => [1, '1 affectation déjà connue.'];
        yield 'deux affectations' => [2, '2 affectations déjà connues.'];
        yield 'aucune affectation' => [0, '0 affectation déjà connue.'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('nombres')]
    public function testLeMessageSAccordeAuNombreDAffectations(int $lignes, string $attendu): void
    {
        self::bootKernel();
        $html = self::getContainer()->get(Environment::class)->render('imports/_rejeu_sans_changement.html.twig', ['recuLe' => new \DateTimeImmutable('2026-12-16 09:00:00', new \DateTimeZone('UTC')), 'lignes' => $lignes]);

        self::assertStringContainsString($attendu, (string) preg_replace('/\s+/u', ' ', strip_tags($html)));
        self::assertStringContainsString('Rejeu sans changement', $html);
    }
}
