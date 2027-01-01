<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\TempsDetailLecture;
use App\Tests\Support\CompteurRequetes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-062 : la lecture des temps par semaine, personne, profil et lot, et des affectations fermes de la période (CA-1 à CA-4), sur PostgreSQL réel.
final class TempsDetailLectureTest extends KernelTestCase
{
    use ResetDatabase;

    private TempsDetailLecture $lecture;
    private BaseProjets $base;
    private string $projet;

    protected function setUp(): void
    {
        $lecture = self::getContainer()->get(TempsDetailLecture::class);
        $this->lecture = $lecture;
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->projet = $this->base->creerProjet();
    }

    public function testLesTempsSontSommesParPersonneLotEtSemaine(): void
    {
        $julie = $this->base->creerCollaborateur('dev_back');
        $lotA = $this->base->creerLot($this->projet, '50', 'Lot A');
        $lotB = $this->base->creerLot($this->projet, '50', 'Lot B');
        $this->base->ajouterTempsDe($julie, $this->projet, $lotA, '2026-12-21', '1');
        $this->base->ajouterTempsDe($julie, $this->projet, $lotA, '2026-12-23', '1.5');
        $this->base->ajouterTempsDe($julie, $this->projet, $lotB, '2026-12-27', '0.5');
        $this->base->ajouterTempsDe($julie, $this->projet, $lotA, '2026-12-28', '2');

        $lecture = $this->lecture->lire($this->projet, new \DateTimeImmutable('2026-12-21'), new \DateTimeImmutable('2027-01-03'));

        $lignes = array_map(static fn($t): array => [$t->lot, $t->semaine->format('Y-m-d'), $t->jours, $t->profil, $t->personne !== ''], $lecture->temps);
        sort($lignes);
        self::assertSame([['Lot A', '2026-12-21', 250, 'dev_back', true], ['Lot A', '2026-12-28', 200, 'dev_back', true], ['Lot B', '2026-12-21', 50, 'dev_back', true]], $lignes);
    }

    public function testUnTempsSansLotEtUneAutrePeriodeOuUnAutreProjet(): void
    {
        $julie = $this->base->creerCollaborateur(null);
        $autre = $this->base->creerProjet();
        $this->base->ajouterTempsDe($julie, $this->projet, null, '2026-12-22', '1');
        $this->base->ajouterTempsDe($julie, $this->projet, null, '2026-12-14', '9');
        $this->base->ajouterTempsDe($julie, $autre, null, '2026-12-22', '7');

        $lecture = $this->lecture->lire($this->projet, new \DateTimeImmutable('2026-12-21'), new \DateTimeImmutable('2027-01-03'));

        self::assertCount(1, $lecture->temps);
        self::assertNull($lecture->temps[0]->lot);
        self::assertNull($lecture->temps[0]->profil);
        self::assertSame(100, $lecture->temps[0]->jours);
    }

    public function testSeulesLesAffectationsFermesDeLaPeriodeSontLues(): void
    {
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($this->projet, $julie, '2026-12-21', '3');
        $this->base->ajouterAffectation($this->projet, $julie, '2026-12-28', '2', 'provisoire');
        $this->base->ajouterAffectation($this->projet, $julie, '2026-12-14', '5');

        $lecture = $this->lecture->lire($this->projet, new \DateTimeImmutable('2026-12-21'), new \DateTimeImmutable('2027-01-03'));

        self::assertCount(1, $lecture->affectationsFermes);
        $a = $lecture->affectationsFermes[0];
        self::assertSame(['2026-12-21', '3.00', NatureAffectation::Ferme, 'dev_back', $julie], [$a->semaine->format('Y-m-d'), $a->jours, $a->nature, $a->profil, $a->collaborateurId]);
    }

    public function testUnProjetSansTempsDonneDesListesVidesEtUnIdentifiantInvalideAussi(): void
    {
        $vide = $this->lecture->lire($this->projet, new \DateTimeImmutable('2026-12-21'), new \DateTimeImmutable('2027-01-03'));
        $invalide = $this->lecture->lire('pas-un-uuid', new \DateTimeImmutable('2026-12-21'), new \DateTimeImmutable('2027-01-03'));

        self::assertSame([[], []], [$vide->temps, $vide->affectationsFermes]);
        self::assertSame([[], []], [$invalide->temps, $invalide->affectationsFermes]);
    }

    public function testDeuxRequetesSurLesTablesPlusUneLectureDesFichesNeDependentPasDuNombreDeLignes(): void
    {
        $lot = $this->base->creerLot($this->projet, '50');
        foreach (range(1, 6) as $i) {
            $personne = $this->base->creerCollaborateur('dev_back');
            $this->base->ajouterTempsDe($personne, $this->projet, $lot, '2026-12-22', (string) $i);
            $this->base->ajouterAffectation($this->projet, $personne, '2026-12-21', '3');
        }
        $compteur = self::getContainer()->get(CompteurRequetes::class);
        \assert($compteur instanceof CompteurRequetes);
        $compteur->remettreAZero();

        $this->lecture->lire($this->projet, new \DateTimeImmutable('2026-12-21'), new \DateTimeImmutable('2027-01-03'));

        self::assertSame(3, $compteur->nombre(), 'Temps, affectations fermes, puis les fiches des personnes (port du module Integration).');
    }

    #[Group('performance')]
    public function testCentMilleLignesDeTempsSeLisentEnMoinsDeDeuxCentsMillisecondes(): void
    {
        $connexion = self::getContainer()->get(Connection::class);
        $lot = $this->base->creerLot($this->projet, '50');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev_back'), $this->projet, $lot, '2026-12-22', '1');
        $connexion->executeStatement(
            "INSERT INTO temps (id, projet_id, lot_id, jour, jours, facturable, source_id, cle_source, collaborateur_id)
             SELECT gen_random_uuid(), :projet, :lot, DATE '2026-01-01' + (n % 360), 0.5, TRUE, (SELECT source_id FROM projet WHERE id = :projet), 'PERF-' || n, (SELECT id FROM collaborateur LIMIT 1)
             FROM generate_series(1, 100000) n",
            ['projet' => $this->projet, 'lot' => $lot],
        );
        $connexion->executeStatement('ANALYZE');
        $this->lecture->lire($this->projet, new \DateTimeImmutable('2026-10-05'), new \DateTimeImmutable('2026-12-27'));
        $duree = \INF;
        for ($essai = 0; $essai < 5; ++$essai) {
            $debut = microtime(true);
            $this->lecture->lire($this->projet, new \DateTimeImmutable('2026-10-05'), new \DateTimeImmutable('2026-12-27'));
            $duree = min($duree, (microtime(true) - $debut) * 1000);
        }

        self::assertLessThan(200, $duree, 'Budget de 200 ms sur 100 000 lignes de temps (index temps_projet_jour_idx).');
    }
}
