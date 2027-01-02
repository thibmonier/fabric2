<?php

declare(strict_types=1);

// Story: US-002, US-004, US-005

namespace App\Integration\Domain;

/** Suivi d'un dépôt de fichier : reçu, validé, appliqué ou rejeté. */
final class Import
{
    /** Durée de conservation du fichier brut après le dépôt (audit sécurité du sprint 9) ; dite telle quelle à l'utilisateur. */
    public const string CONSERVATION = '+7 days';
    public const int CONSERVATION_JOURS = 7;

    public private(set) StatutImport $statut = StatutImport::Recu;
    public private(set) int $lignes = 0;
    public private(set) ?\DateTimeImmutable $appliqueLe = null;
    /** Date des données, quand la source la dit (préambule de l'export Float) : elle fait la fraîcheur de la source à la place de `appliqueLe`. */
    public private(set) ?\DateTimeImmutable $donneesAu = null;
    /** Le fichier déposé, gardé pour le rejeu tant qu'il reste des anomalies à corriger ; `null` sinon. */
    public private(set) ?string $emplacement = null;
    /** SHA-256 du fichier : un même lot redéposé retrouve son import au lieu d'en créer un autre. */
    public private(set) ?string $empreinte = null;

    /** Nom du fichier tel que le déposant l'a nommé : affiché dans le suivi, jamais utilisé pour le stockage. */
    public private(set) ?string $nomFichier = null;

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

    public function appliquer(int $lignes, \DateTimeImmutable $maintenant, ?\DateTimeImmutable $donneesAu = null): void
    {
        $this->exigerEnCours();
        $this->statut = StatutImport::Applique;
        $this->lignes = $lignes;
        $this->appliqueLe = $maintenant;
        $this->donneesAu = $donneesAu;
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
        $this->donneesAu = null;
    }

    public function identifier(string $empreinte): void
    {
        if (1 !== preg_match('/^[0-9a-f]{64}$/', $empreinte)) {
            throw new \InvalidArgumentException('L\'empreinte attendue est un SHA-256 en hexadécimal.');
        }
        $this->empreinte = $empreinte;
    }

    /** Le lot redéposé à l'identique n'a rien changé : le résultat appliqué reste celui de l'import. */
    public function constaterDejaApplique(): void
    {
        if (StatutImport::Applique !== $this->statut && StatutImport::DejaApplique !== $this->statut) {
            throw new \LogicException(\sprintf('Seul un import appliqué peut être « déjà appliqué » (statut : %s).', $this->statut->value));
        }
        $this->statut = StatutImport::DejaApplique;
    }

    public function nommer(?string $nomFichier): void
    {
        $this->nomFichier = $nomFichier;
    }

    public function conserverFichier(string $emplacement): void
    {
        $this->emplacement = $emplacement;
    }

    /** Le fichier brut (notes, motifs d'absence) n'est gardé pour le rejeu que {@see self::CONSERVATION} après le dépôt ; un import en cours garde le sien. */
    public function fichierPerime(\DateTimeImmutable $maintenant): bool
    {
        return null !== $this->emplacement && $this->statut->estTermine() && $this->recuLe->modify(self::CONSERVATION) <= $maintenant;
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
