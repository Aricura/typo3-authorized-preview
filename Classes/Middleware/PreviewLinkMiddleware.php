<?php

declare(strict_types=1);

namespace Aricura\AuthorizedPreview\Middleware;

use Aricura\AuthorizedPreview\Domain\Repository\PreviewLinkRepository;
use Aricura\AuthorizedPreview\Service\PreviewUriBuilder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\DateTimeAspect;
use TYPO3\CMS\Core\Context\LanguageAspectFactory;
use TYPO3\CMS\Core\Domain\Access\RecordAccessVoter;
use TYPO3\CMS\Core\Domain\DateTimeFactory;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\HttpUtility;
use TYPO3\CMS\Core\Utility\RootlineUtility;
use TYPO3\CMS\Frontend\Aspect\PreviewAspect;

/**
 * Shows a hidden page to visitors with a valid preview link, the same way the core
 * shows it to a logged-in backend user (see \TYPO3\CMS\Frontend\Middleware\PreviewSimulator).
 *
 * The token from the link is moved into a cookie, so it disappears from the address bar
 * and stays valid while the visitor uses the page (pagination, forms, language switch).
 */
final readonly class PreviewLinkMiddleware implements MiddlewareInterface
{
    private const COOKIE_PREFIX = 'authorized_preview_';

    public function __construct(
        private Context $context,
        private PreviewLinkRepository $previewLinkRepository,
        private RecordAccessVoter $recordAccessVoter,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $routing = $request->getAttribute('routing');
        if (!$routing instanceof PageArguments) {
            return $handler->handle($request);
        }

        $pageId = $routing->getPageId();
        $cookieName = self::COOKIE_PREFIX . $pageId;

        $queryParams = $request->getQueryParams();

        if (array_key_exists(PreviewUriBuilder::QUERY_PARAMETER, $queryParams)) {
            $token = $queryParams[PreviewUriBuilder::QUERY_PARAMETER];
            unset($queryParams[PreviewUriBuilder::QUERY_PARAMETER]);

            $response = new RedirectResponse($request->getUri()->withQuery(HttpUtility::buildQueryString($queryParams)), 303);

            if (is_string($token) && $this->previewLinkRepository->isValidToken($token, $pageId)) {
                $response = $response->withAddedHeader('Set-Cookie', (string)$this->createCookie($request, $cookieName, $token));
            }

            return $response;
        }

        $token = $request->getCookieParams()[$cookieName] ?? '';
        if (!is_string($token)) {
            return $handler->handle($request);
        }

        $rootline = $this->getRootline($pageId);

        if (!$this->isHiddenForVisitors($pageId, $rootline, $request) || !$this->previewLinkRepository->isValidToken($token, $pageId)) {
            return $handler->handle($request);
        }

        // Same order as the core preview: simulate the date first, then show what is still hidden.
        $simulatedTime = $this->getSimulatedTime($rootline);
        if (null !== $simulatedTime) {
            $this->simulateTime($simulatedTime);
        }

        if ($this->isHiddenForVisitors($pageId, $rootline, $request)) {
            $this->context->setAspect('visibility', $this->context->getAspect('visibility')->withIncludeHiddenPages(true));
        }

        $this->context->setAspect('frontend.preview', new PreviewAspect(true));

        // Keep the preview out of search engines and shared caches (proxies, CDNs).
        return $handler->handle($request)
            ->withHeader('Cache-Control', 'private, no-store')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    private function createCookie(ServerRequestInterface $request, string $name, #[\SensitiveParameter] string $token): Cookie
    {
        $site = $request->getAttribute('site');
        $normalizedParams = $request->getAttribute('normalizedParams');

        return Cookie::create(
            name: $name,
            value: $token,
            path: $site instanceof Site ? ($site->getBase()->getPath() ?: '/') : '/',
            secure: $normalizedParams instanceof NormalizedParams && $normalizedParams->isHttps(),
            sameSite: Cookie::SAMESITE_LAX,
        );
    }

    /**
     * Same checks as the core preview for backend users: the page itself (in the requested
     * or the default language) is hidden or scheduled, or a parent page restricts its subpages.
     *
     * @param list<array<string, mixed>> $rootline
     */
    private function isHiddenForVisitors(int $pageId, array $rootline, ServerRequestInterface $request): bool
    {
        $pageRepository = GeneralUtility::makeInstance(PageRepository::class, $this->context);
        $site = $request->getAttribute('site');
        $defaultLanguage = $site instanceof Site ? $site->getDefaultLanguage() : null;
        $language = $request->getAttribute('language');
        $language = $language instanceof SiteLanguage ? $language : $defaultLanguage;

        if (null !== $language && $pageRepository->checkIfPageIsHidden($pageId, LanguageAspectFactory::createFromSiteLanguage($language))) {
            return true;
        }

        if (null !== $defaultLanguage && $language !== $defaultLanguage
            && $pageRepository->checkIfPageIsHidden($pageId, LanguageAspectFactory::createFromSiteLanguage($defaultLanguage))
        ) {
            return true;
        }

        foreach (array_slice($rootline, 1) as $page) {
            if (!$this->recordAccessVoter->accessGrantedForPageInRootLine($page, $this->context)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The point in time at which a scheduled or expired page is visible, like the core computes it
     * for the preview of backend users (ADMCMD_simTime): taken from the page itself, or from the
     * nearest parent page that extends its schedule to subpages.
     *
     * @param list<array<string, mixed>> $rootline
     */
    private function getSimulatedTime(array $rootline): ?int
    {
        $schedulingPage = $rootline[0] ?? [];

        if (!($schedulingPage['extendToSubpages'] ?? false)) {
            foreach (array_slice($rootline, 1) as $page) {
                if (0 !== (int) ($page['uid'] ?? 0) && ($page['extendToSubpages'] ?? false)) {
                    $schedulingPage = $page;
                    break;
                }
            }
        }

        $now = (int) $GLOBALS['EXEC_TIME'];

        // The access time has a precision of one minute, so a start time with seconds is reached one minute later.
        $startTime = (int) ceil((int) ($schedulingPage['starttime'] ?? 0) / 60) * 60;
        $endTime = (int) ($schedulingPage['endtime'] ?? 0);

        if (0 !== $endTime && $endTime < $now) {
            return $endTime - 1;
        }

        if ($startTime > $now) {
            return $startTime;
        }

        return null;
    }

    /**
     * Like \TYPO3\CMS\Frontend\Middleware\PreviewSimulator::simulateDate(). The globals are still
     * read by the core to check start and end times.
     */
    private function simulateTime(int $timestamp): void
    {
        $GLOBALS['SIM_EXEC_TIME'] = $timestamp;
        $GLOBALS['SIM_ACCESS_TIME'] = $timestamp - $timestamp % 60;
        $this->context->setAspect('date', new DateTimeAspect(DateTimeFactory::createFromTimestamp($timestamp)));
    }

    /**
     * @return list<array<string, mixed>> The page first, then its parents
     */
    private function getRootline(int $pageId): array
    {
        try {
            return array_values(GeneralUtility::makeInstance(RootlineUtility::class, $pageId, '', $this->context)->get());
        } catch (\Exception) {
            // Leave the error handling to the core, it shows a 404 for a page it cannot resolve.
            return [];
        }
    }
}
