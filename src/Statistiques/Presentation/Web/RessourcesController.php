<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ConsulterRessources\ConsulterRessourcesHandler;
use App\Statistiques\Application\ConsulterRessources\HorizonRessources;
use App\Statistiques\Domain\FiltreInconnu;
use App\Statistiques\Presentation\DroitStaffingBu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/** Écran « Staffing et ressources » (maquette dashboard-staffing) : même handler et même droit (BuVoter) que l'API ; filtres et horizon dans l'adresse. */
#[AsController]
final readonly class RessourcesController
{
    public function __construct(private Environment $twig, private DroitStaffingBu $droit, private ConsulterRessourcesHandler $ressources) {}

    #[Route('/staffing', name: 'staffing_ressources', methods: ['GET'])]
    public function __invoke(Request $requete): Response
    {
        $this->droit->exigerVoir();
        // Le formulaire envoie « Tous » comme une valeur vide : ni horizon ni profil imposés.
        $horizon = $requete->query->getString('horizon');
        $profil = $requete->query->getString('profil');
        $client = $requete->query->getString('client');
        $type = $requete->query->getString('type');

        $erreurFiltre = null;
        try {
            $ressources = ($this->ressources)('' === $horizon ? null : $horizon, '' === $profil ? null : $profil, '' === $client ? null : $client, '' === $type ? null : $type);
        } catch (\InvalidArgumentException $erreur) {
            // Un lien enregistré peut viser un profil disparu : la page s'affiche sans filtre et le dit (l'API garde sa 422).
            $erreurFiltre = FiltreInconnu::pourEcran($erreur);
            $ressources = ($this->ressources)(null, null, null, null);
            [$horizon, $profil, $client, $type] = ['', '', '', ''];
        }

        return new Response($this->twig->render('staffing/ressources.html.twig', ['vue' => new RessourcesVue($ressources), 'horizons' => HorizonRessources::cases(), 'filtreActif' => '' !== $horizon || '' !== $profil || '' !== $client || '' !== $type, 'erreurFiltre' => $erreurFiltre]));
    }
}
