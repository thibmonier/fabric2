<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application\ChiffresBu;

use App\Acces\Domain\Role;
use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Application\ChiffresBu\Indicateurs\Tace;
use App\Statistiques\Application\ChiffresBu\RegistreIndicateurs;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ChiffresBuEnMemoire;
use App\Tests\Support\Statistiques\CiblesBuEnMemoire;
use App\Tests\Support\Statistiques\IndicateurFactice;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use PHPUnit\Framework\TestCase;

// US-049 CA-2 : un indicateur enregistré dans le registre apparaît dans le bloc, sans toucher le handler ni les autres indicateurs.
final class AjoutIndicateurTest extends TestCase
{
    public function testUnIndicateurEnregistreApparaitDansLeBlocALaPlaceQuIlDemande(): void
    {
        $registre = new RegistreIndicateurs([new IndicateurFactice(), new Tace()]);
        $handler = new ChiffresBuHandler(new ChiffresBuEnMemoire(), CiblesBuEnMemoire::parDefaut(), new MasquageEnMemoire(Role::Directeur), new HorlogeFixe(), $registre);

        $chiffres = $handler()->chiffres;

        self::assertSame(['tace', 'test'], array_map(static fn($c): string => $c->code, $chiffres));
        self::assertSame('Indicateur de test', $chiffres[1]->libelle);
        self::assertCount(6, $chiffres[1]->tendance);
    }

    public function testLOrdreDAffichageEstCeluiDeLaStrategieEtNonCeluiDEnregistrement(): void
    {
        $registre = new RegistreIndicateurs([new IndicateurFactice(), new Tace()]);

        self::assertSame(['tace', 'test'], array_map(static fn($i): string => $i->code(), $registre->tous()));
        self::assertSame('test', $registre->parCode('test')?->code());
        self::assertNull($registre->parCode('inconnu'));
    }
}
