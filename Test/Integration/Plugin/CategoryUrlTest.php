<?php declare(strict_types=1);

namespace Yireo\CategoryExtended\Test\Integration\Plugin;

use Magento\Catalog\Helper\Category as CategoryHelper;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\CategoryExtended\Model\CategoryExtended;
use Yireo\CategoryExtended\Test\Integration\Fixture\CreateCategoryExtendedFixtures;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class CategoryUrlTest extends TestCase
{
    use CreateCategoryExtendedFixtures;

    public function testCmsPageCategoryLinksToCmsPage(): void
    {
        $page = $this->createCmsPage('ce-integration-page');
        $category = $this->createCategory('CE CMS Page', CategoryExtended::DM_CMS_PAGE, ['cms_page' => $page->getId()]);

        $this->assertSame($this->getStoreBaseUrl() . 'ce-integration-page', $this->getCategoryUrl($category));
    }

    public function testCmsPageCategoryLinksToNestedCmsPageIdentifier(): void
    {
        $page = $this->createCmsPage('ce/integration/nested/page');
        $category = $this->createCategory('CE Nested CMS Page', CategoryExtended::DM_CMS_PAGE, [
            'cms_page' => $page->getId(),
        ]);

        $this->assertSame($this->getStoreBaseUrl() . 'ce/integration/nested/page', $this->getCategoryUrl($category));
    }

    public function testCategoryWithInactiveCmsPageKeepsCategoryUrl(): void
    {
        $page = $this->createCmsPage('ce-integration-inactive-page', false);
        $category = $this->createCategory('CE Inactive', CategoryExtended::DM_CMS_PAGE, ['cms_page' => $page->getId()]);

        $this->assertSame($category->getUrl(), $this->getCategoryUrl($category));
        $this->assertStringNotContainsString('ce-integration-inactive-page', $this->getCategoryUrl($category));
    }

    public function testCategoryWithoutCmsPageKeepsCategoryUrl(): void
    {
        $category = $this->createCategory('CE Missing', CategoryExtended::DM_CMS_PAGE);

        $this->assertSame($category->getUrl(), $this->getCategoryUrl($category));
    }

    public function testAbsoluteCustomUrlIsUsedUnchanged(): void
    {
        $category = $this->createCategory('CE Absolute', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => 'https://example.com/category-extended',
        ]);

        $this->assertSame('https://example.com/category-extended', $this->getCategoryUrl($category));
    }

    public function testRelativeCustomUrlIsMadeAbsolute(): void
    {
        $category = $this->createCategory('CE Relative', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => 'customer/account/login',
        ]);

        $this->assertSame($this->getStoreBaseUrl() . 'customer/account/login', $this->getCategoryUrl($category));
    }

    /**
     * @dataProvider getRelativeCustomUrls
     */
    #[DataProvider('getRelativeCustomUrls')]
    public function testRelativeCustomUrlIsAppendedToBaseUrl(string $customUrl, string $expectedPath): void
    {
        $category = $this->createCategory('CE Relative Variant', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => $customUrl,
        ]);

        $this->assertSame($this->getStoreBaseUrl() . $expectedPath, $this->getCategoryUrl($category));
    }

    public static function getRelativeCustomUrls(): array
    {
        return [
            ['/ce-leading-slash', 'ce-leading-slash'],
            ['about-us.html?foo=bar', 'about-us.html?foo=bar'],
            ['about-us.html?foo=bar#top', 'about-us.html?foo=bar#top'],
            ['ce/deep/nested/path', 'ce/deep/nested/path'],
        ];
    }

    public function testCustomUrlOfStoreViewOverridesGlobalCustomUrl(): void
    {
        $storeId = (int)Bootstrap::getObjectManager()->get(StoreManagerInterface::class)->getDefaultStoreView()->getId();
        $category = $this->createCategory('CE Store View URL', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => 'https://example.com/global',
        ]);
        $this->saveCategoryDataForStore($category, $storeId, ['custom_url' => 'https://example.com/store-view']);

        $this->assertSame('https://example.com/store-view', $this->getCategoryUrl($this->loadCategory((int)$category->getId())));
    }

    public function testUnsafeStoredCustomUrlKeepsCategoryUrl(): void
    {
        $category = $this->createCategory('CE Unsafe', CategoryExtended::DM_CUSTOM_URL);
        $originalUrl = $category->getUrl();

        foreach (['javascript://example.com/%0aalert(document.domain)', 'https://evil.example/" onmouseover="alert(1)'] as $customUrl) {
            $category->setData('custom_url', $customUrl);
            $this->assertSame($originalUrl, $this->getCategoryUrl($category));
        }
    }

    /**
     * @magentoDataFixture Magento/Store/_files/second_store.php
     */
    public function testCmsPageOfOtherStoreKeepsCategoryUrl(): void
    {
        $secondStoreId = (int)Bootstrap::getObjectManager()->get(StoreManagerInterface::class)
            ->getStore('fixture_second_store')->getId();
        $page = $this->createCmsPage('ce-integration-other-store-page', true, [$secondStoreId]);
        $category = $this->createCategory('CE Other Store', CategoryExtended::DM_CMS_PAGE, ['cms_page' => $page->getId()]);

        $this->assertSame($category->getUrl(), $this->getCategoryUrl($category));
    }

    public function testDefaultCategoryKeepsCategoryUrl(): void
    {
        $category = $this->createCategory('CE Default');

        $this->assertSame($category->getUrl(), $this->getCategoryUrl($category));
        $this->assertStringContainsString((string)$category->getUrlKey(), $this->getCategoryUrl($category));
    }

    private function getCategoryUrl($category): string
    {
        return Bootstrap::getObjectManager()->get(CategoryHelper::class)->getCategoryUrl($category);
    }
}
