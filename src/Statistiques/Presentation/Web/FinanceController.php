<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ConsulterFinance\ColonneFinance;
use App\Statistiques\Application\ConsulterFinance\ConsulterFinance;
use App\Statistiques\Application\ConsulterFinance\ConsulterFinanceHandler;
use App\Statistiques\Domain\FiltreInconnu;
use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\PeriodeFinance;
use App\Statistiques\Presentation\DroitFinance;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/** Écran Finance du directeur : mêmes handler et droit (BuVoter) que l'API, aucune règle métier ici. Les filtres et le tri vivent dans l'adresse. */
#[AsController]
final readonly class FinanceController
{
    public function __construct(private Environment $twig, private DroitFinance $droit, private ConsulterFinanceHandler $finance) {}

    #[Route('/finance', name: 'finance', methods: ['GET'])]
    public function __invoke(Request $requete): Response
    {
        $this->droit->exigerVoir();
        $parametre = static fn(string $nom): ?string => $requete->query->has($nom) ? $requete->query->getString($nom) : null;
        $erreurFiltre = null;
        try {
            $filtres = FiltresFinance::depuis($parametre('periode'), $parametre('client'), $parametre('type'), $parametre('chefProjet'));
        } catch (\InvalidArgumentException $erreur) {
            // Un lien enregistré peut viser un client disparu : la page s'affiche sans filtre et le dit (l'API garde sa 422).
            $erreurFiltre = FiltreInconnu::pourEcran($erreur);
            $filtres = FiltresFinance::depuis(null, null, null, null);
        }
        $tri = ColonneFinance::depuis($parametre('tri'));
        // Sans ordre demandé, la marge perdue part du pire (décroissante) ; les autres colonnes, du plus grand au plus petit sauf le nom.
        $ordre = $parametre('ordre');
        $descendant = null === $ordre || '' === $ordre ? ColonneFinance::Nom !== $tri : 'desc' === $ordre;
        $donnees = ($this->finance)(new ConsulterFinance($filtres, $tri, $descendant));

        return new Response($this->twig->render('finance/index.html.twig', [
            'vue' => new FinanceVue($donnees),
            'clients' => $this->finance->clients(),
            'chefs' => $this->finance->chefsDeProjet(),
            'erreurFiltre' => $erreurFiltre,
            'periodes' => array_column(array_map(static fn(PeriodeFinance $p): array => [$p->value, $p->libelle()], PeriodeFinance::cases()), 1, 0),
        ]));
    }
}
