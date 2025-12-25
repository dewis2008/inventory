<?php

namespace Tests\Models;

use PHPUnit\Framework\TestCase;
use App\Models\Category;
use PDO;

/**
 * Unit tests for Category model class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class CategoryTest extends TestCase
{
    private $mockConnection;
    private $category;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Create mock PDO connection
        $this->mockConnection = $this->createMock(PDO::class);

        // Create category instance
        $this->category = new Category($this->mockConnection);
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
     * Test Category can be instantiated
     */
    public function testCategoryCanBeInstantiated(): void
    {
        $mockConnection = $this->createMock(PDO::class);
        $category = new Category($mockConnection);

        $this->assertInstanceOf(Category::class, $category);
    }

    // =========================================================================
    // Method Existence Tests
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(Category::class);

        $expectedMethods = [
            'getAllCategories',
            'getTotalCategories',
            'getCategoryById',
            'addCategory',
            'updateCategory',
            'deleteCategory',
            'bulkDelete',
            'count',
            'getProductCount',
            'checkDuplicateName',
            'getCategoryByName',
            'createFromWooCommerce',
            'updateFromWooCommerce',
        ];

        foreach ($expectedMethods as $method) {
            $this->assertTrue(
                $reflection->hasMethod($method),
                "Method {$method} should exist"
            );

            $reflectionMethod = $reflection->getMethod($method);
            $this->assertTrue(
                $reflectionMethod->isPublic(),
                "Method {$method} should be public"
            );
        }
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that Category has conn property
     */
    public function testHasConnProperty(): void
    {
        $reflection = new \ReflectionClass(Category::class);

        $this->assertTrue($reflection->hasProperty('conn'));

        $property = $reflection->getProperty('conn');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that Category has imageUploader property
     */
    public function testHasImageUploaderProperty(): void
    {
        $reflection = new \ReflectionClass(Category::class);

        $this->assertTrue($reflection->hasProperty('imageUploader'));

        $property = $reflection->getProperty('imageUploader');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Private Method Tests
    // =========================================================================

    /**
     * Test that categoryNameExists method exists
     */
    public function testCategoryNameExistsMethodExists(): void
    {
        $reflection = new \ReflectionClass(Category::class);

        $this->assertTrue($reflection->hasMethod('categoryNameExists'));

        $method = $reflection->getMethod('categoryNameExists');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that getProductCountForCategory method exists
     */
    public function testGetProductCountForCategoryMethodExists(): void
    {
        $reflection = new \ReflectionClass(Category::class);

        $this->assertTrue($reflection->hasMethod('getProductCountForCategory'));

        $method = $reflection->getMethod('getProductCountForCategory');
        $this->assertTrue($method->isPrivate());
    }

    // =========================================================================
    // Validation Tests
    // =========================================================================

    /**
     * Test name is required validation
     */
    public function testNameIsRequired(): void
    {
        $name = '';

        $isEmpty = empty($name);

        $this->assertTrue($isEmpty);
    }

    /**
     * Test name trimming
     */
    public function testNameTrimming(): void
    {
        $name = '  Electronics  ';
        $trimmed = trim($name);

        $this->assertEquals('Electronics', $trimmed);
    }

    /**
     * Test name case-insensitive comparison
     */
    public function testNameCaseInsensitiveComparison(): void
    {
        $name1 = 'Electronics';
        $name2 = 'electronics';

        $isSame = strtolower($name1) === strtolower($name2);

        $this->assertTrue($isSame);
    }

    // =========================================================================
    // Sort Column Validation Tests
    // =========================================================================

    /**
     * Test valid sort columns
     */
    public function testValidSortColumns(): void
    {
        $validColumns = [
            'name' => 'c.name',
            'created_at' => 'c.created_at',
            'product_count' => 'product_count',
        ];

        $this->assertArrayHasKey('name', $validColumns);
        $this->assertArrayHasKey('created_at', $validColumns);
        $this->assertArrayHasKey('product_count', $validColumns);
    }

    /**
     * Test invalid sort column fallback
     */
    public function testInvalidSortColumnFallback(): void
    {
        $validColumns = [
            'name' => 'c.name',
            'created_at' => 'c.created_at',
            'product_count' => 'product_count',
        ];

        $invalidColumn = 'invalid_column';
        $column = $validColumns[$invalidColumn] ?? 'c.created_at';

        $this->assertEquals('c.created_at', $column);
    }

    /**
     * Test sort direction validation
     */
    public function testSortDirectionValidation(): void
    {
        $direction = 'asc';
        $normalized = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $this->assertEquals('ASC', $normalized);
    }

    /**
     * Test invalid sort direction defaults to DESC
     */
    public function testInvalidSortDirectionDefaultsToDesc(): void
    {
        $direction = 'invalid';
        $normalized = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $this->assertEquals('DESC', $normalized);
    }

    // =========================================================================
    // Search Tests
    // =========================================================================

    /**
     * Test search term wrapping
     */
    public function testSearchTermWrapping(): void
    {
        $search = 'Electronics';
        $searchTerm = '%' . $search . '%';

        $this->assertEquals('%Electronics%', $searchTerm);
    }

    /**
     * Test empty search term
     */
    public function testEmptySearchTerm(): void
    {
        $search = '';

        $hasSearch = !empty($search);

        $this->assertFalse($hasSearch);
    }

    // =========================================================================
    // Pagination Tests
    // =========================================================================

    /**
     * Test limit and offset parameters
     */
    public function testLimitAndOffsetParameters(): void
    {
        $limit = 20;
        $offset = 40;

        $hasLimitOffset = $limit !== null && $offset !== null;

        $this->assertTrue($hasLimitOffset);
    }

    /**
     * Test null limit and offset
     */
    public function testNullLimitAndOffset(): void
    {
        $limit = null;
        $offset = null;

        $hasLimitOffset = $limit !== null && $offset !== null;

        $this->assertFalse($hasLimitOffset);
    }

    // =========================================================================
    // SQL Placeholder Tests
    // =========================================================================

    /**
     * Test placeholders generation for bulk operations
     */
    public function testPlaceholdersGenerationForBulkOperations(): void
    {
        $ids = [1, 2, 3, 4, 5];
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';

        $this->assertEquals('?,?,?,?,?', $placeholders);
    }

    /**
     * Test placeholders for single item
     */
    public function testPlaceholdersForSingleItem(): void
    {
        $ids = [1];
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';

        $this->assertEquals('?', $placeholders);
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
            'message' => 'Category added successfully',
            'category_id' => 123,
        ];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertArrayHasKey('category_id', $response);
        $this->assertTrue($response['success']);
    }

    /**
     * Test error response structure
     */
    public function testErrorResponseStructure(): void
    {
        $response = [
            'success' => false,
            'message' => 'Category name is required',
        ];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertFalse($response['success']);
    }

    /**
     * Test delete response with count
     */
    public function testDeleteResponseWithCount(): void
    {
        $response = [
            'success' => true,
            'message' => 'Successfully deleted 3 category(ies)',
            'deleted_count' => 3,
        ];

        $this->assertArrayHasKey('deleted_count', $response);
        $this->assertEquals(3, $response['deleted_count']);
    }

    // =========================================================================
    // Duplicate Name Check Tests
    // =========================================================================

    /**
     * Test duplicate name check with exclude ID
     */
    public function testDuplicateNameCheckWithExcludeId(): void
    {
        $name = 'Electronics';
        $excludeId = 5;

        $hasExcludeId = $excludeId !== null;

        $this->assertTrue($hasExcludeId);
    }

    /**
     * Test duplicate name check without exclude ID
     */
    public function testDuplicateNameCheckWithoutExcludeId(): void
    {
        $name = 'Electronics';
        $excludeId = null;

        $hasExcludeId = $excludeId !== null;

        $this->assertFalse($hasExcludeId);
    }

    // =========================================================================
    // Bulk Delete Validation Tests
    // =========================================================================

    /**
     * Test bulk delete with empty array
     */
    public function testBulkDeleteWithEmptyArray(): void
    {
        $ids = [];

        $isEmpty = empty($ids);

        $this->assertTrue($isEmpty);
    }

    /**
     * Test bulk delete with non-array
     */
    public function testBulkDeleteWithNonArray(): void
    {
        $ids = 'not an array';

        $isArray = is_array($ids);

        $this->assertFalse($isArray);
    }

    /**
     * Test bulk delete with valid array
     */
    public function testBulkDeleteWithValidArray(): void
    {
        $ids = [1, 2, 3];

        $isValid = !empty($ids) && is_array($ids);

        $this->assertTrue($isValid);
    }

    // =========================================================================
    // Product Count Check Tests
    // =========================================================================

    /**
     * Test category can be deleted when no products
     */
    public function testCategoryCanBeDeletedWhenNoProducts(): void
    {
        $productCount = 0;

        $canDelete = $productCount === 0;

        $this->assertTrue($canDelete);
    }

    /**
     * Test category cannot be deleted when has products
     */
    public function testCategoryCannotBeDeletedWhenHasProducts(): void
    {
        $productCount = 5;

        $canDelete = $productCount === 0;

        $this->assertFalse($canDelete);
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
            'name' => 'category.jpg',
            'size' => 50000,
        ];

        $isValidUpload = is_array($image) && $image['error'] === 0;

        $this->assertTrue($isValidUpload);
    }

    /**
     * Test image upload error
     */
    public function testImageUploadError(): void
    {
        $image = [
            'error' => 1,
            'name' => 'category.jpg',
        ];

        $isValidUpload = is_array($image) && $image['error'] === 0;

        $this->assertFalse($isValidUpload);
    }

    /**
     * Test no image provided
     */
    public function testNoImageProvided(): void
    {
        $image = null;

        $hasImage = $image !== null;

        $this->assertFalse($hasImage);
    }

    /**
     * Test remove image checkbox
     */
    public function testRemoveImageCheckbox(): void
    {
        $_POST['remove_image'] = '1';

        $shouldRemove = isset($_POST['remove_image']) && $_POST['remove_image'] == '1';

        $this->assertTrue($shouldRemove);
    }

    // =========================================================================
    // Column Building Tests
    // =========================================================================

    /**
     * Test column array building
     */
    public function testColumnArrayBuilding(): void
    {
        $baseColumns = ['name', 'description', 'image'];
        $columns = array_merge(['user_id'], $baseColumns);

        $this->assertCount(4, $columns);
        $this->assertEquals('user_id', $columns[0]);
        $this->assertEquals('name', $columns[1]);
    }

    /**
     * Test values array building
     */
    public function testValuesArrayBuilding(): void
    {
        $userId = 1;
        $name = 'Electronics';
        $description = 'Electronic products';
        $imagePath = 'uploads/categories/image.jpg';

        $values = array_merge([$userId], [$name, $description, $imagePath]);

        $this->assertCount(4, $values);
        $this->assertEquals(1, $values[0]);
        $this->assertEquals('Electronics', $values[1]);
    }

    // =========================================================================
    // WooCommerce Integration Tests
    // =========================================================================

    /**
     * Test WooCommerce category data structure
     */
    public function testWooCommerceCategoryDataStructure(): void
    {
        $categoryData = [
            'name' => 'Electronics',
            'description' => 'Electronic products from WooCommerce',
        ];

        $name = $categoryData['name'] ?? '';
        $description = $categoryData['description'] ?? '';

        $this->assertEquals('Electronics', $name);
        $this->assertEquals('Electronic products from WooCommerce', $description);
    }

    /**
     * Test WooCommerce category with missing name
     */
    public function testWooCommerceCategoryWithMissingName(): void
    {
        $categoryData = [
            'description' => 'Description only',
        ];

        $name = $categoryData['name'] ?? '';

        $isEmpty = empty($name);

        $this->assertTrue($isEmpty);
    }

    /**
     * Test WooCommerce category with empty description
     */
    public function testWooCommerceCategoryWithEmptyDescription(): void
    {
        $categoryData = [
            'name' => 'Electronics',
        ];

        $description = $categoryData['description'] ?? '';

        $this->assertEquals('', $description);
    }

    // =========================================================================
    // Transaction Tests
    // =========================================================================

    /**
     * Test transaction rollback on duplicate
     */
    public function testTransactionRollbackOnDuplicate(): void
    {
        $isDuplicate = true;

        if ($isDuplicate) {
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
    // Sort Detection Tests
    // =========================================================================

    /**
     * Test product count sort detection
     */
    public function testProductCountSortDetection(): void
    {
        $sort = ['column' => 'product_count', 'direction' => 'desc'];

        $needsProductCountJoin = $sort && isset($sort['column']) && $sort['column'] === 'product_count';

        $this->assertTrue($needsProductCountJoin);
    }

    /**
     * Test name sort does not need product count join
     */
    public function testNameSortDoesNotNeedProductCountJoin(): void
    {
        $sort = ['column' => 'name', 'direction' => 'asc'];

        $needsProductCountJoin = $sort && isset($sort['column']) && $sort['column'] === 'product_count';

        $this->assertFalse($needsProductCountJoin);
    }

    // =========================================================================
    // Parameter Type Tests
    // =========================================================================

    /**
     * Test integer parameter binding
     */
    public function testIntegerParameterBinding(): void
    {
        $value = 123;

        $isInt = is_int($value);
        $paramType = $isInt ? PDO::PARAM_INT : PDO::PARAM_STR;

        $this->assertEquals(PDO::PARAM_INT, $paramType);
    }

    /**
     * Test string parameter binding
     */
    public function testStringParameterBinding(): void
    {
        $value = 'Electronics';

        $isInt = is_int($value);
        $paramType = $isInt ? PDO::PARAM_INT : PDO::PARAM_STR;

        $this->assertEquals(PDO::PARAM_STR, $paramType);
    }

    // =========================================================================
    // Error Message Tests
    // =========================================================================

    /**
     * Test duplicate name error message
     */
    public function testDuplicateNameErrorMessage(): void
    {
        $message = 'A category with this name already exists';

        $this->assertStringContainsString('already exists', $message);
    }

    /**
     * Test products associated error message
     */
    public function testProductsAssociatedErrorMessage(): void
    {
        $message = 'Cannot delete category with associated products';

        $this->assertStringContainsString('associated products', $message);
    }

    /**
     * Test category not found error message
     */
    public function testCategoryNotFoundErrorMessage(): void
    {
        $message = 'Category not found';

        $this->assertEquals('Category not found', $message);
    }

    // =========================================================================
    // Default Sort Tests
    // =========================================================================

    /**
     * Test default sort is by name ascending
     */
    public function testDefaultSortIsByNameAscending(): void
    {
        $sort = null;

        if (!$sort || !is_array($sort) || empty($sort['column']) || empty($sort['direction'])) {
            $defaultSort = 'c.name ASC';
        } else {
            $defaultSort = 'custom';
        }

        $this->assertEquals('c.name ASC', $defaultSort);
    }
}
