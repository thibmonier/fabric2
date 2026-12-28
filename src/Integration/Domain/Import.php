<?php

declare(strict_types=1);

// Story: US-002, US-004

namespace App\Integration\Domain;

/** Suivi d'un dépôt de fichier : reçu, validé, appliqué ou rejeté. */
final class Import
{
    public private(set) StatutImport $statut = StatutImport::Recu;
    public private(set) int $lignes = 0;
    public private(set) ?\DateTimeImmutable $appliqueLe = null;
    /** Le fichier déposé, gardé pour le rejeu tant qu'il reste des anomalies à corriger ; `null` sinon. */
    public private(set) ?string $emplacement = null;

    private function __construct(
        public readonly string $id,
        public readonly Source $source,
        public readonly TypeObjet $typeObjet,
        public readonly \DateTimeImmutable $recuLe,
    ) {}

    public static function recevoir(string $id, Source $source, TypeObjet $typeObjet, \DateTimeImmutable $maintenant): self
    {
        return new self($id, $source, $typeObjet, $maintenant);
    }

    /** Le fichier est lisible et ses en-têtes sont conformes : l'écriture peut commencer. */
    public function valider(): void
    {
        $this->exigerEnCours();
        $this->statut = StatutImport::Valide;
    }

    public function appliquer(int $lignes, \DateTimeImmutable $maintenant): void
    {
        $this->exigerEnCours();
        $this->statut = StatutImport::Applique;
        $this->lignes = $lignes;
        $this->appliqueLe = $maintenant;
    }

    public function rejeter(): void
    {
        $this->exigerEnCours();
        $this->statut = StatutImport::Rejete;
    }

    /** Repart du statut « reçu » pour être traité de nouveau avec le fichier conservé. */
    public function rejouer(): void
    {
        if (!$this->statut->estTermine()) {
            throw new \LogicException(\sprintf('L\'import est encore en cours (%s) : il ne se rejoue pas.', $this->statut->value));
        }
        $this->statut = StatutImport::Recu;
        $this->appliqueLe = null;
    }

    public function conserverFichier(string $emplacement): void
    {
        $this->emplacement = $emplacement;
    }

    public function oublierFichier(): void
    {
        $this->emplacement = null;
    }

    private function exigerEnCours(): void
    {
        if ($this->statut->estTermine()) {
            throw new \LogicException(\sprintf('L\'import est déjà terminé (%s).', $this->statut->value));
        }
    }
}
