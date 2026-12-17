<?php

declare(strict_types=1);

use Aricura\AuthorizedPreview\Domain\Repository\PreviewLinkRepository;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

// <editor-fold desc="Preview links">
ExtensionManagementUtility::addTCAcolumns('pages', [
    'tx_authorizedpreview_links' => [
        'exclude' => true,
        'label' => 'LLL:EXT:authorized_preview/Resources/Private/Language/locallang_tca.xlf:pages.tx_authorizedpreview_links',
        'description' => 'LLL:EXT:authorized_preview/Resources/Private/Language/locallang_tca.xlf:pages.tx_authorizedpreview_links.description',
        'l10n_mode' => 'exclude',
        'config' => [
            'type' => 'inline',
            'foreign_table' => PreviewLinkRepository::TABLE,
            'foreign_field' => 'page',
        ],
    ],
]);
// </editor-fold>

ExtensionManagementUtility::addToAllTCAtypes(
    'pages',
    '--div--;LLL:EXT:authorized_preview/Resources/Private/Language/locallang_tca.xlf:pages.tabs.authorized_preview,tx_authorizedpreview_links',
);
