<?php

declare(strict_types=1);

// Story: US-023, US-068

namespace App\Shared\Presentation;

use App\Shared\Domain\RaisonIndisponibilite;

/** Une source de la mention de fraîcheur : date du dernier import appliqué (heure de Paris), ancienneté en jours entiers. */
final readonly class FraicheurSourceVue
{
    public function __construct(
        public string $cle,
        public string $libelle,
        public ?\DateTimeImmutable $derniereLe,
        public bool $ancienne,
        public int $jours,
        public bool $disponible = true,
        public ?RaisonIndisponibilite $raison = null,
        public int $seuilHeures = 48,
    ) {}

    /** Aucune donnée n'est jamais arrivée : pas de dernière valeur à garder, le texte renvoie vers Imports. */
    public function aucuneDonnee(): bool
    {
        return $this->aucunImport() && RaisonIndisponibilite::ImportEnEchec !== $this->raison;
    }

    /** US-068 : dernier import en échec ou trop ancien ; les chiffres restent ceux de la dernière valeur connue. */
    public function indisponible(): bool
    {
        return !$this->disponible && !$this->aucuneDonnee();
    }

    /** « 14/01 à 06:00 » : la date de la dernière valeur connue, dans la phrase du bandeau. */
    public function dateEnToutesLettres(): ?string
    {
        return $this->derniereLe?->setTimezone(new \DateTimeZone('Europe/Paris'))->format('d/m \à H:i');
    }

    public function jour(): ?string
    {
        return $this->derniereLe?->setTimezone(new \DateTimeZone('Europe/Paris'))->format('d/m');
    }

    /** « Le dernier import de Float a échoué » : la phrase du bandeau quand une seule source est en cause. */
    public function phrase(): string
    {
        return match ($this->raison) {
            RaisonIndisponibilite::ImportEnEchec => \sprintf('Le dernier import de %s a échoué', $this->libelle),
            default => \sprintf('Aucun import de %s depuis %d heures ouvrées', $this->libelle, $this->seuilHeures),
        };
    }

    public function motif(): string
    {
        return ($this->raison ?? RaisonIndisponibilite::AucuneDonnee)->libelle($this->seuilHeures);
    }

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
