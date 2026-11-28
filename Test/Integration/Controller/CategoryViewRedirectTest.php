<?php declare(strict_types=1);

namespace Yireo\CategoryExtended\Test\Integration\Controller;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractController;
use Yireo\CategoryExtended\Model\CategoryExtended;
use Yireo\CategoryExtended\Test\Integration\Fixture\CreateCategoryExtendedFixtures;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class CategoryViewRedirectTest extends AbstractController
{
    use CreateCategoryExtendedFixtures;

    public function testCmsPageCategoryRedirectsToCmsPage(): void
    {
        $page = $this->createCmsPage('ce-redirect-page');
        $category = $this->createCategory('CE Redirect CMS', CategoryExtended::DM_CMS_PAGE, [
            'cms_page' => $page->getId(),
        ]);

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertRedirect($this->equalTo($this->getStoreBaseUrl() . 'ce-redirect-page'));
    }

    public function testInactiveCmsPageCategoryDoesNotRedirect(): void
    {
        $page = $this->createCmsPage('ce-redirect-inactive-page', false);
        $category = $this->createCategory('CE Redirect Inactive', CategoryExtended::DM_CMS_PAGE, [
            'cms_page' => $page->getId(),
        ]);

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertFalse($this->getHttpResponse()->isRedirect());
    }

    public function testAbsoluteCustomUrlCategoryRedirectsToCustomUrl(): void
    {
        $category = $this->createCategory('CE Redirect Absolute', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => 'https://example.com/category-extended',
        ]);

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertRedirect($this->equalTo('https://example.com/category-extended'));
    }

    public function testRelativeCustomUrlCategoryRedirectsToAbsoluteUrl(): void
    {
        $category = $this->createCategory('CE Redirect Relative', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => 'customer/account/login',
        ]);

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertRedirect($this->equalTo($this->getStoreBaseUrl() . 'customer/account/login'));
    }

    public function testRelativeCustomUrlWithQueryAndAnchorRedirectsUnchanged(): void
    {
        $category = $this->createCategory('CE Redirect Query', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => '/about-us.html?foo=bar#top',
        ]);

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertRedirect($this->equalTo($this->getStoreBaseUrl() . 'about-us.html?foo=bar#top'));
    }

    public function testEmptyCustomUrlCategoryDoesNotRedirect(): void
    {
        $category = $this->createCategory('CE Redirect Empty', CategoryExtended::DM_CUSTOM_URL);

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertFalse($this->getHttpResponse()->isRedirect());
        $this->assertSame(200, $this->getHttpResponse()->getHttpResponseCode());
    }

    public function testCmsPageCategoryWithoutCmsPageDoesNotRedirect(): void
    {
        $category = $this->createCategory('CE Redirect Missing', CategoryExtended::DM_CMS_PAGE);

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertFalse($this->getHttpResponse()->isRedirect());
    }

    /**
     * @magentoDataFixture Magento/Store/_files/second_store.php
     */
    public function testCmsPageOfOtherStoreDoesNotRedirect(): void
    {
        $secondStoreId = (int)Bootstrap::getObjectManager()->get(StoreManagerInterface::class)
            ->getStore('fixture_second_store')->getId();
        $page = $this->createCmsPage('ce-redirect-other-store-page', true, [$secondStoreId]);
        $category = $this->createCategory('CE Redirect Other Store', CategoryExtended::DM_CMS_PAGE, [
            'cms_page' => $page->getId(),
        ]);

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertFalse($this->getHttpResponse()->isRedirect());
    }

    public function testDisplayModeOfStoreViewRedirects(): void
    {
        $storeId = (int)Bootstrap::getObjectManager()->get(StoreManagerInterface::class)->getDefaultStoreView()->getId();
        $category = $this->createCategory('CE Redirect Store View');
        $this->saveCategoryDataForStore($category, $storeId, [
            'display_mode' => CategoryExtended::DM_CUSTOM_URL,
            'custom_url' => 'https://example.com/store-view',
        ]);

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertRedirect($this->equalTo('https://example.com/store-view'));
    }

    public function testUnsafeStoredCustomUrlDoesNotRedirect(): void
    {
        $category = $this->createCategory('CE Redirect Unsafe', CategoryExtended::DM_CUSTOM_URL);
        $this->storeCustomUrlWithoutValidation($category, 'javascript://example.com/%0aalert(document.domain)');

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $this->assertFalse($this->getHttpResponse()->isRedirect());
    }

    public function testDefaultCategoryDoesNotRedirect(): void
    {
        $category = $this->createCategory('CE Redirect Default');

        $this->dispatch('catalog/category/view/id/' . $category->getId());

        $response = $this->getHttpResponse();
        $this->assertFalse($response->isRedirect());
        $this->assertSame(200, $response->getHttpResponseCode());
    }

    private function getHttpResponse(): HttpResponse
    {
        /** @var HttpResponse $response */
        $response = $this->getResponse();

        return $response;
    }
}
