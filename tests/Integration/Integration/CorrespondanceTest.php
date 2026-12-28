<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Domain\Correspondance;
use App\Integration\Domain\Source;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-004 : la correspondance (source, type, clé source) est unique et garde son auteur et sa date (PostgreSQL réel).
final class CorrespondanceTest extends KernelTestCase
{
    use ResetDatabase;

    private const string ID1 = '0192f0a0-0000-7000-8000-000000000001';
    private const string ID2 = '0192f0a0-0000-7000-8000-000000000002';
    private const string ID3 = '0192f0a0-0000-7000-8000-000000000003';

    public function testUneCorrespondanceEstRelueAvecSonAuteurEtSaDate(): void
    {
        $source = $this->source('csv_everwin');
        $cree = new \DateTimeImmutable('2026-12-28T10:00:00+00:00');
        $this->entityManager()->persist(new Correspondance(self::ID1, $source, TypeObjet::Collaborateurs, 'C999', Uuid::v7()->toRfc4122(), 'admin', $cree));
        $this->entityManager()->flush();
        $this->entityManager()->clear();

        $lue = $this->entityManager()->find(Correspondance::class, self::ID1);

        self::assertInstanceOf(Correspondance::class, $lue);
        self::assertSame('C999', $lue->cleSource);
        self::assertSame(TypeObjet::Collaborateurs, $lue->typeObjet);
        self::assertSame('admin', $lue->creePar);
        self::assertEquals($cree, $lue->creeLe);
    }

    public function testLaMemeCleSourceNePeutEtreRelieeDeuxFoisPourUnTypeEtUneSource(): void
    {
        $source = $this->source('csv_everwin');
        $this->entityManager()->persist($this->correspondance(self::ID1, $source, TypeObjet::Collaborateurs, 'C999'));
        $this->entityManager()->flush();

        $this->entityManager()->persist($this->correspondance(self::ID2, $source, TypeObjet::Collaborateurs, 'C999'));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->entityManager()->flush();
    }

    public function testLaMemeCleEstPermiseSousUnAutreTypeOuUneAutreSource(): void
    {
        $source = $this->source('csv_everwin');
        $autre = $this->source('csv_float');
        $this->entityManager()->persist($this->correspondance(self::ID1, $source, TypeObjet::Collaborateurs, 'X1'));
        $this->entityManager()->persist($this->correspondance(self::ID2, $source, TypeObjet::Projets, 'X1'));
        $this->entityManager()->persist($this->correspondance(self::ID3, $autre, TypeObjet::Collaborateurs, 'X1'));
        $this->entityManager()->flush();

        $nombre = $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM correspondance');

        self::assertSame(3, $nombre);
    }

    private function correspondance(string $id, Source $source, TypeObjet $type, string $cle): Correspondance
    {
        return new Correspondance($id, $source, $type, $cle, Uuid::v7()->toRfc4122(), 'admin', new \DateTimeImmutable());
    }

    private function source(string $code): Source
    {
        $source = new Source(Uuid::v7()->toRfc4122(), $code, $code);
        $this->entityManager()->persist($source);
        $this->entityManager()->flush();

        return $source;
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
