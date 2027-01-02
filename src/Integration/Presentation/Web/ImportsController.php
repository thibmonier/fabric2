<?php

declare(strict_types=1);

// Story: US-002, US-004, US-016, US-024, US-043, US-067

namespace App\Integration\Presentation\Web;

use App\Integration\Application\ConsulterDernierExportFloatHandler;
use App\Integration\Application\ConsulterImportHandler;
use App\Integration\Application\ConsulterSourceFloatHandler;
use App\Integration\Application\DeposerExportFloatPeople;
use App\Integration\Application\DeposerExportFloatPeopleHandler;
use App\Integration\Application\DeposerFichierHandler;
use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\LancerImportFloatHandler;
use App\Integration\Application\ListerEchecs\ListerEchecsHandler;
use App\Integration\Application\ListerImportsHandler;
use App\Integration\Application\ListerSourcesHandler;
use App\Integration\Application\ProposerObjetsHandler;
use App\Integration\Application\RejouerImportHandler;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ImportNonRejouable;
use App\Integration\Domain\ModeConnecteurFloat;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\TypeObjet;
use App\Integration\Presentation\LimiteDepot;
use App\Integration\Presentation\RequeteDepot;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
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
    private const string JETON_FLOAT = 'import_float';
    private const string JETON_FLOAT_CSV = 'import_float_csv';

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
        private ConsulterSourceFloatHandler $sourceFloat,
        private LancerImportFloatHandler $lancerFloat,
        private ModeConnecteurFloat $modeFloat,
        private DeposerExportFloatPeopleHandler $deposerExportFloat,
        private ConsulterDernierExportFloatHandler $dernierExportFloat,
        private MemoireDepotFloat $memoireDepot,
    ) {}

    #[Route('/imports', name: 'imports', methods: ['GET'])]
    public function index(Request $requete): Response
    {
        return $this->afficherDepot($requete);
    }

    #[Route('/imports', name: 'imports_deposer', methods: ['POST'])]
    public function deposer(Request $requete): Response
    {
        if (!$this->jetons->isTokenValid(new CsrfToken(self::JETON_CSRF, $requete->request->getString('_csrf_token')))) {
            return $this->afficherDepot($requete, 'Le formulaire a expiré : rechargez la page et recommencez.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->limite->exiger($requete);
        try {
            $id = ($this->deposer)($this->depot->commande($requete));
        } catch (FichierInvalide|SourceInconnue $erreur) {
            return $this->afficherDepot($requete, $erreur->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (ImportEnCours $erreur) {
            return $this->afficherDepot($requete, $erreur->getMessage(), Response::HTTP_CONFLICT);
        }

        return new RedirectResponse('/imports/' . $id, Response::HTTP_SEE_OTHER);
    }

    // Même handler que la commande, le Scheduler et POST /api/v1/imports/float : l'import se traite ensuite dans le worker.
    #[Route('/imports/float', name: 'imports_float', methods: ['POST'])]
    public function lancerFloat(Request $requete): Response
    {
        if (!$this->jetons->isTokenValid(new CsrfToken(self::JETON_FLOAT, $requete->request->getString('_csrf_token')))) {
            return $this->afficherDepot($requete, 'Le formulaire a expiré : rechargez la page et recommencez.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $id = ($this->lancerFloat)(new LancerImportFloat());
        } catch (ImportEnCours|SourceInconnue $erreur) {
            return $this->afficherDepot($requete, $erreur->getMessage(), $erreur instanceof ImportEnCours ? Response::HTTP_CONFLICT : Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $session = $requete->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('import_float', $id);
        }

        return new RedirectResponse('/imports', Response::HTTP_SEE_OTHER);
    }

    // Un dépôt, deux imports (affectations puis absences) : même handler de dépôt que POST /api/v1/imports, qui les prend un par un.
    #[Route('/imports/float-csv', name: 'imports_float_csv', methods: ['POST'])]
    public function deposerFloatCsv(Request $requete): Response
    {
        if (!$this->jetons->isTokenValid(new CsrfToken(self::JETON_FLOAT_CSV, $requete->request->getString('_csrf_token')))) {
            return $this->afficherDepot($requete, statut: Response::HTTP_UNPROCESSABLE_ENTITY, erreurCsv: 'Le formulaire a expiré : rechargez la page et recommencez.');
        }

        $this->limite->exiger($requete);
        try {
            $commande = $this->depot->commande($requete);
            $depose = ($this->deposerExportFloat)(new DeposerExportFloatPeople($commande->cheminTemporaire, $commande->nomFichier));
        } catch (FichierInvalide|SourceInconnue $erreur) {
            return $this->afficherDepot($requete, statut: Response::HTTP_UNPROCESSABLE_ENTITY, erreurCsv: $erreur->getMessage());
        } catch (ImportEnCours $erreur) {
            return $this->afficherDepot($requete, statut: Response::HTTP_CONFLICT, erreurCsv: $erreur->getMessage());
        }
        $this->memoireDepot->retenir($requete->getSession(), $depose);

        return new RedirectResponse('/imports', Response::HTTP_SEE_OTHER);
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

    private function afficherDepot(Request $requete, ?string $erreur = null, int $statut = Response::HTTP_OK, ?string $erreurCsv = null): Response
    {
        return new Response($this->twig->render('imports/index.html.twig', [
            'erreur' => $erreur,
            // Les sources lues par API n'ont pas de fichier à déposer : elles ont leur propre carte.
            'erreurCsv' => $erreurCsv,
            'exportFloat' => $this->exportFloat($requete),
            'dernierExportFloat' => ($this->dernierExportFloat)(),
            'jetonFloatCsv' => $this->jetons->getToken(self::JETON_FLOAT_CSV)->getValue(),
            // Ni les sources lues par API ni l'export Float (deux types, sa propre carte) n'ont leur place dans ce formulaire.
            'sources' => array_values(array_filter(($this->sources)(), static fn(Source $source): bool => !$source->estUneApi() && Source::FLOAT_PEOPLE !== $source->code)),
            'float' => ($this->sourceFloat)(),
            'floatReel' => $this->modeFloat->estReel(),
            'jetonFloat' => $this->jetons->getToken(self::JETON_FLOAT)->getValue(),
            'types' => TypeObjet::cases(),
            'imports' => ($this->lister)(),
            'echecs' => ($this->echecs)(),
            'jeton' => $this->jetons->getToken(self::JETON_CSRF)->getValue(),
        ]), $statut);
    }

    private function exportFloat(Request $requete): ?ExportFloatVue
    {
        $depot = $this->memoireDepot->retrouver($requete->getSession());
        if (null === $depot) {
            return null;
        }
        try {
            return new ExportFloatVue($depot['resume'], ($this->consulter)($depot['affectations']), ($this->consulter)($depot['absences']));
        } catch (ImportInconnu) {
            return null;
        }
    }
}
