<?php

declare(strict_types=1);

// Story: US-050

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\Statut;
use PHPUnit\Framework\TestCase;

final class StatutTest extends TestCase
{
    public function testLesNiveauxDAlerteDonnentLeStatutLePlusGrave(): void
    {
        self::assertSame(Statut::Vert, Statut::depuisNiveaux([]));
        self::assertSame(Statut::Orange, Statut::depuisNiveaux([NiveauAlerte::Orange, NiveauAlerte::Orange]));
        self::assertSame(Statut::Rouge, Statut::depuisNiveaux([NiveauAlerte::Orange, NiveauAlerte::Rouge]));
    }

    public function testLesLibellesEtGravitesSontStables(): void
    {
        self::assertSame(['Sous contrôle', 'À surveiller', 'Critique'], array_map(static fn(Statut $s): string => $s->libelle(), Statut::cases()));
        self::assertSame([0, 1, 2], array_map(static fn(Statut $s): int => $s->gravite(), Statut::cases()));
        self::assertSame(['vert', 'orange', 'rouge'], array_map(static fn(Statut $s): string => $s->value, Statut::cases()));
    }

    public function testUnTexteInconnuDesigneLeChampFautif(): void
    {
        self::assertSame(Statut::Orange, Statut::depuis('orange', 'statutGlobal'));
        try {
            Statut::depuis('bleu', 'cotations.budget.niveau');
            self::fail('Un statut inconnu doit être refusé.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('cotations.budget.niveau', $erreur->champ);
        }
    }
}
