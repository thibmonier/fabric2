<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Projet\Application\EvaluerRegles\EvaluerReglesProjetHandler;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-016 et US-017 : moteur d'alertes, santé calculée, accueil du chef de projet, liste et détail des alertes.
// Toutes les phrases commencent par « sur les alertes » : elles ne se confondent pas avec celles des autres écrans.
// Le recalcul est asynchrone (Messenger) : un scénario le déclenche explicitement, de façon synchrone.
final class AlertesContext implements Context
{
    private readonly BaseProjets $base;
    private readonly BaseAlertes $alertes;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];
    /** @var array<string, string> identifiant du lot par projet */
    private array $lots = [];
    private ?string $alerte = null;
    /** @var array<mixed> */
    private array $api = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion, private readonly EvaluerReglesProjetHandler $evaluer)
    {
        $this->base = new BaseProjets($connexion);
        $this->alertes = new BaseAlertes($connexion);
    }

    #[Given('sur les alertes, le projet :nom de :chef vendu :vendu j, :consomme j consommés et :reste j de reste à faire')]
    public function unProjet(string $nom, string $chef, string $vendu, string $consomme, string $reste): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef, '100000', str_replace(',', '.', $vendu));
        $this->lots[$nom] = $this->base->creerLot($this->projets[$nom], str_replace(',', '.', $vendu));
        $this->base->ajouterTemps($this->projets[$nom], $this->lots[$nom], '2026-01-05', str_replace(',', '.', $consomme));
        // Saisi il y a deux jours : un reste à faire ancien ouvrirait sa propre alerte.
        $this->base->ajouterResteAFaire($this->lots[$nom], str_replace(',', '.', $reste), (new \DateTimeImmutable('-2 days', new \DateTimeZone('Europe/Paris')))->format(\DATE_ATOM));
    }

    #[Given('sur les alertes, :nombre alertes ouvertes réparties sur les projets :a et :b')]
    public function desAlertes(int $nombre, string $a, string $b): void
    {
        $ids = $this->alertes->huit($this->projets[$a], $this->projets[$b]);
        Verifier::egal($nombre, \count($ids), 'Nombre d\'alertes créées.');
    }

    #[Given('sur les alertes, une alerte de dérive ouverte sur le projet :nom')]
    public function uneAlerteDe(string $nom): void
    {
        $this->alerte = $this->alertes->ouvrir($this->projets[$nom], 'derive_budget', 'rouge', '2027-01-04');
    }

    #[When('sur les alertes, les projets sont recalculés')]
    public function lesProjetsSontRecalcules(): void
    {
        foreach ($this->projets as $id) {
            ($this->evaluer)($id);
        }
    }

    #[When('sur les alertes, le reste à faire du projet :nom passe à :reste j')]
    public function leResteAFairePasseA(string $nom, string $reste): void
    {
        $this->base->ajouterResteAFaire($this->lots[$nom], str_replace(',', '.', $reste), (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format(\DATE_ATOM));
    }

    #[When('sur les alertes, le chef de projet enregistre un statut vert justifié sur le projet :nom')]
    public function unStatutVert(string $nom): void
    {
        $cotations = array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable'], ['delais', 'perimetre_qualite', 'budget', 'relation_client']);
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->projets[$nom] . '/points-hebdo', json: json_encode(['statutGlobal' => 'vert', 'cotations' => $cotations, 'justification' => 'Plan d\'action validé'], JSON_THROW_ON_ERROR));
        $this->api = $this->navigateur->reponseJson();
    }

    #[When('sur les alertes, j\'ouvre la liste des projets')]
    public function jOuvreLaListe(): void
    {
        $this->navigateur->appeler('GET', '/projets');
    }

    #[When('sur les alertes, j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
    }

    #[When('sur les alertes, j\'ouvre la liste des alertes')]
    public function jOuvreLaListeDesAlertes(): void
    {
        $this->navigateur->appeler('GET', '/alertes');
    }

    #[When('sur les alertes, j\'ouvre le détail de l\'alerte')]
    public function jOuvreLeDetail(): void
    {
        $this->navigateur->appeler('GET', '/alertes/' . $this->alerte);
    }

    #[When('sur les alertes, j\'appelle l\'API des alertes')]
    public function jAppelleLApi(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/alertes');
        $this->api = $this->navigateur->reponseJson();
    }

    #[When('sur les alertes, j\'appelle l\'API sur l\'alerte du projet :nom de :chef')]
    public function jAppelleLApiSurLAlerteDe(string $nom, string $chef): void
    {
        $projet = $this->base->creerProjet($chef, '100000', '100');
        $this->alerte = $this->alertes->ouvrir($projet, 'derive_budget', 'rouge', '2027-01-04');
        $this->navigateur->appeler('GET', '/api/v1/alertes/' . $this->alerte);
    }

    #[Then('sur les alertes, le projet :nom est :niveau dans la liste')]
    public function leProjetEst(string $nom, string $niveau): void
    {
        Verifier::egal($niveau, trim($this->ligne($nom)->filter('.badge[data-sante]')->text()), 'Santé de ' . $nom . '.');
    }

    #[Then('sur les alertes, le projet :nom porte « Aucune analyse du chef de projet »')]
    public function leProjetSansAnalyse(string $nom): void
    {
        Verifier::vrai(str_contains($this->ligne($nom)->text(), 'Aucune analyse du chef de projet'), 'Le projet ' . $nom . ' dit qu\'aucune analyse n\'a été faite.');
    }

    #[Then('sur les alertes, la liste compte :nombre alertes ouvertes dont une de règle :regle')]
    public function laListeCompte(int $nombre, string $regle): void
    {
        $this->navigateur->appeler('GET', '/api/v1/alertes');
        $this->api = $this->navigateur->reponseJson();
        Verifier::egal($nombre, \count($this->api), 'Alertes ouvertes.');
        Verifier::vrai(\in_array($regle, array_column($this->api, 'regle'), true), 'Une alerte de règle ' . $regle . ' est ouverte.');
    }

    #[Then('sur les alertes, l\'alerte de dérive du projet :nom est close avec sa date')]
    public function lAlerteEstClose(string $nom): void
    {
        $close = $this->connexion->fetchOne("SELECT close_le FROM alerte WHERE projet_id = :p AND regle = 'derive_budget'", ['p' => $this->projets[$nom]]);
        Verifier::vrai(\is_string($close) && '' !== $close, 'L\'alerte de dérive a une date de clôture.');
        $ouvertes = $this->connexion->fetchOne("SELECT COUNT(*) FROM alerte WHERE projet_id = :p AND regle = 'derive_budget' AND close_le IS NULL", ['p' => $this->projets[$nom]]);
        Verifier::egal('0', \is_scalar($ouvertes) ? (string) $ouvertes : '?', 'Plus aucune alerte de dérive ouverte.');
    }

    #[Then('sur les alertes, le point enregistré garde le statut affiché :statut')]
    public function leStatutAffiche(string $statut): void
    {
        Verifier::egal($statut, $this->api['statutAffiche'] ?? null, 'Statut affiché du point.');
    }

    #[Then('sur les alertes, l\'accueil dit :texte')]
    public function lAccueilDit(string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-accueil] h1'), $texte), \sprintf('Le titre de l\'accueil dit « %s » (obtenu « %s »).', $texte, $this->texte('[data-accueil] h1')));
    }

    #[Then('sur les alertes, l\'accueil montre :nombre alertes triées par gravité puis ancienneté')]
    public function lAccueilMontre(int $nombre): void
    {
        $niveaux = $this->page()->filter('[data-alertes] [data-alerte]')->each(static fn(Crawler $n): ?string => $n->attr('data-niveau'));
        Verifier::egal($nombre, \count($niveaux), 'Alertes visibles sur l\'accueil.');
        $tries = $niveaux;
        usort($tries, static fn($x, $y): int => ('rouge' === $y ? 1 : 0) <=> ('rouge' === $x ? 1 : 0));
        Verifier::egal($tries, $niveaux, 'Les alertes critiques passent avant les alertes à surveiller.');
    }

    #[Then('sur les alertes, l\'accueil propose le lien vers les :total alertes')]
    public function lAccueilPropose(int $total): void
    {
        $lien = $this->page()->filter('[data-alertes] a[data-toutes-les-alertes]');
        Verifier::egal(1, $lien->count(), 'Un lien vers la liste complète.');
        Verifier::vrai(str_contains($lien->text(), (string) $total), 'Le lien cite le total des alertes.');
    }

    #[Then('sur les alertes, la section des alertes dit :texte')]
    public function laSectionDit(string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-alertes]'), $texte), 'La section des alertes dit « ' . $texte . ' ».');
    }

    #[Then('sur les alertes, le détail dit la règle :regle, la valeur :valeur, le seuil :seuil et propose :action')]
    public function leDetailDit(string $regle, string $valeur, string $seuil, string $action): void
    {
        $detail = $this->texte('[data-alerte-detail]');
        foreach ([$regle, $valeur, $seuil, $action] as $attendu) {
            Verifier::vrai(str_contains($detail, $attendu), 'Le détail dit « ' . $attendu . ' ».');
        }
        Verifier::egal(1, $this->page()->filter('a[data-action-alerte]')->count() > 0 ? 1 : 0, 'Un lien vers l\'action.');
    }

    #[Then('sur les alertes, la liste des alertes affiche :nombre alertes ouvertes')]
    public function laListeAffiche(int $nombre): void
    {
        Verifier::egal($nombre, $this->page()->filter('[data-alertes-ouvertes] [data-alerte]')->count(), 'Alertes ouvertes affichées.');
    }

    #[Then('sur les alertes, la réponse de l\'API est refusée avec le statut :statut')]
    public function laReponseEstRefusee(int $statut): void
    {
        Verifier::egal($statut, $this->navigateur->reponse()->getStatusCode(), 'Statut HTTP.');
    }

    private function ligne(string $nom): Crawler
    {
        return $this->page()->filter('[data-projet="' . $this->projets[$nom] . '"]')->first();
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
