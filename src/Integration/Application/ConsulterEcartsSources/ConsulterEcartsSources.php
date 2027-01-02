<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Application\ConsulterEcartsSources;

/** Demande des écarts : projet (identifiant) et semaine (lundi, aaaa-mm-jj) facultatifs, validés par le handler. */
final readonly class ConsulterEcartsSources
{
    public function __construct(public ?string $projet = null, public ?string $semaine = null) {}
}
