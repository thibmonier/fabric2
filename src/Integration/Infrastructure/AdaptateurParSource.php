<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure;

use App\Integration\Domain\LotImport;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Csv\CsvSourceAdapter;
use App\Integration\Infrastructure\Float\FloatSourceAdapter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Choisit l'adaptateur selon le code de la source : `ImporterLotHandler` reste le même pour toutes (ADR-004). */
#[AsAlias(SourceAdapter::class)]
final readonly class AdaptateurParSource implements SourceAdapter
{
    public const string SOURCE_FLOAT = 'float_api';

    public function __construct(
        #[Autowire(service: CsvSourceAdapter::class)]
        private SourceAdapter $csv,
        #[Autowire(service: FloatSourceAdapter::class)]
        private SourceAdapter $float,
    ) {}

    /** Le contrôle de dépôt ne concerne que les fichiers : la source Float n'en reçoit pas. */
    public function verifier(string $emplacement, TypeObjet $type): void
    {
        $this->csv->verifier($emplacement, $type);
    }

    public function lire(string $emplacement, string $source, TypeObjet $type): LotImport
    {
        return self::SOURCE_FLOAT === $source
            ? $this->float->lire($emplacement, $source, $type)
            : $this->csv->lire($emplacement, $source, $type);
    }
}
