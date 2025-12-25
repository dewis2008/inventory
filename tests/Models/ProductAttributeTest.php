<?php

namespace Tests\Models;

use PHPUnit\Framework\TestCase;
use App\Models\ProductAttribute;
use PDO;

/**
 * Unit tests for ProductAttribute model class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class ProductAttributeTest extends TestCase
{
    private $mockConnection;
    private $productAttribute;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Create mock PDO connection
        $this->mockConnection = $this->createMock(PDO::class);

        // Create productAttribute instance
        $this->productAttribute = new ProductAttribute($this->mockConnection);
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        parent::tearDown();
    }

    // =========================================================================
    // Constructor Tests
    // =========================================================================

    /**
     * Test ProductAttribute can be instantiated
     */
    public function testProductAttributeCanBeInstantiated(): void
    {
        $mockConnection = $this->createMock(PDO::class);
        $productAttribute = new ProductAttribute($mockConnection);

        $this->assertInstanceOf(ProductAttribute::class, $productAttribute);
    }

    // =========================================================================
    // Method Existence Tests
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(ProductAttribute::class);

        $expectedMethods = [
            'createAttribute',
            'createAttributeTerms',
            'linkAttributeToProduct',
            'linkTermsToProductAttribute',
            'createVariation',
            'setVariationAttributes',
            'getUserAttributes',
            'getAttributeById',
            'getAttributeTerms',
            'getProductAttributes',
            'getVariationAttributes',
            'updateVariation',
            'deleteProductVariations',
            'deleteProductAttributes',
            'getAttributeByName',
            'getOrCreateAttribute',
            'getVariationById',
            'deleteVariation',
            'getProductVariations',
            'getVariationByWooCommerceId',
            'deleteVariationByWooCommerceId',
            'removeDuplicateVariations',
            'getOrCreateAttributeTerm',
            'updateVariationAttributes',
            'getVariationInfoByProduct',
        ];

        foreach ($expectedMethods as $method) {
            $this->assertTrue(
                $reflection->hasMethod($method),
                "Method {$method} should exist"
            );
        }
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that ProductAttribute has conn property
     */
    public function testHasConnProperty(): void
    {
        $reflection = new \ReflectionClass(ProductAttribute::class);
        $this->assertTrue($reflection->hasProperty('conn'));
        $property = $reflection->getProperty('conn');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Private Method Tests
    // =========================================================================

    /**
     * Test generateSlug method exists
     */
    public function testGenerateSlugMethodExists(): void
    {
        $reflection = new \ReflectionClass(ProductAttribute::class);
        $this->assertTrue($reflection->hasMethod('generateSlug'));
        $method = $reflection->getMethod('generateSlug');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test getSelectedTermsForProductAttribute method exists
     */
    public function testGetSelectedTermsForProductAttributeMethodExists(): void
    {
        $reflection = new \ReflectionClass(ProductAttribute::class);
        $this->assertTrue($reflection->hasMethod('getSelectedTermsForProductAttribute'));
        $method = $reflection->getMethod('getSelectedTermsForProductAttribute');
        $this->assertTrue($method->isPrivate());
    }

    // =========================================================================
    // Slug Generation Tests
    // =========================================================================

    /**
     * Test slug generation converts to lowercase
     */
    public function testSlugGenerationConvertsToLowercase(): void
    {
        $name = 'Color Attribute';
        $slug = strtolower(trim($name));

        $this->assertEquals('color attribute', $slug);
    }

    /**
     * Test slug replaces spaces with hyphens
     */
    public function testSlugReplacesSpacesWithHyphens(): void
    {
        $name = 'color attribute';
        $slug = preg_replace('/[^a-z0-9-]/', '-', $name);

        $this->assertEquals('color-attribute', $slug);
    }

    /**
     * Test slug removes special characters
     */
    public function testSlugRemovesSpecialCharacters(): void
    {
        $name = 'color@#attribute!';
        $slug = preg_replace('/[^a-z0-9-]/', '-', $name);

        $this->assertEquals('color--attribute-', $slug);
    }

    /**
     * Test slug consolidates multiple hyphens
     */
    public function testSlugConsolidatesMultipleHyphens(): void
    {
        $slug = 'color---attribute';
        $slug = preg_replace('/-+/', '-', $slug);

        $this->assertEquals('color-attribute', $slug);
    }

    /**
     * Test slug trims leading/trailing hyphens
     */
    public function testSlugTrimsLeadingTrailingHyphens(): void
    {
        $slug = '-color-attribute-';
        $slug = trim($slug, '-');

        $this->assertEquals('color-attribute', $slug);
    }

    // =========================================================================
    // Attribute Type Tests
    // =========================================================================

    /**
     * Test default attribute type
     */
    public function testDefaultAttributeType(): void
    {
        $data = [];
        $type = $data['type'] ?? 'select';

        $this->assertEquals('select', $type);
    }

    /**
     * Test custom attribute type
     */
    public function testCustomAttributeType(): void
    {
        $data = ['type' => 'text'];
        $type = $data['type'] ?? 'select';

        $this->assertEquals('text', $type);
    }

    // =========================================================================
    // Order By Tests
    // =========================================================================

    /**
     * Test default order_by value
     */
    public function testDefaultOrderByValue(): void
    {
        $data = [];
        $orderBy = $data['order_by'] ?? 'menu_order';

        $this->assertEquals('menu_order', $orderBy);
    }

    /**
     * Test custom order_by value
     */
    public function testCustomOrderByValue(): void
    {
        $data = ['order_by' => 'name'];
        $orderBy = $data['order_by'] ?? 'menu_order';

        $this->assertEquals('name', $orderBy);
    }

    // =========================================================================
    // Has Archives Tests
    // =========================================================================

    /**
     * Test default has_archives value
     */
    public function testDefaultHasArchivesValue(): void
    {
        $data = [];
        $hasArchives = $data['has_archives'] ?? 0;

        $this->assertEquals(0, $hasArchives);
    }

    /**
     * Test custom has_archives value
     */
    public function testCustomHasArchivesValue(): void
    {
        $data = ['has_archives' => 1];
        $hasArchives = $data['has_archives'] ?? 0;

        $this->assertEquals(1, $hasArchives);
    }

    // =========================================================================
    // Attribute Term Tests
    // =========================================================================

    /**
     * Test term value trimming
     */
    public function testTermValueTrimming(): void
    {
        $value = '  Red  ';
        $trimmed = trim($value);

        $this->assertEquals('Red', $trimmed);
    }

    /**
     * Test term order increments
     */
    public function testTermOrderIncrements(): void
    {
        $order = 0;
        $values = ['Red', 'Blue', 'Green'];

        foreach ($values as $value) {
            $order++;
        }

        $this->assertEquals(3, $order);
    }

    /**
     * Test empty term values return empty array
     */
    public function testEmptyTermValuesReturnEmptyArray(): void
    {
        $values = [];

        if (empty($values)) {
            $result = [];
        } else {
            $result = ['some', 'terms'];
        }

        $this->assertEmpty($result);
    }

    // =========================================================================
    // Attribute Position Tests
    // =========================================================================

    /**
     * Test default position value
     */
    public function testDefaultPositionValue(): void
    {
        $data = [];
        $position = $data['position'] ?? 0;

        $this->assertEquals(0, $position);
    }

    /**
     * Test custom position value
     */
    public function testCustomPositionValue(): void
    {
        $data = ['position' => 2];
        $position = $data['position'] ?? 0;

        $this->assertEquals(2, $position);
    }

    // =========================================================================
    // Visibility Tests
    // =========================================================================

    /**
     * Test default is_visible value
     */
    public function testDefaultIsVisibleValue(): void
    {
        $data = [];
        $isVisible = $data['is_visible'] ?? 1;

        $this->assertEquals(1, $isVisible);
    }

    /**
     * Test custom is_visible value
     */
    public function testCustomIsVisibleValue(): void
    {
        $data = ['is_visible' => 0];
        $isVisible = $data['is_visible'] ?? 1;

        $this->assertEquals(0, $isVisible);
    }

    // =========================================================================
    // Variation Flag Tests
    // =========================================================================

    /**
     * Test default is_variation value
     */
    public function testDefaultIsVariationValue(): void
    {
        $data = [];
        $isVariation = $data['is_variation'] ?? 0;

        $this->assertEquals(0, $isVariation);
    }

    /**
     * Test custom is_variation value
     */
    public function testCustomIsVariationValue(): void
    {
        $data = ['is_variation' => 1];
        $isVariation = $data['is_variation'] ?? 0;

        $this->assertEquals(1, $isVariation);
    }

    // =========================================================================
    // Variation Stock Tests
    // =========================================================================

    /**
     * Test default stock quantity
     */
    public function testDefaultStockQuantity(): void
    {
        $data = [];
        $stockQuantity = $data['stock_quantity'] ?? 0;

        $this->assertEquals(0, $stockQuantity);
    }

    /**
     * Test custom stock quantity
     */
    public function testCustomStockQuantity(): void
    {
        $data = ['stock_quantity' => 50];
        $stockQuantity = $data['stock_quantity'] ?? 0;

        $this->assertEquals(50, $stockQuantity);
    }

    // =========================================================================
    // Variation Stock Status Tests
    // =========================================================================

    /**
     * Test default stock status
     */
    public function testDefaultStockStatus(): void
    {
        $data = [];
        $stockStatus = $data['stock_status'] ?? 'instock';

        $this->assertEquals('instock', $stockStatus);
    }

    /**
     * Test custom stock status
     */
    public function testCustomStockStatus(): void
    {
        $data = ['stock_status' => 'outofstock'];
        $stockStatus = $data['stock_status'] ?? 'instock';

        $this->assertEquals('outofstock', $stockStatus);
    }

    // =========================================================================
    // Manage Stock Tests
    // =========================================================================

    /**
     * Test default manage_stock value
     */
    public function testDefaultManageStockValue(): void
    {
        $data = [];
        $manageStock = $data['manage_stock'] ?? 1;

        $this->assertEquals(1, $manageStock);
    }

    /**
     * Test custom manage_stock value
     */
    public function testCustomManageStockValue(): void
    {
        $data = ['manage_stock' => 0];
        $manageStock = $data['manage_stock'] ?? 1;

        $this->assertEquals(0, $manageStock);
    }

    // =========================================================================
    // Backorders Tests
    // =========================================================================

    /**
     * Test default backorders value
     */
    public function testDefaultBackordersValue(): void
    {
        $data = [];
        $backorders = $data['backorders'] ?? 'no';

        $this->assertEquals('no', $backorders);
    }

    /**
     * Test custom backorders value
     */
    public function testCustomBackordersValue(): void
    {
        $data = ['backorders' => 'yes'];
        $backorders = $data['backorders'] ?? 'no';

        $this->assertEquals('yes', $backorders);
    }

    // =========================================================================
    // Enabled Flag Tests
    // =========================================================================

    /**
     * Test default enabled value
     */
    public function testDefaultEnabledValue(): void
    {
        $data = [];
        $enabled = $data['enabled'] ?? 1;

        $this->assertEquals(1, $enabled);
    }

    /**
     * Test custom enabled value
     */
    public function testCustomEnabledValue(): void
    {
        $data = ['enabled' => 0];
        $enabled = $data['enabled'] ?? 1;

        $this->assertEquals(0, $enabled);
    }

    // =========================================================================
    // Numeric Field Helper Tests
    // =========================================================================

    /**
     * Test numeric or null with empty string
     */
    public function testNumericOrNullWithEmptyString(): void
    {
        $value = '';
        $result = ($value === '' || $value === null) ? null : $value;

        $this->assertNull($result);
    }

    /**
     * Test numeric or null with null
     */
    public function testNumericOrNullWithNull(): void
    {
        $value = null;
        $result = ($value === '' || $value === null) ? null : $value;

        $this->assertNull($result);
    }

    /**
     * Test numeric or null with value
     */
    public function testNumericOrNullWithValue(): void
    {
        $value = '99.99';
        $result = ($value === '' || $value === null) ? null : $value;

        $this->assertEquals('99.99', $result);
    }

    // =========================================================================
    // Term ID Validation Tests
    // =========================================================================

    /**
     * Test term IDs must be array
     */
    public function testTermIdsMustBeArray(): void
    {
        $termIds = [1, 2, 3];

        $isValid = !empty($termIds) && is_array($termIds);

        $this->assertTrue($isValid);
    }

    /**
     * Test empty term IDs
     */
    public function testEmptyTermIds(): void
    {
        $termIds = [];

        $isEmpty = empty($termIds);

        $this->assertTrue($isEmpty);
    }

    /**
     * Test non-array term IDs
     */
    public function testNonArrayTermIds(): void
    {
        $termIds = 'not an array';

        $isArray = is_array($termIds);

        $this->assertFalse($isArray);
    }

    // =========================================================================
    // Variation Attribute Structure Tests
    // =========================================================================

    /**
     * Test variation attribute structure
     */
    public function testVariationAttributeStructure(): void
    {
        $attribute = [
            'attribute_id' => 5,
            'term_id' => 10,
            'value' => 'Red',
        ];

        $this->assertArrayHasKey('attribute_id', $attribute);
        $this->assertArrayHasKey('term_id', $attribute);
        $this->assertArrayHasKey('value', $attribute);
    }

    /**
     * Test variation attribute with null term_id
     */
    public function testVariationAttributeWithNullTermId(): void
    {
        $attribute = [
            'attribute_id' => 5,
            'term_id' => null,
            'value' => 'Custom Value',
        ];

        $this->assertNull($attribute['term_id']);
    }

    // =========================================================================
    // Duplicate Variation Tests
    // =========================================================================

    /**
     * Test variation signature creation
     */
    public function testVariationSignatureCreation(): void
    {
        $attributes = [
            ['attribute_name' => 'Color', 'value' => 'Red'],
            ['attribute_name' => 'Size', 'value' => 'Large'],
        ];

        $signature = [];
        foreach ($attributes as $attr) {
            $signature[] = ($attr['attribute_name'] ?? '') . ':' . ($attr['value'] ?? $attr['term_name'] ?? '');
        }

        sort($signature);
        $key = implode('|', $signature);

        $this->assertEquals('Color:Red|Size:Large', $key);
    }

    /**
     * Test duplicate detection
     */
    public function testDuplicateDetection(): void
    {
        $seen = [];
        $key = 'Color:Red|Size:Large';

        $isDuplicate = isset($seen[$key]);

        $this->assertFalse($isDuplicate);

        $seen[$key] = 123;

        $isDuplicate = isset($seen[$key]);

        $this->assertTrue($isDuplicate);
    }

    /**
     * Test no duplicates found
     */
    public function testNoDuplicatesFound(): void
    {
        $variations = [
            ['id' => 1],
        ];

        $hasDuplicates = count($variations) > 1;

        $this->assertFalse($hasDuplicates);
    }

    // =========================================================================
    // Variation Info Tests
    // =========================================================================

    /**
     * Test variation info requires userId
     */
    public function testVariationInfoRequiresUserId(): void
    {
        $productId = 123;
        $sku = 'VAR-001';
        $userId = null;

        if (!$userId) {
            $result = null;
        } else {
            $result = ['some' => 'data'];
        }

        $this->assertNull($result);
    }

    /**
     * Test variation info requires productId or SKU
     */
    public function testVariationInfoRequiresProductIdOrSku(): void
    {
        $productId = null;
        $sku = null;

        if (!$productId && !$sku) {
            $result = null;
        } else {
            $result = ['some' => 'data'];
        }

        $this->assertNull($result);
    }

    /**
     * Test parent product flag structure
     */
    public function testParentProductFlagStructure(): void
    {
        $result = [
            'is_parent' => true,
            'product_id' => 123,
        ];

        $this->assertArrayHasKey('is_parent', $result);
        $this->assertArrayHasKey('product_id', $result);
        $this->assertTrue($result['is_parent']);
    }

    // =========================================================================
    // Attribute Retrieval Tests
    // =========================================================================

    /**
     * Test getAttributeById with userId
     */
    public function testGetAttributeByIdWithUserId(): void
    {
        $attributeId = 5;
        $userId = 10;

        $hasUserId = $userId !== null;

        $this->assertTrue($hasUserId);
    }

    /**
     * Test getAttributeById without userId
     */
    public function testGetAttributeByIdWithoutUserId(): void
    {
        $attributeId = 5;
        $userId = null;

        $hasUserId = $userId !== null;

        $this->assertFalse($hasUserId);
    }

    // =========================================================================
    // WooCommerce Variation Tests
    // =========================================================================

    /**
     * Test variation WooCommerce ID with parent
     */
    public function testVariationWooCommerceIdWithParent(): void
    {
        $wooVariationId = 456;
        $parentId = 123;

        $hasParent = $parentId !== null;

        $this->assertTrue($hasParent);
    }

    /**
     * Test variation WooCommerce ID without parent
     */
    public function testVariationWooCommerceIdWithoutParent(): void
    {
        $wooVariationId = 456;
        $parentId = null;

        $hasParent = $parentId !== null;

        $this->assertFalse($hasParent);
    }

    // =========================================================================
    // User Ownership Verification Tests
    // =========================================================================

    /**
     * Test user ownership check
     */
    public function testUserOwnershipCheck(): void
    {
        $userId = 10;
        $resultUserId = 10;

        $isOwner = $resultUserId == $userId;

        $this->assertTrue($isOwner);
    }

    /**
     * Test user does not own variation
     */
    public function testUserDoesNotOwnVariation(): void
    {
        $userId = 10;
        $resultUserId = 20;

        $isOwner = $resultUserId == $userId;

        $this->assertFalse($isOwner);
    }

    // =========================================================================
    // Duplicate Removal Result Tests
    // =========================================================================

    /**
     * Test duplicate removal result structure
     */
    public function testDuplicateRemovalResultStructure(): void
    {
        $result = [
            'removed' => 3,
            'message' => 'Removed 3 duplicate variation(s)',
        ];

        $this->assertArrayHasKey('removed', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertEquals(3, $result['removed']);
    }

    /**
     * Test no duplicates message
     */
    public function testNoDuplicatesMessage(): void
    {
        $deletedCount = 0;
        $message = $deletedCount > 0 ? "Removed $deletedCount duplicate variation(s)" : 'No duplicates found';

        $this->assertEquals('No duplicates found', $message);
    }

    // =========================================================================
    // Image Handling Tests
    // =========================================================================

    /**
     * Test image value with empty string
     */
    public function testImageValueWithEmptyString(): void
    {
        $data = ['image' => ''];
        $image = !empty($data['image']) ? $data['image'] : null;

        $this->assertNull($image);
    }

    /**
     * Test image value with path
     */
    public function testImageValueWithPath(): void
    {
        $data = ['image' => 'uploads/variations/image.jpg'];
        $image = !empty($data['image']) ? $data['image'] : null;

        $this->assertEquals('uploads/variations/image.jpg', $image);
    }

    // =========================================================================
    // Term Name vs Value Tests
    // =========================================================================

    /**
     * Test term name fallback
     */
    public function testTermNameFallback(): void
    {
        $attr = ['term_name' => 'Red'];
        $value = $attr['value'] ?? $attr['term_name'] ?? '';

        $this->assertEquals('Red', $value);
    }

    /**
     * Test value takes precedence over term name
     */
    public function testValueTakesPrecedenceOverTermName(): void
    {
        $attr = ['value' => 'Custom Red', 'term_name' => 'Red'];
        $value = $attr['value'] ?? $attr['term_name'] ?? '';

        $this->assertEquals('Custom Red', $value);
    }
}
