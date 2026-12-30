<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain\Ia;

use App\Projet\Domain\Ia\PlafondAppelsIa;
use App\Projet\Domain\Ia\PlafondIaAtteint;
use PHPUnit\Framework\TestCase;

// US-025 CA-5 : vingt appels par jour et par profil.
final class PlafondAppelsIaTest extends TestCase
{
    public function testSousLePlafondOnPeutAppeler(): void
    {
        PlafondAppelsIa::exigerSousLePlafond(19);

        $this->expectNotToPerformAssertions();
    }

    public function testAuPlafondEtAuDelaLAppelEstRefuse(): void
    {
        foreach ([20, 21] as $appels) {
            try {
                PlafondAppelsIa::exigerSousLePlafond($appels);
                self::fail('Le plafond devait refuser ' . $appels . ' appels.');
            } catch (PlafondIaAtteint $erreur) {
                self::assertStringContainsString('20', $erreur->getMessage());
            }
        }
    }
}
