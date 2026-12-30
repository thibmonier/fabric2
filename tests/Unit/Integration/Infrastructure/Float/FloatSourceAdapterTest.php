<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\AllocationFloat;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\FloatIndisponible;
use App\Integration\Domain\JetonFloatRefuse;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\Regle;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Float\FloatSourceAdapter;
use App\Tests\Support\Integration\HorlogeFixe;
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
        }, new HorlogeFixe(), $journal);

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
        }, new HorlogeFixe());

        $this->expectException(FichierInvalide::class);
        iterator_to_array($adapter->lire('float://api', 'float_api', TypeObjet::Affectations)->lignes, false);
    }

    // Technique 2 : Float est lu en entier avant que l'import n'ouvre sa transaction (lire() précède Transaction::dans()).
    public function testFloatEstLuAvantQueLeLotNeSoitParcouru(): void
    {
        $port = new class implements AffectationsFloat {
            public int $appels = 0;

            public function allocations(): iterable
            {
                ++$this->appels;

                return [new AllocationFloat('F1', '7', '3', '2027-01-04', '2027-01-04', 8.0, true)];
            }
        };

        $lot = (new FloatSourceAdapter($port, new HorlogeFixe()))->lire('float://api', 'float_api', TypeObjet::Affectations);

        self::assertSame(1, $port->appels);
        self::assertCount(1, iterator_to_array($lot->lignes, false));
    }

    public function testUnEchecDeFloatRejetteLImportDesLaLecture(): void
    {
        $adapter = new FloatSourceAdapter(new class implements AffectationsFloat {
            public function allocations(): iterable
            {
                throw FloatIndisponible::injoignable();
            }
        }, new HorlogeFixe());

        $this->expectException(FichierInvalide::class);
        $adapter->lire('float://api', 'float_api', TypeObjet::Affectations);
    }

    // Sécurité 7 : une allocation aberrante devient UNE anomalie (ligne refusée par le validateur), jamais une boucle jour par jour.
    /** @return iterable<string, array{string, string}> */
    public static function allocationsAberrantes(): iterable
    {
        yield 'fin en 9999' => ['2027-01-04', '9999-12-31'];
        yield 'fin avant début' => ['2027-01-11', '2027-01-04'];
        yield 'plus de deux ans' => ['2027-01-04', '2029-06-01'];
        yield 'début trop ancien' => ['2019-01-07', '2019-01-11'];
        yield 'début trop lointain' => ['2035-01-03', '2035-01-05'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('allocationsAberrantes')]
    public function testUneAllocationHorsFenetreDonneUneAnomalieSansBoucler(string $debut, string $fin): void
    {
        $debutMesure = microtime(true);
        $lignes = $this->lire([new AllocationFloat('F1', '7', '3', $debut, $fin, 8.0, true)]);

        self::assertLessThan(1.0, microtime(true) - $debutMesure);
        self::assertCount(1, $lignes);
        self::assertStringStartsWith('F1-', $lignes[0]->valeur('cle_source'));
        $this->expectException(\InvalidArgumentException::class);
        Regle::Jours->controler($lignes[0]->valeur('jours'));
    }

    public function testUneAllocationDeDeuxAnsExactsResteAcceptee(): void
    {
        $lignes = $this->lire([new AllocationFloat('F1', '7', '3', '2027-01-04', '2028-12-31', 8.0, true)]);

        self::assertGreaterThan(100, \count($lignes));
        Regle::Jours->controler($lignes[0]->valeur('jours'));
    }

    public function testUnVolumeDeLignesDemesureRejetteLImport(): void
    {
        $allocations = [];
        for ($i = 0; $i < 3000; ++$i) {
            $allocations[] = new AllocationFloat('F' . $i, '7', '3', '2027-01-04', '2028-12-29', 8.0, true);
        }

        $this->expectException(FichierInvalide::class);
        $this->lire($allocations);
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
        }, new HorlogeFixe());
    }
}
