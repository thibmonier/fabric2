<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Domain;

/** Retard, en jours, à partir duquel une échéance non facturée est à surveiller puis critique (table `seuil`, CDC § 10). */
final readonly class SeuilsEcheance
{
    public function __construct(public int $orangeJours = 5, public int $rougeJours = 15)
    {
        if ($orangeJours < 1 || $rougeJours <= $orangeJours) {
            throw new \InvalidArgumentException('Les seuils doivent être positifs et croissants (à surveiller avant critique).');
        }
    }
}
