<?php

declare(strict_types=1);

// Story: US-017, US-054

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\EtatReport;
use App\Projet\Domain\ExplicationAlerte;

/** Une alerte et son explication : ce que l'accueil, la liste, le détail et l'API affichent, identiques partout. `etatReport` est nul pour une alerte jamais reportée. */
final readonly class AlerteExpliquee
{
    public function __construct(public AlerteVue $alerte, public ExplicationAlerte $explication, public ?EtatReport $etatReport = null) {}

    public static function depuis(AlerteVue $alerte, \DateTimeImmutable $maintenant): self
    {
        return new self($alerte, ExplicationAlerte::depuis($alerte), $alerte->etatReport($maintenant));
    }
}
