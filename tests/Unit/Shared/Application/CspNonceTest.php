<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Application;

use App\Shared\Application\CspNonce;
use PHPUnit\Framework\TestCase;

final class CspNonceTest extends TestCase
{
    public function testLeNonceChangeApresLaReinitialisationEntreDeuxRequetes(): void
    {
        $nonce = new CspNonce();
        $premier = $nonce->valeur();

        $nonce->reset();

        self::assertNotSame($premier, $nonce->valeur());
    }
}
