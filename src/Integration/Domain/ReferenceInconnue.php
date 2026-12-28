<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Domain;

/** La clé source (d'un objet de ce type, dans la source de l'import) que l'on n'a pas su relier : de quoi saisir une correspondance. */
final readonly class ReferenceInconnue
{
    public function __construct(public TypeObjet $type, public string $cle) {}
}
