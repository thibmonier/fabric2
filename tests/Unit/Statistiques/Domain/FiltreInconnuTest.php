<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\FiltreInconnu;
use App\Statistiques\Domain\FiltresDashboard;
use App\Statistiques\Domain\FiltresProjets;
use PHPUnit\Framework\TestCase;

// US-066 (TASK-496) : le message « Filtre ignoré » cite les libellés de la liste fermée, jamais les codes ; le message de l'API (422) reste celui d'avant.
final class FiltreInconnuTest extends TestCase
{
    public function testUneSanteInconnueCiteLesLibellesPourLEcranEtLesCodesPourLApi(): void
    {
        try {
            FiltresProjets::depuis('inconnue', null, null, null);
            self::fail('Une santé inconnue est refusée.');
        } catch (\InvalidArgumentException $erreur) {
            self::assertSame('Santé inconnue : critique, a_surveiller ou sous_controle attendu.', $erreur->getMessage());
            $ecran = FiltreInconnu::pourEcran($erreur);
            self::assertStringContainsString('Critique', $ecran);
            self::assertStringContainsString('À surveiller', $ecran);
            self::assertStringContainsString('Sous contrôle', $ecran);
            self::assertStringNotContainsString('a_surveiller', $ecran);
            self::assertStringNotContainsString('sous_controle', $ecran);
        }
    }

    public function testUnTypeInconnuCiteLesLibellesDesTypes(): void
    {
        try {
            FiltresDashboard::type('tma');
            self::fail('Un type inconnu est refusé.');
        } catch (\InvalidArgumentException $erreur) {
            $ecran = FiltreInconnu::pourEcran($erreur);
            self::assertStringContainsString('Forfait', $ecran);
            self::assertStringContainsString('Régie', $ecran);
            self::assertStringNotContainsString('regie', $ecran);
        }
    }

    public function testUneErreurSansLibelleGardeSonMessage(): void
    {
        self::assertSame('autre', FiltreInconnu::pourEcran(new \InvalidArgumentException('autre')));
    }
}
