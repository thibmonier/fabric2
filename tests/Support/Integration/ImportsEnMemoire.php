<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\Anomalie;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\Source;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeObjet;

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

    public function parEmpreinte(Source $source, string $empreinte): ?Import
    {
        foreach ($this->imports as $import) {
            if ($import->source->id === $source->id && $import->empreinte === $empreinte) {
                return $import;
            }
        }

        return null;
    }

    public function enCoursPour(Source $source, ?TypeObjet $type = null): bool
    {
        foreach ($this->imports as $import) {
            if ($import->source->id === $source->id && (null === $type || $import->typeObjet === $type) && !$import->statut->estTermine()) {
                return true;
            }
        }

        return false;
    }

    public function derniers(int $nombre): array
    {
        return \array_slice(array_reverse(array_values($this->imports)), 0, $nombre);
    }

    public function dernierDeLaSource(string $code, bool $appliqueSeulement = false): ?Import
    {
        foreach ($this->derniers(\count($this->imports)) as $import) {
            if ($import->source->code === $code && (!$appliqueSeulement || StatutImport::Applique === $import->statut)) {
                return $import;
            }
        }

        return null;
    }

    public function avecFichierRecuAvant(\DateTimeImmutable $limite): array
    {
        return array_values(array_filter($this->imports, static fn(Import $i): bool => null !== $i->emplacement && $i->statut->estTermine() && $i->recuLe < $limite));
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

    public function marquerAnomaliesResolues(Import $import): void
    {
        foreach ($this->anomalies[$import->id] ?? [] as $anomalie) {
            $anomalie->resolue = true;
        }
    }

    public function fusionnerAnomaliesRepetees(Import $import): void
    {
        $ouvertes = [];
        foreach ($this->anomalies[$import->id] ?? [] as $anomalie) {
            if (!$anomalie->resolue) {
                $ouvertes[$anomalie->ligne . $anomalie->type->value] = true;
            }
        }
        $restantes = array_values(array_filter(
            $this->anomalies[$import->id] ?? [],
            static fn(Anomalie $a): bool => !$a->resolue || !isset($ouvertes[$a->ligne . $a->type->value]),
        ));
        [] === $restantes ? $this->anomalies = array_diff_key($this->anomalies, [$import->id => true]) : $this->anomalies[$import->id] = $restantes;
    }

    public function nombresAnomalies(array $imports): array
    {
        $nombres = [];
        foreach ($imports as $import) {
            $nombres[$import->id] = \count(array_filter($this->anomalies[$import->id] ?? [], static fn(Anomalie $a): bool => !$a->resolue));
        }

        return $nombres;
    }
}
