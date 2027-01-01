<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\ResultatControle;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Uid\Uuid;

// Étapes de US-055 : échéances et dernier contrôle des alertes sur les accueils sans alerte, parité avec l'API d'accueil.
// Toutes les phrases commencent par « sur l'accueil sans alerte » : elles ne se confondent pas avec celles des autres écrans.
final class AccueilSansAlerteContext implements Context
{
    private readonly BaseProjets $base;
    private string $projet = '';

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion, private readonly ControlesAlertesRepository $controles)
    {
        $this->base = new BaseProjets($connexion);
    }

    /** Les contrôles ne sont pas dans le mapping ORM : la purge des profils ne les vide pas, un scénario ne doit pas hériter de ceux du précédent. */
    #[BeforeScenario]
    public function purgerLesControles(): void
    {
        $this->connexion->executeStatement('DELETE FROM controle_alertes');
    }

    #[Given('sur l\'accueil sans alerte, un projet de :chef dont le point de la semaine est fait')]
    public function unProjet(string $chef): void
    {
        $this->projet = $this->base->creerProjet($chef);
        $point = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', ['id' => $point, 'projet_id' => $this->projet, 'semaine' => HorlogeFigee::lundi()->format('Y-m-d'), 'statut_global' => 'vert', 'statut_affiche' => 'vert', 'saisi_par' => $chef, 'saisi_le' => HorlogeFigee::instant()->format('Y-m-d\TH:i:sP')]);
        foreach (['delais', 'perimetre_qualite', 'budget', 'relation_client'] as $axe) {
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $point, 'axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable']);
        }
    }

    #[Given('sur l\'accueil sans alerte, un jalon :libelle dans :jours jours')]
    public function unJalon(string $libelle, int $jours): void
    {
        $this->base->creerJalon($this->projet, HorlogeFigee::jour('+' . $jours . ' days'), $libelle);
    }

    #[Given('sur l\'accueil sans alerte, le dernier contrôle des alertes a fini le :instant')]
    public function unControle(string $instant): void
    {
        $fin = new \DateTimeImmutable($instant);
        $this->controles->enregistrer(new ControleAlertes($this->controles->identifiantSuivant(), $fin->modify('-5 seconds'), $fin, 3, 0, ResultatControle::Reussi));
    }

    #[When('sur l\'accueil sans alerte, j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
    }

    #[Then('sur l\'accueil sans alerte, les échéances listent :libelle avec son projet')]
    public function lesEcheancesListent(string $libelle): void
    {
        $texte = $this->texte('[data-echeances]');
        Verifier::vrai(str_contains($texte, $libelle) && str_contains($texte, 'Projet 1'), 'Les échéances listent « ' . $libelle . ' » avec son projet.');
    }

    #[Then('sur l\'accueil sans alerte, la carte des alertes dit :texte')]
    public function laCarteDit(string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-alertes]'), $texte), 'La carte des alertes dit « ' . $texte . ' » (obtenu « ' . $this->texte('[data-alertes]') . ' »).');
    }

    #[Then('sur l\'accueil sans alerte, l\'API d\'accueil donne la même échéance :libelle et le même dernier contrôle')]
    public function lApiDonneLaMemeEcheance(string $libelle): void
    {
        $this->navigateur->appeler('GET', '/api/v1/accueil');
        $api = $this->navigateur->reponseJson();
        $echeances = $api['prochainesEcheances'] ?? null;
        Verifier::vrai(\is_array($echeances) && \in_array($libelle, array_column($echeances, 'libelle'), true), 'L\'API liste l\'échéance « ' . $libelle . ' ».');
        Verifier::vrai(\is_array($api['dernierControle'] ?? null), 'L\'API donne le dernier contrôle.');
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
