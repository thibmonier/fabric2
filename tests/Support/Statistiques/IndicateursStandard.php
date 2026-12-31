<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Application\ChiffresBu\Indicateur;
use App\Statistiques\Application\ChiffresBu\Indicateurs\CaProduit;
use App\Statistiques\Application\ChiffresBu\Indicateurs\Carnet;
use App\Statistiques\Application\ChiffresBu\Indicateurs\Conges;
use App\Statistiques\Application\ChiffresBu\Indicateurs\FacturationDuMois;
use App\Statistiques\Application\ChiffresBu\Indicateurs\Intercontrat;
use App\Statistiques\Application\ChiffresBu\Indicateurs\Marge;
use App\Statistiques\Application\ChiffresBu\Indicateurs\Tace;
use App\Statistiques\Application\ChiffresBu\Indicateurs\TjmRealise;
use App\Statistiques\Application\ChiffresBu\RegistreIndicateurs;

/** Les huit indicateurs de la BU, assemblés à la main : le conteneur le fait en production avec la balise `app.indicateur_bu`. */
final class IndicateursStandard
{
    public static function registre(): RegistreIndicateurs
    {
        return new RegistreIndicateurs([new Tace(), new Intercontrat(), new Conges(), new CaProduit(), new Marge(), new TjmRealise(), new Carnet(), new FacturationDuMois()]);
    }

    public static function parCode(string $code): Indicateur
    {
        return self::registre()->parCode($code) ?? throw new \LogicException('Indicateur inconnu : ' . $code);
    }
}
