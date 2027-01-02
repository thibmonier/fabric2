<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Domain;

final class ImportNonRejouable extends \DomainException
{
    public static function enCours(string $id): self
    {
        return new self(\sprintf('L\'import « %s » est encore en cours : attendez la fin du traitement.', $id));
    }

    public static function sansFichier(string $id): self
    {
        return new self(\sprintf('Le fichier de l\'import « %s » n\'est plus conservé (il est supprimé %d jours après son dépôt) : déposez-le de nouveau.', $id, Import::CONSERVATION_JOURS));
    }
}
