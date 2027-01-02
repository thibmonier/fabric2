<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Presentation\Web;

use App\Integration\Application\AnomalieVue;
use App\Integration\Application\SuiviImport;
use App\Integration\Domain\ResumeExport;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeAnomalie;

/** Ce que la carte « Float (export CSV) » montre du dernier dépôt : le résumé lu dans le fichier et l'état des deux imports qu'il a lancés. */
final readonly class ExportFloatVue
{
    public function __construct(public ResumeExport $resume, public SuiviImport $affectations, public SuiviImport $absences) {}

    public function termine(): bool
    {
        return $this->affectations->termine && $this->absences->termine;
    }

    /** Les deux lots étaient déjà appliqués sans anomalie ouverte : rien n'a été écrit. */
    public function estUnRejeu(): bool
    {
        return StatutImport::DejaApplique->value === $this->affectations->statut && StatutImport::DejaApplique->value === $this->absences->statut;
    }

    public function rejete(): bool
    {
        return StatutImport::Rejete->value === $this->affectations->statut || StatutImport::Rejete->value === $this->absences->statut;
    }

    public function libelleStatut(): string
    {
        return match (true) {
            !$this->termine() => 'En cours de traitement',
            $this->rejete() => 'Rejeté',
            default => 'Appliqué',
        };
    }

    public function nombreAnomalies(): int
    {
        return $this->affectations->nombreAnomalies + $this->absences->nombreAnomalies;
    }

    /** @return list<string> les écarts entre le total planifié par Float et les lignes lues */
    public function controlesDeCharge(): array
    {
        return array_values(array_map(static fn(AnomalieVue $a): string => $a->message, $this->anomalies(TypeAnomalie::TotalIncoherent)));
    }

    /** Lignes dont la personne ou le projet n'a pas de correspondance : l'écran Correspondances les relie. */
    public function aRattacher(): int
    {
        return \count($this->anomalies(TypeAnomalie::IdentifiantInconnu));
    }

    /** @return list<AnomalieVue> */
    private function anomalies(TypeAnomalie $type): array
    {
        return array_values(array_filter([...$this->affectations->anomalies, ...$this->absences->anomalies], static fn(AnomalieVue $a): bool => !$a->resolue && $type->value === $a->code));
    }
}
