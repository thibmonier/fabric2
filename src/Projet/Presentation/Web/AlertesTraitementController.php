<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Alertes\AccuserAlerte;
use App\Projet\Application\Alertes\AccuserAlerteHandler;
use App\Projet\Application\Alertes\DetailAlerteHandler;
use App\Projet\Application\Alertes\LeverReport;
use App\Projet\Application\Alertes\LeverReportHandler;
use App\Projet\Domain\AlerteInconnue;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Accuser réception d'une alerte et lever son report : mêmes handlers et même droit (ALERTE_TRAITER) que l'API. Le report se pose par le composant ReportAlerte. */
#[AsController]
final readonly class AlertesTraitementController
{
    public function __construct(
        private DroitProjets $droit,
        private AuteurConnecte $auteur,
        private DetailAlerteHandler $detail,
        private AccuserAlerteHandler $accuser,
        private LeverReportHandler $leverReport,
        private TraitementAlerteExtension $jetons,
    ) {}

    #[Route('/alertes/{id}/accuse-reception', name: 'alerte_accuser', methods: ['POST'])]
    public function accuser(string $id, Request $requete): Response
    {
        return $this->traiter($id, $requete, function () use ($id): string {
            $alerte = ($this->accuser)(new AccuserAlerte($id, $this->auteur->code()));

            return 'Réception accusée pour ' . $alerte->projetNom . '. L\'alerte reste ouverte et comptée ; elle se ferme seule quand sa cause disparaît.';
        });
    }

    #[Route('/alertes/{id}/lever-report', name: 'alerte_lever_report', methods: ['POST'])]
    public function leverReport(string $id, Request $requete): Response
    {
        return $this->traiter($id, $requete, function () use ($id): string {
            $alerte = ($this->leverReport)(new LeverReport($id));

            return 'Report annulé pour ' . $alerte->projetNom . ' : l\'alerte est de retour dans la liste des alertes ouvertes.';
        });
    }

    /** @param \Closure(): string $action retourne le message de confirmation */
    private function traiter(string $id, Request $requete, \Closure $action): Response
    {
        try {
            $this->droit->exigerTraiterAlerte(($this->detail)($id)->alerte);
            if (!$this->jetons->jetonValide($requete->request->getString('_csrf_token'))) {
                return new Response('Le formulaire a expiré : rechargez la page et recommencez.', Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $message = $action();
        } catch (AlerteInconnue $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $session = $requete->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('alerte', $message);
        }

        return new RedirectResponse($this->retour($requete, $id), Response::HTTP_SEE_OTHER);
    }

    /** Retour à l'écran d'origine, sur nos seuls chemins d'alertes et d'accueil (jamais une adresse externe). */
    private function retour(Request $requete, string $id): string
    {
        $retour = $requete->request->getString('retour');

        return 1 === preg_match('#^/(alertes|accueil)(?:[/?\#][\w/?=&%.\#-]*)?$#', $retour) ? $retour : '/alertes/' . $id;
    }
}
