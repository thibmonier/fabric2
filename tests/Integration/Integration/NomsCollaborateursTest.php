<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Shared\Application\NomsCollaborateurs;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-050 : la pseudonymisation de la synthèse IA lit les collaborateurs par un port du noyau partagé, sur PostgreSQL réel.
final class NomsCollaborateursTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLesNomsAffichesSontLusParLePortAvecLeurCode(): void
    {
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $base->ajouterTemps($base->creerProjet(), null, '2026-12-01', '1');

        $port = self::getContainer()->get(NomsCollaborateurs::class);
        self::assertInstanceOf(NomsCollaborateurs::class, $port);
        $noms = $port->noms();

        self::assertSame('COL1', $noms['Collaborateur 1'] ?? null);
    }
}
