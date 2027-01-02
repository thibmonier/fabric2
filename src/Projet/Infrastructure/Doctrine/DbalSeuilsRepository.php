<?php

declare(strict_types=1);

// Story: US-009, US-016, US-053

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\Besoin;
use App\Projet\Domain\Centiemes;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\SeuilsAlertes;
use App\Projet\Domain\SeuilsEcheance;
use App\Projet\Domain\SeuilsRegle;
use App\Projet\Domain\SeuilsRepository;
use App\Shared\Domain\Horloge;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/** Seuils historisés : pour chaque (règle, niveau), la ligne la plus récente dont `valide_depuis` est passée. */
#[AsAlias(SeuilsRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'seuil'])]
final readonly class DbalSeuilsRepository implements SeuilsRepository
{
    private const string REGLE_PLAFOND_BESOINS = 'besoins_par_projet';

    public function __construct(private Connection $connexion, private Horloge $horloge) {}

    public function echeanceNonFacturee(): SeuilsEcheance
    {
        $regle = $this->enVigueur()[RegleEcheanceNonFacturee::CODE] ?? [];

        // Sans ligne en base (seuils effacés), les valeurs du CDC § 10 s'appliquent : jamais d'alerte muette.
        return new SeuilsEcheance(intdiv($regle[NiveauAlerte::Orange->value] ?? 500, 100), intdiv($regle[NiveauAlerte::Rouge->value] ?? 1500, 100));
    }

    public function alertes(): SeuilsAlertes
    {
        $reglages = [];
        foreach ($this->enVigueur() as $regle => $niveaux) {
            $reglages[$regle] = new SeuilsRegle($niveaux[NiveauAlerte::Orange->value] ?? null, $niveaux[NiveauAlerte::Rouge->value] ?? null);
        }

        return new SeuilsAlertes($reglages);
    }

    public function plafondBesoins(): int
    {
        return intdiv($this->enVigueur()[self::REGLE_PLAFOND_BESOINS]['cible'] ?? Besoin::PLAFOND_PAR_DEFAUT * 100, 100);
    }

    /** @return array<string, array<string, int>> centièmes par règle puis niveau */
    private function enVigueur(): array
    {
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT DISTINCT ON (regle, niveau) regle, niveau, valeur FROM seuil WHERE valide_depuis <= CAST(:maintenant AS timestamptz) ORDER BY regle, niveau, valide_depuis DESC',
            ['maintenant' => $this->horloge->maintenant()->format(\DATE_ATOM)],
        );
        $seuils = [];
        foreach ($lignes as $ligne) {
            $seuils[self::texte($ligne['regle'])][self::texte($ligne['niveau'])] = Centiemes::depuis(self::texte($ligne['valeur']));
        }

        return $seuils;
    }

    private static function texte(mixed $valeur): string
    {
        return \is_scalar($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
