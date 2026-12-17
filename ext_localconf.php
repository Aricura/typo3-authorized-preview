<?php

declare(strict_types=1);

use Aricura\AuthorizedPreview\Hooks\PreviewLinkTokenHook;

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['authorized_preview'] = PreviewLinkTokenHook::class;
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['authorized_preview'] = PreviewLinkTokenHook::class;
