<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Application\DecisionsAPrendre;

/** Un projet à surveiller, déjà analysé par son chef de projet cette semaine : aucune décision n'en est attendue. */
final readonly class ProjetASurveiller
{
    public function __construct(public string $id, public string $nom) {}
}
