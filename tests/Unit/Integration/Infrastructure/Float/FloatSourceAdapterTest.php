<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\AllocationFloat;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Float\FloatSourceAdapter;
use PHPUnit\Framework\TestCase;

// US-024 : les allocations Float deviennent des lignes du format commun « affectations » (une par semaine).
final class FloatSourceAdapterTest extends TestCase
{
    public function testUneAllocationDUneSemaineDonneUneLigneAuFormatCommun(): void
    {
        $lignes = $this->lire([new AllocationFloat('F1', '7', '3', '2027-01-04', '2027-01-08', 4.0, true)]);

        self::assertEquals(
            [new LigneImport(2, ['cle_source' => 'F1-2027-01-04', 'collaborateur' => '7', 'projet' => '3', 'semaine' => '2027-01-04', 'jours' => '2.50', 'nature' => 'ferme'])],
            $lignes,
        );
    }

    public function testUneAllocationSurDeuxSemainesDonneUneLigneParSemaine(): void
    {
        $lignes = $this->lire([new AllocationFloat('F1', '7', '3', '2027-01-06', '2027-01-13', 8.0, true)]);

        self::assertSame(['2027-01-04', '2027-01-11'], array_map(static fn(LigneImport $l): string => $l->valeur('semaine'), $lignes));
        self::assertSame(['3.00', '3.00'], array_map(static fn(LigneImport $l): string => $l->valeur('jours'), $lignes));
        self::assertSame([2, 3], array_map(static fn(LigneImport $l): int => $l->numero, $lignes));
    }

    public function testLesWeekEndsNeCompterPas(): void
    {
        self::assertSame([], $this->lire([new AllocationFloat('F1', '7', '3', '2027-01-09', '2027-01-10', 8.0, true)]));
    }

    public function testUneAllocationProvisoireDevientProvisoire(): void
    {
        $lignes = $this->lire([new AllocationFloat('F1', '7', '3', '2027-01-04', '2027-01-04', 8.0, false)]);

        self::assertSame('provisoire', $lignes[0]->valeur('nature'));
        self::assertSame('1.00', $lignes[0]->valeur('jours'));
    }

    public function testUneDateIllisibleRejetteLeLot(): void
    {
        $this->expectException(FichierInvalide::class);
        $this->lire([new AllocationFloat('F1', '7', '3', 'demain', '2027-01-04', 8.0, true)]);
    }

    public function testSeulesLesAffectationsSeLisentDepuisFloat(): void
    {
        $this->expectException(FichierInvalide::class);
        $this->adapter([])->verifier('float://api', TypeObjet::Projets);
    }

    /**
     * @param list<AllocationFloat> $allocations
     *
     * @return list<LigneImport>
     */
    private function lire(array $allocations): array
    {
        return iterator_to_array($this->adapter($allocations)->lire('float://api', 'float_api', TypeObjet::Affectations)->lignes, false);
    }

    /** @param list<AllocationFloat> $allocations */
    private function adapter(array $allocations): FloatSourceAdapter
    {
        return new FloatSourceAdapter(new class($allocations) implements AffectationsFloat {
            /** @param list<AllocationFloat> $allocations */
            public function __construct(private readonly array $allocations) {}

            public function allocations(): iterable
            {
                return $this->allocations;
            }
        });
    }
}
