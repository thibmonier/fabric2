<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\Echeance;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\SeuilsEcheance;
use App\Projet\Domain\StatutEcheance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-009 : seuils de 5 jours (à surveiller) et 15 jours (critique) sur une échéance dépassée et non facturée.
final class RegleEcheanceNonFactureeTest extends TestCase
{
    private const string AUJOURDHUI = '2027-01-18';

    /** @return iterable<string, array{string, StatutEcheance, ?NiveauAlerte, int}> */
    public static function cas(): iterable
    {
        yield 'pas encore due' => ['2027-01-19', StatutEcheance::AFacturer, null, 0];
        yield 'due aujourd\'hui' => ['2027-01-18', StatutEcheance::AFacturer, null, 0];
        yield '4 jours : sous le seuil' => ['2027-01-14', StatutEcheance::AFacturer, null, 4];
        yield '5 jours : à surveiller' => ['2027-01-13', StatutEcheance::AFacturer, NiveauAlerte::Orange, 5];
        yield '6 jours : à surveiller (CA-2)' => ['2027-01-12', StatutEcheance::Prevue, NiveauAlerte::Orange, 6];
        yield '14 jours : encore à surveiller' => ['2027-01-04', StatutEcheance::AFacturer, NiveauAlerte::Orange, 14];
        yield '15 jours : critique' => ['2027-01-03', StatutEcheance::AFacturer, NiveauAlerte::Rouge, 15];
        yield '16 jours : critique (CA-3)' => ['2027-01-02', StatutEcheance::Prevue, NiveauAlerte::Rouge, 16];
        yield 'facturée dépassée : aucune alerte (CA-4)' => ['2026-12-01', StatutEcheance::Facturee, null, 0];
        yield 'encaissée dépassée : aucune alerte' => ['2026-12-01', StatutEcheance::Encaissee, null, 0];
    }

    #[DataProvider('cas')]
    public function testLeNiveauDependDuRetardEtDuStatut(string $datePrevue, StatutEcheance $statut, ?NiveauAlerte $niveau, int $retard): void
    {
        $regle = new RegleEcheanceNonFacturee(new SeuilsEcheance(5, 15));
        $echeance = $this->echeance($datePrevue, $statut);
        $maintenant = new \DateTimeImmutable(self::AUJOURDHUI . 'T23:30:00+01:00');

        self::assertSame($niveau, $regle->niveau($echeance, $maintenant));
        self::assertSame($retard, $regle->retardJours($echeance, $maintenant));
    }

    public function testLesSeuilsSontCeuxDeLaBaseEtNonDesConstantes(): void
    {
        $regle = new RegleEcheanceNonFacturee(new SeuilsEcheance(2, 3));

        self::assertSame(NiveauAlerte::Rouge, $regle->niveau($this->echeance('2027-01-15', StatutEcheance::AFacturer), new \DateTimeImmutable('2027-01-18T08:00:00+01:00')));
    }

    public function testLesSeuilsDoiventEtreCroissants(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SeuilsEcheance(15, 5);
    }

    public function testLeStatutSeLitDepuisLImportEtSeDitEnFrancais(): void
    {
        self::assertEquals(StatutEcheance::Encaissee, StatutEcheance::tryFrom('encaissee'));
        self::assertSame('À facturer', StatutEcheance::AFacturer->libelle());
        self::assertTrue(StatutEcheance::Facturee->estFacture());
        self::assertFalse(StatutEcheance::Prevue->estFacture());
        self::assertSame('À surveiller', NiveauAlerte::Orange->libelle());
        self::assertSame('Critique', NiveauAlerte::Rouge->libelle());
    }

    private function echeance(string $datePrevue, StatutEcheance $statut): Echeance
    {
        return new Echeance('e1', 'p1', 'Revue trimestrielle', new \DateTimeImmutable($datePrevue), '14400.00', $statut, StatutEcheance::AFacturer === $statut || StatutEcheance::Prevue === $statut ? null : new \DateTimeImmutable('2026-12-02'));
    }
}
