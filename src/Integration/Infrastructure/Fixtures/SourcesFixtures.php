<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Fixtures;

use App\Integration\Domain\Source;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Uid\Uuid;

// Sources de démonstration proposées à l'écran Imports (données fictives).
final class SourcesFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        foreach (['csv_everwin' => 'Export CSV Everwin', 'csv_float' => 'Export CSV Float', 'float_api' => 'API Float'] as $code => $libelle) {
            // float_api est déjà semée par migration (US-024) : un chargement sans purge ne la duplique pas.
            if (null !== $manager->getRepository(Source::class)->findOneBy(['code' => $code])) {
                continue;
            }
            $manager->persist(new Source(Uuid::v7()->toRfc4122(), $code, $libelle));
        }
        $manager->flush();
    }
}
