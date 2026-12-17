<?php

declare(strict_types=1);

use Aricura\AuthorizedPreview\Middleware\PreviewLinkMiddleware;

return [
    'frontend' => [
        'aricura/authorized-preview/preview-link' => [
            'target' => PreviewLinkMiddleware::class,
            'after' => [
                'typo3/cms-frontend/page-resolver',
            ],
            'before' => [
                // Redirect before the cHash check sees the token parameter
                'typo3/cms-frontend/page-argument-validator',
                'typo3/cms-frontend/prepare-tsfe-rendering',
            ],
        ],
    ],
];
