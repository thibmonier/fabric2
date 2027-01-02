<?php

declare(strict_types=1);

// Story: US-017, US-054

namespace App\Projet\Domain;

use App\Shared\Domain\ProjetAvecResponsable;

/** Une alerte telle que les écrans et l'API la lisent : avec son projet et son client. Le chef de projet décide du droit de la voir (ProjetVoter). */
final readonly class AlerteVue implements ProjetAvecResponsable
{
    public function __construct(
        public string $id,
        public string $projetId,
        public string $projetNom,
        public string $client,
        private string $chefProjet,
        public string $regle,
        public NiveauAlerte $niveau,
        public ?string $valeur,
        public ?string $seuil,
        public ?string $unite,
        public ?string $detail,
        public \DateTimeImmutable $ouverteLe,
        public ?\DateTimeImmutable $closeLe,
        public ?AccuseAlerte $accuse = null,
        public ?ReportAlerte $report = null,
    ) {}

    /** Nul pour une alerte jamais reportée. */
    public function etatReport(\DateTimeImmutable $maintenant): ?EtatReport
    {
        return $this->report?->etatA($maintenant, $this->niveau);
    }

    public function chefProjetCode(): string
    {
        return $this->chefProjet;
    }
}
