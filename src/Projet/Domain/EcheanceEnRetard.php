<?php

declare(strict_types=1);

// Story: US-039

namespace App\Projet\Domain;

/** Une échéance non facturée qui porte une alerte « échéance non facturée » ouverte, avec le nom de son projet. */
final readonly class EcheanceEnRetard
{
    public function __construct(
        public Echeance $echeance,
        public string $projetNom,
        public NiveauAlerte $niveau,
    ) {}
}
