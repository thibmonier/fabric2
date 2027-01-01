<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Domain;

/**
 * Une personne facturable sur une semaine (le lundi) : capacité, jours ferme, provisoire et de congés, sans aucun motif d'absence.
 * Le taux est affecté ÷ capacité nette (capacité − congés) ; sans capacité nette il n'existe pas (null, jamais zéro).
 */
final readonly class OccupationPersonneSemaine
{
    public function __construct(
        public string $personneId,
        public string $nom,
        public ?string $profil,
        public \DateTimeImmutable $semaine,
        public Quantite $capacite,
        public Quantite $ferme,
        public Quantite $provisoire,
        public Quantite $conges,
    ) {}

    public function affecte(): Quantite
    {
        return $this->ferme->plus($this->provisoire);
    }

    public function capaciteNette(): Quantite
    {
        $nette = $this->capacite->moins($this->conges);

        return $nette->estNegatif() ? Quantite::zero() : $nette;
    }

    public function joursLibres(): Quantite
    {
        $libres = $this->capaciteNette()->moins($this->affecte());

        return $libres->estNegatif() ? Quantite::zero() : $libres;
    }

    public function taux(): ?Quantite
    {
        $nette = $this->capaciteNette();

        return $nette->estNul() ? null : Quantite::depuis($this->affecte()->enPourcentDe($nette));
    }

    public function statut(SeuilsOccupation $seuils): StatutOccupation
    {
        $taux = $this->taux();
        if (null === $taux) {
            return $this->conges->estNul() ? StatutOccupation::Normal : StatutOccupation::Conges;
        }

        return match (true) {
            $this->affecte()->estNul() => StatutOccupation::Libre,
            $seuils->sousCharge->plusGrandQue($taux) => StatutOccupation::SousCharge,
            $taux->plusGrandQue($seuils->surcharge) => StatutOccupation::Surcharge,
            default => StatutOccupation::Normal,
        };
    }
}
