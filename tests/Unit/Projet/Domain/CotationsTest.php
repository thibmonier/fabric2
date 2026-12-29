<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\Axe;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\Statut;
use App\Projet\Domain\Tendance;
use PHPUnit\Framework\TestCase;

// US-012 CA-1 : les quatre axes cotés avec leur tendance, valeurs connues seulement.
final class CotationsTest extends TestCase
{
    public function testLesQuatreAxesSontRequisEtLePireNiveauEstRetenu(): void
    {
        $cotations = Cotations::depuis([
            new Cotation(Axe::Delais, Statut::Vert, Tendance::Baisse),
            new Cotation(Axe::PerimetreQualite, Statut::Orange, Tendance::Stable),
            new Cotation(Axe::Budget, Statut::Rouge, Tendance::Hausse),
            new Cotation(Axe::RelationClient, Statut::Vert, Tendance::Stable),
        ]);

        self::assertSame(Statut::Rouge, $cotations->pire());
        self::assertCount(4, $cotations->toutes());
    }

    public function testUnAxeManquantEstRefuseSurLeChampCotations(): void
    {
        $this->expectRefus('cotations', [new Cotation(Axe::Delais, Statut::Vert, Tendance::Stable)]);
    }

    public function testUnAxeCoteDeuxFoisEstRefuse(): void
    {
        $this->expectRefus('cotations', [
            new Cotation(Axe::Delais, Statut::Vert, Tendance::Stable),
            new Cotation(Axe::Delais, Statut::Rouge, Tendance::Stable),
            new Cotation(Axe::Budget, Statut::Vert, Tendance::Stable),
            new Cotation(Axe::RelationClient, Statut::Vert, Tendance::Stable),
        ]);
    }

    public function testUneCotationSeConstruitDepuisDuTexteEtDesigneLeChampFautif(): void
    {
        $cotation = Cotation::depuis('perimetre_qualite', 'orange', 'baisse');
        self::assertSame([Axe::PerimetreQualite, Statut::Orange, Tendance::Baisse], [$cotation->axe, $cotation->niveau, $cotation->tendance]);

        foreach ([['inconnu', 'vert', 'stable', 'cotations'], ['budget', 'violet', 'stable', 'cotations.budget.niveau'], ['budget', 'vert', 'vers-le-haut', 'cotations.budget.tendance']] as [$axe, $niveau, $tendance, $champ]) {
            try {
                Cotation::depuis($axe, $niveau, $tendance);
                self::fail('Refus attendu.');
            } catch (PointHebdoInvalide $erreur) {
                self::assertSame($champ, $erreur->champ);
            }
        }
    }

    public function testLeStatutDepuisUnTexteInconnuDesigneLeChampDemande(): void
    {
        self::assertSame(Statut::Rouge, Statut::depuis('rouge', 'statutGlobal'));
        $this->expectException(PointHebdoInvalide::class);

        Statut::depuis('bleu', 'statutGlobal');
    }

    /** @param list<Cotation> $cotations */
    private function expectRefus(string $champ, array $cotations): void
    {
        try {
            Cotations::depuis($cotations);
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame($champ, $erreur->champ);
        }
    }
}
