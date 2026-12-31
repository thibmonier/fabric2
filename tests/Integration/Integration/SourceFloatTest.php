<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Domain\SourceRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-024 : la source « API Float » est semée par migration (TASK-292), donc présente en production comme en test.
final class SourceFloatTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLaSourceFloatApiEstProposeeParLaListeDesSources(): void
    {
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float_api');

        self::assertSame('API Float', $source?->libelle);
    }
}
