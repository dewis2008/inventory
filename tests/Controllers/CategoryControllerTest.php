<?php

namespace Tests\Controllers;

use PHPUnit\Framework\TestCase;
use App\Controllers\CategoryController;
use App\Models\Category;
use PDO;

/**
 * Unit tests for CategoryController class
 *
 * These tests focus on testable methods that can be verified without full database integration.
 * Tests cover input validation, data processing, and business logic.
 */
class CategoryControllerTest extends TestCase
{
    private $mockConnection;
    private $mockCategory;
    private $controller;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Ensure session is started
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        // Clear session and superglobals
        $_SESSION = [];
        $_POST = [];
        $_GET = [];
        $_SERVER = [];
        $_FILES = [];
        $_COOKIE = [];

        // Create mock PDO connection
        $this->mockConnection = $this->createStub(PDO::class);

        // Create mock Category model
        $this->mockCategory = $this->createStub(Category::class);

        // Create controller instance (we'll test protected methods via reflection)
        $this->controller = new CategoryController($this->mockConnection);
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        parent::tearDown();

        // Clear all superglobals
        $_SESSION = [];
        $_POST = [];
        $_GET = [];
        $_SERVER = [];
        $_FILES = [];
        $_COOKIE = [];
    }

    // =========================================================================
    // processCategories() Tests
    // =========================================================================

    /**
     * Test processCategories removes duplicate category IDs
     */
    public function testProcessCategoriesRemovesDuplicates(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [
            ['id' => 1, 'name' => 'Category 1', 'description' => 'Desc 1', 'image' => 'img1.jpg'],
            ['id' => 2, 'name' => 'Category 2', 'description' => 'Desc 2', 'image' => 'img2.jpg'],
            ['id' => 1, 'name' => 'Category 1 Duplicate', 'description' => 'Duplicate', 'image' => 'img1.jpg'],
        ];

        // Mock the getProductCount method
        $mockCategory = $this->createStub(Category::class);
        $mockCategory->method('getProductCount')
            ->willReturn(5);

        // Inject the mock category model
        $this->injectCategoryModel($mockCategory);

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            null
        ]);

        // Should only have 2 categories (duplicate removed)
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]['id']);
        $this->assertEquals(2, $result[1]['id']);
    }

    /**
     * Test processCategories adds product counts
     */
    public function testProcessCategoriesAddsProductCounts(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [
            ['id' => 1, 'name' => 'Category 1', 'description' => 'Desc 1', 'image' => ''],
            ['id' => 2, 'name' => 'Category 2', 'description' => 'Desc 2', 'image' => ''],
        ];

        // Mock the getProductCount method to return different counts
        $mockCategory = $this->createStub(Category::class);
        $mockCategory->method('getProductCount')
            ->willReturnMap([
                [1, 1, 10],  // Category 1 has 10 products
                [1, 2, 25],  // Category 2 has 25 products
            ]);

        // Inject the mock category model
        $this->injectCategoryModel($mockCategory);

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            null
        ]);

        $this->assertEquals(10, $result[0]['product_count']);
        $this->assertEquals(25, $result[1]['product_count']);
    }

    /**
     * Test processCategories handles empty array
     */
    public function testProcessCategoriesHandlesEmptyArray(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [];
        $mockCategory = $this->createStub(Category::class);

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            null
        ]);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * Test processCategories ensures proper data types
     */
    public function testProcessCategoriesEnsuresProperDataTypes(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [
            [
                'id' => '123',  // String ID
                'name' => 'Test Category',
                'description' => 'Test Description',
                'image' => 'test.jpg'
            ],
        ];

        $mockCategory = $this->createStub(Category::class);
        $mockCategory->method('getProductCount')->willReturn(5);

        // Inject the mock category model
        $this->injectCategoryModel($mockCategory);

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            null
        ]);

        // Verify data types
        $this->assertIsInt($result[0]['id']);
        $this->assertEquals(123, $result[0]['id']);
        $this->assertIsString($result[0]['name']);
        $this->assertIsString($result[0]['description']);
        $this->assertIsString($result[0]['image']);
        $this->assertIsInt($result[0]['product_count']);
    }

    /**
     * Test processCategories handles missing fields
     */
    public function testProcessCategoriesHandlesMissingFields(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [
            ['id' => 1], // Missing name, description, image
        ];

        $mockCategory = $this->createStub(Category::class);
        $mockCategory->method('getProductCount')->willReturn(0);

        // Inject the mock category model
        $this->injectCategoryModel($mockCategory);

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            null
        ]);

        // Should fill in missing fields with defaults
        $this->assertEquals('', $result[0]['name']);
        $this->assertEquals('', $result[0]['description']);
        $this->assertEquals('', $result[0]['image']);
    }

    /**
     * Test processCategories with product_count sort (count already in data)
     */
    public function testProcessCategoriesWithProductCountSort(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [
            ['id' => 1, 'name' => 'Cat 1', 'description' => '', 'image' => '', 'product_count' => '15'],
            ['id' => 2, 'name' => 'Cat 2', 'description' => '', 'image' => '', 'product_count' => '30'],
        ];

        $mockCategory = $this->createMock(Category::class);
        // Should NOT call getProductCount when sort is by product_count
        $mockCategory->expects($this->never())->method('getProductCount');

        $sort = ['column' => 'product_count', 'direction' => 'desc'];

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            $sort
        ]);

        // Product counts should be converted to integers
        $this->assertIsInt($result[0]['product_count']);
        $this->assertEquals(15, $result[0]['product_count']);
        $this->assertIsInt($result[1]['product_count']);
        $this->assertEquals(30, $result[1]['product_count']);
    }

    /**
     * Test processCategories maintains order of non-duplicate entries
     */
    public function testProcessCategoriesMaintainsOrder(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [
            ['id' => 5, 'name' => 'Category 5', 'description' => '', 'image' => ''],
            ['id' => 3, 'name' => 'Category 3', 'description' => '', 'image' => ''],
            ['id' => 1, 'name' => 'Category 1', 'description' => '', 'image' => ''],
        ];

        $mockCategory = $this->createStub(Category::class);
        $mockCategory->method('getProductCount')->willReturn(0);

        // Inject the mock category model
        $this->injectCategoryModel($mockCategory);

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            null
        ]);

        // Order should be preserved
        $this->assertEquals(5, $result[0]['id']);
        $this->assertEquals(3, $result[1]['id']);
        $this->assertEquals(1, $result[2]['id']);
    }

    /**
     * Test processCategories handles multiple duplicates of same ID
     */
    public function testProcessCategoriesHandlesMultipleDuplicates(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [
            ['id' => 1, 'name' => 'First', 'description' => '', 'image' => ''],
            ['id' => 1, 'name' => 'Duplicate 1', 'description' => '', 'image' => ''],
            ['id' => 2, 'name' => 'Second', 'description' => '', 'image' => ''],
            ['id' => 1, 'name' => 'Duplicate 2', 'description' => '', 'image' => ''],
            ['id' => 2, 'name' => 'Duplicate 3', 'description' => '', 'image' => ''],
        ];

        $mockCategory = $this->createStub(Category::class);
        $mockCategory->method('getProductCount')->willReturn(0);

        // Inject the mock category model
        $this->injectCategoryModel($mockCategory);

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            null
        ]);

        // Should only have 2 unique categories
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]['id']);
        $this->assertEquals('First', $result[0]['name']);
        $this->assertEquals(2, $result[1]['id']);
        $this->assertEquals('Second', $result[1]['name']);
    }

    /**
     * Test processCategories sets product_count to 0 when missing and not sorting by it
     */
    public function testProcessCategoriesSetsProductCountToZeroWhenMissing(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [
            ['id' => 1, 'name' => 'Category 1', 'description' => '', 'image' => ''],
        ];

        $mockCategory = $this->createStub(Category::class);
        $mockCategory->method('getProductCount')->willReturn(0);

        // Inject the mock category model
        $this->injectCategoryModel($mockCategory);

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            null
        ]);

        $this->assertEquals(0, $result[0]['product_count']);
    }

    /**
     * Test processCategories handles product_count of 0 from sort
     */
    public function testProcessCategoriesHandlesZeroProductCountFromSort(): void
    {
        $_SESSION['user_id'] = 1;

        $categories = [
            ['id' => 1, 'name' => 'Empty Cat', 'description' => '', 'image' => '', 'product_count' => null],
        ];

        $mockCategory = $this->createStub(Category::class);
        $sort = ['column' => 'product_count', 'direction' => 'asc'];

        $result = $this->invokeProtectedMethod('processCategories', [
            $categories,
            $mockCategory,
            1,
            $sort
        ]);

        $this->assertEquals(0, $result[0]['product_count']);
    }

    // =========================================================================
    // Helper Methods
    // =========================================================================

    /**
     * Helper method to inject mock category model into controller
     *
     * @param object $mockCategory Mock Category model instance
     */
    private function injectCategoryModel($mockCategory): void
    {
        $reflection = new \ReflectionClass(CategoryController::class);
        $property = $reflection->getProperty('categoryModel');
        $property->setAccessible(true);
        $property->setValue($this->controller, $mockCategory);
    }

    /**
     * Helper method to invoke protected methods for testing
     *
     * @param string $methodName Name of the protected method
     * @param array $parameters Parameters to pass to the method
     * @return mixed Result of the method call
     */
    private function invokeProtectedMethod(string $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass(CategoryController::class);
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);

        return $method->invokeArgs($this->controller, $parameters);
    }

    // =========================================================================
    // Constructor Tests
    // =========================================================================

    /**
     * Test CategoryController can be instantiated
     */
    public function testCategoryControllerCanBeInstantiated(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $controller = new CategoryController($mockConnection);

        $this->assertInstanceOf(CategoryController::class, $controller);
    }

    /**
     * Test CategoryController extends BaseController
     */
    public function testCategoryControllerExtendsBaseController(): void
    {
        $this->assertInstanceOf(\App\Controllers\BaseController::class, $this->controller);
    }

    // =========================================================================
    // Integration-style Tests (checking method existence and signatures)
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(CategoryController::class);

        $expectedMethods = [
            'index',
            'create',
            'edit',
            'delete',
            'bulkDelete',
            'searchAjax',
            'details',
            'checkDuplicate',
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

    /**
     * Test that index method signature is correct
     */
    public function testIndexMethodSignature(): void
    {
        $reflection = new \ReflectionClass(CategoryController::class);
        $method = $reflection->getMethod('index');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that create method signature is correct
     */
    public function testCreateMethodSignature(): void
    {
        $reflection = new \ReflectionClass(CategoryController::class);
        $method = $reflection->getMethod('create');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that edit method accepts ID parameter
     */
    public function testEditMethodSignature(): void
    {
        $reflection = new \ReflectionClass(CategoryController::class);
        $method = $reflection->getMethod('edit');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    /**
     * Test that delete method accepts ID parameter
     */
    public function testDeleteMethodSignature(): void
    {
        $reflection = new \ReflectionClass(CategoryController::class);
        $method = $reflection->getMethod('delete');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    /**
     * Test that details method accepts ID parameter
     */
    public function testDetailsMethodSignature(): void
    {
        $reflection = new \ReflectionClass(CategoryController::class);
        $method = $reflection->getMethod('details');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    /**
     * Test that processCategories method exists and is protected
     */
    public function testProcessCategoriesMethodExistsAndIsProtected(): void
    {
        $reflection = new \ReflectionClass(CategoryController::class);

        $this->assertTrue($reflection->hasMethod('processCategories'));

        $method = $reflection->getMethod('processCategories');
        $this->assertTrue($method->isProtected());
    }

    /**
     * Test processCategories has correct parameter count
     */
    public function testProcessCategoriesParameterCount(): void
    {
        $reflection = new \ReflectionClass(CategoryController::class);
        $method = $reflection->getMethod('processCategories');

        $this->assertEquals(4, $method->getNumberOfParameters());
    }
}
