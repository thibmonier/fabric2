<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Domain;

final class CorrespondanceInvalide extends \DomainException
{
    public static function typeInconnu(string $type): self
    {
        return new self(\sprintf('Type d\'objet inconnu : « %s ».', $type));
    }

    public static function typeNonRelie(TypeObjet $type): self
    {
        return new self(\sprintf('Le type « %s » ne se relie pas : seuls les clients, collaborateurs, projets et lots ont une correspondance.', $type->value));
    }

    public static function cleVide(): self
    {
        return new self('La clé source est obligatoire.');
    }

    public static function cibleInexistante(TypeObjet $type, string $id): self
    {
        return new self(\sprintf('Aucun objet de type « %s » ne porte l\'identifiant interne « %s ».', $type->value, $id));
    }
}
