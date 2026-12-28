<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Domain;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\LotImport;
use App\Integration\Domain\TypeObjet;
use PHPUnit\Framework\TestCase;

final class LotImportTest extends TestCase
{
    public function testLesLignesSontDecoupeesEnPaquetsDeLaTailleDemandee(): void
    {
        $lot = new LotImport('csv_everwin', TypeObjet::Clients, $this->lignes(5));

        $tailles = array_map('count', iterator_to_array($lot->paquets(2), false));

        self::assertSame([2, 2, 1], $tailles);
    }

    public function testUnPaquetExactementPleinNEstPasSuiviDUnPaquetVide(): void
    {
        $lot = new LotImport('csv_everwin', TypeObjet::Clients, $this->lignes(4));

        self::assertCount(2, iterator_to_array($lot->paquets(2), false));
    }

    public function testUnLotSansLigneNeDonneAucunPaquet(): void
    {
        self::assertSame([], iterator_to_array((new LotImport('csv_everwin', TypeObjet::Clients, []))->paquets(500), false));
    }

    public function testLesPaquetsConserventLOrdreDesLignes(): void
    {
        $lot = new LotImport('csv_everwin', TypeObjet::Clients, $this->lignes(3));

        $numeros = [];
        foreach ($lot->paquets(2) as $paquet) {
            foreach ($paquet as $ligne) {
                $numeros[] = $ligne->numero;
            }
        }

        self::assertSame([2, 3, 4], $numeros);
    }

    /** @return \Generator<int, LigneImport> */
    private function lignes(int $nombre): \Generator
    {
        for ($i = 1; $i <= $nombre; ++$i) {
            yield new LigneImport($i + 1, ['cle_source' => 'K' . $i, 'nom' => 'Client ' . $i]);
        }
    }
}
