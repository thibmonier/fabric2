<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

final class ProjetIntrouvable extends \DomainException
{
    public static function pourId(string $id): self
    {
        return new self(\sprintf('Aucun projet « %s » à calculer.', mb_substr($id, 0, 40)));
    }
}
