<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$root = dirname(__DIR__);

$dotenv = Dotenv\Dotenv::createImmutable($root);


$dotenv->load();
