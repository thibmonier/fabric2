<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Uid\Uuid;

// Étapes de US-018 : « Décisions à prendre » de l'accueil du directeur, à l'écran et dans l'API. Toutes les phrases commencent par « sur les décisions ».
final class DecisionsContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];
    /** @var array<string, mixed> */
    private array $api = [];
    /** @var list<string> décisions de l'écran (projet:nature), relevées à l'ouverture de l'accueil : l'appel API remplace la page */
    private array $ecran = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur les décisions, le projet :nom de :chef est :sante')]
    public function unProjet(string $nom, string $chef, string $sante): void
    {
        $niveau = ['critique' => 'rouge', 'à surveiller' => 'orange', 'sous contrôle' => 'vert'][$sante] ?? throw new \LogicException('Santé inconnue : ' . $sante);
        $this->projets[$nom] = $this->base->creerProjet($chef, '100000', '100');
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $this->projets[$nom]]);
        $this->connexion->executeStatement(
            "INSERT INTO fait_quotidien_projet (projet_id, jour, consomme_jours, raf_jours, statut_calcule, sante_calculee) VALUES (:p, :j, 0, NULL, 'raf_incomplet', :s)",
            ['p' => $this->projets[$nom], 'j' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'), 's' => $niveau],
        );
    }

    #[Given('sur les décisions, le chef de projet a analysé le projet :nom cette semaine avec la synthèse :synthese')]
    public function unPoint(string $nom, string $synthese): void
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', [
            'id' => $id,
            'projet_id' => $this->projets[$nom],
            'semaine' => (new \DateTimeImmutable('monday this week', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'),
            'synthese' => $synthese,
            'statut_global' => 'rouge',
            'statut_affiche' => 'rouge',
            'saisi_par' => 'camille-cp',
            'saisi_le' => (new \DateTimeImmutable('now'))->format('Y-m-d\TH:i:sP'),
        ]);
        foreach (['delais', 'perimetre_qualite', 'budget', 'relation_client'] as $axe) {
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable']);
        }
    }

    #[Given('sur les décisions, une demande d\'arbitrage ouverte :cause sur le projet :nom')]
    public function uneDemande(string $cause, string $nom): void
    {
        $this->connexion->insert('arbitrage', [
            'id' => Uuid::v7()->toRfc4122(),
            'projet_id' => $this->projets[$nom],
            'cause' => $cause,
            'options' => json_encode(['Réduire', 'Prolonger'], JSON_THROW_ON_ERROR),
            'echeance' => (new \DateTimeImmutable('+10 days', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'),
            'statut' => 'ouverte',
            'demande_par' => 'camille-cp',
            'demande_le' => (new \DateTimeImmutable('-1 day'))->format('Y-m-d H:i:sP'),
        ]);
    }

    #[When('sur les décisions, j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
        $this->ecran = $this->page()->filter('[data-section=decisions] [data-decision]')->each(static fn(Crawler $d): string => $d->attr('data-decision') . ':' . $d->attr('data-nature'));
    }

    #[When('sur les décisions, j\'appelle l\'API de l\'accueil')]
    public function jAppelleLApi(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/accueil');
        $this->api = $this->navigateur->reponseJson();
    }

    #[Then('sur les décisions, le bloc compte :nombre décisions')]
    public function leBlocCompte(int $nombre): void
    {
        Verifier::egal($nombre, $this->page()->filter('[data-section=decisions] [data-decision]')->count(), 'Décisions affichées.');
    }

    #[Then('sur les décisions, le projet :nom est une décision de nature :nature')]
    public function leProjetEstUneDecision(string $nom, string $nature): void
    {
        $decision = $this->decision($nom);
        Verifier::egal($nature, (string) $decision->attr('data-nature'), 'Nature de la décision de ' . $nom . '.');
    }

    #[Then('sur les décisions, le projet :nom n\'est pas une décision')]
    public function leProjetNEstPasUneDecision(string $nom): void
    {
        Verifier::egal(0, $this->page()->filter('[data-decision="' . $this->projets[$nom] . '"]')->count(), $nom . ' n\'est pas une décision.');
    }

    #[Then('sur les décisions, la décision du projet :nom dit :texte')]
    public function laDecisionDit(string $nom, string $texte): void
    {
        $contenu = trim((string) preg_replace('/\s+/u', ' ', $this->decision($nom)->text()));
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('La décision de %s dit « %s » (obtenu « %s »).', $nom, $texte, $contenu));
    }

    #[Then('sur les décisions, la décision du projet :nom propose l\'action :action')]
    public function laDecisionPropose(string $nom, string $action): void
    {
        $libelle = trim((string) preg_replace('/\s+/u', ' ', $this->decision($nom)->filter('[data-decision-action]')->text()));
        Verifier::vrai(str_starts_with($libelle, $action), \sprintf('Action proposée pour %s : « %s » (obtenu « %s »).', $nom, $action, $libelle));
    }

    #[Then('sur les décisions, la décision du projet :nom mène à la réponse de l\'arbitrage')]
    public function laDecisionMeneALaReponse(string $nom): void
    {
        $lien = (string) $this->decision($nom)->filter('[data-decision-action]')->attr('href');
        Verifier::vrai(str_starts_with($lien, '#demande-'), 'Le lien mène à la demande : ' . $lien);
        Verifier::egal(1, $this->page()->filter($lien)->count(), 'La demande visée existe sur la page.');
    }

    #[Then('sur les décisions, le projet :nom reste à surveiller')]
    public function leProjetResteASurveiller(string $nom): void
    {
        Verifier::egal(1, $this->page()->filter('[data-a-surveiller] a[href$="/projets/' . $this->projets[$nom] . '"]')->count(), $nom . ' est à surveiller.');
    }

    #[Then('sur les décisions, l\'accueil n\'a pas le bloc des décisions')]
    public function lAccueilNALePasLeBloc(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-section=decisions]')->count(), 'Le bloc des décisions est absent.');
    }

    #[Then('sur les décisions, l\'API ne porte pas le bloc des décisions')]
    public function lApiNePorteRien(): void
    {
        Verifier::vrai(null === ($this->api['decisions'] ?? null), 'Le bloc décisions de l\'API est absent.');
    }

    #[Then('sur les décisions, l\'API porte les mêmes décisions dans le même ordre que l\'écran')]
    public function parite(): void
    {
        $bloc = $this->api['decisions'] ?? null;
        Verifier::vrai(\is_array($bloc) && \is_array($bloc['decisions'] ?? null), 'Le bloc décisions de l\'API est présent.');
        /** @var array{decisions: list<array{projetId: string, nature: string}>} $bloc */
        $api = array_map(static fn(array $d): string => $d['projetId'] . ':' . $d['nature'], $bloc['decisions']);
        Verifier::egal($this->ecran, $api, 'Mêmes décisions à l\'écran et dans l\'API.');
    }

    private function decision(string $nom): Crawler
    {
        $decision = $this->page()->filter('[data-section=decisions] [data-decision="' . $this->projets[$nom] . '"]');
        Verifier::egal(1, $decision->count(), 'Une décision pour ' . $nom . '.');

        return $decision;
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
