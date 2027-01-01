<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Alertes\DetailAlerteHandler;
use App\Projet\Application\Alertes\ReporterAlerte;
use App\Projet\Application\Alertes\ReporterAlerteHandler;
use App\Projet\Domain\AlerteInconnue;
use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Presentation\DroitProjets;
use App\Shared\Domain\Horloge;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/** Formulaire de report d'une alerte (choix rapides et date libre). Même handler, mêmes règles (1 à 30 jours) et même droit que POST /api/v1/alertes/{id}/report. */
#[AsLiveComponent('ReportAlerte', template: 'components/ReportAlerte.html.twig')]
final class ReportAlerte
{
    use DefaultActionTrait;

    /** Choix rapides proposés, en jours (30 jours au plus, ADR-013). */
    public const array CHOIX = [3, 7, 14, 30];

    #[LiveProp]
    public string $alerteId = '';

    #[LiveProp]
    public bool $ouvert = false;

    #[LiveProp(writable: true)]
    public string $date = '';

    /** @var array<string, string> message par champ, posé par la dernière action */
    public array $erreurs = [];

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly DetailAlerteHandler $detail,
        private readonly ReporterAlerteHandler $reporter,
        private readonly Horloge $horloge,
        private readonly RequestStack $requetes,
    ) {}

    #[LiveAction]
    public function ouvrir(): void
    {
        $this->exiger();
        $this->ouvert = true;
    }

    #[LiveAction]
    public function annuler(): void
    {
        $this->ouvert = false;
        $this->date = '';
    }

    #[LiveAction]
    public function choisir(#[LiveArg] int $jours): void
    {
        $this->exiger();
        $this->ouvert = true;
        $this->date = $this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->modify(\sprintf('+%d days', max(1, min($jours, 30))))->format('Y-m-d');
    }

    #[LiveAction]
    public function reporter(): ?RedirectResponse
    {
        $alerte = $this->exiger();
        $this->ouvert = true;
        try {
            ($this->reporter)(new ReporterAlerte($this->alerteId, $this->date));
        } catch (ChampsInvalides $erreur) {
            $this->erreurs = $erreur->erreurs;

            return null;
        } catch (AlerteInconnue $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $session = $this->requetes->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('alerte', 'Alerte reportée pour ' . $alerte->projetNom . ' : elle revient à la date choisie, ou avant si son niveau s\'aggrave. Le directeur la voit toujours.');
        }

        return new RedirectResponse('/alertes/' . $this->alerteId, 303);
    }

    private function exiger(): AlerteVue
    {
        try {
            $alerte = ($this->detail)($this->alerteId)->alerte;
        } catch (AlerteInconnue $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerTraiterAlerte($alerte);

        return $alerte;
    }
}
