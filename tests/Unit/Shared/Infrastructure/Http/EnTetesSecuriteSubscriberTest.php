<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Http;

use App\Shared\Infrastructure\Http\EnTetesSecuriteSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelInterface;

final class EnTetesSecuriteSubscriberTest extends TestCase
{
    public function testLesSousRequetesNeRecoiventPasLesEnTetes(): void
    {
        $evenement = new ResponseEvent(
            self::createStub(KernelInterface::class),
            new Request(),
            HttpKernelInterface::SUB_REQUEST,
            new Response(),
        );

        (new EnTetesSecuriteSubscriber())($evenement);

        self::assertFalse($evenement->getResponse()->headers->has('X-Frame-Options'));
    }
}
