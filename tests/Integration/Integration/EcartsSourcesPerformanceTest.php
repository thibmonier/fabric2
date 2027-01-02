<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Domain\EcartEntreSources;
use App\Integration\Infrastructure\Doctrine\DbalEcartsSourcesLecture;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-069 : les deux lectures d'écarts tiennent 200 ms sur 100 000 lignes de temps et 20 000 affectations, sans sous-requête corrélée (trois requêtes au total avec la tolérance).
final class EcartsSourcesPerformanceTest extends KernelTestCase
{
    use ResetDatabase;

    private const int LIGNES = 100000;

    protected function setUp(): void
    {
        $connexion = $this->connexion();
        $base = new BaseProjets($connexion);
        for ($i = 0; $i < 20; ++$i) {
            $base->creerProjet();
            $base->creerCollaborateur('dev');
        }
        $connexion->executeStatement(
            "INSERT INTO temps (id, projet_id, jour, jours, facturable, source_id, cle_source, collaborateur_id)
             SELECT gen_random_uuid(), p.id, DATE '2026-01-05' + (n % 360), 0.5, TRUE, p.source_id, 'PERF-' || n, c.id
             FROM generate_series(1, :lignes) n
             JOIN (SELECT id, source_id, ROW_NUMBER() OVER (ORDER BY id) - 1 AS rang FROM projet) p ON p.rang = n % 20
             JOIN (SELECT id, ROW_NUMBER() OVER (ORDER BY id) - 1 AS rang FROM collaborateur) c ON c.rang = (n / 20) % 20",
            ['lignes' => self::LIGNES],
        );
        $connexion->executeStatement(
            "INSERT INTO affectation (id, collaborateur_id, projet_id, semaine, jours, nature, source_id, cle_source)
             SELECT gen_random_uuid(), c.id, p.id, DATE '2026-01-05' + 7 * (n % 50), 3, 'ferme', p.source_id, 'AFF-' || n
             FROM generate_series(1, 20000) n
             JOIN (SELECT id, source_id, ROW_NUMBER() OVER (ORDER BY id) - 1 AS rang FROM projet) p ON p.rang = n % 20
             JOIN (SELECT id, ROW_NUMBER() OVER (ORDER BY id) - 1 AS rang FROM collaborateur) c ON c.rang = (n / 20) % 20
             ON CONFLICT DO NOTHING",
        );
        $connexion->executeStatement('ANALYZE');
    }

    #[Group('performance')]
    public function testLesDeuxLecturesTiennentDeuxCentsMillisecondes(): void
    {
        $lecture = new DbalEcartsSourcesLecture($this->connexion(), new HorlogeFigee());
        [$du, $au] = EcartEntreSources::fenetre(new \DateTimeImmutable('2026-12-16'));
        $lecture->planifiesSansTemps($du, $au, 50); // échauffe la connexion
        $duree = \INF;
        for ($essai = 0; $essai < 5; ++$essai) {
            $debut = microtime(true);
            $lecture->tolerance();
            $lecture->planifiesSansTemps($du, $au, 50);
            $lecture->tempsSansAffectation($du, $au, 50);
            $duree = min($duree, (microtime(true) - $debut) * 1000);
        }

        self::assertGreaterThan(90000, $this->connexion()->fetchOne('SELECT COUNT(*) FROM temps'));
        self::assertLessThan(200, $duree, 'Budget de 200 ms sur 100 000 lignes de temps.');
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
