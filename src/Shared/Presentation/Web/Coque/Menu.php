<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Web\Coque;

use App\Shared\Application\PointHebdoAOuvrir;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// Barre latérale (maquettes accueil-chef-de-projet, accueil-directeur) : les entrées suivent les droits, pas le rôle.
// L'administrateur lit les projets (« Projets ») ; les entrées de projet sont du pilotage (PROJETS_PILOTER : chef de projet).
// US-051 : « Fiche projet » et « Staffing » ouvrent le premier projet du périmètre sans projet consulté.
// Dashboards (US-046, US-048, US-057) : section à part, pour le directeur et l'administrateur, chaque entrée selon son droit.
#[AsTwigComponent('Coque:Menu', template: 'components/Coque/Menu.html.twig')]
final class Menu
{
    /**
     * [libellé, route, icône, droit requis (null : tous), routes qui activent l'entrée, réservée au profil sans DECISIONS_VOIR (le chef de projet), route d'un projet].
     * Une entrée « de projet » ouvre le dernier projet consulté, à défaut le projet à faire (le premier du périmètre, comme « Point hebdomadaire »), la liste des projets seulement sans projet ; « Point hebdomadaire » ouvre le projet à faire
     * (US-042) ; sans aucun projet dans le périmètre, la liste des projets reste la seule page utile (état vide).
     */
    private const array PRINCIPALES = [
        ['Accueil', 'accueil', 'accueil', null, ['accueil'], false, false],
        ['Projets', 'projets', 'projets', 'PROJETS_LISTER', ['projets'], false, false],
        ['Fiche projet', 'projet_voir', 'fiche', 'PROJETS_PILOTER', ['projet_voir', 'projet_historique'], true, true],
        ['Staffing', 'projet_staffing', 'staffing', 'PROJETS_PILOTER', ['projet_staffing'], true, true],
        ['Point hebdomadaire', 'projet_point_hebdo', 'point', 'PROJETS_PILOTER', ['projet_point_hebdo'], true, true],
    ];

    /** Section « Dashboards » (US-057, décision du PO du 01/01/2027) : isolée des listes, pour qui a le droit de chaque écran (directeur et administrateur). */
    private const array DASHBOARDS = [
        ['Dashboard projets', 'dashboard_projets', 'dashboard', 'BU_VOIR_PROJETS', ['dashboard_projets'], false, false],
        ['Staffing et ressources', 'staffing_ressources', 'staffing', 'BU_VOIR_STAFFING', ['staffing_ressources'], false, false],
        ['Finance', 'finance', 'finance', 'BU_VOIR_FINANCE', ['finance'], false, false],
    ];

    private const array ADMINISTRATION = [
        ['Imports', 'imports', 'imports', 'IMPORTER', ['imports', 'imports_suivi', 'imports_deposer', 'imports_rejouer', 'ecarts_sources'], false, false],
        ['Correspondances', 'correspondances', 'correspondances', 'IMPORTER', ['correspondances', 'correspondances_enregistrer'], false, false],
    ];

    public string $routeCourante = '';

    private bool $projetCherche = false;
    private ?string $projetDesigne = null;

    public function __construct(private readonly AuthorizationCheckerInterface $droits, private readonly DernierProjetConsulte $dernierProjet, private readonly PointHebdoAOuvrir $pointAOuvrir) {}

    /** @return list<EntreeMenu> */
    public function entrees(): array
    {
        return $this->construire(self::PRINCIPALES);
    }

    /** @return list<EntreeMenu> */
    public function entreesDashboards(): array
    {
        return $this->construire(self::DASHBOARDS);
    }

    /** @return list<EntreeMenu> */
    public function entreesAdministration(): array
    {
        return $this->construire(self::ADMINISTRATION);
    }

    /**
     * @param list<array{string, string, string, string|null, list<string>, bool, bool}> $definitions
     *
     * @return list<EntreeMenu>
     */
    private function construire(array $definitions): array
    {
        $entrees = [];
        foreach ($definitions as [$libelle, $route, $icone, $droit, $routesActives, $chefDeProjetSeul, $deProjet]) {
            if ((null !== $droit && !$this->droits->isGranted($droit)) || ($chefDeProjetSeul && $this->droits->isGranted('DECISIONS_VOIR'))) {
                continue;
            }
            $projet = $deProjet ? $this->projetDe($route) : null;
            $entrees[] = new EntreeMenu($libelle, null === $projet && $deProjet ? 'projets' : $route, $icone, \in_array($this->routeCourante, $routesActives, true), null === $projet ? [] : ['id' => $projet]);
        }

        return $entrees;
    }

    /**
     * Sur l'écran d'un point, l'entrée reste sur ce projet ; sans projet consulté, « Fiche projet », « Staffing » et « Point hebdomadaire » ouvrent
     * le projet à faire (US-051 : jamais la liste des projets tant que le périmètre n'est pas vide). La recherche n'a lieu qu'une fois par affichage
     * et jamais quand un projet a été consulté (aucune requête de plus hors menu complet).
     */
    private function projetDe(string $route): ?string
    {
        $dernier = $this->dernierProjet->identifiant();
        if ('projet_point_hebdo' !== $route) {
            return $dernier ?? $this->projetAOuvrir();
        }

        return 'projet_point_hebdo' === $this->routeCourante && null !== $dernier ? $dernier : ($this->projetAOuvrir() ?? $dernier);
    }

    private function projetAOuvrir(): ?string
    {
        if (!$this->projetCherche) {
            $this->projetCherche = true;
            $this->projetDesigne = $this->pointAOuvrir->projetId();
        }

        return $this->projetDesigne;
    }
}
