<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Domain;

use App\Integration\Domain\EcartEntreSources;
use App\Integration\Domain\FamilleEcart;
use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\LigneTemps;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\TempsNonSaisis;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-069 (FR-056) : deux écarts entre Float (planifié ferme) et Everwin (temps), au-delà de 0,5 j, sur les 8 semaines passées.
final class EcartEntreSourcesTest extends TestCase
{
    private const string COURANT = '2026-12-28';
    private const int TOLERANCE = 50;

    /** @return iterable<string, array{int, int, ?FamilleEcart, int}> planifié, saisi (centièmes), famille attendue, écart attendu */
    public static function bornes(): iterable
    {
        yield 'planifié sans aucun temps (CA-1 : 3 j, 0 j)' => [300, 0, FamilleEcart::PlanifieSansTemps, 300];
        yield 'temps sans affectation (CA-2 : 2 j, 0 j)' => [0, 200, FamilleEcart::TempsSansAffectation, 200];
        yield 'sous la tolérance : 0,25 j (CA-3)' => [25, 0, null, 0];
        yield 'à la tolérance exacte : 0,5 j, ignoré' => [50, 0, null, 0];
        yield 'juste au-dessus : 0,51 j' => [51, 0, FamilleEcart::PlanifieSansTemps, 51];
        yield 'temps à 0,5 j près, ignoré' => [0, 50, null, 0];
        yield 'temps 0,51 j au-dessus du planifié' => [100, 151, FamilleEcart::TempsSansAffectation, 51];
        yield 'planifié partiel : 4 j planifiés, 2 j saisis' => [400, 200, FamilleEcart::PlanifieSansTemps, 200];
        yield 'concordance exacte' => [300, 300, null, 0];
    }

    #[DataProvider('bornes')]
    public function testLaToleranceSeLitAuxBornes(int $planifie, int $saisi, ?FamilleEcart $famille, int $ecart): void
    {
        $resultat = EcartEntreSources::evaluer('c1', 'p1', new \DateTimeImmutable('2026-12-21'), $planifie, $saisi, self::TOLERANCE, new \DateTimeImmutable(self::COURANT));

        self::assertSame($famille, $resultat?->famille);
        self::assertSame($ecart, $resultat?->ecart() ?? 0);
    }

    public function testLaSemaineCouranteEtCellesAVenirNeSontPasAttendues(): void
    {
        foreach (['2026-12-28', '2027-01-04'] as $semaine) {
            self::assertNull(EcartEntreSources::evaluer('c1', 'p1', new \DateTimeImmutable($semaine), 500, 0, self::TOLERANCE, new \DateTimeImmutable(self::COURANT)), $semaine);
        }
    }

    public function testLaFenetreCouvreLesHuitDernieresSemainesPasseesSansLaSemaineCourante(): void
    {
        // Le lundi 28/12 est celui de la semaine courante : la fenêtre va du 02/11 au 21/12 (8 lundis).
        self::assertNotNull(EcartEntreSources::evaluer('c1', 'p1', new \DateTimeImmutable('2026-11-02'), 500, 0, self::TOLERANCE, new \DateTimeImmutable(self::COURANT)));
        self::assertNull(EcartEntreSources::evaluer('c1', 'p1', new \DateTimeImmutable('2026-10-26'), 500, 0, self::TOLERANCE, new \DateTimeImmutable(self::COURANT)));
        [$du, $au] = EcartEntreSources::fenetre(new \DateTimeImmutable('2026-12-30 10:00'));
        self::assertSame(['2026-11-02', '2026-12-21'], [$du->format('Y-m-d'), $au->format('Y-m-d')]);
    }

    public function testLeLundiDUnJourEstCeluiDeSaSemaine(): void
    {
        self::assertSame('2026-12-28', EcartEntreSources::lundi(new \DateTimeImmutable('2027-01-03 23:00'))->format('Y-m-d'));
        self::assertSame('2026-12-28', EcartEntreSources::lundi(new \DateTimeImmutable('2026-12-28'))->format('Y-m-d'));
    }

    /** CA-6 : les jours « planifiés sans temps » sont les « ◆ j non saisis » du détail des temps (US-062). */
    public function testLesJoursPlanifiesSansTempsSontLesJoursNonSaisisDuDetailDesTemps(): void
    {
        $lundi = new \DateTimeImmutable('2026-12-21');
        $nonSaisis = TempsNonSaisis::depuis(
            [new AffectationSemaine('p1', 'c1', 'Inès', 'dev', $lundi, '4', NatureAffectation::Ferme)],
            [new LigneTemps('c1', 'Inès', 'dev', null, $lundi, 150)],
            new \DateTimeImmutable(self::COURANT),
        );

        $ecart = EcartEntreSources::evaluer('c1', 'p1', $lundi, 400, 150, self::TOLERANCE, new \DateTimeImmutable(self::COURANT));

        self::assertSame($nonSaisis[0]->jours, $ecart?->ecart());
        self::assertSame(FamilleEcart::PlanifieSansTemps, $ecart->famille);
    }
}
