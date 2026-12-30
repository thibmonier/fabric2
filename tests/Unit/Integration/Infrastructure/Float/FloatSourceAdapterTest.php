<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\AllocationFloat;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\FloatIndisponible;
use App\Integration\Domain\JetonFloatRefuse;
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

    // CA-5 : un jeton refusé rejette l'import (il ne reste pas « en cours ») et la cause est journalisée sans le jeton.
    public function testUnJetonRefuseRejetteLImportEtSeJournaliseSansLeJeton(): void
    {
        $journal = new class extends \Psr\Log\AbstractLogger {
            /** @var list<string> */
            public array $messages = [];

            public function log(mixed $level, string|\Stringable $message, array $context = []): void
            {
                $this->messages[] = (\is_string($level) ? $level : '') . ': ' . $message . json_encode($context);
            }
        };
        $adapter = new FloatSourceAdapter(new class implements AffectationsFloat {
            public function allocations(): iterable
            {
                throw JetonFloatRefuse::refuse();
            }
        }, $journal);

        try {
            iterator_to_array($adapter->lire('float://api', 'float_api', TypeObjet::Affectations)->lignes, false);
            self::fail('Le lot doit être rejeté.');
        } catch (FichierInvalide $erreur) {
            self::assertStringContainsString('float_api', $erreur->getMessage());
        }
        self::assertCount(1, $journal->messages);
        self::assertStringStartsWith('error: ', $journal->messages[0]);
    }

    public function testUneIndisponibiliteDeFloatRejetteAussiLImport(): void
    {
        $adapter = new FloatSourceAdapter(new class implements AffectationsFloat {
            public function allocations(): iterable
            {
                throw FloatIndisponible::statut(503);
            }
        });

        $this->expectException(FichierInvalide::class);
        iterator_to_array($adapter->lire('float://api', 'float_api', TypeObjet::Affectations)->lignes, false);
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
        return new FloatSourceAdapter(new class ($allocations) implements AffectationsFloat {
            /** @param list<AllocationFloat> $allocations */
            public function __construct(private readonly array $allocations) {}

            public function allocations(): iterable
            {
                return $this->allocations;
            }
        });
    }
}
