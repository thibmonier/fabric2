<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure;

use App\Integration\Domain\LotImport;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Csv\CsvSourceAdapter;
use App\Integration\Infrastructure\Float\FloatPeopleSourceAdapter;
use App\Integration\Infrastructure\Float\FloatSourceAdapter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Choisit l'adaptateur selon le code de la source : `ImporterLotHandler` reste le même pour toutes (ADR-004). */
#[AsAlias(SourceAdapter::class)]
final readonly class AdaptateurParSource implements SourceAdapter
{
    public function __construct(
        #[Autowire(service: CsvSourceAdapter::class)]
        private SourceAdapter $csv,
        #[Autowire(service: FloatSourceAdapter::class)]
        private SourceAdapter $float,
        #[Autowire(service: FloatPeopleSourceAdapter::class)]
        private SourceAdapter $people = new FloatPeopleSourceAdapter(),
    ) {}

    /** Le contrôle de dépôt ne concerne que les fichiers : la source Float API n'en reçoit pas. */
    public function verifier(string $emplacement, TypeObjet $type, string $source = ''): void
    {
        Source::FLOAT_PEOPLE === $source ? $this->people->verifier($emplacement, $type, $source) : $this->csv->verifier($emplacement, $type, $source);
    }

    public function lire(string $emplacement, string $source, TypeObjet $type): LotImport
    {
        return match ($source) {
            Source::FLOAT_API => $this->float->lire($emplacement, $source, $type),
            Source::FLOAT_PEOPLE => $this->people->lire($emplacement, $source, $type),
            default => $this->csv->lire($emplacement, $source, $type),
        };
    }
}
