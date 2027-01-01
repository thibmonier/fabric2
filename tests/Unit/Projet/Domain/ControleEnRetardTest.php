<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\ControleEnRetard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-056 : un contrôle est en retard à partir de 24 h après le dernier contrôle réussi (bornes 23 h 59, 24 h, 24 h 01).
final class ControleEnRetardTest extends TestCase
{
    /** @return iterable<string, array{string, bool}> */
    public static function bornes(): iterable
    {
        yield '2 heures' => ['2027-01-05T08:00:00+01:00', false];
        yield '23 h 59' => ['2027-01-04T10:01:00+01:00', false];
        yield '24 h pile' => ['2027-01-04T10:00:00+01:00', true];
        yield '24 h 01' => ['2027-01-04T09:59:00+01:00', true];
        yield '25 h' => ['2027-01-04T09:00:00+01:00', true];
    }

    #[DataProvider('bornes')]
    public function testLeRetardCommenceA24Heures(string $dernierReussi, bool $attendu): void
    {
        $retard = ControleEnRetard::constate(new \DateTimeImmutable($dernierReussi), new \DateTimeImmutable('2027-01-05T10:00:00+01:00'));

        self::assertSame($attendu, $retard);
    }

    public function testSansAucunControleReussiLeControleEstEnRetard(): void
    {
        self::assertTrue(ControleEnRetard::constate(null, new \DateTimeImmutable('2027-01-05T10:00:00+01:00')));
    }

    public function testLesHeuresDeRetardSontArrondiesALHeureInferieure(): void
    {
        $heures = ControleEnRetard::heuresDepuis(new \DateTimeImmutable('2027-01-04T08:30:00+01:00'), new \DateTimeImmutable('2027-01-05T10:00:00+01:00'));

        self::assertSame(25, $heures);
    }
}
