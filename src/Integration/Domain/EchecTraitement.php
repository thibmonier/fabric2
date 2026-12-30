<?php

declare(strict_types=1);

// Story: US-016

namespace App\Integration\Domain;

/** Un traitement asynchrone définitivement en échec (file `failed`) : le motif ne porte aucune donnée personnelle ni le message d'erreur brut. */
final readonly class EchecTraitement
{
    public function __construct(
        public string $id,
        public string $type,
        public ?string $projetId,
        public ?string $projetNom,
        public ?\DateTimeImmutable $date,
        public string $motif,
    ) {}
}
