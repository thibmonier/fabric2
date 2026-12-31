<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Date du jour des tests : figée, rejouable à une autre date avec HORLOGE_TEST=2027-01-01T00:30:00+01:00 (cf. HorlogeFigee).
$_SERVER['HORLOGE_TEST'] = $_ENV['HORLOGE_TEST'] = (string) (getenv('HORLOGE_TEST') ?: \App\Tests\Support\HorlogeFigee::PAR_DEFAUT);
