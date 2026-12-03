<?php

declare(strict_types=1);

use App\Tasks\SyncCadastralParcelsTask;

require __DIR__ . '/../vendor/autoload.php';

ini_set('memory_limit', '512M');

$arguments = $_SERVER['argv'] ?? [];
assert(is_array($arguments));
array_shift($arguments);
/** @var list<string> $arguments */

$container = (new App\Bootstrap())->bootWebApplication();

$task = $container->getByType(SyncCadastralParcelsTask::class);
$task->run($arguments);
