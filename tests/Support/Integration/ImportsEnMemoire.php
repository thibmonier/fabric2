<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\Anomalie;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;

final class ImportsEnMemoire implements ImportRepository
{
    /** @var array<string, Import> */
    public array $imports = [];
    /** @var array<string, list<Anomalie>> */
    public array $anomalies = [];
    private int $sequence = 0;

    public function prochaineIdentite(): string
    {
        return 'imp-' . ++$this->sequence;
    }

    public function enregistrer(Import $import): void
    {
        $this->imports[$import->id] = $import;
    }

    public function parId(string $id): ?Import
    {
        return $this->imports[$id] ?? null;
    }

    public function derniers(int $nombre): array
    {
        return \array_slice(array_reverse(array_values($this->imports)), 0, $nombre);
    }

    public function ajouterAnomalies(Import $import, array $problemes): void
    {
        foreach ($problemes as $probleme) {
            $this->anomalies[$import->id][] = new Anomalie('a' . \count($this->anomalies[$import->id] ?? []), $import, $probleme->ligne, $probleme->type, $probleme->message, false, $probleme->reference?->type, $probleme->reference?->cle);
        }
    }

    public function anomaliesDe(Import $import, int $limite): array
    {
        return \array_slice($this->anomalies[$import->id] ?? [], 0, $limite);
    }

    public function purgerAnomalies(Import $import): void
    {
        unset($this->anomalies[$import->id]);
    }

    public function nombresAnomalies(array $imports): array
    {
        $nombres = [];
        foreach ($imports as $import) {
            $nombres[$import->id] = \count($this->anomalies[$import->id] ?? []);
        }

        return $nombres;
    }
}
