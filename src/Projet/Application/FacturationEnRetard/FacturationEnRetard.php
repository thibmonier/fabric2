<?php

declare(strict_types=1);

// Story: US-039

namespace App\Projet\Application\FacturationEnRetard;

/** Facturation en retard du portefeuille ; sans retard, ni montant ni échéance (jamais un 0 inventé). */
final readonly class FacturationEnRetard
{
    public function __construct(
        public int $nombre,
        public ?string $montant,
        public ?PlusAncienneEcheance $plusAncienne,
    ) {}
}
