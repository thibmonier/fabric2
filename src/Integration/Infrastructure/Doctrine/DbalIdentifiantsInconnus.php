<?php

declare(strict_types=1);

// Story: US-038

namespace App\Integration\Infrastructure\Doctrine;

use App\Integration\Domain\IdentifiantInconnu;
use App\Integration\Domain\IdentifiantsInconnus;
use App\Integration\Domain\TypeAnomalie;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(IdentifiantsInconnus::class)]
final readonly class DbalIdentifiantsInconnus implements IdentifiantsInconnus
{
    public function __construct(private Connection $connexion) {}

    public function ouverts(int $limite): array
    {
        // Une correspondance enregistrée retire la clé de la liste sans attendre le rejeu de l'import : l'anomalie ne se résout qu'à ce moment.
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT s.code, s.libelle, a.type_objet_reference AS type, a.cle_reference AS cle, COUNT(*) AS lignes
             FROM anomalie a
             JOIN import i ON i.id = a.import_id
             JOIN source s ON s.id = i.source_id
             WHERE NOT a.resolue AND a.type = :type AND a.type_objet_reference IS NOT NULL AND a.cle_reference IS NOT NULL
               AND NOT EXISTS (
                   SELECT 1 FROM correspondance c
                   WHERE c.source_id = i.source_id AND c.type_objet = a.type_objet_reference AND c.cle_source = a.cle_reference
               )
             GROUP BY s.code, s.libelle, a.type_objet_reference, a.cle_reference
             ORDER BY s.libelle, a.type_objet_reference, a.cle_reference
             LIMIT :limite',
            ['type' => TypeAnomalie::IdentifiantInconnu->value, 'limite' => $limite],
        );

        return array_map(static fn(array $l): IdentifiantInconnu => new IdentifiantInconnu(
            self::texte($l['code']),
            self::texte($l['libelle']),
            TypeObjet::from(self::texte($l['type'])),
            self::texte($l['cle']),
            (int) self::texte($l['lignes']),
        ), $lignes);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_scalar($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Colonne attendue.');
    }
}
