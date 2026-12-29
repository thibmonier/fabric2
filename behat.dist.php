<?php

declare(strict_types=1);

use App\Kernel;
use App\Tests\Behat\AccueilContext;
use App\Tests\Behat\ArbitrageContext;
use App\Tests\Behat\ConnexionContext;
use App\Tests\Behat\CoqueContext;
use App\Tests\Behat\CorrespondanceContext;
use App\Tests\Behat\EcheancierContext;
use App\Tests\Behat\EcransAnnexesContext;
use App\Tests\Behat\EnteteContext;
use App\Tests\Behat\FicheProjetContext;
use App\Tests\Behat\FrontContext;
use App\Tests\Behat\GraphiquesContext;
use App\Tests\Behat\ImportContext;
use App\Tests\Behat\IndicateursContext;
use App\Tests\Behat\ListeProjetsContext;
use App\Tests\Behat\MonCompteContext;
use App\Tests\Behat\NavigateurContext;
use App\Tests\Behat\PointHebdoContext;
use App\Tests\Behat\NotesContext;
use App\Tests\Behat\ProjetContext;
use App\Tests\Behat\ResteAFaireContext;
use App\Tests\Behat\StaffingContext;
use App\Tests\Behat\ThemeContext;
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
                    ->withContexts(NavigateurContext::class, ConnexionContext::class, ImportContext::class, CorrespondanceContext::class, ProjetContext::class, ThemeContext::class, FrontContext::class, CoqueContext::class, IndicateursContext::class, EnteteContext::class, EcransAnnexesContext::class, MonCompteContext::class, ResteAFaireContext::class, ListeProjetsContext::class, AccueilContext::class, FicheProjetContext::class, PointHebdoContext::class, EcheancierContext::class, StaffingContext::class, NotesContext::class, ArbitrageContext::class, GraphiquesContext::class),
            ),
    )
;
