<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\TendancesLecture;
use App\Statistiques\Infrastructure\Doctrine\DbalTendancesLecture;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// Colonne « 8 semaines » : une requête sur les faits quotidiens, le dernier fait des 7 jours qui précèdent chaque point.
final class DbalTendancesLectureTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private Connection $connexion;
    private BaseProjets $base;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testLeDernierFaitDesSeptJoursPrecedentsFaitLePoint(): void
    {
        $projet = $this->base->creerProjet();
        $this->fait($projet, '2026-12-23', '60', '40');
        $this->fait($projet, '2026-12-25', '70', '35');
        $this->fait($projet, '2026-12-28', '75', '30');

        $lus = $this->lecture()->atterrissages([$projet], [new \DateTimeImmutable('2026-12-27'), new \DateTimeImmutable('2026-12-28')]);

        self::assertSame('105.00', $lus[$projet]['2026-12-27']->enTexte());
        self::assertSame('105.00', $lus[$projet]['2026-12-28']->enTexte());
    }

    public function testUnJourSansFaitRecentOuSansResteAFaireSaisiEstAbsent(): void
    {
        $projet = $this->base->creerProjet();
        $this->fait($projet, '2026-12-01', '10', '5');
        $this->fait($projet, '2026-12-20', '30', null);

        $lus = $this->lecture()->atterrissages([$projet], [new \DateTimeImmutable('2026-12-20'), new \DateTimeImmutable('2026-12-27')]);

        self::assertSame([], $lus);
    }

    private function lecture(): TendancesLecture
    {
        return new DbalTendancesLecture($this->connexion);
    }

    private function fait(string $projet, string $jour, string $consomme, ?string $raf): void
    {
        $this->connexion->executeStatement(
            'INSERT INTO fait_quotidien_projet (projet_id, jour, consomme_jours, raf_jours, statut_calcule) VALUES (:p, :j, :c, :r, :s)',
            ['p' => $projet, 'j' => $jour, 'c' => $consomme, 'r' => $raf, 's' => null === $raf ? 'incomplet' : 'complet'],
        );
    }
}
