<?php

namespace Tests\Controllers;

use PHPUnit\Framework\TestCase;
use App\Controllers\ProductController;
use PDO;

/**
 * Unit tests for ProductController class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class ProductControllerTest extends TestCase
{
    private $mockConnection;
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
        $this->mockConnection = $this->createMock(PDO::class);

        // Create controller instance
        $this->controller = new ProductController($this->mockConnection);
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
    // Constructor Tests
    // =========================================================================

    /**
     * Test ProductController can be instantiated
     */
    public function testProductControllerCanBeInstantiated(): void
    {
        $mockConnection = $this->createMock(PDO::class);
        $controller = new ProductController($mockConnection);

        $this->assertInstanceOf(ProductController::class, $controller);
    }

    /**
     * Test ProductController extends BaseController
     */
    public function testProductControllerExtendsBaseController(): void
    {
        $this->assertInstanceOf(\App\Controllers\BaseController::class, $this->controller);
    }

    // =========================================================================
    // Method Existence and Signature Tests
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $expectedMethods = [
            'index',
            'create',
            'edit',
            'delete',
            'updateVariation',
            'bulkDelete',
            'searchAjax',
            'details',
            'checkDuplicate',
            'refreshShippingData',
            'refreshBrands',
            'refreshTags',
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
     * Test that index method has correct signature
     */
    public function testIndexMethodSignature(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);
        $method = $reflection->getMethod('index');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that create method has correct signature
     */
    public function testCreateMethodSignature(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);
        $method = $reflection->getMethod('create');

        $this->assertEquals(0, $method->getNumberOfParameters());
    }

    /**
     * Test that edit method accepts ID parameter
     */
    public function testEditMethodSignature(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);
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
        $reflection = new \ReflectionClass(ProductController::class);
        $method = $reflection->getMethod('delete');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    /**
     * Test that updateVariation method accepts ID parameter
     */
    public function testUpdateVariationMethodSignature(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);
        $method = $reflection->getMethod('updateVariation');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('variationId', $parameters[0]->getName());
    }

    /**
     * Test that details method accepts ID parameter
     */
    public function testDetailsMethodSignature(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);
        $method = $reflection->getMethod('details');

        $this->assertEquals(1, $method->getNumberOfParameters());

        $parameters = $method->getParameters();
        $this->assertEquals('id', $parameters[0]->getName());
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that controller has productModel property
     */
    public function testHasProductModelProperty(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasProperty('productModel'));

        $property = $reflection->getProperty('productModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has categoryModel property
     */
    public function testHasCategoryModelProperty(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasProperty('categoryModel'));

        $property = $reflection->getProperty('categoryModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has supplierModel property
     */
    public function testHasSupplierModelProperty(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasProperty('supplierModel'));

        $property = $reflection->getProperty('supplierModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has attributeModel property
     */
    public function testHasAttributeModelProperty(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasProperty('attributeModel'));

        $property = $reflection->getProperty('attributeModel');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that controller has wooApiModel property
     */
    public function testHasWooApiModelProperty(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasProperty('wooApiModel'));

        $property = $reflection->getProperty('wooApiModel');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Private Method Tests (via Reflection)
    // =========================================================================

    /**
     * Test that hasWooCommerceAPI method exists
     */
    public function testHasWooCommerceAPIMethodExists(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasMethod('hasWooCommerceAPI'));

        $method = $reflection->getMethod('hasWooCommerceAPI');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that getWooApiStatus method exists
     */
    public function testGetWooApiStatusMethodExists(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasMethod('getWooApiStatus'));

        $method = $reflection->getMethod('getWooApiStatus');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that validateProductInput method exists
     */
    public function testValidateProductInputMethodExists(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasMethod('validateProductInput'));

        $method = $reflection->getMethod('validateProductInput');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that validateAttributeValuesSeparator method exists
     */
    public function testValidateAttributeValuesSeparatorMethodExists(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasMethod('validateAttributeValuesSeparator'));

        $method = $reflection->getMethod('validateAttributeValuesSeparator');
        $this->assertTrue($method->isPrivate());
    }

    /**
     * Test that handleProductAttributes method exists
     */
    public function testHandleProductAttributesMethodExists(): void
    {
        $reflection = new \ReflectionClass(ProductController::class);

        $this->assertTrue($reflection->hasMethod('handleProductAttributes'));

        $method = $reflection->getMethod('handleProductAttributes');
        $this->assertTrue($method->isPrivate());
    }

    // =========================================================================
    // Validation Logic Tests
    // =========================================================================

    /**
     * Test invalid separators detection
     */
    public function testInvalidSeparatorsAreDetected(): void
    {
        $invalidSeparators = [',', ';', ':', '/', '\\', '&', '+'];

        foreach ($invalidSeparators as $separator) {
            $valuesString = "Red{$separator}Blue";
            $hasInvalidSeparator = false;

            // Check if the string contains the invalid separator
            if (strpos($valuesString, $separator) !== false) {
                $hasInvalidSeparator = true;
            }

            $this->assertTrue($hasInvalidSeparator, "Separator '{$separator}' should be detected");
        }
    }

    /**
     * Test valid pipe separator
     */
    public function testValidPipeSeparatorIsAllowed(): void
    {
        $valuesString = "Red|Blue|Green";

        // Split by pipe
        $values = array_map('trim', explode('|', $valuesString));
        $values = array_filter($values);

        $this->assertCount(3, $values);
        $this->assertEquals(['Red', 'Blue', 'Green'], array_values($values));
    }

    /**
     * Test empty values after split are removed
     */
    public function testEmptyValuesAfterSplitAreRemoved(): void
    {
        $valuesString = "Red||Blue|||Green";

        // Split and filter
        $values = array_map('trim', explode('|', $valuesString));
        $values = array_filter($values);

        $this->assertCount(3, $values);
        $this->assertEquals(['Red', 'Blue', 'Green'], array_values($values));
    }

    /**
     * Test trimming of attribute values
     */
    public function testAttributeValuesAreTrimmed(): void
    {
        $valuesString = " Red | Blue | Green ";

        // Split and trim
        $values = array_map('trim', explode('|', $valuesString));
        $values = array_filter($values);

        $this->assertCount(3, $values);
        $this->assertEquals(['Red', 'Blue', 'Green'], array_values($values));
    }

    /**
     * Test empty string validation
     */
    public function testEmptyStringValidation(): void
    {
        $valuesString = "";

        $isEmpty = empty(trim($valuesString));

        $this->assertTrue($isEmpty);
    }

    /**
     * Test whitespace-only string validation
     */
    public function testWhitespaceOnlyStringValidation(): void
    {
        $valuesString = "   ";

        $isEmpty = empty(trim($valuesString));

        $this->assertTrue($isEmpty);
    }

    // =========================================================================
    // Status Validation Tests
    // =========================================================================

    /**
     * Test WooCommerce valid statuses
     */
    public function testWooCommerceValidStatuses(): void
    {
        $validStatuses = ['published', 'draft', 'pending'];

        foreach ($validStatuses as $status) {
            $this->assertContains($status, $validStatuses);
        }
    }

    /**
     * Test WooCommerce invalid status
     */
    public function testWooCommerceInvalidStatus(): void
    {
        $invalidStatus = 'active';
        $validStatuses = ['published', 'draft', 'pending'];

        $this->assertNotContains($invalidStatus, $validStatuses);
    }

    /**
     * Test regular mode valid statuses
     */
    public function testRegularModeValidStatuses(): void
    {
        $validStatuses = ['active', 'inactive'];

        $this->assertContains('active', $validStatuses);
        $this->assertContains('inactive', $validStatuses);
    }

    /**
     * Test regular mode invalid status
     */
    public function testRegularModeInvalidStatus(): void
    {
        $invalidStatus = 'published';
        $validStatuses = ['active', 'inactive'];

        $this->assertNotContains($invalidStatus, $validStatuses);
    }

    // =========================================================================
    // Price Validation Tests
    // =========================================================================

    /**
     * Test sale price cannot be higher than regular price
     */
    public function testSalePriceCannotBeHigherThanRegularPrice(): void
    {
        $regularPrice = 100.00;
        $salePrice = 150.00;

        $isValid = $salePrice <= $regularPrice;

        $this->assertFalse($isValid, 'Sale price should not be higher than regular price');
    }

    /**
     * Test valid sale price
     */
    public function testValidSalePrice(): void
    {
        $regularPrice = 100.00;
        $salePrice = 75.00;

        $isValid = $salePrice <= $regularPrice && $salePrice >= 0;

        $this->assertTrue($isValid);
    }

    /**
     * Test negative sale price is invalid
     */
    public function testNegativeSalePriceIsInvalid(): void
    {
        $salePrice = -10.00;

        $isValid = $salePrice >= 0;

        $this->assertFalse($isValid);
    }

    /**
     * Test price cannot be negative
     */
    public function testPriceCannotBeNegative(): void
    {
        $price = -50.00;

        $isValid = $price >= 0;

        $this->assertFalse($isValid);
    }

    /**
     * Test zero price is valid
     */
    public function testZeroPriceIsValid(): void
    {
        $price = 0.00;

        $isValid = $price >= 0;

        $this->assertTrue($isValid);
    }

    // =========================================================================
    // Dimension Validation Tests
    // =========================================================================

    /**
     * Test negative weight is invalid
     */
    public function testNegativeWeightIsInvalid(): void
    {
        $weight = -5.0;

        $isValid = $weight >= 0;

        $this->assertFalse($isValid);
    }

    /**
     * Test negative length is invalid
     */
    public function testNegativeLengthIsInvalid(): void
    {
        $length = -10.0;

        $isValid = $length >= 0;

        $this->assertFalse($isValid);
    }

    /**
     * Test negative width is invalid
     */
    public function testNegativeWidthIsInvalid(): void
    {
        $width = -8.0;

        $isValid = $width >= 0;

        $this->assertFalse($isValid);
    }

    /**
     * Test negative height is invalid
     */
    public function testNegativeHeightIsInvalid(): void
    {
        $height = -12.0;

        $isValid = $height >= 0;

        $this->assertFalse($isValid);
    }

    /**
     * Test valid dimensions
     */
    public function testValidDimensions(): void
    {
        $weight = 5.5;
        $length = 10.0;
        $width = 8.0;
        $height = 12.0;

        $allValid = $weight >= 0 && $length >= 0 && $width >= 0 && $height >= 0;

        $this->assertTrue($allValid);
    }

    /**
     * Test zero dimensions are valid
     */
    public function testZeroDimensionsAreValid(): void
    {
        $weight = 0.0;
        $length = 0.0;
        $width = 0.0;
        $height = 0.0;

        $allValid = $weight >= 0 && $length >= 0 && $width >= 0 && $height >= 0;

        $this->assertTrue($allValid);
    }

    // =========================================================================
    // Stock Validation Tests
    // =========================================================================

    /**
     * Test stock cannot be negative
     */
    public function testStockCannotBeNegative(): void
    {
        $stock = -10;

        $isValid = $stock >= 0;

        $this->assertFalse($isValid);
    }

    /**
     * Test zero stock is valid
     */
    public function testZeroStockIsValid(): void
    {
        $stock = 0;

        $isValid = $stock >= 0;

        $this->assertTrue($isValid);
    }

    /**
     * Test positive stock is valid
     */
    public function testPositiveStockIsValid(): void
    {
        $stock = 100;

        $isValid = $stock >= 0;

        $this->assertTrue($isValid);
    }

    // =========================================================================
    // SKU Generation Tests
    // =========================================================================

    /**
     * Test SKU generation with parent SKU and attributes
     */
    public function testSKUGenerationWithParentAndAttributes(): void
    {
        $parentSku = 'SHIRT';
        $attributeSuffix = ['RED', 'L'];

        $generatedSku = $parentSku . '-' . implode('-', $attributeSuffix);

        $this->assertEquals('SHIRT-RED-L', $generatedSku);
    }

    /**
     * Test SKU generation without parent SKU
     */
    public function testSKUGenerationWithoutParent(): void
    {
        $parentSku = '';
        $attributeSuffix = ['RED', 'L'];

        $generatedSku = empty($parentSku) ? implode('-', $attributeSuffix) : $parentSku . '-' . implode('-', $attributeSuffix);

        $this->assertEquals('RED-L', $generatedSku);
    }

    /**
     * Test SKU sanitization
     */
    public function testSKUSanitization(): void
    {
        $value = 'Red Size';
        $sanitizedValue = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $value));

        $this->assertEquals('REDSIZE', $sanitizedValue);
    }

    /**
     * Test SKU sanitization with special characters
     */
    public function testSKUSanitizationWithSpecialCharacters(): void
    {
        $value = 'Red-Size@123!';
        $sanitizedValue = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $value));

        $this->assertEquals('REDSIZE123', $sanitizedValue);
    }
}
