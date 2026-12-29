<?php

declare(strict_types=1);

// Story: US-002

namespace App\Shared\Infrastructure;

use App\Shared\Domain\Horloge;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(Horloge::class)]
final readonly class HorlogeSysteme implements Horloge
{
    public function maintenant(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
