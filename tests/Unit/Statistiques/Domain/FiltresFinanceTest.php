<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\PeriodeFinance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-048 : listes fermées de l'écran Finance (période, client, type) et mois de chaque période.
final class FiltresFinanceTest extends TestCase
{
    private const string CLIENT = '0198f6f2-8d6c-7a6b-9c5e-1f2a3b4c5d6e';

    public function testSansParametreLaPeriodeEstLesDouzeDerniersMoisSansClientNiType(): void
    {
        $filtres = FiltresFinance::depuis(null, null, null);

        self::assertSame([PeriodeFinance::DouzeMois, null, null], [$filtres->periode, $filtres->client, $filtres->type]);
    }

    public function testDesValeursVidesSontDesFiltresAbsents(): void
    {
        $filtres = FiltresFinance::depuis('', '', '');

        self::assertSame([PeriodeFinance::DouzeMois, null, null], [$filtres->periode, $filtres->client, $filtres->type]);
    }

    public function testLesValeursConnuesSontRetenues(): void
    {
        $filtres = FiltresFinance::depuis('trimestre', self::CLIENT, 'regie');

        self::assertSame([PeriodeFinance::Trimestre, self::CLIENT, 'regie'], [$filtres->periode, $filtres->client, $filtres->type]);
    }

    /** @return iterable<string, array{?string, ?string, ?string}> */
    public static function refus(): iterable
    {
        yield 'période inconnue' => ['siecle', null, null];
        yield 'client qui n\'est pas un identifiant' => [null, '1; DROP TABLE client', null];
        yield 'type inconnu' => [null, null, 'tma'];
    }

    #[DataProvider('refus')]
    public function testUneValeurHorsDeLaListeEstRefusee(?string $periode, ?string $client, ?string $type): void
    {
        $this->expectException(\InvalidArgumentException::class);

        FiltresFinance::depuis($periode, $client, $type);
    }

    public function testLesDouzeDerniersMoisFinissentAuMoisCourant(): void
    {
        $mois = PeriodeFinance::DouzeMois->mois(new \DateTimeImmutable('2027-02-15'));

        self::assertCount(12, $mois);
        self::assertSame(['2026-03', '2027-02'], [$mois[0]->cle(), $mois[11]->cle()]);
        self::assertSame('2027-02-15', $mois[11]->fin->format('Y-m-d'));
    }

    public function testLAnneeCommenceEnJanvierEtLeTrimestreAuPremierMoisDuTrimestreCivil(): void
    {
        $aujourdhui = new \DateTimeImmutable('2026-11-20');

        self::assertSame('2026-01', PeriodeFinance::Annee->mois($aujourdhui)[0]->cle());
        self::assertCount(11, PeriodeFinance::Annee->mois($aujourdhui));
        self::assertSame(['2026-10', '2026-11'], array_map(static fn($m): string => $m->cle(), PeriodeFinance::Trimestre->mois($aujourdhui)));
    }
}
