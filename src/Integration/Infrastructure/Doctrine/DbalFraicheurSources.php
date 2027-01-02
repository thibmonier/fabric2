<?php

declare(strict_types=1);

// Story: US-023, US-053, US-068

namespace App\Integration\Infrastructure\Doctrine;

use App\Integration\Domain\StatutImport;
use App\Shared\Application\FraicheurSource;
use App\Shared\Application\FraicheurSources;
use App\Shared\Domain\Horloge;
use App\Shared\Domain\RaisonIndisponibilite;
use App\Shared\Domain\SourceDisponible;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Disponibilité (US-068) : `SourceDisponible`, seuil de `source_indisponible`. Dernier import APPLIQUÉ par source, daté par ses données quand la source les date (export Float, US-067), sinon par son application ; l'ancienneté au-delà du seuil de la table `seuil` (règle `source_ancienne`, modifiable sans redéploiement). */
#[AsAlias(FraicheurSources::class)]
final readonly class DbalFraicheurSources implements FraicheurSources
{
    /** Valeur de repli si la ligne de seuil a disparu (décision du PO : 2 jours). */
    private const float SEUIL_PAR_DEFAUT_JOURS = 2.0;

    public function __construct(private Connection $connexion, private Horloge $horloge) {}

    public function parSource(): array
    {
        $limite = $this->horloge->maintenant()->getTimestamp() - (int) round($this->seuilEnJours() * 86_400);
        $regle = new SourceDisponible($this->horloge, $this->seuilIndisponibiliteEnHeures());
        $enEchec = $this->derniersEnEchec();
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT s.id, s.code, s.libelle, MAX(COALESCE(i.donnees_au, i.applique_le)) AS derniere FROM source s LEFT JOIN import i ON i.source_id = s.id AND i.statut = :statut GROUP BY s.id ORDER BY s.code',
            ['statut' => StatutImport::Applique->value],
        );

        return array_map(static function (array $ligne) use ($limite, $regle, $enEchec): FraicheurSource {
            $derniere = \is_string($ligne['derniere'] ?? null) ? new \DateTimeImmutable($ligne['derniere']) : null;
            $raison = $regle->raison($derniere, isset($enEchec[\is_string($ligne['id']) ? $ligne['id'] : '']));

            return new FraicheurSource(
                \is_string($ligne['code']) ? $ligne['code'] : '',
                \is_string($ligne['libelle']) ? $ligne['libelle'] : '',
                $derniere,
                $derniere instanceof \DateTimeImmutable && $derniere->getTimestamp() < $limite,
                !$raison instanceof RaisonIndisponibilite,
                $raison,
                $regle->seuilEnHeures(),
            );
        }, $lignes);
    }

    /** @return array<string, true> les sources dont le tout dernier import (tous types confondus) est rejeté, par identifiant */
    private function derniersEnEchec(): array
    {
        $echecs = $this->connexion->fetchFirstColumn(
            'SELECT source_id FROM (SELECT DISTINCT ON (source_id) source_id, statut FROM import ORDER BY source_id, recu_le DESC) dernier WHERE statut = :statut',
            ['statut' => StatutImport::Rejete->value],
        );

        return array_fill_keys(array_map(static fn(mixed $id): string => \is_string($id) ? $id : '', $echecs), true);
    }

    private function seuilIndisponibiliteEnHeures(): float
    {
        $valeur = $this->connexion->fetchOne(
            "SELECT valeur FROM seuil WHERE regle = 'source_indisponible' AND niveau = 'orange' AND valide_depuis <= CAST(:maintenant AS timestamptz) ORDER BY valide_depuis DESC LIMIT 1",
            ['maintenant' => $this->horloge->maintenant()->format(\DATE_ATOM)],
        );

        return \is_string($valeur) ? (float) $valeur : (float) SourceDisponible::SEUIL_PAR_DEFAUT_HEURES;
    }

    private function seuilEnJours(): float
    {
        $valeur = $this->connexion->fetchOne(
            "SELECT valeur FROM seuil WHERE regle = 'source_ancienne' AND niveau = 'orange' AND valide_depuis <= CAST(:maintenant AS timestamptz) ORDER BY valide_depuis DESC LIMIT 1",
            ['maintenant' => $this->horloge->maintenant()->format(\DATE_ATOM)],
        );

        return \is_string($valeur) ? (float) $valeur : self::SEUIL_PAR_DEFAUT_JOURS;
    }
}
