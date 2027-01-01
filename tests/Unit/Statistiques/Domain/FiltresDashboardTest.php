<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\FiltreAffectations;
use App\Statistiques\Domain\FiltresDashboard;
use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\FiltresProjets;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-058 (TASK-442) : un seul endroit valide client, type et chef de projet pour les trois dashboards ; listes fermées, valeur vide = aucun filtre.
final class FiltresDashboardTest extends TestCase
{
    private const string CLIENT = '0198f6f2-8d6c-7a6b-9c5e-1f2a3b4c5d6e';

    public function testUneValeurVideOuAbsenteEstAucunFiltre(): void
    {
        self::assertNull(FiltresDashboard::client(''));
        self::assertNull(FiltresDashboard::type(null));
        self::assertNull(FiltresDashboard::chefProjet(''));
    }

    public function testLesValeursConnuesSontRetenues(): void
    {
        self::assertSame(self::CLIENT, FiltresDashboard::client(self::CLIENT));
        self::assertSame('regie', FiltresDashboard::type('regie'));
        self::assertSame('camille-cp', FiltresDashboard::chefProjet('camille-cp'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function refus(): iterable
    {
        yield 'client hors identifiant' => ['client', '1; DROP TABLE client'];
        yield 'type hors liste' => ['type', 'tma'];
        yield 'chef hors code' => ['chefProjet', "camille'; --"];
    }

    #[DataProvider('refus')]
    public function testUneValeurHorsDeSaListeEstRefusee(string $filtre, string $valeur): void
    {
        $this->expectException(\InvalidArgumentException::class);

        FiltresDashboard::{$filtre}($valeur);
    }

    public function testLeChefDeProjetFiltreLAEcranFinanceEtLeFiltreActifLeDit(): void
    {
        $filtres = FiltresFinance::depuis('trimestre', null, null, 'alex-cp');

        self::assertSame('alex-cp', $filtres->chefProjet);
        self::assertTrue($filtres->estActif());
        self::assertFalse(FiltresFinance::depuis(null, null, null)->estActif());
        self::assertSame('alex-cp', FiltresProjets::depuis(null, null, null, 'alex-cp')->chefProjet);
    }

    public function testUnChefDeProjetInconnuEstRefuseSurFinance(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        FiltresFinance::depuis(null, null, null, "x'; --");
    }

    public function testLeFiltreDAffectationsPorteLeClientEtLeTypeDesProjets(): void
    {
        $filtre = FiltreAffectations::depuis(self::CLIENT, 'forfait');

        self::assertSame([self::CLIENT, 'forfait', true], [$filtre->client, $filtre->type, $filtre->estActif()]);
        self::assertFalse(FiltreAffectations::depuis('', null)->estActif());
    }

    public function testLeFiltreDAffectationsRefuseUneValeurInconnue(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        FiltreAffectations::depuis(null, 'tma');
    }
}
