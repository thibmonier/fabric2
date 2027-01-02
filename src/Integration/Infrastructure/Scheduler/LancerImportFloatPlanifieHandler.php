<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Scheduler;

use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\LancerImportFloatHandler;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ModeConnecteurFloat;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Déclenchement du Scheduler : un import déjà en cours rend celui du jour inutile (pas de réessai ni de file « failed »).
 * Sans jeton actif, l'API n'est appelée qu'avec le jeu simulé (dev, test, demo) : ailleurs le lancement quotidien échouerait chaque jour, l'export CSV la remplace (ADR-015).
 */
#[AsMessageHandler]
final readonly class LancerImportFloatPlanifieHandler
{
    private const array ENVIRONNEMENTS_SIMULES = ['dev', 'test', 'demo'];

    public function __construct(
        private LancerImportFloatHandler $lancer,
        private ModeConnecteurFloat $mode,
        #[Autowire('%kernel.environment%')]
        private string $environnement,
    ) {}

    public function __invoke(LancerImportFloat $message): void
    {
        if (!$this->mode->estReel() && !\in_array($this->environnement, self::ENVIRONNEMENTS_SIMULES, true)) {
            return;
        }
        try {
            ($this->lancer)($message);
        } catch (ImportEnCours) {
            // Rien à faire : le prochain déclenchement reprendra.
        }
    }
}
