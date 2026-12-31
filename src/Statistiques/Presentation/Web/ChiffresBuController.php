<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Application\ChiffresBu\RegistreIndicateurs;
use App\Statistiques\Presentation\DroitChiffresBu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/** Détail d'un chiffre de la BU : tendance sur six mois, formule et calcul. Même handler et même droit (BuVoter) que l'API. */
#[AsController]
final readonly class ChiffresBuController
{
    public function __construct(private Environment $twig, private DroitChiffresBu $droit, private ChiffresBuHandler $chiffres, private RegistreIndicateurs $indicateurs) {}

    #[Route('/bu/chiffres/{indicateur}', name: 'bu_chiffre', methods: ['GET'])]
    public function detail(string $indicateur, Request $requete): Response
    {
        $this->droit->exigerVoir();
        // Liste fermée des indicateurs : tout autre nom est inconnu (404).
        $strategie = $this->indicateurs->parCode($indicateur) ?? throw new NotFoundHttpException('Chiffre inconnu.');
        $mois = $requete->query->get('mois');

        try {
            $donnees = ($this->chiffres)(null === $mois ? null : (string) $mois);
        } catch (\InvalidArgumentException $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $chiffre = array_find($donnees->chiffres, static fn($c): bool => $c->code === $strategie->code()) ?? throw new NotFoundHttpException('Chiffre inconnu.');

        return new Response($this->twig->render('bu/chiffre.html.twig', ['donnees' => $donnees, 'vue' => new ChiffreBuVue($chiffre, $strategie, $donnees->joursOuvresEcoules < $donnees->joursOuvresDuMois)]));
    }
}
