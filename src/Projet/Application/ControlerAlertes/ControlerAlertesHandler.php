<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Application\ControlerAlertes;

use App\Projet\Application\EvaluerRegles\EvaluerReglesProjetHandler;
use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\IdentifiantsProjets;
use App\Projet\Domain\ResultatControle;
use App\Shared\Domain\Horloge;
use Psr\Log\LoggerInterface;

/** Évalue tous les projets un à un (l'évaluation d'un projet est atomique) et enregistre le contrôle ; l'échec d'un projet n'arrête pas les autres. */
final readonly class ControlerAlertesHandler
{
    public function __construct(
        private ControlesAlertesRepository $controles,
        private IdentifiantsProjets $projets,
        private EvaluerReglesProjetHandler $evaluer,
        private Horloge $horloge,
        private LoggerInterface $logger,
    ) {}

    public function __invoke(): ControleAlertes
    {
        $demarreLe = $this->horloge->maintenant();
        $evalues = 0;
        $echecs = 0;
        foreach ($this->projets->tous() as $projetId) {
            $this->evaluer($projetId) ? ++$evalues : ++$echecs;
        }
        $controle = new ControleAlertes($this->controles->identifiantSuivant(), $demarreLe, $this->horloge->maintenant(), $evalues, $echecs, ResultatControle::depuis($evalues, $echecs));
        $this->controles->enregistrer($controle);

        return $controle;
    }

    private function evaluer(string $projetId): bool
    {
        try {
            ($this->evaluer)($projetId);

            return true;
        } catch (\Throwable $erreur) {
            // Toute erreur d'un projet est comptée : le contrôle doit aller au bout. Ni message ni trace dans le journal (la cause peut contenir des données).
            $this->logger->error('Évaluation des alertes en échec.', ['projet' => $projetId, 'exception' => $erreur::class]);

            return false;
        }
    }
}
