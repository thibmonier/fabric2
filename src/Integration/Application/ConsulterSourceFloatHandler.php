<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Application;

use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\Source;
use App\Shared\Domain\Horloge;

final readonly class ConsulterSourceFloatHandler
{
    public function __construct(private ImportRepository $imports, private Horloge $horloge) {}

    public function __invoke(): SourceFloatVue
    {
        return new SourceFloatVue($this->vue($this->imports->dernierDeLaSource(Source::FLOAT_API)), $this->vue($this->imports->dernierDeLaSource(Source::FLOAT_API, true)), $this->prochain());
    }

    private function vue(?Import $import): ?SuiviImport
    {
        return $import instanceof Import ? ConsulterImportHandler::vue($import, $this->imports->nombresAnomalies([$import])[$import->id]) : null;
    }

    /** Prochain déclenchement quotidien à l'heure de Paris (le même que PlanningImports) : aujourd'hui s'il n'est pas passé, sinon demain. */
    private function prochain(): \DateTimeImmutable
    {
        $maintenant = $this->horloge->maintenant()->setTimezone(new \DateTimeZone(LancerImportFloat::FUSEAU));
        $aujourdhui = new \DateTimeImmutable($maintenant->format('Y-m-d') . ' ' . LancerImportFloat::HEURE, $maintenant->getTimezone());

        return $aujourdhui > $maintenant ? $aujourdhui : $aujourdhui->modify('+1 day');
    }
}
