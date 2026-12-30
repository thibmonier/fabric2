<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceAdapter;
use App\Tests\Support\Projet\JeuFictif;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

// Étapes de US-003 : la liste des projets et la page projet, par l'écran et par l'API, avec le jeu fictif de fixtures/csv.
final class ProjetContext implements Context
{
    /** @var list<string> */
    private array $ecran = [];
    /** @var list<string> */
    private array $api = [];

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly Connection $connexion,
        private readonly EntityManagerInterface $entityManager,
        private readonly ImportRepository $imports,
        private readonly SourceAdapter $adaptateur,
        private readonly EcritureDonnees $ecriture,
    ) {}

    #[Given('le jeu fictif de 12 projets est chargé')]
    public function leJeuFictifEstCharge(): void
    {
        (new JeuFictif($this->entityManager, $this->imports, $this->adaptateur, $this->ecriture))->charger();
        Verifier::egal(12, $this->connexion->fetchOne('SELECT COUNT(*) FROM projet'), 'Projets du jeu fictif.');
    }

    #[When('j\'ouvre la liste des projets à l\'écran')]
    public function jOuvreLaListeALEcran(): void
    {
        $this->navigateur->appeler('GET', '/projets');
        if (200 === $this->navigateur->reponse()->getStatusCode()) {
            $this->ecran = $this->navigateur->client()->getCrawler()->filter('[data-projet]')->each(static fn($ligne): string => (string) $ligne->attr('data-projet'));
        }
    }

    #[When('j\'appelle l\'API des projets')]
    public function jAppelleLApiDesProjets(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets');
        $this->api = array_map(static fn(mixed $projet): string => \is_array($projet) && \is_string($projet['id'] ?? null) ? $projet['id'] : '', $this->corpsApi());
    }

    #[When('j\'ouvre à l\'écran un projet de :code')]
    public function jOuvreUnProjetALEcran(string $code): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->unProjetDe($code));
    }

    #[When('j\'appelle l\'API sur un projet de :code')]
    public function jAppelleLApiSurUnProjet(string $code): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->unProjetDe($code));
    }

    #[Then('la liste affiche :nombre projets')]
    public function laListeAffiche(int $nombre): void
    {
        Verifier::egal($nombre, \count($this->ecran), 'Projets affichés à l\'écran.');
    }

    #[Then('l\'API renvoie :nombre projets')]
    public function lApiRenvoie(int $nombre): void
    {
        Verifier::egal($nombre, \count($this->api), 'Projets renvoyés par l\'API.');
    }

    #[Then('tous les projets affichés sont à :code')]
    public function tousLesProjetsSontA(string $code): void
    {
        Verifier::egal([], array_values(array_diff($this->ecran, $this->idsDe($code))), 'Projets d\'un autre chef de projet.');
    }

    #[Then('chaque projet affiche son consommé en jours')]
    public function chaqueProjetAfficheSonConsomme(): void
    {
        $consommes = $this->navigateur->client()->getCrawler()->filter('[data-projet] [data-consomme]')->each(static fn($cellule): string => $cellule->text());
        Verifier::egal(\count($this->ecran), \count($consommes), 'Cellules de consommé.');
        foreach ($consommes as $consomme) {
            Verifier::vrai(1 === preg_match('/^\d[\d ]*(,\d{1,2})? j$/u', $consomme), \sprintf('Consommé « %s » : format français attendu (ex. 12,5 j ou 12 j).', $consomme));
        }
    }

    #[Then('l\'API et l\'écran listent les mêmes projets')]
    public function lApiEtLEcranListentLesMemesProjets(): void
    {
        Verifier::vrai([] !== $this->api, 'La liste de l\'API est vide.');
        Verifier::egal($this->ecran, $this->api, 'Mêmes projets, dans le même ordre.');
    }

    /** @return list<string> */
    private function idsDe(string $code): array
    {
        return array_map(static fn(mixed $id): string => \is_scalar($id) ? (string) $id : '', $this->connexion->fetchFirstColumn('SELECT id FROM projet WHERE chef_projet_code = :code', ['code' => $code]));
    }

    private function unProjetDe(string $code): string
    {
        return $this->idsDe($code)[0] ?? throw new \RuntimeException('Aucun projet pour ' . $code);
    }

    /** @return list<mixed> */
    private function corpsApi(): array
    {
        $donnees = json_decode((string) $this->navigateur->reponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return \is_array($donnees) ? array_values($donnees) : [];
    }
}
