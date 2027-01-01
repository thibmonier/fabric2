<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Application\ConsulterTemps;

/** Demande du détail des temps ; découpage et dates sont validés par le handler (liste fermée, jj/mm/aaaa ou aaaa-mm-jj). Période absente : les huit dernières semaines complètes. */
final readonly class ConsulterTemps
{
    public function __construct(public string $projetId, public string $decoupage = 'personne', public ?string $du = null, public ?string $au = null) {}
}
