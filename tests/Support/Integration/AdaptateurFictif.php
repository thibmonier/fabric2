<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\LotImport;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\TypeObjet;

/** Adaptateur de test (CA-2) : fournit des lignes toutes faites, sans fichier. */
final class AdaptateurFictif implements SourceAdapter
{
    /** @param list<LigneImport> $lignes */
    public function __construct(public array $lignes = [], public ?FichierInvalide $erreur = null, public ?\DateTimeImmutable $donneesAu = null) {}

    public ?string $derniereSourceVerifiee = null;

    public function verifier(string $emplacement, TypeObjet $type, string $source = ''): void
    {
        $this->derniereSourceVerifiee = $source;
        if (null !== $this->erreur) {
            throw $this->erreur;
        }
    }

    public function lire(string $emplacement, string $source, TypeObjet $type): LotImport
    {
        $this->verifier($emplacement, $type, $source);

        return new LotImport($source, $type, $this->lignes, $this->donneesAu);
    }
}
