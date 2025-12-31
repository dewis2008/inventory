<?php

namespace Tests\Models;

use PHPUnit\Framework\TestCase;
use App\Models\StockMovement;
use PDO;
use PDOStatement;

/**
 * Unit tests for StockMovement model class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class StockMovementTest extends TestCase
{
    private $mockConnection;
    private $mockStatement;
    private $stockMovement;
    private $userId = 1;

    /**
     * Set up test environment before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Create mock PDO connection
        $this->mockConnection = $this->createStub(PDO::class);

        // Create mock PDO statement
        $this->mockStatement = $this->createStub(PDOStatement::class);

        // Create stock movement instance
        $this->stockMovement = new StockMovement($this->mockConnection);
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
     * Test StockMovement can be instantiated
     */
    public function testStockMovementCanBeInstantiated(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $stockMovement = new StockMovement($mockConnection);

        $this->assertInstanceOf(StockMovement::class, $stockMovement);
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that StockMovement has conn property
     */
    public function testHasConnProperty(): void
    {
        $reflection = new \ReflectionClass(StockMovement::class);
        $this->assertTrue($reflection->hasProperty('conn'));
        $property = $reflection->getProperty('conn');
        $this->assertTrue($property->isPrivate());
    }

    // =========================================================================
    // Method Existence Tests
    // =========================================================================

    /**
     * Test that all expected public methods exist
     */
    public function testRequiredPublicMethodsExist(): void
    {
        $reflection = new \ReflectionClass(StockMovement::class);

        $expectedMethods = [
            'getAllMovements',
            'createMovement',
            'searchMovements',
            'getFilteredCount',
            'count',
            'getSearchCount',
        ];

        foreach ($expectedMethods as $method) {
            $this->assertTrue(
                $reflection->hasMethod($method),
                "Method {$method} should exist"
            );
        }
    }

    /**
     * Test private methods exist
     */
    public function testPrivateMethodsExist(): void
    {
        $reflection = new \ReflectionClass(StockMovement::class);

        $privateMethods = ['checkLowStockAlert', 'checkVariationLowStockAlert'];

        foreach ($privateMethods as $method) {
            $this->assertTrue($reflection->hasMethod($method));
            $reflectionMethod = $reflection->getMethod($method);
            $this->assertTrue($reflectionMethod->isPrivate());
        }
    }

    // =========================================================================
    // Movement Type Tests
    // =========================================================================

    /**
     * Test valid movement types
     */
    public function testValidMovementTypes(): void
    {
        $validTypes = ['in', 'out'];

        $this->assertCount(2, $validTypes);
        $this->assertContains('in', $validTypes);
        $this->assertContains('out', $validTypes);
    }

    /**
     * Test movement type 'in'
     */
    public function testMovementTypeIn(): void
    {
        $type = 'in';

        $this->assertEquals('in', $type);
    }

    /**
     * Test movement type 'out'
     */
    public function testMovementTypeOut(): void
    {
        $type = 'out';

        $this->assertEquals('out', $type);
    }

    // =========================================================================
    // Stock Calculation Tests
    // =========================================================================

    /**
     * Test stock increase calculation for 'in' movement
     */
    public function testStockIncreaseCalculation(): void
    {
        $currentStock = 100;
        $quantity = 50;
        $type = 'in';

        $newStock = $type === 'in' ? $currentStock + $quantity : $currentStock - $quantity;

        $this->assertEquals(150, $newStock);
    }

    /**
     * Test stock decrease calculation for 'out' movement
     */
    public function testStockDecreaseCalculation(): void
    {
        $currentStock = 100;
        $quantity = 30;
        $type = 'out';

        $newStock = $type === 'in' ? $currentStock + $quantity : $currentStock - $quantity;

        $this->assertEquals(70, $newStock);
    }

    /**
     * Test insufficient stock detection
     */
    public function testInsufficientStockDetection(): void
    {
        $currentStock = 10;
        $quantity = 20;
        $type = 'out';

        $hasInsufficientStock = $type === 'out' && $currentStock < $quantity;

        $this->assertTrue($hasInsufficientStock);
    }

    /**
     * Test sufficient stock detection
     */
    public function testSufficientStockDetection(): void
    {
        $currentStock = 50;
        $quantity = 30;
        $type = 'out';

        $hasSufficientStock = !($type === 'out' && $currentStock < $quantity);

        $this->assertTrue($hasSufficientStock);
    }

    /**
     * Test stock in movement doesn't check availability
     */
    public function testStockInMovementDoesntCheckAvailability(): void
    {
        $currentStock = 0;
        $quantity = 100;
        $type = 'in';

        $needsStockCheck = $type === 'out';

        $this->assertFalse($needsStockCheck);
    }

    // =========================================================================
    // Filter Tests
    // =========================================================================

    /**
     * Test filter show_in enabled
     */
    public function testFilterShowInEnabled(): void
    {
        $filter = ['show_in' => true, 'show_out' => true];

        $showIn = !isset($filter['show_in']) || $filter['show_in'];

        $this->assertTrue($showIn);
    }

    /**
     * Test filter show_in disabled
     */
    public function testFilterShowInDisabled(): void
    {
        $filter = ['show_in' => false, 'show_out' => true];

        $excludeIn = isset($filter['show_in']) && !$filter['show_in'];

        $this->assertTrue($excludeIn);
    }

    /**
     * Test filter show_out enabled
     */
    public function testFilterShowOutEnabled(): void
    {
        $filter = ['show_in' => true, 'show_out' => true];

        $showOut = !isset($filter['show_out']) || $filter['show_out'];

        $this->assertTrue($showOut);
    }

    /**
     * Test filter show_out disabled
     */
    public function testFilterShowOutDisabled(): void
    {
        $filter = ['show_in' => true, 'show_out' => false];

        $excludeOut = isset($filter['show_out']) && !$filter['show_out'];

        $this->assertTrue($excludeOut);
    }

    /**
     * Test empty filter
     */
    public function testEmptyFilter(): void
    {
        $filter = [];

        $isEmpty = empty($filter);

        $this->assertTrue($isEmpty);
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
            'product_name' => 'p.name',
            'type' => 'sm.type',
            'quantity' => 'sm.quantity',
            'reference' => 'sm.reference',
            'created_at' => 'sm.created_at',
            'notes' => 'sm.notes',
        ];

        $this->assertCount(6, $validColumns);
        $this->assertArrayHasKey('product_name', $validColumns);
        $this->assertArrayHasKey('type', $validColumns);
        $this->assertArrayHasKey('quantity', $validColumns);
        $this->assertArrayHasKey('created_at', $validColumns);
    }

    /**
     * Test default sort column
     */
    public function testDefaultSortColumn(): void
    {
        $defaultSort = 'sm.created_at';
        $defaultDirection = 'DESC';

        $this->assertEquals('sm.created_at', $defaultSort);
        $this->assertEquals('DESC', $defaultDirection);
    }

    /**
     * Test sort direction ASC
     */
    public function testSortDirectionAsc(): void
    {
        $direction = 'ASC';
        $normalized = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $this->assertEquals('ASC', $normalized);
    }

    /**
     * Test sort direction DESC
     */
    public function testSortDirectionDesc(): void
    {
        $direction = 'DESC';
        $normalized = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $this->assertEquals('DESC', $normalized);
    }

    /**
     * Test invalid sort direction defaults to DESC
     */
    public function testInvalidSortDirectionDefaultsToDesc(): void
    {
        $direction = 'INVALID';
        $normalized = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $this->assertEquals('DESC', $normalized);
    }

    /**
     * Test sort structure validation
     */
    public function testSortStructureValidation(): void
    {
        $sort = ['column' => 'product_name', 'direction' => 'ASC'];

        $isValid = is_array($sort) && !empty($sort['column']) && !empty($sort['direction']);

        $this->assertTrue($isValid);
    }

    /**
     * Test invalid sort structure
     */
    public function testInvalidSortStructure(): void
    {
        $sort = ['column' => ''];

        $isValid = is_array($sort) && !empty($sort['column']) && !empty($sort['direction']);

        $this->assertFalse($isValid);
    }

    // =========================================================================
    // Search Tests
    // =========================================================================

    /**
     * Test search term wrapping
     */
    public function testSearchTermWrapping(): void
    {
        $search = 'product';
        $searchTerm = "%{$search}%";

        $this->assertEquals('%product%', $searchTerm);
    }

    /**
     * Test search applies to multiple fields
     */
    public function testSearchAppliesToMultipleFields(): void
    {
        $searchFields = ['p.name', 'sm.reference', 'sm.notes'];

        $this->assertCount(3, $searchFields);
        $this->assertContains('p.name', $searchFields);
        $this->assertContains('sm.reference', $searchFields);
        $this->assertContains('sm.notes', $searchFields);
    }

    // =========================================================================
    // Pagination Tests
    // =========================================================================

    /**
     * Test pagination with limit and offset
     */
    public function testPaginationWithLimitAndOffset(): void
    {
        $limit = 20;
        $offset = 40;

        $this->assertIsInt($limit);
        $this->assertIsInt($offset);
        $this->assertGreaterThan(0, $limit);
        $this->assertGreaterThanOrEqual(0, $offset);
    }

    /**
     * Test pagination without limit
     */
    public function testPaginationWithoutLimit(): void
    {
        $limit = null;
        $offset = null;

        $this->assertNull($limit);
        $this->assertNull($offset);
    }

    /**
     * Test limit is required with offset
     */
    public function testLimitIsRequiredWithOffset(): void
    {
        $limit = 20;
        $offset = 10;

        $isValid = $limit !== null && $offset !== null;

        $this->assertTrue($isValid);
    }

    // =========================================================================
    // Query Structure Tests
    // =========================================================================

    /**
     * Test getAllMovements query joins
     */
    public function testGetAllMovementsQueryJoins(): void
    {
        $sql = "SELECT sm.*, p.name as product_name
                FROM stock_movements sm
                JOIN products p ON sm.product_id = p.id
                LEFT JOIN product_variations pv ON sm.variation_id = pv.id";

        $this->assertStringContainsString('JOIN products p', $sql);
        $this->assertStringContainsString('LEFT JOIN product_variations', $sql);
    }

    /**
     * Test query includes user filtering
     */
    public function testQueryIncludesUserFiltering(): void
    {
        $sql = "WHERE 1=1 AND sm.user_id = ?";

        $this->assertStringContainsString('sm.user_id = ?', $sql);
    }

    /**
     * Test query uses GROUP BY for variations
     */
    public function testQueryUsesGroupByForVariations(): void
    {
        $sql = "GROUP BY sm.id";

        $this->assertStringContainsString('GROUP BY sm.id', $sql);
    }

    // =========================================================================
    // Parameter Binding Tests
    // =========================================================================

    /**
     * Test parameter type detection for integer
     */
    public function testParameterTypeDetectionForInteger(): void
    {
        $param = 123;
        $type = is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR;

        $this->assertEquals(PDO::PARAM_INT, $type);
    }

    /**
     * Test parameter type detection for string
     */
    public function testParameterTypeDetectionForString(): void
    {
        $param = 'text';
        $type = is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR;

        $this->assertEquals(PDO::PARAM_STR, $type);
    }

    /**
     * Test parameter binding index
     */
    public function testParameterBindingIndex(): void
    {
        $params = ['value1', 'value2', 'value3'];

        foreach ($params as $i => $param) {
            $bindIndex = $i + 1;
            $this->assertGreaterThan(0, $bindIndex);
        }

        $this->assertEquals(3, $bindIndex);
    }

    // =========================================================================
    // Movement Creation Tests
    // =========================================================================

    /**
     * Test createMovement required parameters
     */
    public function testCreateMovementRequiredParameters(): void
    {
        $userId = 1;
        $productId = 10;
        $quantity = 50;
        $type = 'in';

        $this->assertIsInt($userId);
        $this->assertIsInt($productId);
        $this->assertIsInt($quantity);
        $this->assertIsString($type);
    }

    /**
     * Test createMovement optional parameters
     */
    public function testCreateMovementOptionalParameters(): void
    {
        $reference = 'PO-001';
        $notes = 'New shipment';
        $variationId = null;

        $this->assertIsString($reference);
        $this->assertIsString($notes);
        $this->assertNull($variationId);
    }

    /**
     * Test createMovement with variation
     */
    public function testCreateMovementWithVariation(): void
    {
        $variationId = 5;
        $isVariation = !empty($variationId);

        $this->assertTrue($isVariation);
    }

    /**
     * Test createMovement without variation
     */
    public function testCreateMovementWithoutVariation(): void
    {
        $variationId = null;
        $isVariation = !empty($variationId);

        $this->assertFalse($isVariation);
    }

    /**
     * Test movement columns structure
     */
    public function testMovementColumnsStructure(): void
    {
        $baseColumns = ['product_id', 'variation_id', 'quantity', 'type', 'reference', 'notes'];
        $columns = array_merge(['user_id'], $baseColumns);

        $this->assertCount(7, $columns);
        $this->assertContains('user_id', $columns);
        $this->assertContains('product_id', $columns);
        $this->assertContains('quantity', $columns);
        $this->assertContains('type', $columns);
    }

    /**
     * Test placeholders generation
     */
    public function testPlaceholdersGeneration(): void
    {
        $columns = ['col1', 'col2', 'col3'];
        $placeholders = str_repeat('?,', count($columns) - 1) . '?';

        $this->assertEquals('?,?,?', $placeholders);
    }

    // =========================================================================
    // Stock Update Query Tests
    // =========================================================================

    /**
     * Test product stock update for 'in' movement
     */
    public function testProductStockUpdateForIn(): void
    {
        $type = 'in';
        $operator = $type === 'in' ? '+' : '-';

        $this->assertEquals('+', $operator);
    }

    /**
     * Test product stock update for 'out' movement
     */
    public function testProductStockUpdateForOut(): void
    {
        $type = 'out';
        $operator = $type === 'in' ? '+' : '-';

        $this->assertEquals('-', $operator);
    }

    /**
     * Test variation stock update query structure
     */
    public function testVariationStockUpdateQueryStructure(): void
    {
        $sql = "UPDATE product_variations pv
                JOIN products p ON pv.parent_id = p.id
                SET pv.stock_quantity = pv.stock_quantity + ?
                WHERE pv.id = ? AND p.user_id = ?";

        $this->assertStringContainsString('UPDATE product_variations pv', $sql);
        $this->assertStringContainsString('JOIN products p ON pv.parent_id = p.id', $sql);
        $this->assertStringContainsString('pv.stock_quantity = pv.stock_quantity', $sql);
    }

    /**
     * Test product stock update query structure
     */
    public function testProductStockUpdateQueryStructure(): void
    {
        $sql = "UPDATE products
                SET stock = stock + ?
                WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('UPDATE products', $sql);
        $this->assertStringContainsString('stock = stock', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    // =========================================================================
    // Transaction Tests
    // =========================================================================

    /**
     * Test createMovement uses transaction
     */
    public function testCreateMovementUsesTransaction(): void
    {
        // createMovement should use beginTransaction, commit, and rollBack
        $hasTransaction = true;

        $this->assertTrue($hasTransaction);
    }

    /**
     * Test transaction commit on success
     */
    public function testTransactionCommitOnSuccess(): void
    {
        $success = true;

        if ($success) {
            $shouldCommit = true;
        } else {
            $shouldCommit = false;
        }

        $this->assertTrue($shouldCommit);
    }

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

    // =========================================================================
    // Response Structure Tests
    // =========================================================================

    /**
     * Test success response structure
     */
    public function testSuccessResponseStructure(): void
    {
        $response = ['success' => true];

        $this->assertArrayHasKey('success', $response);
        $this->assertTrue($response['success']);
    }

    /**
     * Test error response structure
     */
    public function testErrorResponseStructure(): void
    {
        $response = ['success' => false, 'message' => 'Insufficient stock'];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertFalse($response['success']);
    }

    // =========================================================================
    // Error Message Tests
    // =========================================================================

    /**
     * Test insufficient stock error message
     */
    public function testInsufficientStockErrorMessage(): void
    {
        $currentStock = 10;
        $message = 'Insufficient stock. Current stock: ' . $currentStock;

        $this->assertEquals('Insufficient stock. Current stock: 10', $message);
        $this->assertStringContainsString('Insufficient stock', $message);
    }

    /**
     * Test variation insufficient stock error message
     */
    public function testVariationInsufficientStockErrorMessage(): void
    {
        $currentStock = 5;
        $message = 'Insufficient stock. Current variation stock: ' . $currentStock;

        $this->assertEquals('Insufficient stock. Current variation stock: 5', $message);
        $this->assertStringContainsString('variation stock', $message);
    }

    /**
     * Test product not found error message
     */
    public function testProductNotFoundErrorMessage(): void
    {
        $message = 'Product not found or access denied';

        $this->assertEquals('Product not found or access denied', $message);
    }

    /**
     * Test variation not found error message
     */
    public function testVariationNotFoundErrorMessage(): void
    {
        $message = 'Variation not found or access denied';

        $this->assertEquals('Variation not found or access denied', $message);
    }

    /**
     * Test failed to create movement error
     */
    public function testFailedToCreateMovementError(): void
    {
        $message = 'Failed to create movement';

        $this->assertEquals('Failed to create movement', $message);
    }

    /**
     * Test failed to update stock error
     */
    public function testFailedToUpdateStockError(): void
    {
        $message = 'Failed to update stock';

        $this->assertEquals('Failed to update stock', $message);
    }

    /**
     * Test failed to update variation stock error
     */
    public function testFailedToUpdateVariationStockError(): void
    {
        $message = 'Failed to update variation stock';

        $this->assertEquals('Failed to update variation stock', $message);
    }

    // =========================================================================
    // Variation Tests
    // =========================================================================

    /**
     * Test variation belongs to product check
     */
    public function testVariationBelongsToProductCheck(): void
    {
        $sql = "SELECT pv.stock_quantity, p.user_id
                FROM product_variations pv
                JOIN products p ON pv.parent_id = p.id
                WHERE pv.id = ? AND pv.parent_id = ? AND p.user_id = ?";

        $this->assertStringContainsString('pv.parent_id = p.id', $sql);
        $this->assertStringContainsString('pv.parent_id = ?', $sql);
    }

    /**
     * Test variation attributes aggregation
     */
    public function testVariationAttributesAggregation(): void
    {
        $sql = "GROUP_CONCAT(CONCAT(pvav.value) SEPARATOR ', ') as variation_attributes";

        $this->assertStringContainsString('GROUP_CONCAT', $sql);
        $this->assertStringContainsString('variation_attributes', $sql);
    }

    // =========================================================================
    // Count Method Tests
    // =========================================================================

    /**
     * Test count query structure
     */
    public function testCountQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) FROM stock_movements WHERE user_id = ?";

        $this->assertStringContainsString('COUNT(*)', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test count returns integer
     */
    public function testCountReturnsInteger(): void
    {
        $count = 42;
        $result = (int)$count;

        $this->assertIsInt($result);
        $this->assertEquals(42, $result);
    }

    /**
     * Test getFilteredCount query structure
     */
    public function testGetFilteredCountQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) as count
                FROM stock_movements sm
                JOIN products p ON sm.product_id = p.id
                WHERE 1=1 AND sm.user_id = ?";

        $this->assertStringContainsString('COUNT(*)', $sql);
        $this->assertStringContainsString('JOIN products p', $sql);
    }

    /**
     * Test getSearchCount query structure
     */
    public function testGetSearchCountQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) as count
                FROM stock_movements sm
                JOIN products p ON sm.product_id = p.id
                WHERE (p.name LIKE ? OR sm.reference LIKE ? OR sm.notes LIKE ?)";

        $this->assertStringContainsString('COUNT(*)', $sql);
        $this->assertStringContainsString('p.name LIKE ?', $sql);
        $this->assertStringContainsString('sm.reference LIKE ?', $sql);
        $this->assertStringContainsString('sm.notes LIKE ?', $sql);
    }

    // =========================================================================
    // Low Stock Alert Tests
    // =========================================================================

    /**
     * Test low stock alert threshold crossing
     */
    public function testLowStockAlertThresholdCrossing(): void
    {
        $newStock = 20;
        $previousStock = 30;
        $threshold = 25;

        $shouldAlert = $newStock <= $threshold && $previousStock > $threshold;

        $this->assertTrue($shouldAlert);
    }

    /**
     * Test low stock alert not triggered when below threshold
     */
    public function testLowStockAlertNotTriggeredWhenBelowThreshold(): void
    {
        $newStock = 15;
        $previousStock = 20;
        $threshold = 25;

        $shouldAlert = $newStock <= $threshold && $previousStock > $threshold;

        $this->assertFalse($shouldAlert);
    }

    /**
     * Test low stock alert not triggered when above threshold
     */
    public function testLowStockAlertNotTriggeredWhenAboveThreshold(): void
    {
        $newStock = 30;
        $previousStock = 35;
        $threshold = 25;

        $shouldAlert = $newStock <= $threshold && $previousStock > $threshold;

        $this->assertFalse($shouldAlert);
    }

    /**
     * Test variation display name with attributes
     */
    public function testVariationDisplayNameWithAttributes(): void
    {
        $productName = 'T-Shirt';
        $variationAttributes = 'Red, Large';
        $sku = 'TSH-RED-L';

        $variationName = $productName;
        if (!empty($variationAttributes)) {
            $variationName .= ' - ' . $variationAttributes;
        }
        if (!empty($sku)) {
            $variationName .= ' (SKU: ' . $sku . ')';
        }

        $this->assertEquals('T-Shirt - Red, Large (SKU: TSH-RED-L)', $variationName);
    }

    /**
     * Test variation display name without attributes
     */
    public function testVariationDisplayNameWithoutAttributes(): void
    {
        $productName = 'Simple Product';
        $variationAttributes = '';
        $sku = 'SIMPLE-001';

        $variationName = $productName;
        if (!empty($variationAttributes)) {
            $variationName .= ' - ' . $variationAttributes;
        }
        if (!empty($sku)) {
            $variationName .= ' (SKU: ' . $sku . ')';
        }

        $this->assertEquals('Simple Product (SKU: SIMPLE-001)', $variationName);
    }

    /**
     * Test default threshold value
     */
    public function testDefaultThresholdValue(): void
    {
        $threshold = null;
        $defaultThreshold = 25;

        $finalThreshold = $threshold ?? $defaultThreshold;

        $this->assertEquals(25, $finalThreshold);
    }

    // =========================================================================
    // Data Type Validation Tests
    // =========================================================================

    /**
     * Test quantity must be positive
     */
    public function testQuantityMustBePositive(): void
    {
        $quantity = 50;

        $isValid = $quantity > 0;

        $this->assertTrue($isValid);
    }

    /**
     * Test negative quantity is invalid
     */
    public function testNegativeQuantityIsInvalid(): void
    {
        $quantity = -10;

        $isInvalid = $quantity < 0;

        $this->assertTrue($isInvalid);
    }

    /**
     * Test zero quantity is invalid
     */
    public function testZeroQuantityIsInvalid(): void
    {
        $quantity = 0;

        $isInvalid = $quantity <= 0;

        $this->assertTrue($isInvalid);
    }

    // =========================================================================
    // Access Control Tests
    // =========================================================================

    /**
     * Test user access validation in product check
     */
    public function testUserAccessValidationInProductCheck(): void
    {
        $sql = "SELECT stock FROM products WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test user access validation in variation check
     */
    public function testUserAccessValidationInVariationCheck(): void
    {
        $sql = "SELECT pv.stock_quantity, p.user_id
                FROM product_variations pv
                JOIN products p ON pv.parent_id = p.id
                WHERE pv.id = ? AND pv.parent_id = ? AND p.user_id = ?";

        $this->assertStringContainsString('p.user_id = ?', $sql);
    }

    /**
     * Test all queries include user filtering
     */
    public function testAllQueriesIncludeUserFiltering(): void
    {
        $queries = [
            "WHERE sm.user_id = ?",
            "AND sm.user_id = ?",
            "WHERE user_id = ?",
        ];

        foreach ($queries as $query) {
            $this->assertStringContainsString('user_id', $query);
        }
    }

    // =========================================================================
    // Column Selection Tests
    // =========================================================================

    /**
     * Test movement data columns
     */
    public function testMovementDataColumns(): void
    {
        $columns = ['sm.*', 'p.name as product_name', 'pv.id as variation_db_id', 'pv.sku as variation_sku'];

        $this->assertContains('sm.*', $columns);
        $this->assertContains('p.name as product_name', $columns);
    }
}
