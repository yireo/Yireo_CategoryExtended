<?php declare(strict_types=1);

namespace Yireo\CategoryExtended\Test\Integration\Controller\Adminhtml;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\CategoryExtended\Model\CategoryExtended;
use Yireo\CategoryExtended\Test\Integration\Fixture\CreateCategoryExtendedFixtures;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class CategorySaveTest extends AbstractBackendController
{
    use CreateCategoryExtendedFixtures;

    protected function setUp(): void
    {
        $this->resource = 'Magento_Catalog::categories';
        $this->uri = 'backend/catalog/category/save';
        $this->httpMethod = HttpRequest::METHOD_POST;
        parent::setUp();
    }

    public function testSavingUnsafeCustomUrlShowsErrorAndKeepsValue(): void
    {
        $category = $this->createCategory('CE Admin Unsafe', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => 'https://example.com/original',
        ]);

        $this->postCategory($category, 'javascript://example.com/%0aalert(document.domain)');

        $this->assertSessionMessages(
            $this->containsEqual(
                (string)__('The Custom URL must be a http(s) URL or a relative path, without spaces, quotes or brackets.')
            ),
            MessageInterface::TYPE_ERROR
        );
        $this->assertSame('https://example.com/original', $this->loadGlobalCategory($category)->getData('custom_url'));
    }

    public function testSavingValidCustomUrlStoresTrimmedValue(): void
    {
        $category = $this->createCategory('CE Admin Valid', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => 'https://example.com/original',
        ]);

        $this->postCategory($category, " https://example.com/admin-saved \n");

        $this->assertSessionMessages(
            $this->equalTo([(string)__('You saved the category.')]),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertSame('https://example.com/admin-saved', $this->loadGlobalCategory($category)->getData('custom_url'));
    }

    private function postCategory(Category $category, string $customUrl): void
    {
        $postData = $this->loadGlobalCategory($category)->getData();
        $postData['custom_url'] = $customUrl;
        $postData['available_sort_by'] = ['position'];
        $postData['default_sort_by'] = 'position';

        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue($postData);
        $this->dispatch('backend/catalog/category/save');
    }

    private function loadGlobalCategory(Category $category): Category
    {
        $objectManager = Bootstrap::getObjectManager();

        /** @var Category $globalCategory */
        $globalCategory = $objectManager->get(CategoryFactory::class)->create();
        $globalCategory->setStoreId(0);
        $objectManager->get(CategoryResource::class)->load($globalCategory, (int)$category->getId());

        return $globalCategory;
    }
}
