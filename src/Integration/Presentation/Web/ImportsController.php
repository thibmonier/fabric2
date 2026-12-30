<?php

declare(strict_types=1);

// Story: US-002, US-004, US-016

namespace App\Integration\Presentation\Web;

use App\Integration\Application\ConsulterImportHandler;
use App\Integration\Application\DeposerFichierHandler;
use App\Integration\Application\ListerEchecs\ListerEchecsHandler;
use App\Integration\Application\ListerImportsHandler;
use App\Integration\Application\ListerSourcesHandler;
use App\Integration\Application\ProposerObjetsHandler;
use App\Integration\Application\RejouerImportHandler;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ImportNonRejouable;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\TypeObjet;
use App\Integration\Presentation\LimiteDepot;
use App\Integration\Presentation\RequeteDepot;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Environment;

/** Écran Imports : mêmes handlers et même droit (IMPORTER) que l'API. Aucune règle métier ici. */
#[AsController]
#[IsGranted('IMPORTER')]
final readonly class ImportsController
{
    private const string JETON_CSRF = 'import';
    private const string JETON_REJEU = 'rejeu';

    public function __construct(
        private Environment $twig,
        private RequeteDepot $depot,
        private LimiteDepot $limite,
        private DeposerFichierHandler $deposer,
        private ConsulterImportHandler $consulter,
        private ListerImportsHandler $lister,
        private ListerSourcesHandler $sources,
        private ProposerObjetsHandler $objets,
        private RejouerImportHandler $rejouer,
        private CsrfTokenManagerInterface $jetons,
        private ListerEchecsHandler $echecs,
    ) {}

    #[Route('/imports', name: 'imports', methods: ['GET'])]
    public function index(): Response
    {
        return $this->afficherDepot();
    }

    #[Route('/imports', name: 'imports_deposer', methods: ['POST'])]
    public function deposer(Request $requete): Response
    {
        if (!$this->jetons->isTokenValid(new CsrfToken(self::JETON_CSRF, $requete->request->getString('_csrf_token')))) {
            return $this->afficherDepot('Le formulaire a expiré : rechargez la page et recommencez.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->limite->exiger($requete);
        try {
            $id = ($this->deposer)($this->depot->commande($requete));
        } catch (FichierInvalide|SourceInconnue $erreur) {
            return $this->afficherDepot($erreur->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (ImportEnCours $erreur) {
            return $this->afficherDepot($erreur->getMessage(), Response::HTTP_CONFLICT);
        }

        return new RedirectResponse('/imports/' . $id, Response::HTTP_SEE_OTHER);
    }

    #[Route('/imports/{id}', name: 'imports_suivi', methods: ['GET'])]
    public function suivi(string $id): Response
    {
        return $this->afficherSuivi($id);
    }

    // Même handler que le rejeu par l'API (redépôt du même fichier) : le fichier conservé repart au traitement.
    #[Route('/imports/{id}/rejouer', name: 'imports_rejouer', methods: ['POST'])]
    public function rejouer(string $id, Request $requete): Response
    {
        if (!$this->jetons->isTokenValid(new CsrfToken(self::JETON_REJEU, $requete->request->getString('_csrf_token')))) {
            return $this->afficherSuivi($id, 'Le formulaire a expiré : rechargez la page et recommencez.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            ($this->rejouer)($id);
        } catch (ImportInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (ImportNonRejouable|ImportEnCours $erreur) {
            return $this->afficherSuivi($id, $erreur->getMessage(), Response::HTTP_CONFLICT);
        }

        return new RedirectResponse('/imports/' . $id, Response::HTTP_SEE_OTHER);
    }

    private function afficherSuivi(string $id, ?string $erreur = null, int $statut = Response::HTTP_OK): Response
    {
        try {
            $suivi = ($this->consulter)($id);
        } catch (ImportInconnu $inconnu) {
            throw new NotFoundHttpException($inconnu->getMessage(), $inconnu);
        }

        return new Response($this->twig->render('imports/suivi.html.twig', [
            'suivi' => $suivi,
            'erreur' => $erreur,
            'objets' => ($this->objets)(),
            'jeton' => $this->jetons->getToken(CorrespondancesController::JETON_CSRF)->getValue(),
            'jetonRejeu' => $this->jetons->getToken(self::JETON_REJEU)->getValue(),
        ]), $statut);
    }

    private function afficherDepot(?string $erreur = null, int $statut = Response::HTTP_OK): Response
    {
        return new Response($this->twig->render('imports/index.html.twig', [
            'erreur' => $erreur,
            'sources' => ($this->sources)(),
            'types' => TypeObjet::cases(),
            'imports' => ($this->lister)(),
            'echecs' => ($this->echecs)(),
            'jeton' => $this->jetons->getToken(self::JETON_CSRF)->getValue(),
        ]), $statut);
    }
}
