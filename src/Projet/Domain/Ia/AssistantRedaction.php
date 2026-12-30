<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/** Port : rédige une proposition de synthèse à partir d'une consigne minimisée. */
interface AssistantRedaction
{
    /** @throws FournisseurIndisponible */
    public function proposer(ConsigneSynthese $consigne): string;
}
