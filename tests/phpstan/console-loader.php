<?php

declare(strict_types=1);

/*
 * Donne à phpstan-symfony l'application console, pour qu'il vérifie les
 * commandes et leurs arguments.
 */

use App\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Dotenv\Dotenv;

require __DIR__.'/../../vendor/autoload.php';

(new Dotenv())->bootEnv(__DIR__.'/../../.env');

return new Application(new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']));
