<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Presentation\Cli;

use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\LancerImportFloatHandler;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\SourceInconnue;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Lancement manuel de l'import Float (le même que celui de 06:00) : le traitement se fait ensuite dans le worker. */
#[AsCommand(name: 'app:importer-float', description: 'Lance l\'import des affectations depuis Float (lecture seule)')]
final readonly class ImporterFloatCommand
{
    public function __construct(private LancerImportFloatHandler $lancer) {}

    public function __invoke(SymfonyStyle $io): int
    {
        try {
            $id = ($this->lancer)(new LancerImportFloat());
        } catch (ImportEnCours|SourceInconnue $erreur) {
            $io->error(ImportEnCours::class === $erreur::class ? 'Un import Float est déjà en cours : attendez la fin de son traitement.' : $erreur->getMessage());

            return Command::FAILURE;
        }
        $io->success(\sprintf('Import Float lancé (%s) : suivre son avancement dans l\'écran Imports.', $id));

        return Command::SUCCESS;
    }
}
