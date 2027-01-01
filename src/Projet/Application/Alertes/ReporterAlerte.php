<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Application\Alertes;

/** Commande : reporter une alerte ouverte. La date arrive telle que saisie (AAAA-MM-JJ) : sa validité est jugée par le handler, un message par champ. */
final readonly class ReporterAlerte
{
    public function __construct(public string $alerteId, public ?string $jusquAu) {}
}
