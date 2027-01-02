<?php

declare(strict_types=1);

// Story: US-022

namespace App\Projet\Presentation\Web;

use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use App\Statistiques\Application\HistoriqueAtterrissage;
use App\Statistiques\Application\HistoriqueAtterrissageHandler;
use App\Statistiques\Domain\ProjetIntrouvable;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Carte « Atterrissage dans le temps » de la fiche : consommé, atterrissage et budget à la fin de chaque semaine, d'après les
 * temps importés et les restes à faire saisis datés. Mêmes handler et droit que le reste de la fiche ; aucun calcul ici.
 */
#[AsTwigComponent('GraphiqueAtterrissage', template: 'components/GraphiqueAtterrissage.html.twig')]
final class GraphiqueAtterrissage
{
    public string $projetId = '';

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly VoirProjetHandler $voir,
        private readonly HistoriqueAtterrissageHandler $historique,
    ) {}

    public function historique(): HistoriqueAtterrissage
    {
        try {
            $this->droit->exigerVoirOuIgnorer(($this->voir)($this->projetId));

            return ($this->historique)($this->projetId);
        } catch (ProjetInconnu|ProjetIntrouvable $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }

    /**
     * Les trois séries du graphique, en nombres pour le tracé (la valeur exacte reste dans le tableau, au centième).
     * Le budget est une ligne constante : il n'existe pas sans vendu ni budget révisé.
     *
     * @return list<array{nom: string, jeton: string, trait: string, valeurs: list<?float>}>
     */
    public function series(HistoriqueAtterrissage $historique): array
    {
        $points = $historique->points;
        $series = [
            ['nom' => 'Consommé', 'jeton' => '--chart-1', 'trait' => 'plein', 'valeurs' => array_map(static fn($p): float => (float) $p->consomme->enTexte(), $points)],
            ['nom' => 'Atterrissage', 'jeton' => '--chart-2', 'trait' => 'plein', 'valeurs' => array_map(static fn($p): ?float => null === $p->atterrissage ? null : (float) $p->atterrissage->enTexte(), $points)],
        ];
        if (null !== $historique->budget) {
            $budget = (float) $historique->budget->enTexte();
            $series[] = ['nom' => 'Budget', 'jeton' => '--chart-text-muted', 'trait' => 'pointille', 'valeurs' => array_fill(0, \count($points), $budget)];
        }

        return $series;
    }
}
