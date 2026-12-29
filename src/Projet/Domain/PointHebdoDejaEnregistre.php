<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Domain;

/** Un point existe déjà pour la semaine : `existant` est celui à proposer au chef de projet. */
final class PointHebdoDejaEnregistre extends \DomainException
{
    public function __construct(public readonly PointHebdo $existant, ?\Throwable $precedent = null)
    {
        parent::__construct(\sprintf('Un point existe déjà pour la semaine du %s (point %s).', $existant->semaine->format('Y-m-d'), $existant->id), 0, $precedent);
    }
}
