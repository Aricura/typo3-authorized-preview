<?php

declare(strict_types=1);

namespace Aricura\AuthorizedPreview\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class PreviewLinkMiddlewareTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['aricura/typo3-authorized-preview'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/frontend.csv');
        $this->setUpFrontendRootPage(1, ['EXT:authorized_preview/Tests/Functional/Fixtures/page.typoscript']);
        $this->get(SiteWriter::class)->createNewBasicSite('main', 1, 'https://example.com/');
    }

    #[Test]
    public function hiddenPageIsNotFoundWithoutLink(): void
    {
        self::assertSame(404, $this->request('/hidden')->getStatusCode());
    }

    #[Test]
    public function linkMovesTokenIntoCookie(): void
    {
        $response = $this->request('/hidden?authorized_preview=valid-token-of-hidden-page&page=2');

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('https://example.com/hidden?page=2', $response->getHeaderLine('Location'));
        $cookie = strtolower($response->getHeaderLine('Set-Cookie'));
        self::assertStringStartsWith('authorized_preview_3=valid-token-of-hidden-page;', $cookie);
        self::assertStringContainsString('path=/;', $cookie);
        self::assertStringContainsString('secure', $cookie);
        self::assertStringContainsString('httponly', $cookie);
        self::assertStringContainsString('samesite=lax', $cookie);
    }

    #[Test]
    public function invalidLinkRedirectsWithoutCookie(): void
    {
        $response = $this->request('/hidden?authorized_preview=unknown');

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('https://example.com/hidden', $response->getHeaderLine('Location'));
        self::assertFalse($response->hasHeader('Set-Cookie'));
    }

    #[Test]
    public function hiddenPageIsShownLikeBackendPreview(): void
    {
        $response = $this->request('/hidden', ['authorized_preview_3' => 'valid-token-of-hidden-page']);
        $body = (string)$response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('<h1>Hidden page</h1>', $body);
        self::assertStringContainsString('<p>Visible content</p>', $body);
        self::assertStringNotContainsString('Hidden content', $body);
        self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        self::assertSame('noindex, nofollow', $response->getHeaderLine('X-Robots-Tag'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidCookieDataProvider(): array
    {
        return [
            'expired link' => ['authorized_preview_3', 'expired-token'],
            'revoked link' => ['authorized_preview_3', 'revoked-token'],
            'link of another page' => ['authorized_preview_3', 'valid-token-of-scheduled-page'],
            'cookie of another page' => ['authorized_preview_4', 'valid-token-of-hidden-page'],
            'unknown token' => ['authorized_preview_3', 'unknown'],
            'empty token' => ['authorized_preview_3', ''],
        ];
    }

    #[Test]
    #[DataProvider('invalidCookieDataProvider')]
    public function hiddenPageIsNotFoundWithInvalidCookie(string $cookieName, string $token): void
    {
        self::assertSame(404, $this->request('/hidden', [$cookieName => $token])->getStatusCode());
    }

    #[Test]
    public function previewIsNotServedFromPageCache(): void
    {
        $this->request('/hidden', ['authorized_preview_3' => 'valid-token-of-hidden-page']);

        self::assertSame(404, $this->request('/hidden')->getStatusCode());
    }

    #[Test]
    public function visiblePageIsUnaffected(): void
    {
        $response = $this->request('/visible', ['authorized_preview_2' => 'unknown']);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('<h1>Visible page</h1>', (string)$response->getBody());
        self::assertFalse($response->hasHeader('X-Robots-Tag'));
    }

    /**
     * @param array<string, string> $cookies
     */
    private function request(string $path, array $cookies = []): ResponseInterface
    {
        return $this->executeFrontendSubRequest((new InternalRequest('https://example.com' . $path))->withCookieParams($cookies));
    }
}
