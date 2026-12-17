<?php

declare(strict_types=1);

namespace Aricura\AuthorizedPreview\Service;

use Psr\Http\Message\UriInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\VisibilityAspect;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Site\SiteFinder;

final readonly class PreviewUriBuilder
{
    public const QUERY_PARAMETER = 'authorized_preview';

    public function __construct(
        private SiteFinder $siteFinder,
        private Context $context,
    ) {}

    /**
     * Returns null if the page belongs to no site.
     */
    public function build(int $pageId, #[\SensitiveParameter] string $token): ?UriInterface
    {
        try {
            $site = $this->siteFinder->getSiteByPageId($pageId);
        } catch (SiteNotFoundException) {
            return null;
        }

        // Like the core page preview: without this, the router cannot resolve the slug of a hidden page.
        $context = clone $this->context;
        $context->setAspect('visibility', VisibilityAspect::create()->withIncludeHiddenPages(true)->withIncludeScheduledRecords(true));

        // The token is appended after routing on purpose: the router would add a cHash for it.
        return $site->getRouter($context)->generateUri($pageId)
            ->withQuery(http_build_query([self::QUERY_PARAMETER => $token]));
    }
}
