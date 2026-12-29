<?php

declare(strict_types=1);

// Story: US-009, US-039

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\Echeance;
use App\Projet\Domain\EcheanceEnRetard;
use App\Projet\Domain\EcheanceRepository;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\StatutEcheance;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

#[AsAlias(EcheanceRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'echeance'])]
final readonly class DbalEcheanceRepository implements EcheanceRepository
{
    public function __construct(private Connection $connexion) {}

    public function parProjet(string $projetId): array
    {
        if (!Uuid::isValid($projetId)) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT id, projet_id, libelle, date_prevue, montant::text AS montant, statut, date_facturation FROM echeance WHERE projet_id = :projet ORDER BY date_prevue, libelle, id',
            ['projet' => $projetId],
        );

        return array_map(static fn(array $l): Echeance => new Echeance(
            self::texte($l['id']),
            self::texte($l['projet_id']),
            self::texte($l['libelle']),
            new \DateTimeImmutable(self::texte($l['date_prevue'])),
            self::texte($l['montant']),
            StatutEcheance::from(self::texte($l['statut'])),
            \is_string($l['date_facturation']) ? new \DateTimeImmutable($l['date_facturation']) : null,
        ), $lignes);
    }

    public function enRetardAvecAlerte(): array
    {
        // shortcut: lit les alertes déjà ouvertes (échéancier consulté), à fiabiliser quand le moteur d'alertes (US-016) les rafraîchit sans lecture.
        // Le statut est relu ici : une échéance qui vient d'être facturée ne compte plus avant même que son alerte soit close.
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT e.id, e.projet_id, e.libelle, e.date_prevue, e.montant::text AS montant, e.statut, e.date_facturation, p.nom AS projet_nom, a.niveau
             FROM alerte a
             JOIN echeance e ON e.id = a.echeance_id
             JOIN projet p ON p.id = e.projet_id
             WHERE a.regle = :regle AND a.close_le IS NULL AND e.statut IN (\'prevue\', \'a_facturer\')
             ORDER BY e.date_prevue, e.libelle, e.id',
            ['regle' => RegleEcheanceNonFacturee::CODE],
        );

        return array_map(static fn(array $l): EcheanceEnRetard => new EcheanceEnRetard(
            new Echeance(
                self::texte($l['id']),
                self::texte($l['projet_id']),
                self::texte($l['libelle']),
                new \DateTimeImmutable(self::texte($l['date_prevue'])),
                self::texte($l['montant']),
                StatutEcheance::from(self::texte($l['statut'])),
                null,
            ),
            self::texte($l['projet_nom']),
            NiveauAlerte::from(self::texte($l['niveau'])),
        ), $lignes);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
