<?php

declare(strict_types=1);

// Story: US-055

namespace App\Projet\Domain;

/** Une échéance à venir d'un projet (jalon, facturation, action ou point hebdomadaire), telle que l'accueil la liste. */
final readonly class EcheanceAVenir
{
    public function __construct(public TypeEcheance $type, public \DateTimeImmutable $date, public string $projetId, public string $projetNom, public string $libelle) {}
}
