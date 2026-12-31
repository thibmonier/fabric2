<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\PointsHebdoFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-042 : alertes en jours entiers, lien « Point hebdomadaire » du menu, jeu fictif de la démonstration.
// Toutes les phrases commencent par « sur l'accueil du chef de projet ».
final class EcartsDemoSprint6Context implements Context
{
    private readonly BaseProjets $base;
    private readonly BaseAlertes $alertes;
    /** @var list<string> identifiants des projets créés, dans l'ordre alphabétique de leur nom */
    private array $projets = [];
    private string $texteAccueil = '';

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly Connection $connexion,
        private readonly EntityManagerInterface $entityManager,
        private readonly JeuFictifFixtures $jeu,
        private readonly PointsHebdoFixtures $points,
    ) {
        $this->base = new BaseProjets($connexion);
        $this->alertes = new BaseAlertes($connexion);
    }

    #[Given('sur l\'accueil du chef de projet, une alerte de consommé de :valeur jours pour un budget de :budget jours')]
    public function uneAlerte(string $valeur, string $budget): void
    {
        $projet = $this->base->creerProjet('camille-cp', '100000', $budget);
        $alerte = $this->alertes->ouvrir($projet, 'consomme_superieur_budget', 'rouge', '2027-01-04', $valeur, $budget, 'jours');
        // La phrase du moteur porte les centièmes (Centiemes::texte) : c'est elle que l'accueil affiche.
        $this->connexion->update('alerte', ['detail' => \sprintf('Consommé de %s j pour %s j de budget révisé.', $valeur, $budget)], ['id' => $alerte]);
    }

    #[Given('sur l\'accueil du chef de projet, Camille a 2 projets dont le premier a déjà son point de la semaine')]
    public function deuxProjetsUnPointFait(): void
    {
        $this->creerDeuxProjets();
        $this->saisirLePoint($this->projets[0]);
    }

    #[Given('sur l\'accueil du chef de projet, Camille a 2 projets qui ont déjà leur point de la semaine')]
    public function deuxProjetsPointsFaits(): void
    {
        $this->creerDeuxProjets();
        array_map($this->saisirLePoint(...), $this->projets);
    }

    #[Given('sur l\'accueil du chef de projet, le jeu fictif de demo est chargé')]
    public function leJeuFictifEstCharge(): void
    {
        (new SourcesFixtures())->load($this->entityManager);
        $this->jeu->load($this->entityManager);
        $this->points->load($this->entityManager);
    }

    #[When('sur l\'accueil du chef de projet, j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
        $this->texteAccueil = $this->page()->filter('[data-alertes]')->count() > 0 ? $this->page()->filter('[data-alertes]')->text() : '';
    }

    #[When('sur l\'accueil du chef de projet, j\'ouvre le point hebdomadaire du projet :code')]
    public function jOuvreLePoint(string $code): void
    {
        $id = $this->connexion->fetchOne('SELECT id FROM projet WHERE code = :code', ['code' => $code]);
        $this->navigateur->appeler('GET', '/projets/' . (\is_string($id) ? $id : '') . '/point-hebdomadaire');
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Le point hebdomadaire s\'ouvre.');
    }

    #[Then('sur l\'accueil du chef de projet, les alertes disent :attendu et jamais :interdit')]
    public function lesAlertesDisent(string $attendu, string $interdit): void
    {
        $this->navigateur->appeler('GET', '/alertes');
        foreach (['[data-alertes]' => $this->accueilTexte(), 'tableau des alertes' => $this->page()->filter('main')->text()] as $ecran => $texte) {
            Verifier::vrai(str_contains($texte, $attendu), \sprintf('%s dit « %s » : %s', $ecran, $attendu, $texte));
            Verifier::vrai(!str_contains($texte, $interdit), \sprintf('%s ne dit pas « %s ».', $ecran, $interdit));
        }
    }

    #[Then('sur l\'accueil du chef de projet, l\'API des alertes donne la valeur :valeur')]
    public function lApiGardeLesCentiemes(string $valeur): void
    {
        $this->navigateur->appeler('GET', '/api/v1/alertes');
        $reponse = $this->navigateur->reponseJson();
        $liste = $reponse['member'] ?? $reponse['hydra:member'] ?? $reponse;
        $valeurs = array_map(static fn(mixed $a): mixed => \is_array($a) ? ($a['valeur'] ?? null) : null, \is_array($liste) ? array_values($liste) : []);
        Verifier::vrai(\in_array($valeur, $valeurs, true), 'L\'API garde la valeur « ' . $valeur . ' » : ' . json_encode($valeurs, JSON_THROW_ON_ERROR));
    }

    #[Then('sur l\'accueil du chef de projet, le lien « Point hebdomadaire » mène au point du second projet')]
    public function leLienMeneAuSecond(): void
    {
        Verifier::egal('/projets/' . $this->projets[1] . '/point-hebdomadaire', $this->lienDuMenu(), 'Lien « Point hebdomadaire ».');
    }

    #[Then('sur l\'accueil du chef de projet, le lien « Point hebdomadaire » mène au point du premier projet')]
    public function leLienMeneAuPremier(): void
    {
        Verifier::egal('/projets/' . $this->projets[0] . '/point-hebdomadaire', $this->lienDuMenu(), 'Lien « Point hebdomadaire ».');
    }

    #[Then('sur l\'accueil du chef de projet, la page du lien n\'est pas la liste des projets')]
    public function laPageNEstPasLaListe(): void
    {
        $lien = $this->lienDuMenu();
        Verifier::vrai('/projets' !== $lien, 'Le lien ne mène pas à la liste des projets.');
        $this->navigateur->appeler('GET', $lien);
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'La page du lien s\'ouvre.');
        Verifier::vrai(str_contains($this->page()->filter('title')->text(), 'Point hebdomadaire'), 'La page est celle du point hebdomadaire.');
    }

    #[Then('sur l\'accueil du chef de projet, le formulaire du point est ouvert sans point de la semaine et propose « Proposer une synthèse »')]
    public function leFormulaireEstVide(): void
    {
        $page = $this->page();
        // La synthèse de la semaine précédente préremplit le formulaire (US-011) ; l'écran n'annonce aucun point déjà publié cette semaine.
        Verifier::egal(0, $page->filter('[data-point-existant]')->count(), 'Aucun point publié cette semaine.');
        Verifier::vrai(str_contains($page->filter('[data-proposer-synthese]')->first()->text(), 'Proposer une synthèse'), 'Le bouton « Proposer une synthèse » s\'affiche.');
    }

    // L'accueil est relu après la liste : le texte des alertes d'accueil est gardé à l'ouverture.
    private function accueilTexte(): string
    {
        return $this->texteAccueil;
    }

    private function creerDeuxProjets(): void
    {
        $this->projets = [$this->base->creerProjet('camille-cp', '100000', '100'), $this->base->creerProjet('camille-cp', '100000', '100')];
    }

    private function saisirLePoint(string $projet): void
    {
        $cotations = array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable'], ['delais', 'perimetre_qualite', 'budget', 'relation_client']);
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $projet . '/points-hebdo', json: json_encode(['statutGlobal' => 'vert', 'cotations' => $cotations, 'synthese' => 'RAS'], JSON_THROW_ON_ERROR));
        Verifier::egal(201, $this->navigateur->reponse()->getStatusCode(), 'Le point est enregistré.');
    }

    private function lienDuMenu(): string
    {
        $liens = $this->page()->filter('[data-menu-section="principale"] a')->reduce(static fn(Crawler $a): bool => str_contains($a->text(), 'Point hebdomadaire'));
        Verifier::egal(1, $liens->count(), 'Une seule entrée « Point hebdomadaire ».');

        return (string) $liens->attr('href');
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
