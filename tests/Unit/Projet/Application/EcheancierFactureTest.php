<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Echeancier\Echeancier;
use PHPUnit\Framework\TestCase;

// US-040 CA-3 : l'indicateur « Facturé » donne le montant facturé et sa part du contrat ; masqué, ni euro ni part.
final class EcheancierFactureTest extends TestCase
{
    public function testLaPartFactureeEstLeFactureRapporteAuMontantDuContrat(): void
    {
        $echeancier = new Echeancier([], null, '204800.00', '122880.00', '61440.00');

        self::assertSame('60.00', $echeancier->partDuContrat('204800.00'));
    }

    public function testSansEcheanceLaPartEstNulleEtNonZero(): void
    {
        self::assertNull((new Echeancier([], null, null, null, null))->partDuContrat('204800.00'));
    }

    public function testUnContratNulOuInconnuNeDonneAucunePart(): void
    {
        $echeancier = new Echeancier([], null, '10.00', '10.00', '0.00');

        self::assertNull($echeancier->partDuContrat('0.00'));
        self::assertNull($echeancier->partDuContrat(null));
    }

    public function testMasqueeLaPartDisparaitAvecLesMontants(): void
    {
        $masque = (new Echeancier([], null, '204800.00', '122880.00', '61440.00'))->masquer('Marge masquée.');

        self::assertNull($masque->partDuContrat('204800.00'));
        self::assertNull($masque->montantFacture);
    }
}
