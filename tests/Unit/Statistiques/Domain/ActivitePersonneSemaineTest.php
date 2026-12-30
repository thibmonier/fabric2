<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\ActivitePersonneSemaine;
use App\Statistiques\Domain\CategorieActivite;
use App\Statistiques\Domain\Quantite;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-019 : une personne facturable n'est que dans une catégorie par semaine.
final class ActivitePersonneSemaineTest extends TestCase
{
    #[DataProvider('cas')]
    public function testLaCategorieDeLaSemaine(string $capacite, string $ferme, string $provisoire, string $conges, CategorieActivite $attendue): void
    {
        $semaine = new ActivitePersonneSemaine(
            new \DateTimeImmutable('2027-01-25'),
            Quantite::depuis($capacite),
            Quantite::depuis($ferme),
            Quantite::depuis($provisoire),
            Quantite::depuis($conges),
        );

        self::assertSame($attendue, $semaine->categorie());
    }

    /** @return iterable<string, array{string, string, string, string, CategorieActivite}> */
    public static function cas(): iterable
    {
        yield 'ferme' => ['5', '5', '0', '0', CategorieActivite::Ferme];
        yield 'ferme partiel avec du provisoire : le ferme l\'emporte' => ['5', '2', '3', '0', CategorieActivite::Ferme];
        yield 'provisoire seul' => ['5', '0', '2.5', '0', CategorieActivite::Provisoire];
        yield 'rien' => ['5', '0', '0', '0', CategorieActivite::SansMission];
        yield 'congés de la semaine entière' => ['5', '0', '0', '5', CategorieActivite::Conges];
        yield 'congés qui l\'emportent sur une affectation' => ['5', '5', '0', '5', CategorieActivite::Conges];
        yield 'congés partiels sans mission : disponible, sans mission' => ['5', '0', '0', '2', CategorieActivite::SansMission];
        yield 'congés partiels avec une affectation' => ['5', '3', '0', '2', CategorieActivite::Ferme];
        yield 'capacité nulle : jamais en congés' => ['0', '0', '0', '0', CategorieActivite::SansMission];
    }
}
