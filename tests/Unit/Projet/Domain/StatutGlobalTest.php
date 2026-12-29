<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\Axe;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\SeuilCritique;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutGlobal;
use App\Projet\Domain\Tendance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-012 : statut global justifié (CA-2, CA-3, CA-4) et rouge imposé par le seuil critique (CA-5).
final class StatutGlobalTest extends TestCase
{
    public function testTousLesAxesVertsEtStatutVertNeDemandentAucuneJustification(): void
    {
        $statut = StatutGlobal::evaluer(Statut::Vert, null, self::cotations(Statut::Vert), false);

        self::assertSame(Statut::Vert, $statut->saisi);
        self::assertSame(Statut::Vert, $statut->affiche);
        self::assertNull($statut->justification);
    }

    public function testUnStatutAuMoinsAussiGraveQueLePireAxeNeDemandeAucuneJustification(): void
    {
        self::assertSame(Statut::Rouge, StatutGlobal::evaluer(Statut::Rouge, null, self::cotations(Statut::Vert, Statut::Rouge), false)->affiche);
        self::assertSame(Statut::Rouge, StatutGlobal::evaluer(Statut::Rouge, null, self::cotations(Statut::Orange), false)->affiche);
    }

    public function testUnStatutPlusFavorableQueLePireAxeAvecJustificationEstAccepte(): void
    {
        $statut = StatutGlobal::evaluer(Statut::Orange, '  Axe rouge traité cette semaine  ', self::cotations(Statut::Vert, Statut::Rouge), false);

        self::assertSame(Statut::Orange, $statut->affiche);
        self::assertSame('Axe rouge traité cette semaine', $statut->justification);
    }

    /** @return iterable<string, array{?string}> */
    public static function justificationsAbsentes(): iterable
    {
        yield 'absente' => [null];
        yield 'vide' => [''];
        yield 'blanche' => ["  \n "];
    }

    #[DataProvider('justificationsAbsentes')]
    public function testUnStatutPlusFavorableQueLePireAxeSansJustificationEstRefuseSurLeChampJustification(?string $justification): void
    {
        try {
            StatutGlobal::evaluer(Statut::Orange, $justification, self::cotations(Statut::Vert, Statut::Rouge), false);
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('justification', $erreur->champ);
        }
    }

    public function testUneJustificationTropLongueEstRefusee(): void
    {
        $this->expectException(PointHebdoInvalide::class);

        StatutGlobal::evaluer(Statut::Orange, str_repeat('a', StatutGlobal::JUSTIFICATION_MAX + 1), self::cotations(Statut::Rouge), false);
    }

    public function testLeSeuilCritiqueImposeLeRougeAffichePourUnStatutVertJustifie(): void
    {
        $statut = StatutGlobal::evaluer(Statut::Vert, 'Budget en cours de révision', self::cotations(Statut::Vert), true);

        self::assertSame(Statut::Vert, $statut->saisi);
        self::assertSame(Statut::Rouge, $statut->affiche);
        self::assertSame('Budget en cours de révision', $statut->justification);
    }

    public function testLeSeuilCritiqueExigeUneJustificationPourUnStatutMoinsGraveQueRouge(): void
    {
        $this->expectException(PointHebdoInvalide::class);

        StatutGlobal::evaluer(Statut::Vert, null, self::cotations(Statut::Vert), true);
    }

    public function testLeSeuilCritiqueNExigeRienPourUnStatutRouge(): void
    {
        self::assertSame(Statut::Rouge, StatutGlobal::evaluer(Statut::Rouge, null, self::cotations(Statut::Vert), true)->affiche);
    }

    public function testLaGraviteOrdonneLesStatuts(): void
    {
        self::assertLessThan(Statut::Orange->gravite(), Statut::Vert->gravite());
        self::assertLessThan(Statut::Rouge->gravite(), Statut::Orange->gravite());
    }

    /** @return iterable<string, array{string, ?string, bool}> */
    public static function seuils(): iterable
    {
        yield 'consommé au-dessus du budget révisé' => ['135.01', '135.00', true];
        yield 'consommé égal au budget' => ['135.00', '135.00', false];
        yield 'consommé sous le budget' => ['98.00', '135.00', false];
        yield 'sans budget, rien à comparer' => ['500.00', null, false];
        yield 'écriture sans zéros de queue' => ['136', '135.5', true];
    }

    #[DataProvider('seuils')]
    public function testLeSeuilEstFranchiQuandLeConsommeDepasseLeBudgetRevise(string $consomme, ?string $budget, bool $attendu): void
    {
        self::assertSame($attendu, SeuilCritique::franchi($consomme, $budget));
    }

    private static function cotations(Statut ...$niveaux): Cotations
    {
        $axes = Axe::cases();
        $cotations = [];
        foreach ($axes as $i => $axe) {
            $cotations[] = new Cotation($axe, $niveaux[$i] ?? $niveaux[0], Tendance::Stable);
        }

        return Cotations::depuis($cotations);
    }
}
