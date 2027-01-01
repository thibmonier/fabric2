<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Infrastructure\Doctrine\DbalProjetsDashboardLecture;
use App\Statistiques\Infrastructure\Doctrine\Requetes\FiltreProjetsDashboard;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteProjetsDashboard;
use App\Tests\Support\CompteurRequetes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-057 : la lecture du dashboard Projets tient 200 ms et trois requêtes sur 100 000 lignes de temps (pas de table de faits, shortcut de DbalProjetsDashboardLecture).
final class ProjetsDashboardPerformanceTest extends KernelTestCase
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
            $projets[] = $projet = $base->creerProjet(0 === $i ? 'alex-cp' : 'camille-cp', montantContrat: '100000', coutPrevu: '60000');
            $lot = $base->creerLot($projet, '400');
            $base->ajouterTempsDe($base->creerCollaborateur('dev'), $projet, $lot, '2026-12-07', '1');
            $connexion->insert('fait_quotidien_projet', ['projet_id' => $projet, 'jour' => '2026-12-20', 'consomme_jours' => '1', 'raf_jours' => '399', 'statut_calcule' => 'complet', 'sante_calculee' => 'vert']);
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
    public function testLaLectureDuDashboardTientDeuxCentsMillisecondesEtTroisRequetes(): void
    {
        $lecture = new DbalProjetsDashboardLecture($this->connexion());
        $filtres = FiltresProjets::depuis(null, null, null, null);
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
        self::assertSame(3 * 5, $requetes, 'Trois requêtes par lecture (projets, personnes, prochains jalons).');
        self::assertLessThan(200, $duree, 'Budget de 200 ms sur 100 000 lignes de temps.');
    }

    /** Sprint 8, audit technique : un filtre restreint aussi le coût du temps, qui ne parcourt plus toute la table `temps`. */
    #[Group('performance')]
    public function testUnFiltreNeParcourtPasToutLeTemps(): void
    {
        $filtres = FiltresProjets::depuis(null, null, null, 'alex-cp');
        $jour = new \DateTimeImmutable('2026-12-28');

        $plan = $this->connexion()->fetchOne('EXPLAIN (FORMAT JSON) ' . RequeteProjetsDashboard::SQL, FiltreProjetsDashboard::parametres($filtres, $jour));

        self::assertIsString($plan);
        self::assertSame(0, preg_match('/"Node Type":\s*"(?:Parallel )?Seq Scan"[^{}]*"Relation Name":\s*"temps"/', $plan), 'Aucun parcours séquentiel de la table temps : elle se lit par l\'index, projet par projet.');
        $lecture = new DbalProjetsDashboardLecture($this->connexion());
        self::assertCount(1, $lecture->lire($filtres, $jour)->projets);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
