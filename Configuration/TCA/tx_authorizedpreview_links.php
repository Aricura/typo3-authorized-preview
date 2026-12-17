<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'LLL:EXT:authorized_preview/Resources/Private/Language/locallang_tca.xlf:tx_authorizedpreview_links',
        'label' => 'description',
        'label_alt' => 'endtime',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'sortby' => 'sorting',
        // Required by TYPO3, because the parent table "pages" is workspace aware.
        'versioningWS' => true,
        'delete' => 'deleted',
        'hideTable' => true,
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime',
        ],
        'typeicon_classes' => [
            'default' => 'actions-eye-link',
        ],
        'security' => [
            // Links are stored on the page they preview, which is usually a standard page.
            'ignorePageTypeRestriction' => true,
        ],
    ],
    'columns' => [
        'token' => [
            'label' => 'LLL:EXT:authorized_preview/Resources/Private/Language/locallang_tca.xlf:tx_authorizedpreview_links.token',
            'description' => 'LLL:EXT:authorized_preview/Resources/Private/Language/locallang_tca.xlf:tx_authorizedpreview_links.token.description',
            'config' => [
                'type' => 'input',
                'renderType' => 'authorizedPreviewUrl',
                'readOnly' => true,
            ],
        ],
        'description' => [
            'label' => 'LLL:EXT:authorized_preview/Resources/Private/Language/locallang_tca.xlf:tx_authorizedpreview_links.description',
            'description' => 'LLL:EXT:authorized_preview/Resources/Private/Language/locallang_tca.xlf:tx_authorizedpreview_links.description.description',
            'config' => [
                'type' => 'input',
                'max' => 255,
            ],
        ],
    ],
    'types' => [
        '1' => [
            'showitem' => '
                token, description,
                --palette--;;access,
            ',
        ],
    ],
    'palettes' => [
        'access' => [
            'showitem' => 'hidden, starttime, endtime',
        ],
    ],
];
