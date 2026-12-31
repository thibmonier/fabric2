<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\ClientFinance;
use App\Statistiques\Domain\DonneesFinance;
use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\FinanceLecture;
use App\Statistiques\Domain\MoisFinance;
use App\Statistiques\Domain\Periode;
use App\Statistiques\Domain\ProjetFinance;
use App\Statistiques\Domain\ProjetValorise;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RetardFacturation;
use App\Statistiques\Infrastructure\Doctrine\Requetes\MoisSql;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteEcheancierFinance;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequetePersonnesFinance;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteProduitFinance;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteProjetsFinance;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteRetardFinance;
use App\Statistiques\Infrastructure\Doctrine\Requetes\Valeurs;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Lectures de l'écran Finance en cinq requêtes (produit par mois, échéancier par mois, projets, retard de facturation, personnes ; une classe chacune dans Requetes/),
 * jamais de sous-requête corrélée dans le SELECT (JIT de PostgreSQL, rétro du sprint 5).
 *
 * shortcut: aucune table de faits mensuels, tout se lit dans les tables sources (mesuré sous 200 ms sur 100 000 lignes de temps par FinancePerformanceTest) ;
 * à reprendre dans une table de faits si la lecture dépasse ce budget.
 */
#[AsAlias(FinanceLecture::class)]
final readonly class DbalFinanceLecture implements FinanceLecture
{
    private RequeteProduitFinance $produit;
    private RequeteEcheancierFinance $echeancier;
    private RequeteProjetsFinance $projets;
    private RequeteRetardFinance $retard;
    private RequetePersonnesFinance $personnes;

    public function __construct(private Connection $connexion)
    {
        $this->produit = new RequeteProduitFinance($connexion);
        $this->echeancier = new RequeteEcheancierFinance($connexion);
        $this->projets = new RequeteProjetsFinance($connexion);
        $this->retard = new RequeteRetardFinance($connexion);
        $this->personnes = new RequetePersonnesFinance($connexion);
    }

    public function lire(FiltresFinance $filtres, \DateTimeImmutable $aujourdhui): DonneesFinance
    {
        $jour = $aujourdhui->setTime(0, 0);
        $periodes = $filtres->periode->mois($jour);
        $mois = MoisSql::depuis($periodes);
        $produit = $this->produit->lire($mois, $filtres);
        $echeancier = $this->echeancier->lire($mois, $filtres);

        return new DonneesFinance(
            array_map(static fn(Periode $p, int $rang): MoisFinance => self::mois($p, $produit[$rang] ?? [], $echeancier[$rang] ?? null), $periodes, array_keys($periodes)),
            array_map(self::projet(...), $this->projets->lire($filtres, $filtres->periode->debut($jour), $jour)),
            self::retard($this->retard->lire($filtres, $jour)),
            $this->personnes->lire($filtres, $jour),
        );
    }

    public function clients(): array
    {
        /** @var list<array{id: string, nom: string}> $lignes */
        $lignes = $this->connexion->fetchAllAssociative('SELECT id::text AS id, nom FROM client ORDER BY nom, id');

        return array_map(static fn(array $l): ClientFinance => new ClientFinance($l['id'], $l['nom']), $lignes);
    }

    /**
     * @param list<array<string, mixed>>   $projets
     * @param array<string, mixed>|null    $echeances
     */
    private static function mois(Periode $periode, array $projets, ?array $echeances): MoisFinance
    {
        return new MoisFinance(
            $periode,
            array_map(static fn(array $l): ProjetValorise => new ProjetValorise(Valeurs::exiger($l['montant']), Valeurs::exiger($l['budget']), Valeurs::exiger($l['jours']), null), $projets),
            Valeurs::quantite($echeances['facture'] ?? null),
            Valeurs::quantite($echeances['a_facturer'] ?? null),
        );
    }

    /** @param array<string, mixed> $l */
    private static function projet(array $l): ProjetFinance
    {
        return new ProjetFinance(
            self::texte($l['id']),
            self::texte($l['nom']),
            self::texte($l['client']),
            Valeurs::exiger($l['montant']),
            Valeurs::exiger($l['budget']),
            Valeurs::quantite($l['cout_prevu']),
            Valeurs::exiger($l['achats']),
            Valeurs::exiger($l['consomme']),
            Valeurs::quantite($l['reste']),
            Valeurs::quantite($l['cout_consomme']),
            Valeurs::exiger($l['jours_periode']),
            Valeurs::quantite($l['facture']),
        );
    }

    /** @param array<string, mixed>|false $ligne */
    private static function retard(array|false $ligne): RetardFacturation
    {
        if (false === $ligne) {
            return new RetardFacturation(0, null, null, null, 0);
        }

        return new RetardFacturation(Valeurs::entier($ligne['echeances']), Valeurs::exiger($ligne['montant']), self::texte($ligne['projet']), self::texte($ligne['libelle']), Valeurs::entier($ligne['jours']));
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Texte attendu.');
    }
}
