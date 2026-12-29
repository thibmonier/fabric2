<?php

declare(strict_types=1);

// Story: US-009, US-016

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\NiveauAlerte;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

#[AsAlias(AlerteRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'alerte'])]
final readonly class DbalAlerteRepository implements AlerteRepository
{
    private const string FORMAT_DATE = 'Y-m-d H:i:sP';

    public function __construct(private Connection $connexion) {}

    public function ouvertesDuProjet(string $projetId): array
    {
        if (!Uuid::isValid($projetId)) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT id, projet_id, echeance_id, regle, niveau, ouverte_le, valeur, seuil, unite, detail FROM alerte WHERE projet_id = :projet AND close_le IS NULL ORDER BY ouverte_le, id',
            ['projet' => $projetId],
        );

        return array_map(static fn(array $l): Alerte => new Alerte(
            self::texte($l['id']),
            self::texte($l['projet_id']),
            self::texteOuNul($l['echeance_id']),
            self::texte($l['regle']),
            NiveauAlerte::from(self::texte($l['niveau'])),
            new \DateTimeImmutable(self::texte($l['ouverte_le'])),
            self::texteOuNul($l['valeur']),
            self::texteOuNul($l['seuil']),
            self::texteOuNul($l['unite']),
            self::texteOuNul($l['detail']),
        ), $lignes);
    }

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function ouvrir(Alerte $alerte): void
    {
        $this->connexion->insert('alerte', [
            'id' => $alerte->id,
            'projet_id' => $alerte->projetId,
            'echeance_id' => $alerte->echeanceId,
            'regle' => $alerte->regle,
            'niveau' => $alerte->niveau->value,
            'ouverte_le' => $alerte->ouverteLe->format(self::FORMAT_DATE),
            'valeur' => $alerte->valeur,
            'seuil' => $alerte->seuil,
            'unite' => $alerte->unite,
            'detail' => $alerte->detail,
        ]);
    }

    public function actualiser(string $id, NiveauAlerte $niveau, ?string $valeur, ?string $seuil, ?string $detail): void
    {
        $this->connexion->update('alerte', ['niveau' => $niveau->value, 'valeur' => $valeur, 'seuil' => $seuil, 'detail' => $detail], ['id' => $id]);
    }

    public function clore(string $id, \DateTimeImmutable $le): void
    {
        $this->connexion->update('alerte', ['close_le' => $le->format(self::FORMAT_DATE)], ['id' => $id]);
    }

    private static function texteOuNul(mixed $valeur): ?string
    {
        return null === $valeur ? null : self::texte($valeur);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
