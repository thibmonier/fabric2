<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;

// Étapes de US-065 : 404 hors périmètre sur les écrans et l'API d'un projet (le détail route par route est dans RoutesProjetHorsPerimetreTest).
final class AccesProjetContext implements Context
{
    private const INCONNU = '01a2c867-0acd-7b89-a32f-e1e271014467';
    private const ECRANS = ['', '/staffing', '/reste-a-faire', '/notes', '/echeancier', '/arbitrage'];
    private const LECTURES_API = ['', '/staffing', '/echeances', '/notes', '/indicateurs', '/arbitrages'];

    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    private string $lot = '';
    /** @var list<array{int, string}> */
    private array $reponses = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur l\'accès projet, un projet :nom de :chef')]
    public function unProjet(string $nom, string $chef): void
    {
        $id = $this->base->creerProjet($chef);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $id]);
        $this->lot = $this->base->creerLot($id, '100');
        $this->projets[$nom] = $id;
    }

    #[When('sur l\'accès projet, j\'ouvre la fiche, le staffing, le reste à faire, les notes, l\'échéancier et l\'arbitrage de :nom')]
    public function jOuvreLesEcrans(string $nom): void
    {
        $this->reponses = [];
        foreach (self::ECRANS as $suffixe) {
            $this->reponses[] = $this->appeler('GET', '/projets/' . $this->projets[$nom] . $suffixe);
        }
    }

    #[When('sur l\'accès projet, j\'ouvre la fiche du projet :nom')]
    public function jOuvreLaFiche(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projets[$nom]);
    }

    #[When('sur l\'accès projet, j\'ouvre la liste des projets')]
    public function jOuvreLaListe(): void
    {
        $this->reponses = [$this->appeler('GET', '/projets')];
    }

    #[When('sur l\'accès projet, j\'appelle en lecture l\'API du projet :nom et ses ressources')]
    public function jAppelleLApi(string $nom): void
    {
        $this->reponses = [];
        foreach (self::LECTURES_API as $suffixe) {
            $this->reponses[] = $this->appeler('GET', '/api/v1/projets/' . $this->projets[$nom] . $suffixe);
            $this->reponses[] = $this->appeler('GET', '/api/v1/projets/' . self::INCONNU . $suffixe);
        }
        $this->reponses[] = $this->appeler('GET', '/api/v1/lots/' . $this->lot . '/restes-a-faire');
        $this->reponses[] = $this->appeler('GET', '/api/v1/lots/' . self::INCONNU . '/restes-a-faire');
    }

    #[When('sur l\'accès projet, je tente de saisir un reste à faire, d\'ajouter une note et de demander un arbitrage sur :nom')]
    public function jeTenteLesEcritures(string $nom): void
    {
        $id = $this->projets[$nom];
        $this->reponses = [
            $this->appeler('POST', '/api/v1/lots/' . $this->lot . '/restes-a-faire', ['jours' => '5']),
            $this->appeler('POST', '/api/v1/projets/' . $id . '/notes', ['type' => 'note', 'texte' => 'Intrus']),
            $this->appeler('POST', '/api/v1/projets/' . $id . '/arbitrages', ['cause' => 'Quoi ?', 'options' => ['A', 'B'], 'echeance' => '2027-02-05']),
        ];
    }

    #[Then('sur l\'accès projet, les :nombre écrans répondent 404 sans le nom du projet')]
    public function lesEcransRepondent404(int $nombre): void
    {
        Verifier::egal($nombre, \count($this->reponses), 'Nombre d\'écrans appelés.');
        foreach ($this->reponses as [$statut, $corps]) {
            Verifier::egal(404, $statut, 'Statut.');
            Verifier::vrai(!str_contains($corps, 'Beta'), 'Le nom du projet fuit dans la 404.');
        }
    }

    #[Then('sur l\'accès projet, toutes les réponses sont identiques à celles d\'un identifiant inexistant')]
    public function lesReponsesSontIdentiques(): void
    {
        foreach (array_chunk($this->reponses, 2) as [$horsPerimetre, $inconnu]) {
            Verifier::egal(404, $horsPerimetre[0], 'Statut hors périmètre.');
            Verifier::egal($inconnu[0], $horsPerimetre[0], 'Statut identique à l\'identifiant inexistant.');
        }
    }

    #[Then('sur l\'accès projet, les :nombre écrans répondent 200')]
    public function lesEcransRepondent200(int $nombre): void
    {
        Verifier::egal($nombre, \count($this->reponses), 'Nombre d\'écrans appelés.');
        foreach ($this->reponses as [$statut]) {
            Verifier::egal(200, $statut, 'Statut.');
        }
    }

    #[Then('sur l\'accès projet, les :nombre écritures répondent 404')]
    public function lesEcrituresRepondent404(int $nombre): void
    {
        $this->lesEcrituresRepondent($nombre, 404);
    }

    #[Then('sur l\'accès projet, les :nombre écritures répondent 403')]
    public function lesEcrituresRepondent403(int $nombre): void
    {
        $this->lesEcrituresRepondent($nombre, 403);
    }

    private function lesEcrituresRepondent(int $nombre, int $attendu): void
    {
        Verifier::egal($nombre, \count($this->reponses), 'Nombre d\'écritures.');
        foreach ($this->reponses as [$statut]) {
            Verifier::egal($attendu, $statut, 'Statut.');
        }
    }

    #[Then('sur l\'accès projet, aucune donnée n\'est écrite')]
    public function aucuneDonnee(): void
    {
        Verifier::egal(0, $this->base->nombreNotes() + $this->base->nombreArbitrages() + $this->base->nombreRestesAFaire(), 'Écritures en base.');
    }

    #[Then('sur l\'accès projet, la réponse ne mentionne pas le projet :nom')]
    public function laReponseNeMentionnePas(string $nom): void
    {
        Verifier::egal(200, $this->reponses[0][0], 'Statut de la liste.');
        Verifier::vrai(!str_contains($this->reponses[0][1], $nom), 'Le projet hors périmètre apparaît.');
    }

    /**
     * @param array<string, mixed> $corps
     *
     * @return array{int, string}
     */
    private function appeler(string $methode, string $chemin, array $corps = []): array
    {
        $json = 'POST' === $methode ? json_encode($corps, JSON_THROW_ON_ERROR) : null;
        $reponse = $this->navigateur->appeler($methode, $chemin, [], $json);

        return [$reponse->getStatusCode(), (string) $reponse->getContent()];
    }
}
