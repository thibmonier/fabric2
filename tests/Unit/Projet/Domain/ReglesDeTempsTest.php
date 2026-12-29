<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\FaitsProjet;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleResteAFaireAncien;
use App\Projet\Domain\RegleSansPointHebdo;
use App\Projet\Domain\SeuilsRegle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-016 : point hebdomadaire manquant et reste à faire non actualisé ; jamais d'alerte sans donnée de référence.
final class ReglesDeTempsTest extends TestCase
{
    /** @return iterable<string, array{bool, bool, int, ?NiveauAlerte}> point suivi, point de la semaine, jours depuis lundi */
    public static function points(): iterable
    {
        yield 'point de la semaine saisi' => [true, true, 6, null];
        yield 'encore dans le délai (mercredi)' => [true, false, 2, null];
        yield 'jeudi sans point : à surveiller' => [true, false, 3, NiveauAlerte::Orange];
        yield 'dimanche sans point : à surveiller' => [true, false, 6, NiveauAlerte::Orange];
        yield 'jamais de point : aucune référence, aucune alerte' => [false, false, 6, null];
    }

    #[DataProvider('points')]
    public function testLePointManquantApresLeDelai(bool $suivi, bool $pointSemaine, int $joursDepuisLundi, ?NiveauAlerte $niveau): void
    {
        $resultat = (new RegleSansPointHebdo())->evaluer(new FaitsProjet(null, null, null, $pointSemaine, $suivi, $joursDepuisLundi, null), new SeuilsRegle(300, null));

        self::assertSame($niveau, $resultat?->niveau);
    }

    /** @return iterable<string, array{?int, ?NiveauAlerte}> */
    public static function restesAFaire(): iterable
    {
        yield 'jamais saisi : aucune référence' => [null, null];
        yield 'saisi hier' => [1, null];
        yield '13 jours' => [13, null];
        yield '14 jours : à surveiller' => [14, NiveauAlerte::Orange];
        yield '27 jours' => [27, NiveauAlerte::Orange];
        yield '28 jours : critique' => [28, NiveauAlerte::Rouge];
    }

    #[DataProvider('restesAFaire')]
    public function testLeResteAFaireAncien(?int $jours, ?NiveauAlerte $niveau): void
    {
        $resultat = (new RegleResteAFaireAncien())->evaluer(new FaitsProjet(null, null, null, false, false, 0, $jours), new SeuilsRegle(1400, 2800));

        self::assertSame($niveau, $resultat?->niveau);
    }

    public function testLesAlertesDisentLeNombreDeJours(): void
    {
        $point = (new RegleSansPointHebdo())->evaluer(new FaitsProjet(null, null, null, false, true, 4, null), new SeuilsRegle(300, null));
        $reste = (new RegleResteAFaireAncien())->evaluer(new FaitsProjet(null, null, null, false, false, 0, 20), new SeuilsRegle(1400, 2800));

        self::assertSame(['point_hebdo_manquant', '4.00', '3.00', 'jours'], [$point?->regle, $point?->valeur, $point?->seuil, $point?->unite]);
        self::assertSame(['reste_a_faire_ancien', '20.00', '14.00', 'jours'], [$reste?->regle, $reste?->valeur, $reste?->seuil, $reste?->unite]);
    }
}
