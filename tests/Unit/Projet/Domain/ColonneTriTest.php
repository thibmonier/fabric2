<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\ProjetConsomme;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ColonneTriTest extends TestCase
{
    #[DataProvider('valeurs')]
    public function testLaValeurDeLUrlDonneLaColonneOuLeNomParDefaut(?string $valeur, ColonneTri $attendue): void
    {
        self::assertSame($attendue, ColonneTri::depuis($valeur));
    }

    /** @return iterable<string, array{?string, ColonneTri}> */
    public static function valeurs(): iterable
    {
        yield 'absente' => [null, ColonneTri::Derive];
        yield 'vide' => ['', ColonneTri::Derive];
        yield 'inconnue' => ['n\'importe quoi', ColonneTri::Derive];
        yield 'dérive' => ['derive', ColonneTri::Derive];
        yield 'nom' => ['nom', ColonneTri::Nom];
        yield 'client' => ['client', ColonneTri::Client];
        yield 'consommé' => ['consomme', ColonneTri::Consomme];
    }

    public function testLeProjetExposeSonChefDeProjetPourLesDroits(): void
    {
        self::assertSame('camille-cp', (new ProjetConsomme('i', 'c', 'n', 'k', 'regie', 'camille-cp', '1.00'))->chefProjetCode());
    }
}
