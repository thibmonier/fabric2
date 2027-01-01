<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\MontantClient;
use App\Statistiques\Domain\PoidsClients;
use App\Statistiques\Domain\Quantite;
use PHPUnit\Framework\TestCase;

// US-048 : « N clients font X % de l'activité » : les cinq premiers clients par montant de contrats actifs et leur part cumulée.
final class PoidsClientsTest extends TestCase
{
    public function testLesCinqPremiersClientsSontClassesParPartEtLaPartCumuleeVientDesMontantsExacts(): void
    {
        // 17,4 + 12,6 + 11,4 + 10,4 + 9,4 = 61,2 % de 1 000 000 € ; le reste (38,8 %) est réparti sur cinq autres clients.
        $poids = PoidsClients::depuis($this->montants(['F' => '90000', 'E' => '94000', 'D' => '104000', 'C' => '114000', 'B' => '126000', 'A' => '174000', 'G' => '90000', 'H' => '90000', 'I' => '90000', 'J' => '28000']));

        self::assertSame(['A', 'B', 'C', 'D', 'E'], array_map(static fn($l): string => $l->nom, $poids->lignes));
        self::assertSame([17, 13, 11, 10, 9], array_map(static fn($l): int => $l->pourcent, $poids->lignes));
        self::assertSame(5, $poids->nombre);
        self::assertSame(61, $poids->partCumulee);
    }

    public function testMoinsDeCinqClientsLesMontreTousEtFontCentPourCent(): void
    {
        $poids = PoidsClients::depuis($this->montants(['A' => '75000', 'B' => '25000']));

        self::assertSame([75, 25], array_map(static fn($l): int => $l->pourcent, $poids->lignes));
        self::assertSame([2, 100], [$poids->nombre, $poids->partCumulee]);
    }

    public function testEgaliteDeMontantDepartageeParLeNom(): void
    {
        $poids = PoidsClients::depuis($this->montants(['Zeta' => '100', 'Alpha' => '100']));

        self::assertSame(['Alpha', 'Zeta'], array_map(static fn($l): string => $l->nom, $poids->lignes));
    }

    public function testSansContratActifRienNEstInventeNiPartNiTotal(): void
    {
        $poids = PoidsClients::depuis([]);

        self::assertTrue($poids->estVide());
        self::assertSame([], $poids->lignes);
        self::assertSame([0, 0], [$poids->nombre, $poids->partCumulee]);
    }

    /**
     * @param array<string, string> $parNom
     *
     * @return list<MontantClient>
     */
    private function montants(array $parNom): array
    {
        return array_map(static fn(string $nom, string $montant): MontantClient => new MontantClient($nom, Quantite::depuis($montant)), array_keys($parNom), $parNom);
    }
}
