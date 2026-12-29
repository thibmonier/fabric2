<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\SourceFaits;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-022 sur PostgreSQL réel : le premier jour de temps d'un projet ouvre l'historique du graphique.
final class PremierJourDeTempsTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testLePremierJourEstLePlusAncienTempsDuProjetSeulement(): void
    {
        $projet = $this->base->creerProjet();
        $lot = $this->base->creerLot($projet, '100');
        $this->base->ajouterTemps($projet, $lot, '2026-03-02', '1');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '1');
        $this->base->ajouterTemps($this->base->creerProjet(), null, '2025-01-01', '1');

        self::assertSame('2026-01-05', $this->source()->premierJourDeTemps($projet)?->format('Y-m-d'));
    }

    public function testSansTempsOuSurUnProjetInconnuIlNYAPasDePremierJour(): void
    {
        self::assertNull($this->source()->premierJourDeTemps($this->base->creerProjet()));
        self::assertNull($this->source()->premierJourDeTemps('pas-un-uuid'));
    }

    private function source(): SourceFaits
    {
        $source = self::getContainer()->get('test.' . SourceFaits::class);
        self::assertInstanceOf(SourceFaits::class, $source);

        return $source;
    }
}
