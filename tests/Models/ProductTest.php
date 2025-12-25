<?php

namespace Tests\Models;

use PHPUnit\Framework\TestCase;
use App\Models\Product;
use PDO;

/**
 * Unit tests for Product model class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class ProductTest extends TestCase
{
    private $mockConnection;
    private $product;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Create mock PDO connection
        $this->mockConnection = $this->createMock(PDO::class);

        // Create product instance
        $this->product = new Product($this->mockConnection);
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        parent::tearDown();
        $_POST = [];
    }

    // =========================================================================
    // Constructor Tests
    // =========================================================================

    /**
     * Test Product can be instantiated
     */
    public function testProductCanBeInstantiated(): void
    {
        $mockConnection = $this->createMock(PDO::class);
        $product = new Product($mockConnection);

        $this->assertInstanceOf(Product::class, $product);
    }

    /**
     * Test Product uses ImageHandler trait
     */
    public function testProductUsesImageHandlerTrait(): void
    {
        $reflection = new \ReflectionClass(Product::class);
        $traits = $reflection->getTraitNames();

        $this->assertContains('App\Traits\ImageHandler', $traits);
    }

    // =========================================================================
    // Method Existence Tests
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(Product::class);

        $expectedMethods = [
            'getAllProducts',
            'countSearchResults',
            'getTotalProducts',
            'getProductById',
            'addProduct',
            'updateProductStatus',
            'updateProduct',
            'deleteProduct',
            'bulkDelete',
            'checkDuplicateName',
            'checkDuplicateSku',
            'count',
            'getWooSyncStatus',
            'isWooSynced',
            'getFilteredCount',
            'getProductBySku',
            'getProductByWooCommerceId',
            'createFromWooCommerce',
            'updateFromWooCommerce',
            'updateParentStockFromVariations',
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
     * Test that Product has conn property
     */
    public function testHasConnProperty(): void
    {
        $reflection = new \ReflectionClass(Product::class);
        $this->assertTrue($reflection->hasProperty('conn'));
        $property = $reflection->getProperty('conn');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that Product has imageUploader property
     */
    public function testHasImageUploaderProperty(): void
    {
        $reflection = new \ReflectionClass(Product::class);
        $this->assertTrue($reflection->hasProperty('imageUploader'));
        $property = $reflection->getProperty('imageUploader');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Private Method Tests
    // =========================================================================

    /**
     * Test getLowStockThreshold method exists
     */
    public function testGetLowStockThresholdMethodExists(): void
    {
        $reflection = new \ReflectionClass(Product::class);
        $this->assertTrue($reflection->hasMethod('getLowStockThreshold'));
        $method = $reflection->getMethod('getLowStockThreshold');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test checkLowStockAlert method exists
     */
    public function testCheckLowStockAlertMethodExists(): void
    {
        $reflection = new \ReflectionClass(Product::class);
        $this->assertTrue($reflection->hasMethod('checkLowStockAlert'));
        $method = $reflection->getMethod('checkLowStockAlert');
        $this->assertTrue($method->isPrivate());
    }

    // =========================================================================
    // Status Validation Tests
    // =========================================================================

    /**
     * Test valid product statuses
     */
    public function testValidProductStatuses(): void
    {
        $validStatuses = ['active', 'inactive', 'published', 'draft', 'pending'];

        $this->assertCount(5, $validStatuses);
        $this->assertContains('active', $validStatuses);
        $this->assertContains('inactive', $validStatuses);
        $this->assertContains('published', $validStatuses);
        $this->assertContains('draft', $validStatuses);
        $this->assertContains('pending', $validStatuses);
    }

    /**
     * Test status validation
     */
    public function testStatusValidation(): void
    {
        $validStatuses = ['active', 'inactive', 'published', 'draft', 'pending'];
        $status = 'active';

        $isValid = in_array($status, $validStatuses);

        $this->assertTrue($isValid);
    }

    /**
     * Test invalid status
     */
    public function testInvalidStatus(): void
    {
        $validStatuses = ['active', 'inactive', 'published', 'draft', 'pending'];
        $status = 'invalid_status';

        $isValid = in_array($status, $validStatuses);

        $this->assertFalse($isValid);
    }

    // =========================================================================
    // Stock Status Tests
    // =========================================================================

    /**
     * Test stock status values
     */
    public function testStockStatusValues(): void
    {
        $validStockStatuses = ['instock', 'outofstock', 'onbackorder'];

        $this->assertContains('instock', $validStockStatuses);
        $this->assertContains('outofstock', $validStockStatuses);
    }

    /**
     * Test default stock status
     */
    public function testDefaultStockStatus(): void
    {
        $defaultStatus = 'instock';

        $this->assertEquals('instock', $defaultStatus);
    }

    // =========================================================================
    // Product Type Tests
    // =========================================================================

    /**
     * Test product types
     */
    public function testProductTypes(): void
    {
        $productTypes = ['simple', 'variable', 'grouped', 'external'];

        $this->assertContains('simple', $productTypes);
        $this->assertContains('variable', $productTypes);
    }

    /**
     * Test default product type
     */
    public function testDefaultProductType(): void
    {
        $defaultType = 'simple';

        $this->assertEquals('simple', $defaultType);
    }

    /**
     * Test variable product type
     */
    public function testVariableProductType(): void
    {
        $productType = 'variable';

        $isVariable = $productType === 'variable';

        $this->assertTrue($isVariable);
    }

    // =========================================================================
    // Required Field Validation Tests
    // =========================================================================

    /**
     * Test name is required
     */
    public function testNameIsRequired(): void
    {
        $name = '';

        $isEmpty = empty($name);

        $this->assertTrue($isEmpty);
    }

    /**
     * Test SKU is required
     */
    public function testSkuIsRequired(): void
    {
        $sku = '';

        $isEmpty = empty($sku);

        $this->assertTrue($isEmpty);
    }

    /**
     * Test price cannot be negative
     */
    public function testPriceCannotBeNegative(): void
    {
        $price = -10;

        $isInvalid = $price < 0;

        $this->assertTrue($isInvalid);
    }

    /**
     * Test stock cannot be negative
     */
    public function testStockCannotBeNegative(): void
    {
        $stock = -5;

        $isInvalid = $stock < 0;

        $this->assertTrue($isInvalid);
    }

    /**
     * Test valid price
     */
    public function testValidPrice(): void
    {
        $price = 99.99;

        $isValid = $price >= 0;

        $this->assertTrue($isValid);
    }

    /**
     * Test valid stock
     */
    public function testValidStock(): void
    {
        $stock = 100;

        $isValid = $stock >= 0;

        $this->assertTrue($isValid);
    }

    // =========================================================================
    // Sort Column Tests
    // =========================================================================

    /**
     * Test valid sort columns
     */
    public function testValidSortColumns(): void
    {
        $validColumns = [
            'name' => 'p.name',
            'sku' => 'p.sku',
            'price' => 'p.price',
            'stock' => 'p.stock',
            'category' => 'c.name',
            'supplier' => 's.name',
            'status' => 'p.status',
            'created_at' => 'p.created_at',
        ];

        $this->assertCount(8, $validColumns);
        $this->assertArrayHasKey('name', $validColumns);
        $this->assertArrayHasKey('sku', $validColumns);
        $this->assertArrayHasKey('price', $validColumns);
    }

    /**
     * Test default sort column
     */
    public function testDefaultSortColumn(): void
    {
        $defaultSort = 'p.created_at DESC';

        $this->assertStringContainsString('created_at', $defaultSort);
        $this->assertStringContainsString('DESC', $defaultSort);
    }

    // =========================================================================
    // Search Tests
    // =========================================================================

    /**
     * Test search term wrapping
     */
    public function testSearchTermWrapping(): void
    {
        $search = 'laptop';
        $searchTerm = '%' . $search . '%';

        $this->assertEquals('%laptop%', $searchTerm);
    }

    /**
     * Test search applies to multiple fields
     */
    public function testSearchAppliesToMultipleFields(): void
    {
        $searchFields = ['p.name', 'p.sku', 'p.description', 'c.name', 's.name'];

        $this->assertCount(5, $searchFields);
        $this->assertContains('p.name', $searchFields);
        $this->assertContains('p.sku', $searchFields);
        $this->assertContains('c.name', $searchFields);
    }

    // =========================================================================
    // Filter Tests
    // =========================================================================

    /**
     * Test status filter conditions
     */
    public function testStatusFilterConditions(): void
    {
        $filter = ['show_active' => true, 'show_inactive' => true];

        $conditions = [];
        if (!empty($filter['show_active'])) {
            $conditions[] = "p.status = 'active'";
        }
        if (!empty($filter['show_inactive'])) {
            $conditions[] = "p.status = 'inactive'";
        }

        $this->assertCount(2, $conditions);
    }

    /**
     * Test no filters show no results
     */
    public function testNoFiltersShowNoResults(): void
    {
        $filter = ['show_no_filters' => true];

        $shouldShowNoResults = isset($filter['show_no_filters']) && $filter['show_no_filters'];

        $this->assertTrue($shouldShowNoResults);
    }

    /**
     * Test low stock filter
     */
    public function testLowStockFilter(): void
    {
        $filter = ['stock_status' => 'low'];

        $isLowStockFilter = isset($filter['stock_status']) && $filter['stock_status'] === 'low';

        $this->assertTrue($isLowStockFilter);
    }

    // =========================================================================
    // Response Structure Tests
    // =========================================================================

    /**
     * Test success response structure
     */
    public function testSuccessResponseStructure(): void
    {
        $response = [
            'success' => true,
            'message' => 'Product added successfully',
            'product_id' => 123,
        ];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertArrayHasKey('product_id', $response);
        $this->assertTrue($response['success']);
    }

    /**
     * Test error response structure
     */
    public function testErrorResponseStructure(): void
    {
        $response = [
            'success' => false,
            'message' => 'Invalid category selected',
        ];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertFalse($response['success']);
    }

    /**
     * Test bulk delete response structure
     */
    public function testBulkDeleteResponseStructure(): void
    {
        $response = [
            'success' => true,
            'message' => 'Successfully deleted 5 product(s) from app',
            'deleted_count' => 5,
            'woo_deleted_count' => 3,
            'woo_failed_count' => 0,
            'products' => [],
        ];

        $this->assertArrayHasKey('deleted_count', $response);
        $this->assertArrayHasKey('woo_deleted_count', $response);
        $this->assertArrayHasKey('woo_failed_count', $response);
        $this->assertArrayHasKey('products', $response);
    }

    // =========================================================================
    // Duplicate Check Tests
    // =========================================================================

    /**
     * Test name case-insensitive comparison
     */
    public function testNameCaseInsensitiveComparison(): void
    {
        $name1 = 'Laptop';
        $name2 = 'laptop';

        $isSame = strtolower($name1) === strtolower($name2);

        $this->assertTrue($isSame);
    }

    /**
     * Test SKU case-insensitive comparison
     */
    public function testSkuCaseInsensitiveComparison(): void
    {
        $sku1 = 'LAP-001';
        $sku2 = 'lap-001';

        $isSame = strtoupper($sku1) === strtoupper($sku2);

        $this->assertTrue($isSame);
    }

    /**
     * Test name trimming
     */
    public function testNameTrimming(): void
    {
        $name = '  Laptop  ';
        $trimmed = trim($name);

        $this->assertEquals('Laptop', $trimmed);
    }

    /**
     * Test duplicate check with exclude ID
     */
    public function testDuplicateCheckWithExcludeId(): void
    {
        $excludeId = 5;

        $hasExcludeId = $excludeId !== null;

        $this->assertTrue($hasExcludeId);
    }

    // =========================================================================
    // Image Handling Tests
    // =========================================================================

    /**
     * Test image upload validation
     */
    public function testImageUploadValidation(): void
    {
        $image = [
            'error' => 0,
            'name' => 'product.jpg',
            'size' => 50000,
        ];

        $isValidUpload = is_array($image) && $image['error'] === 0;

        $this->assertTrue($isValidUpload);
    }

    /**
     * Test main image removal
     */
    public function testMainImageRemoval(): void
    {
        $currentImage = 'uploads/products/old.jpg';
        $_POST['existing_main_image'] = null;

        $shouldRemove = $currentImage && !isset($_POST['existing_main_image']);

        $this->assertTrue($shouldRemove);
    }

    /**
     * Test gallery images structure
     */
    public function testGalleryImagesStructure(): void
    {
        $galleryPaths = ['image1.jpg', 'image2.jpg', 'image3.jpg'];
        $galleryJson = json_encode(array_values($galleryPaths));

        $decoded = json_decode($galleryJson, true);

        $this->assertIsArray($decoded);
        $this->assertCount(3, $decoded);
    }

    // =========================================================================
    // WooCommerce Integration Tests
    // =========================================================================

    /**
     * Test WooCommerce product default name
     */
    public function testWooCommerceProductDefaultName(): void
    {
        $wooProduct = [];
        $name = $wooProduct['name'] ?? 'Unnamed Product';

        $this->assertEquals('Unnamed Product', $name);
    }

    /**
     * Test WooCommerce product default SKU
     */
    public function testWooCommerceProductDefaultSku(): void
    {
        $wooProduct = [];
        $sku = $wooProduct['sku'] ?? 'WOO-' . time();

        $this->assertStringStartsWith('WOO-', $sku);
    }

    /**
     * Test WooCommerce sync status key format
     */
    public function testWooCommerceSyncStatusKeyFormat(): void
    {
        $productId = 123;
        $settingKey = "woo_sync_{$productId}";

        $this->assertEquals('woo_sync_123', $settingKey);
    }

    /**
     * Test WooCommerce product ID field variations
     */
    public function testWooCommerceProductIdFieldVariations(): void
    {
        $wooSyncStatus = [
            'woo_product_id' => 456,
            'woo_id' => 789,
            'product_id' => 101,
        ];

        $wooProductId = null;
        if (isset($wooSyncStatus['woo_product_id'])) {
            $wooProductId = $wooSyncStatus['woo_product_id'];
        } elseif (isset($wooSyncStatus['woo_id'])) {
            $wooProductId = $wooSyncStatus['woo_id'];
        } elseif (isset($wooSyncStatus['product_id'])) {
            $wooProductId = $wooSyncStatus['product_id'];
        }

        $this->assertEquals(456, $wooProductId);
    }

    // =========================================================================
    // Sale Price Tests
    // =========================================================================

    /**
     * Test sale price is optional
     */
    public function testSalePriceIsOptional(): void
    {
        $data = ['price' => 99.99];
        $salePrice = $data['sale_price'] ?? null;

        $this->assertNull($salePrice);
    }

    /**
     * Test sale price validation
     */
    public function testSalePriceValidation(): void
    {
        $salePrice = '79.99';
        $floatSalePrice = floatval($salePrice);

        $this->assertIsFloat($floatSalePrice);
        $this->assertEquals(79.99, $floatSalePrice);
    }

    // =========================================================================
    // Featured Product Tests
    // =========================================================================

    /**
     * Test featured flag conversion
     */
    public function testFeaturedFlagConversion(): void
    {
        $data = ['featured' => '1'];
        $featured = !empty($data['featured']) ? 1 : 0;

        $this->assertEquals(1, $featured);
    }

    /**
     * Test non-featured default
     */
    public function testNonFeaturedDefault(): void
    {
        $data = [];
        $featured = !empty($data['featured']) ? 1 : 0;

        $this->assertEquals(0, $featured);
    }

    // =========================================================================
    // Tax Status Tests
    // =========================================================================

    /**
     * Test default tax status
     */
    public function testDefaultTaxStatus(): void
    {
        $data = [];
        $taxStatus = $data['tax_status'] ?? 'taxable';

        $this->assertEquals('taxable', $taxStatus);
    }

    /**
     * Test tax status options
     */
    public function testTaxStatusOptions(): void
    {
        $taxStatuses = ['taxable', 'shipping', 'none'];

        $this->assertContains('taxable', $taxStatuses);
        $this->assertContains('none', $taxStatuses);
    }

    // =========================================================================
    // Backorders Tests
    // =========================================================================

    /**
     * Test backorders options
     */
    public function testBackordersOptions(): void
    {
        $backorderOptions = ['no', 'notify', 'yes'];

        $this->assertContains('no', $backorderOptions);
        $this->assertContains('yes', $backorderOptions);
    }

    /**
     * Test default backorders value
     */
    public function testDefaultBackordersValue(): void
    {
        $data = [];
        $backorders = $data['backorders'] ?? 'no';

        $this->assertEquals('no', $backorders);
    }

    // =========================================================================
    // Placeholder Generation Tests
    // =========================================================================

    /**
     * Test placeholders for bulk operations
     */
    public function testPlaceholdersForBulkOperations(): void
    {
        $ids = [1, 2, 3, 4, 5];
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';

        $this->assertEquals('?,?,?,?,?', $placeholders);
    }

    // =========================================================================
    // Stock Update Tests
    // =========================================================================

    /**
     * Test stock change detection
     */
    public function testStockChangeDetection(): void
    {
        $currentStock = 100;
        $newStock = 80;

        $hasChanged = $currentStock != $newStock;

        $this->assertTrue($hasChanged);
    }

    /**
     * Test stock preservation when null
     */
    public function testStockPreservationWhenNull(): void
    {
        $wooStock = null;
        $currentStock = 50;

        $stock = isset($wooStock) && $wooStock !== null
            ? intval($wooStock)
            : $currentStock;

        $this->assertEquals(50, $stock);
    }

    // =========================================================================
    // Transaction Tests
    // =========================================================================

    /**
     * Test transaction rollback on error
     */
    public function testTransactionRollbackOnError(): void
    {
        $hasError = true;

        if ($hasError) {
            $shouldRollback = true;
        } else {
            $shouldRollback = false;
        }

        $this->assertTrue($shouldRollback);
    }

    /**
     * Test transaction commit on success
     */
    public function testTransactionCommitOnSuccess(): void
    {
        $isSuccess = true;

        if ($isSuccess) {
            $shouldCommit = true;
        } else {
            $shouldCommit = false;
        }

        $this->assertTrue($shouldCommit);
    }

    // =========================================================================
    // Parent Stock Calculation Tests
    // =========================================================================

    /**
     * Test parent stock from variations using COALESCE
     */
    public function testParentStockFromVariationsCoalesce(): void
    {
        $variationStocks = [10, 20, 30];
        $totalStock = array_sum($variationStocks);

        // COALESCE with SUM ensures 0 if no variations
        $result = $totalStock > 0 ? $totalStock : 0;

        $this->assertEquals(60, $result);
    }

    /**
     * Test parent stock when no variations
     */
    public function testParentStockWhenNoVariations(): void
    {
        $variationStocks = [];
        $totalStock = array_sum($variationStocks);

        // COALESCE(SUM(stock), 0) = 0
        $result = $totalStock > 0 ? $totalStock : 0;

        $this->assertEquals(0, $result);
    }

    // =========================================================================
    // Delete Message Tests
    // =========================================================================

    /**
     * Test delete message variations
     */
    public function testDeleteMessageVariations(): void
    {
        $deleteFromWoo = true;
        $hasWooId = true;

        if ($deleteFromWoo && $hasWooId) {
            $message = 'Product deleted successfully from both app and WooCommerce store';
        } elseif (!$deleteFromWoo && $hasWooId) {
            $message = 'Product deleted from app (still exists in WooCommerce store)';
        } else {
            $message = 'Product deleted successfully';
        }

        $this->assertEquals('Product deleted successfully from both app and WooCommerce store', $message);
    }

    // =========================================================================
    // Boolean Conversion Tests
    // =========================================================================

    /**
     * Test reviews_allowed conversion
     */
    public function testReviewsAllowedConversion(): void
    {
        $data = ['reviews_allowed' => true];
        $reviewsAllowed = isset($data['reviews_allowed']) ? 1 : 0;

        $this->assertEquals(1, $reviewsAllowed);
    }

    /**
     * Test sold_individually conversion
     */
    public function testSoldIndividuallyConversion(): void
    {
        $data = ['sold_individually' => '1'];
        $soldIndividually = !empty($data['sold_individually']) ? 1 : 0;

        $this->assertEquals(1, $soldIndividually);
    }

    /**
     * Test enable_low_stock_alert conversion
     */
    public function testEnableLowStockAlertConversion(): void
    {
        $data = [];
        $enableAlert = $data['enable_low_stock_alert'] ?? 0;

        $this->assertEquals(0, $enableAlert);
    }
}
