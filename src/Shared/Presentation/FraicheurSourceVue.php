<?php

declare(strict_types=1);

// Story: US-023

namespace App\Shared\Presentation;

/** Une source de la mention de fraîcheur : date du dernier import appliqué (heure de Paris), ancienneté en jours entiers. */
final readonly class FraicheurSourceVue
{
    public function __construct(
        public string $cle,
        public string $libelle,
        public ?\DateTimeImmutable $derniereLe,
        public bool $ancienne,
        public int $jours,
    ) {}

    public function aucunImport(): bool
    {
        return !$this->derniereLe instanceof \DateTimeImmutable;
    }

    /** « 14/01 06:00 », nul quand la source n'a jamais été importée. */
    public function date(): ?string
    {
        return $this->derniereLe?->setTimezone(new \DateTimeZone('Europe/Paris'))->format('d/m H:i');
    }

    /** « ancienne (4 jours) » : le libellé qui accompagne toujours l'alerte, jamais la couleur seule. */
    public function libelleAnciennete(): string
    {
        return \sprintf('ancienne (%d %s)', $this->jours, 1 === $this->jours ? 'jour' : 'jours');
    }
}
