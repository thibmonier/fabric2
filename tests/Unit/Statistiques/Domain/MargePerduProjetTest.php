<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\MargePerduProjet;
use App\Statistiques\Domain\Quantite;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-059 (TASK-503) : une seule règle de marge perdue d'un projet, partagée par l'accueil et Finance.
final class MargePerduProjetTest extends TestCase
{
    /** @return iterable<string, array{string, ?string, ?string, ?string}> */
    public static function cas(): iterable
    {
        yield 'marge à terminaison égale à la vendue' => ['100000.00', '35.00', '35.00', '0.00'];
        yield 'juste sous la vendue (un centième de point)' => ['100000.00', '35.00', '34.99', '10.00'];
        yield 'au-dessus de la vendue : jamais un gain' => ['100000.00', '30.00', '40.00', '0.00'];
        yield 'dix points perdus' => ['100000.00', '35.00', '25.00', '10000.00'];
        yield 'arrondi au centime' => ['333.33', '10.00', '9.99', '0.03'];
        yield 'marge vendue absente' => ['100000.00', null, '25.00', null];
        yield 'marge à terminaison absente' => ['100000.00', '35.00', null, null];
    }

    #[DataProvider('cas')]
    public function testLaMargePerdueEstLEcartAppliqueAuContratSeulementSousLaVendue(string $contrat, ?string $vendue, ?string $terminaison, ?string $attendu): void
    {
        $perdue = MargePerduProjet::euros(
            Quantite::depuis($contrat),
            null === $vendue ? null : Quantite::depuis($vendue),
            null === $terminaison ? null : Quantite::depuis($terminaison),
        );

        self::assertSame($attendu, $perdue?->enTexte());
    }
}
