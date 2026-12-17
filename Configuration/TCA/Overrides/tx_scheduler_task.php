<?php

declare(strict_types=1);

use Aricura\AuthorizedPreview\Domain\Repository\PreviewLinkRepository;
use TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask;

defined('TYPO3') or die();

// Lets the core task "Table garbage collection" delete expired preview links, if the scheduler is installed.
if (isset($GLOBALS['TCA']['tx_scheduler_task'])) {
    $GLOBALS['TCA']['tx_scheduler_task']['types'][TableGarbageCollectionTask::class]['taskOptions']['tables'][PreviewLinkRepository::TABLE] = [
        'expireField' => 'endtime',
    ];
}
