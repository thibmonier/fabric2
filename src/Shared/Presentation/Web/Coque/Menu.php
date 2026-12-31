<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Web\Coque;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// Barre latérale (maquettes accueil-chef-de-projet, accueil-directeur) : les entrées suivent les droits, pas le rôle.
// Finance (maquette du directeur) : écran non livré, donc aucune entrée (pas de lien mort). Staffing et ressources : directeur et administrateur.
#[AsTwigComponent('Coque:Menu', template: 'components/Coque/Menu.html.twig')]
final class Menu
{
    /**
     * [libellé, route, icône, droit requis (null : tous), routes qui activent l'entrée, réservée au profil sans DECISIONS_VOIR (le chef de projet), route d'un projet].
     * Une entrée « de projet » ouvre le dernier projet consulté, la liste des projets à défaut.
     */
    private const array PRINCIPALES = [
        ['Accueil', 'accueil', 'accueil', null, ['accueil'], false, false],
        ['Projets', 'projets', 'projets', 'PROJETS_LISTER', ['projets'], false, false],
        ['Staffing et ressources', 'staffing_ressources', 'staffing', 'BU_VOIR_STAFFING', ['staffing_ressources'], false, false],
        ['Fiche projet', 'projet_voir', 'fiche', 'PROJETS_LISTER', ['projet_voir', 'projet_historique'], true, true],
        ['Point hebdomadaire', 'projet_point_hebdo', 'point', 'PROJETS_LISTER', ['projet_point_hebdo'], true, true],
    ];

    private const array ADMINISTRATION = [
        ['Imports', 'imports', 'imports', 'IMPORTER', ['imports', 'imports_suivi', 'imports_deposer', 'imports_rejouer'], false, false],
        ['Correspondances', 'correspondances', 'correspondances', 'IMPORTER', ['correspondances', 'correspondances_enregistrer'], false, false],
    ];

    public string $routeCourante = '';

    public function __construct(private readonly AuthorizationCheckerInterface $droits, private readonly DernierProjetConsulte $dernierProjet) {}

    /** @return list<EntreeMenu> */
    public function entrees(): array
    {
        return $this->construire(self::PRINCIPALES);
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
            $projet = $deProjet ? $this->dernierProjet->identifiant() : null;
            $entrees[] = new EntreeMenu($libelle, null === $projet && $deProjet ? 'projets' : $route, $icone, \in_array($this->routeCourante, $routesActives, true), null === $projet ? [] : ['id' => $projet]);
        }

        return $entrees;
    }
}
