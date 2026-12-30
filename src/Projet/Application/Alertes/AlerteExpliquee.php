<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\ExplicationAlerte;

/** Une alerte et son explication : ce que l'accueil, la liste, le détail et l'API affichent, identiques partout. */
final readonly class AlerteExpliquee
{
    public function __construct(public AlerteVue $alerte, public ExplicationAlerte $explication) {}

    public static function depuis(AlerteVue $alerte): self
    {
        return new self($alerte, ExplicationAlerte::depuis($alerte));
    }
}
