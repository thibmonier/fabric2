<?php

declare(strict_types=1);

// Story: US-043, US-052

namespace App\Integration\Presentation\Cli;

use App\Shared\Domain\EtatSonde;
use App\Shared\Domain\SondeConnecteur;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/** Exploitation seulement : une sonde en lecture seule par connecteur, jamais d'écriture ni de secret en sortie. */
#[AsCommand(name: 'app:verifier-connecteurs', description: 'Vérifie que Float et Anthropic répondent (lecture seule, sans secret en sortie)')]
final readonly class VerifierConnecteursCommand
{
    /** Code de sortie propre au refus de facturation : il faut approvisionner le compte, pas réparer le réseau. */
    private const int SORTIE_FACTURATION = 2;

    /** @param iterable<SondeConnecteur> $sondes */
    public function __construct(
        #[AutowireIterator('app.sonde_connecteur')]
        private iterable $sondes,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $lignes = [];
        $sain = true;
        $facturation = false;
        foreach ($this->sondes as $sonde) {
            $resultat = $sonde->sonder();
            $sain = $sain && $resultat->estSain();
            $facturation = $facturation || EtatSonde::RefuseFacturation === $resultat->etat;
            $lignes[] = [$sonde->nom(), $resultat->libelle(), $resultat->dureeMs . ' ms'];
        }
        $io->table(['Connecteur', 'État', 'Durée'], $lignes);

        return match (true) {
            $sain => Command::SUCCESS,
            $facturation => self::SORTIE_FACTURATION,
            default => Command::FAILURE,
        };
    }
}
