<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\LigneTemps;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\NonSaisi;
use App\Projet\Domain\TempsNonSaisis;
use PHPUnit\Framework\TestCase;

// US-062 CA-3 : les jours d'affectation ferme sans temps sur une semaine passée sont signalés ; « non validés » n'est pas modélisé (écart admis).
final class TempsNonSaisisTest extends TestCase
{
    private const string COURANT = '2026-12-28';

    public function testTroisJoursAffectesFermesSansAucunTempsSontNonSaisis(): void
    {
        $nonSaisis = TempsNonSaisis::depuis([$this->affectation('c1', '2026-12-21', '3')], [], new \DateTimeImmutable(self::COURANT));

        self::assertCount(1, $nonSaisis);
        self::assertSame(['c1', '2026-12-21', 300], [$nonSaisis[0]->personneId, $nonSaisis[0]->semaine->format('Y-m-d'), $nonSaisis[0]->jours]);
    }

    public function testLeManqueEstLaDifferenceAvecLesTempsDeLaPersonneCetteSemaineLa(): void
    {
        $nonSaisis = TempsNonSaisis::depuis(
            [$this->affectation('c1', '2026-12-21', '5'), $this->affectation('c2', '2026-12-21', '2')],
            [new LigneTemps('c1', 'Julie Aubin', null, 'Lot A', new \DateTimeImmutable('2026-12-21'), 350), new LigneTemps('c1', 'Julie Aubin', null, 'Lot B', new \DateTimeImmutable('2026-12-21'), 50), new LigneTemps('c2', 'Paul', null, null, new \DateTimeImmutable('2026-12-21'), 200)],
            new \DateTimeImmutable(self::COURANT),
        );

        self::assertSame([['c1', 100]], array_map(static fn(NonSaisi $n): array => [$n->personneId, $n->jours], $nonSaisis));
    }

    public function testLesTempsAuDelaDesJoursAffectesNeFontAucunManque(): void
    {
        $nonSaisis = TempsNonSaisis::depuis([$this->affectation('c1', '2026-12-21', '2')], [new LigneTemps('c1', 'Julie Aubin', null, null, new \DateTimeImmutable('2026-12-21'), 500)], new \DateTimeImmutable(self::COURANT));

        self::assertSame([], $nonSaisis);
    }

    public function testLaSemaineEnCoursEtLesSemainesAVenirNeSontPasEncoreAttendues(): void
    {
        $nonSaisis = TempsNonSaisis::depuis([$this->affectation('c1', self::COURANT, '5'), $this->affectation('c1', '2027-01-04', '5')], [], new \DateTimeImmutable(self::COURANT));

        self::assertSame([], $nonSaisis);
    }

    public function testLesAffectationsProvisoiresNeSontPasAttendues(): void
    {
        $provisoire = new AffectationSemaine('p1', 'c1', 'Julie Aubin', 'dev_back', new \DateTimeImmutable('2026-12-21'), '5', NatureAffectation::Provisoire);

        self::assertSame([], TempsNonSaisis::depuis([$provisoire], [], new \DateTimeImmutable(self::COURANT)));
    }

    public function testDeuxAffectationsDeLaMemePersonneLaMemeSemaineSAdditionnent(): void
    {
        $nonSaisis = TempsNonSaisis::depuis([$this->affectation('c1', '2026-12-21', '2'), $this->affectation('c1', '2026-12-21', '1.5')], [], new \DateTimeImmutable(self::COURANT));

        self::assertSame([350], array_map(static fn(NonSaisi $n): int => $n->jours, $nonSaisis));
    }

    private function affectation(string $personne, string $lundi, string $jours): AffectationSemaine
    {
        return new AffectationSemaine('p1', $personne, 'Julie Aubin', 'dev_back', new \DateTimeImmutable($lundi), $jours, NatureAffectation::Ferme);
    }
}
