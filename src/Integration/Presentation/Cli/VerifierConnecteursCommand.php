<?php

declare(strict_types=1);

// Story: US-043

namespace App\Integration\Presentation\Cli;

use App\Shared\Domain\SondeConnecteur;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/** Exploitation seulement : une sonde en lecture seule par connecteur, jamais d'écriture ni de secret en sortie. */
#[AsCommand(name: 'app:verifier-connecteurs', description: 'Vérifie que Float et Anthropic répondent (lecture seule, sans secret en sortie)')]
final readonly class VerifierConnecteursCommand
{
    /** @param iterable<SondeConnecteur> $sondes */
    public function __construct(
        #[AutowireIterator('app.sonde_connecteur')]
        private iterable $sondes,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $lignes = [];
        $sain = true;
        foreach ($this->sondes as $sonde) {
            $resultat = $sonde->sonder();
            $sain = $sain && $resultat->estSain();
            $lignes[] = [$sonde->nom(), $resultat->libelle(), $resultat->dureeMs . ' ms'];
        }
        $io->table(['Connecteur', 'État', 'Durée'], $lignes);

        return $sain ? Command::SUCCESS : Command::FAILURE;
    }
}
