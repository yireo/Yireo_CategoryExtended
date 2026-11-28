<?php declare(strict_types=1);

namespace Yireo\CategoryExtendedTestFixture\Setup\Patch\Data;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\StoreManagerInterface;
use Yireo\CategoryExtended\Model\CategoryExtended;
use Yireo\CategoryExtended\Setup\Patch\Data\AddBackendModelToCustomUrlAttribute;

class CreateAdditionalTestCategories implements DataPatchInterface
{
    private const UNSAFE_CUSTOM_URL = 'https://evil.example/" onmouseover="alert(1)';

    public function __construct(
        private readonly CategoryFactory $categoryFactory,
        private readonly CategoryResource $categoryResource,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public static function getDependencies(): array
    {
        return [
            CreateRegularTestCategory::class,
            AddBackendModelToCustomUrlAttribute::class,
        ];
    }

    public function getAliases(): array
    {
        return [];
    }

    public function apply(): self
    {
        $this->createCategory('CE Custom URL Query', ['custom_url' => 'about-us.html?foo=bar#top']);
        $this->createCategory('CE Custom URL Slash', ['custom_url' => '/category-extended-test-page']);

        $unsafeCategory = $this->createCategory('CE Unsafe Custom URL', []);
        if ($unsafeCategory instanceof Category) {
            $this->storeCustomUrlWithoutValidation($unsafeCategory, self::UNSAFE_CUSTOM_URL);
        }

        return $this;
    }

    private function createCategory(string $name, array $data): ?Category
    {
        $rootCategoryId = (int)$this->storeManager->getDefaultStoreView()->getRootCategoryId();
        $collection = $this->categoryCollectionFactory->create();
        $collection->addAttributeToFilter('name', $name);
        $collection->addFieldToFilter('parent_id', $rootCategoryId);
        if ($collection->getSize() > 0) {
            return null;
        }

        /** @var Category $parentCategory */
        $parentCategory = $this->categoryFactory->create();
        $this->categoryResource->load($parentCategory, $rootCategoryId);

        /** @var Category $category */
        $category = $this->categoryFactory->create();
        $category->setData(array_merge([
            'name' => $name,
            'url_key' => strtolower(str_replace(' ', '-', $name)),
            'parent_id' => $rootCategoryId,
            'path' => $parentCategory->getPath(),
            'is_active' => 1,
            'include_in_menu' => 1,
            'is_anchor' => 1,
            'available_sort_by' => ['position'],
            'default_sort_by' => 'position',
            'store_id' => 0,
            'display_mode' => CategoryExtended::DM_CUSTOM_URL,
        ], $data));
        $this->categoryResource->save($category);

        return $category;
    }

    private function storeCustomUrlWithoutValidation(Category $category, string $customUrl): void
    {
        $attribute = $this->categoryResource->getAttribute('custom_url');
        $linkField = $this->categoryResource->getLinkField();

        $this->categoryResource->getConnection()->insertOnDuplicate(
            $attribute->getBackendTable(),
            [
                'attribute_id' => (int)$attribute->getId(),
                'store_id' => 0,
                $linkField => (int)$category->getData($linkField),
                'value' => $customUrl,
            ],
            ['value']
        );
    }
}
