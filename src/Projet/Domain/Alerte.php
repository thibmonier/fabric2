<?php

declare(strict_types=1);

// Story: US-009, US-016, US-054

namespace App\Projet\Domain;

/**
 * Alerte ouverte d'un projet : une par échéance (règle d'échéance) ou une par règle de projet (`echeanceId` nul). Une alerte close n'existe plus
 * pour le métier (elle reste en base avec sa date de clôture). Valeur constatée, seuil franchi (texte à deux décimales), unité et phrase d'explication
 * sans donnée personnelle sont figés à l'ouverture et mis à jour à chaque recalcul. Le chef de projet peut l'accuser (elle reste visible) ou la reporter (ADR-013).
 */
final readonly class Alerte
{
    public function __construct(
        public string $id,
        public string $projetId,
        public ?string $echeanceId,
        public string $regle,
        public NiveauAlerte $niveau,
        public \DateTimeImmutable $ouverteLe,
        public ?string $valeur = null,
        public ?string $seuil = null,
        public ?string $unite = null,
        public ?string $detail = null,
        public ?AccuseAlerte $accuse = null,
        public ?ReportAlerte $report = null,
    ) {}

    /** Idempotent : le premier accusé est conservé. */
    public function accuser(string $par, \DateTimeImmutable $le): self
    {
        return $this->avec($this->accuse ?? new AccuseAlerte($par, $le), $this->report);
    }

    /** @throws ChampsInvalides */
    public function reporter(\DateTimeImmutable $jusquAu, \DateTimeImmutable $maintenant): self
    {
        return $this->avec($this->accuse, ReportAlerte::pour($jusquAu, $this->niveau, $maintenant));
    }

    public function reportActifA(\DateTimeImmutable $maintenant): bool
    {
        return $this->report?->actifA($maintenant, $this->niveau) ?? false;
    }

    /** Vrai si un report non encore levé existe et que le nouveau niveau dépasse celui du jour du report : le recalcul doit le lever. */
    public function reportAAggraver(NiveauAlerte $nouveau): bool
    {
        return null !== $this->report && null === $this->report->leveLe && $nouveau->depasse($this->report->niveauAuReport);
    }

    public function avecReportLeve(\DateTimeImmutable $le): self
    {
        return $this->avec($this->accuse, $this->report?->leveeLe($le));
    }

    private function avec(?AccuseAlerte $accuse, ?ReportAlerte $report): self
    {
        return new self($this->id, $this->projetId, $this->echeanceId, $this->regle, $this->niveau, $this->ouverteLe, $this->valeur, $this->seuil, $this->unite, $this->detail, $accuse, $report);
    }
}
