<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Domain;

use App\Integration\Domain\TypeObjet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TypeObjetTest extends TestCase
{
    public function testChaqueTypeCommenceParLaCleSource(): void
    {
        foreach (TypeObjet::cases() as $type) {
            self::assertSame('cle_source', $type->entetes()[0], $type->value);
            self::assertGreaterThan(1, \count($type->entetes()), $type->value);
        }
    }

    public function testLesEnTetesDesTempsSontCeuxDuFormatCommun(): void
    {
        self::assertSame(
            ['cle_source', 'collaborateur', 'projet', 'lot', 'jour', 'jours', 'facturable'],
            TypeObjet::Temps->entetes(),
        );
    }

    #[DataProvider('valeursConnues')]
    public function testLeTypeSeRetrouveParSaValeur(string $valeur, ?TypeObjet $attendu): void
    {
        self::assertSame($attendu, TypeObjet::tryFrom($valeur));
    }

    /** @return iterable<string, array{string, ?TypeObjet}> */
    public static function valeursConnues(): iterable
    {
        yield 'projets' => ['projets', TypeObjet::Projets];
        yield 'inconnu' => ['factures', null];
    }

    public function testLeLibelleEstAffichable(): void
    {
        self::assertSame('Projets', TypeObjet::Projets->libelle());
        self::assertSame('Temps', TypeObjet::Temps->libelle());
    }
}
