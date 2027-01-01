<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\ClientFinance;
use App\Statistiques\Domain\DonneesProjets;
use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Domain\ProjetDashboard;
use App\Statistiques\Domain\ProjetFinance;
use App\Statistiques\Domain\ProjetsDashboardLecture;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SanteProjet;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequetePersonnesDashboard;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteProchainsJalons;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteProjetsDashboard;
use App\Statistiques\Infrastructure\Doctrine\Requetes\Valeurs;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Lectures du dashboard Projets en trois requêtes (projets avec leurs faits et coûts, personnes du coût, prochains jalons ; une classe chacune dans Requetes/),
 * jamais de sous-requête corrélée dans le SELECT (JIT de PostgreSQL, rétro du sprint 5).
 *
 * shortcut: aucune table de faits dédiée, tout se lit dans les tables sources comme l'écran Finance ; à reprendre si la lecture dépasse 200 ms (voir ProjetsDashboardPerformanceTest).
 */
#[AsAlias(ProjetsDashboardLecture::class)]
final readonly class DbalProjetsDashboardLecture implements ProjetsDashboardLecture
{
    private RequeteProjetsDashboard $projets;
    private RequetePersonnesDashboard $personnes;
    private RequeteProchainsJalons $jalons;

    public function __construct(private Connection $connexion)
    {
        $this->projets = new RequeteProjetsDashboard($connexion);
        $this->personnes = new RequetePersonnesDashboard($connexion);
        $this->jalons = new RequeteProchainsJalons($connexion);
    }

    public function lire(FiltresProjets $filtres, \DateTimeImmutable $aujourdhui): DonneesProjets
    {
        $jour = $aujourdhui->setTime(0, 0);
        $lignes = $this->projets->lire($filtres, $jour);
        $jalons = $this->jalons->lire(array_map(static fn(array $l): string => self::texte($l['id']), $lignes), $jour->modify('monday this week'));

        return new DonneesProjets(
            array_map(static fn(array $l): ProjetDashboard => self::projet($l, $jalons), $lignes),
            [] === $lignes ? 0 : $this->personnes->lire($filtres, $jour),
        );
    }

    public function clients(): array
    {
        /** @var list<array{id: string, nom: string}> $lignes */
        $lignes = $this->connexion->fetchAllAssociative('SELECT id::text AS id, nom FROM client ORDER BY nom, id');

        return array_map(static fn(array $l): ClientFinance => new ClientFinance($l['id'], $l['nom']), $lignes);
    }

    public function chefsDeProjet(): array
    {
        /** @var list<string> $codes */
        $codes = $this->connexion->fetchFirstColumn('SELECT DISTINCT chef_projet_code FROM projet ORDER BY chef_projet_code');

        return $codes;
    }

    /**
     * @param array<string, mixed>                   $l
     * @param array<string, \DateTimeImmutable>      $jalons
     */
    private static function projet(array $l, array $jalons): ProjetDashboard
    {
        $id = self::texte($l['id']);
        $nom = self::texte($l['nom']);
        $client = self::texte($l['client']);

        return new ProjetDashboard(
            $id,
            $nom,
            $client,
            self::texte($l['chef']),
            self::texte($l['type']),
            null === $l['sante'] ? null : SanteProjet::from(self::texte($l['sante'])),
            new ProjetFinance($id, $nom, $client, Valeurs::exiger($l['montant'] ?? '0'), Valeurs::exiger($l['budget']), Valeurs::quantite($l['cout_prevu']), Valeurs::exiger($l['achats']), Valeurs::exiger($l['consomme']), Valeurs::quantite($l['reste']), Valeurs::quantite($l['cout_consomme']), Quantite::zero(), null),
            $jalons[$id] ?? null,
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Texte attendu.');
    }
}
