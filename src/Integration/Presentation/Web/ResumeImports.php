<?php

declare(strict_types=1);

// Story: US-036

namespace App\Integration\Presentation\Web;

use App\Integration\Application\ListerImportsHandler;
use App\Integration\Application\SuiviImport;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** Indicateurs de l'accueil de l'administration : dernier import, anomalies ouvertes et imports en cours (mêmes données que la liste des imports). */
#[AsTwigComponent('ResumeImports', template: 'components/ResumeImports.html.twig')]
final class ResumeImports
{
    /** @var list<SuiviImport>|null */
    private ?array $imports = null;

    public function __construct(private readonly ListerImportsHandler $lister) {}

    public function derniere(): ?SuiviImport
    {
        return $this->imports()[0] ?? null;
    }

    /** @return list<SuiviImport> */
    public function enCours(): array
    {
        return array_values(array_filter($this->imports(), static fn(SuiviImport $import): bool => !$import->termine));
    }

    /** @return list<SuiviImport> les plus récents d'abord */
    private function imports(): array
    {
        return $this->imports ??= ($this->lister)();
    }
}
