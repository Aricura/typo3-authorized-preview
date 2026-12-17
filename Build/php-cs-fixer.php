<?php

declare(strict_types=1);

$config = \TYPO3\CodingStandards\CsFixerConfig::create();
$config->setCacheFile(dirname(__DIR__) . '/.Build/.php-cs-fixer.cache');
$config->getFinder()
    ->in(dirname(__DIR__))
    ->exclude(['.Build', 'var']);

return $config;
