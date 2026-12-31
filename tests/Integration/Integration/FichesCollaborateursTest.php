<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Shared\Application\FichesCollaborateurs;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-047 : les autres modules lisent nom et profil des collaborateurs par ce port, sans jointure SQL sur la table collaborateur.
final class FichesCollaborateursTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLesFichesSontLuesParIdentifiantEtUnInconnuEstAbsent(): void
    {
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $id = $base->creerCollaborateur('qa');

        $fiches = $this->port()->parIdentifiants([$id, '0194f1c2-0009-7000-8000-000000000009', 'pas-un-uuid']);

        self::assertSame([$id], array_keys($fiches));
        self::assertSame('qa', $fiches[$id]->profil);
        self::assertNotSame('', $fiches[$id]->nom);
    }

    public function testSansIdentifiantAucuneRequeteNEstEmise(): void
    {
        self::assertSame([], $this->port()->parIdentifiants([]));
    }

    private function port(): FichesCollaborateurs
    {
        $port = self::getContainer()->get(FichesCollaborateurs::class);
        self::assertInstanceOf(FichesCollaborateurs::class, $port);

        return $port;
    }
}
