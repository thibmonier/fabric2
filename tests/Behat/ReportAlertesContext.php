<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-054 : accuser réception et reporter une alerte, à l'écran et par l'API (mêmes handlers, mêmes droits).
// Toutes les phrases commencent par « sur le report des alertes » : elles ne se confondent pas avec celles des autres écrans.
final class ReportAlertesContext implements Context
{
    private readonly BaseProjets $base;
    private readonly BaseAlertes $alertes;
    private string $alerte = '';
    private int $ecran = 0;
    private int $api = 0;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
        $this->alertes = new BaseAlertes($connexion);
    }

    #[Given('sur le report des alertes, une alerte :niveau ouverte sur un projet de :chef')]
    public function uneAlerteOuverte(string $niveau, string $chef): void
    {
        $projet = $this->base->creerProjet($chef, '100000', '100');
        $this->alerte = $this->alertes->ouvrir($projet, 'derive_budget', $niveau, '2026-12-10');
    }

    #[Given('sur le report des alertes, l\'alerte est reportée jusqu\'au :jour alors qu\'elle était :niveau')]
    public function lAlerteEstReportee(string $jour, string $niveau): void
    {
        $this->connexion->update('alerte', ['reportee_jusqu_au' => $jour, 'niveau_au_report' => $niveau], ['id' => $this->alerte]);
    }

    #[When('sur le report des alertes, j\'ouvre la liste des alertes')]
    public function jOuvreLaListe(): void
    {
        $this->navigateur->appeler('GET', '/alertes');
    }

    #[When('sur le report des alertes, j\'ouvre l\'onglet des alertes reportées')]
    public function jOuvreLOnglet(): void
    {
        $this->navigateur->appeler('GET', '/alertes/reportees');
    }

    #[When('sur le report des alertes, j\'accuse réception depuis la liste')]
    public function jAccuseReception(): void
    {
        $this->jOuvreLaListe();
        $formulaire = $this->page()->filter('[data-alertes-ouvertes] [data-alerte="' . $this->alerte . '"] form[data-accuser] button')->form();
        $this->navigateur->client()->submit($formulaire);
        Verifier::egal(303, $this->navigateur->reponse()->getStatusCode(), 'L\'accusé redirige vers la liste.');
    }

    #[When('sur le report des alertes, je reporte l\'alerte au :jour depuis son détail')]
    public function jeReporte(string $jour): void
    {
        $this->navigateur->appeler('GET', '/alertes/' . $this->alerte . '?reporter=1');
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'reporter', ['date' => $this->jour($jour)], 'ReportAlerte');
    }

    #[When('sur le report des alertes, je tente d\'accuser réception par l\'écran puis par l\'API')]
    public function jeTenteDAccuser(): void
    {
        $this->navigateur->appeler('POST', '/alertes/' . $this->alerte . '/accuse-reception', ['_csrf_token' => 'sans importance : le droit est jugé avant le jeton']);
        $this->ecran = $this->navigateur->reponse()->getStatusCode();
        $this->navigateur->appeler('POST', '/api/v1/alertes/' . $this->alerte . '/accuse-reception', json: '{}');
        $this->api = $this->navigateur->reponse()->getStatusCode();
    }

    #[Then('sur le report des alertes, la liste dit de l\'alerte :texte')]
    public function laListeDit(string $texte): void
    {
        $this->jOuvreLaListe();
        Verifier::vrai(str_contains($this->texte('[data-alertes-ouvertes] [data-alerte="' . $this->alerte . '"] [data-etat-alerte]'), $texte), 'La liste dit « ' . $texte . ' ».');
    }

    #[Then('sur le report des alertes, la liste n\'affiche plus l\'alerte')]
    public function laListeNAffichePlus(): void
    {
        $this->jOuvreLaListe();
        Verifier::egal(0, $this->page()->filter('[data-alertes-ouvertes] [data-alerte="' . $this->alerte . '"]')->count(), 'L\'alerte a quitté la liste des alertes ouvertes.');
    }

    #[Then('sur le report des alertes, l\'onglet des reportées montre l\'alerte avec le retour le :date')]
    public function lOngletMontre(string $date): void
    {
        $this->jOuvreLOnglet();
        Verifier::vrai(str_contains($this->texte('[data-alertes-reportees] [data-alerte="' . $this->alerte . '"]'), $date), 'L\'onglet dit le retour le ' . $date . '.');
    }

    #[Then('sur le report des alertes, l\'API des alertes reportées donne le même retour le :jour')]
    public function lApiDonneLeMemeRetour(string $jour): void
    {
        $this->navigateur->appeler('GET', '/api/v1/alertes?reportees=1');
        $liste = json_decode((string) $this->navigateur->reponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $premiere = \is_array($liste) && \is_array($liste[0] ?? null) ? $liste[0] : null;
        Verifier::vrai(null !== $premiere, 'L\'API liste l\'alerte reportée.');
        Verifier::egal([$this->alerte, $jour], [$premiere['id'] ?? null, $premiere['reporteeJusquAu'] ?? null], 'Même alerte, même date de retour que l\'écran.');
    }

    #[Then('sur le report des alertes, le report est refusé avec le message :message')]
    public function leReportEstRefuse(string $message): void
    {
        Verifier::vrai(str_contains($this->texte('[data-report-erreurs]'), $message), 'Le formulaire dit « ' . $message . ' ».');
        $reporte = $this->connexion->fetchOne('SELECT reportee_jusqu_au FROM alerte WHERE id = :id', ['id' => $this->alerte]);
        Verifier::vrai(false === $reporte || null === $reporte, 'Aucun report n\'est enregistré.');
    }

    #[Then('sur le report des alertes, l\'écran et l\'API refusent avec le statut :statut')]
    public function ecranEtApiRefusent(int $statut): void
    {
        Verifier::egal([$statut, $statut], [$this->ecran, $this->api], 'Statuts de l\'écran et de l\'API.');
    }

    /** « +5 » : jour civil de Paris décalé de cinq jours par rapport à l'horloge figée ; une date ISO reste telle quelle. */
    private function jour(string $jour): string
    {
        return str_starts_with($jour, '+') ? HorlogeFigee::jour($jour . ' days') : $jour;
    }

    private function texte(string $selecteur): string
    {
        return trim(preg_replace('/\s+/u', ' ', $this->page()->filter($selecteur)->first()->text()) ?? '');
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
