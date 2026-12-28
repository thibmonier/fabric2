<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Domain;

/** Relie la clé d'un objet dans un outil source (par type d'objet) à l'identifiant interne de l'objet correspondant. */
final class Correspondance
{
    public function __construct(
        public readonly string $id,
        public readonly Source $source,
        public readonly TypeObjet $typeObjet,
        public readonly string $cleSource,
        public private(set) string $idInterne,
        public private(set) string $creePar,
        public private(set) \DateTimeImmutable $creeLe,
    ) {}

    /** Une correspondance déjà saisie peut être corrigée : l'auteur et la date sont ceux de la dernière saisie. */
    public function relier(string $idInterne, string $auteur, \DateTimeImmutable $maintenant): void
    {
        $this->idInterne = $idInterne;
        $this->creePar = $auteur;
        $this->creeLe = $maintenant;
    }
}
