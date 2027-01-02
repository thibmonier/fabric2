<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Presentation;

use App\Projet\Presentation\Web\OngletProjet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-064 CA-1 : les cinq onglets, dans l'ordre de la maquette, chacun à sa route ; l'onglet actif se déduit de la route.
final class OngletProjetTest extends TestCase
{
    public function testLesCinqOngletsSuiventLOrdreDeLaMaquette(): void
    {
        self::assertSame(
            ['Synthèse', 'Staffing', 'Temps', 'Point hebdomadaire', 'Échéancier'],
            array_map(static fn(OngletProjet $o): string => $o->libelle(), OngletProjet::cases()),
        );
    }

    /** @return iterable<string, array{OngletProjet, string}> */
    public static function routes(): iterable
    {
        yield 'synthèse' => [OngletProjet::Synthese, 'projet_voir'];
        yield 'staffing' => [OngletProjet::Staffing, 'projet_staffing'];
        yield 'temps' => [OngletProjet::Temps, 'projet_temps'];
        yield 'point hebdomadaire' => [OngletProjet::PointHebdomadaire, 'projet_point_hebdo'];
        yield 'échéancier' => [OngletProjet::Echeancier, 'projet_echeancier'];
    }

    #[DataProvider('routes')]
    public function testChaqueOngletALaRouteDeSaPageEtEnEstDeduit(OngletProjet $onglet, string $route): void
    {
        self::assertSame($route, $onglet->route());
        self::assertSame($onglet, OngletProjet::depuisRoute($route));
    }

    #[DataProvider('autresRoutes')]
    public function testUneRouteHorsOngletNeDonneAucunOngletActif(?string $route): void
    {
        self::assertNull(OngletProjet::depuisRoute($route));
    }

    /** @return iterable<string, array{string|null}> */
    public static function autresRoutes(): iterable
    {
        yield 'notes' => ['projet_notes'];
        yield 'reste à faire' => ['projet_reste_a_faire'];
        yield 'arbitrage' => ['projet_arbitrage'];
        yield 'sans route' => [null];
    }

    public function testSansDroitDeSaisieLePointHebdomadaireEstRetire(): void
    {
        self::assertNotContains(OngletProjet::PointHebdomadaire, OngletProjet::visibles(false));
        self::assertCount(5, OngletProjet::visibles(true));
    }
}
