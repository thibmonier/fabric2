<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageDuPortefeuille;
use App\Projet\Domain\ArbitrageRepository;
use App\Projet\Domain\StatutArbitrage;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

/** DBAL et non ORM : les options sont une liste jsonb, et les invariants sont aussi des CHECK de la table. */
#[AsAlias(ArbitrageRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'arbitrage'])]
final readonly class DbalArbitrageRepository implements ArbitrageRepository
{
    private const string COLONNES = 'a.id, a.projet_id, a.cause, a.options, a.echeance, a.statut, a.demande_par, a.demande_le, a.option_retenue, a.reponse, a.repondu_par, a.repondu_le';

    public function __construct(private Connection $connexion) {}

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function ajouter(Arbitrage $arbitrage): void
    {
        $this->connexion->insert('arbitrage', ['id' => $arbitrage->id, 'projet_id' => $arbitrage->projetId, 'demande_par' => $arbitrage->demandePar, 'demande_le' => $arbitrage->demandeLe->format('Y-m-d\TH:i:sP')] + $this->valeurs($arbitrage));
    }

    public function enregistrer(Arbitrage $arbitrage): void
    {
        $this->connexion->update('arbitrage', $this->valeurs($arbitrage), ['id' => $arbitrage->id]);
    }

    public function parId(string $id): ?Arbitrage
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $ligne = $this->connexion->fetchAssociative('SELECT ' . self::COLONNES . ' FROM arbitrage a WHERE a.id = :id', ['id' => $id]);

        return false === $ligne ? null : $this->arbitrage($ligne);
    }

    public function duProjet(string $projetId): array
    {
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT ' . self::COLONNES . " FROM arbitrage a WHERE a.projet_id = :projet AND a.statut <> 'retiree'
             ORDER BY (a.statut = 'ouverte') DESC, a.echeance ASC, a.repondu_le DESC NULLS LAST, a.id",
            ['projet' => $projetId],
        );

        return array_map($this->arbitrage(...), $lignes);
    }

    public function ouverts(): array
    {
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT ' . self::COLONNES . ', p.nom AS projet_nom, c.nom AS client_nom FROM arbitrage a
             JOIN projet p ON p.id = a.projet_id JOIN client c ON c.id = p.client_id
             WHERE a.statut = \'ouverte\' ORDER BY a.echeance ASC, a.demande_le ASC, a.id',
        );

        return array_map(fn(array $ligne): ArbitrageDuPortefeuille => new ArbitrageDuPortefeuille($this->arbitrage($ligne), self::texte($ligne['projet_nom']), self::texte($ligne['client_nom'])), $lignes);
    }

    /** @return array<string, mixed> */
    private function valeurs(Arbitrage $arbitrage): array
    {
        return [
            'cause' => $arbitrage->cause,
            'options' => json_encode($arbitrage->options, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'echeance' => $arbitrage->echeance->format('Y-m-d'),
            'statut' => $arbitrage->statut->value,
            'option_retenue' => $arbitrage->optionRetenue,
            'reponse' => $arbitrage->reponse,
            'repondu_par' => $arbitrage->reponduPar,
            'repondu_le' => $arbitrage->reponduLe?->format('Y-m-d\TH:i:sP'),
        ];
    }

    /** @param array<string, mixed> $ligne */
    private function arbitrage(array $ligne): Arbitrage
    {
        /** @var list<string> $options */
        $options = json_decode(self::texte($ligne['options']), true, flags: JSON_THROW_ON_ERROR);

        return new Arbitrage(
            self::texte($ligne['id']),
            self::texte($ligne['projet_id']),
            self::texte($ligne['cause']),
            $options,
            new \DateTimeImmutable(self::texte($ligne['echeance']), new \DateTimeZone('Europe/Paris')),
            StatutArbitrage::from(self::texte($ligne['statut'])),
            self::texte($ligne['demande_par']),
            new \DateTimeImmutable(self::texte($ligne['demande_le'])),
            \is_int($ligne['option_retenue']) ? $ligne['option_retenue'] : null,
            \is_string($ligne['reponse']) ? $ligne['reponse'] : null,
            \is_string($ligne['repondu_par']) ? $ligne['repondu_par'] : null,
            \is_string($ligne['repondu_le']) ? new \DateTimeImmutable($ligne['repondu_le']) : null,
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
