<?php

declare(strict_types=1);

use App\Tasks\SyncCuzkCodelistsTask;

require __DIR__ . '/../vendor/autoload.php';

$container = (new App\Bootstrap())->bootWebApplication();

$task = $container->getByType(SyncCuzkCodelistsTask::class);
$task->run();
