<?php

declare(strict_types=1);

// Story: US-047

namespace App\Statistiques\Domain;

/**
 * Un besoin sur une semaine (le lundi) : jours demandés par semaine et jours déjà affectés, ferme et provisoire, au même profil sur le même projet.
 *
 * shortcut: deux besoins du même profil qui se chevauchent sur un projet voient chacun toutes les affectations ; à répartir quand le cas se présentera.
 */
final readonly class LigneCouverture
{
    public function __construct(
        public string $besoinId,
        public string $projetId,
        public string $profil,
        public \DateTimeImmutable $semaine,
        public Quantite $besoin,
        public Quantite $ferme,
        public Quantite $provisoire,
        public string $projetNom = '',
    ) {}

    public function nonCouvert(): Quantite
    {
        $reste = $this->besoin->moins($this->ferme)->moins($this->provisoire);

        return $reste->estNegatif() ? Quantite::zero() : $reste;
    }

    public function estCouvert(): bool
    {
        return $this->nonCouvert()->estNul();
    }

    /** Couvert, mais seulement grâce à des affectations provisoires (à confirmer). */
    public function couvertEnProvisoire(): bool
    {
        return $this->estCouvert() && !$this->provisoire->estNul() && $this->besoin->moins($this->ferme)->plusGrandQue(Quantite::zero());
    }
}
