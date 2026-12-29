<?php

declare(strict_types=1);

use App\Kernel;
use App\Tests\Behat\Contextes;
use Behat\Config\Config;
use Behat\Config\Extension;
use Behat\Config\Profile;
use Behat\Config\Suite;
use FriendsOfBehat\SymfonyExtension\ServiceContainer\SymfonyExtension;

return (new Config())
    ->withProfile(
        (new Profile('default'))
            ->withExtension(new Extension(SymfonyExtension::class, [
                'kernel' => ['class' => Kernel::class, 'environment' => 'test', 'debug' => true],
                'bootstrap' => 'tests/bootstrap.php',
            ]))
            ->withSuite(
                (new Suite('default'))
                    ->withPaths('%paths.base%/features')
                    // Contextes découverts par motif (tests/Behat/*Context.php) : une nouvelle story n'édite pas ce fichier.
                    ->withContexts(...Contextes::decouvrir()),
            ),
    )
;
