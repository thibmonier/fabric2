<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\PeriodeFinance;
use App\Statistiques\Infrastructure\Doctrine\DbalFinanceLecture;
use App\Tests\Support\CompteurRequetes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-048 : la lecture de la finance sur 12 mois tient 200 ms et sept requêtes sur 100 000 lignes de temps (pas de table de faits, shortcut de DbalFinanceLecture).
final class FinancePerformanceTest extends KernelTestCase
{
    use ResetDatabase;

    private const int LIGNES = 100000;

    protected function setUp(): void
    {
        $connexion = $this->connexion();
        $base = new BaseProjets($connexion);
        $base->definirCoutProfil('dev', '300');
        $projets = [];
        for ($i = 0; $i < 20; ++$i) {
            $projets[] = $projet = $base->creerProjet(montantContrat: '100000', coutPrevu: '60000');
            $lot = $base->creerLot($projet, '400');
            $base->ajouterTempsDe($base->creerCollaborateur('dev'), $projet, $lot, '2026-12-07', '1');
            $base->ajouterEcheance($projet, 'Jalon', '2026-12-10', '5000', 'facturee', '2026-12-10');
        }
        $connexion->executeStatement(
            "INSERT INTO temps (id, projet_id, jour, jours, facturable, source_id, cle_source, collaborateur_id)
             SELECT gen_random_uuid(), p.id, DATE '2026-01-01' + (n % 360), 0.5, TRUE, p.source_id, 'PERF-' || n, (SELECT id FROM collaborateur LIMIT 1)
             FROM generate_series(1, :lignes) n JOIN (SELECT id, source_id, ROW_NUMBER() OVER (ORDER BY id) - 1 AS rang FROM projet) p ON p.rang = n % 20",
            ['lignes' => self::LIGNES],
        );
        $connexion->executeStatement('ANALYZE');
    }

    #[Group('performance')]
    public function testLaLectureDesDouzeMoisTientDeuxCentsMillisecondesEtSeptRequetes(): void
    {
        $lecture = new DbalFinanceLecture($this->connexion());
        $filtres = new FiltresFinance(PeriodeFinance::DouzeMois, null, null);
        $jour = new \DateTimeImmutable('2026-12-28');
        $lecture->lire($filtres, $jour); // échauffe la connexion
        $compteur = self::getContainer()->get(CompteurRequetes::class);
        \assert($compteur instanceof CompteurRequetes);
        $compteur->remettreAZero();
        $duree = \INF;
        for ($essai = 0; $essai < 5; ++$essai) {
            $debut = microtime(true);
            $donnees = $lecture->lire($filtres, $jour);
            $duree = min($duree, (microtime(true) - $debut) * 1000);
        }
        $requetes = $compteur->nombre();

        self::assertGreaterThan(90000, $this->connexion()->fetchOne('SELECT COUNT(*) FROM temps'));
        self::assertCount(20, $donnees->projets);
        self::assertSame(7 * 5, $requetes, 'Sept requêtes par lecture (dont les factures à émettre et le poids des clients).');
        self::assertLessThan(200, $duree, 'Budget de 200 ms sur 100 000 lignes de temps.');
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
