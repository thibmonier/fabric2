<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Domain;

/** Les deux sortes d'écart entre Float (planifié ferme) et Everwin (temps passés). */
enum FamilleEcart: string
{
    case PlanifieSansTemps = 'planifie_sans_temps';
    case TempsSansAffectation = 'temps_sans_affectation';

    public function titre(): string
    {
        return match ($this) {
            self::PlanifieSansTemps => 'Planifié sans temps',
            self::TempsSansAffectation => 'Temps sans affectation',
        };
    }
}
