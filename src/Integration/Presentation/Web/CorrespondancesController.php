<?php

declare(strict_types=1);

// Story: US-004, US-038

namespace App\Integration\Presentation\Web;

use App\Integration\Application\EnregistrerCorrespondance;
use App\Integration\Application\EnregistrerCorrespondanceHandler;
use App\Integration\Application\ListerCorrespondancesHandler;
use App\Integration\Application\ListerIdentifiantsInconnusHandler;
use App\Integration\Application\ListerSourcesHandler;
use App\Integration\Application\ProposerObjetsHandler;
use App\Integration\Domain\CorrespondanceInvalide;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\TypeObjet;
use App\Integration\Presentation\AuteurConnecte;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Twig\Environment;

/** Écran Correspondances : mêmes handlers et même droit (IMPORTER) que l'API. Aucune règle métier ici. */
#[AsController]
#[IsGranted('IMPORTER')]
final readonly class CorrespondancesController
{
    public const string JETON_CSRF = 'correspondance';

    public function __construct(
        private Environment $twig,
        private ListerCorrespondancesHandler $lister,
        private ListerIdentifiantsInconnusHandler $inconnus,
        private ListerSourcesHandler $sources,
        private ProposerObjetsHandler $objets,
        private EnregistrerCorrespondanceHandler $enregistrer,
        private AuteurConnecte $auteur,
        private CsrfTokenManagerInterface $jetons,
    ) {}

    #[Route('/correspondances', name: 'correspondances', methods: ['GET'])]
    public function index(): Response
    {
        return $this->afficher();
    }

    #[Route('/correspondances', name: 'correspondances_enregistrer', methods: ['POST'])]
    public function enregistrer(Request $requete): Response
    {
        if (!$this->jetons->isTokenValid(new CsrfToken(self::JETON_CSRF, $requete->request->getString('_csrf_token')))) {
            return $this->afficher('Le formulaire a expiré : rechargez la page et recommencez.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            ($this->enregistrer)(new EnregistrerCorrespondance(
                $requete->request->getString('source'),
                $requete->request->getString('type'),
                $requete->request->getString('cle_source'),
                $requete->request->getString('id_interne'),
                $this->auteur->code(),
            ));
        } catch (SourceInconnue|CorrespondanceInvalide $erreur) {
            return $this->afficher($erreur->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new RedirectResponse($this->destination($requete->request->getString('retour')), Response::HTTP_SEE_OTHER);
    }

    // Seul un import (identifiant valide) est une destination : jamais une adresse fournie par le client.
    private function destination(string $retour): string
    {
        return Uuid::isValid($retour) ? '/imports/' . $retour : '/correspondances';
    }

    private function afficher(?string $erreur = null, int $statut = Response::HTTP_OK): Response
    {
        return new Response($this->twig->render('imports/correspondances.html.twig', [
            'erreur' => $erreur,
            'sources' => ($this->sources)(),
            'types' => array_filter(TypeObjet::cases(), static fn(TypeObjet $type): bool => $type->estReference()),
            'objets' => ($this->objets)(),
            'inconnus' => ($this->inconnus)(),
            'correspondances' => ($this->lister)(),
            'jeton' => $this->jetons->getToken(self::JETON_CSRF)->getValue(),
        ]), $statut);
    }
}
