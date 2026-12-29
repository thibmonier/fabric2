<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Infrastructure\Doctrine;

use App\Acces\Domain\Utilisateur;
use App\Acces\Domain\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(UtilisateurRepository::class)]
final readonly class DoctrineUtilisateurRepository implements UtilisateurRepository
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function parCode(string $code): ?Utilisateur
    {
        return $this->entityManager->find(Utilisateur::class, $code);
    }

    public function tous(): array
    {
        return $this->entityManager->getRepository(Utilisateur::class)->findBy([], ['code' => 'ASC']);
    }
}
