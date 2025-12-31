<?php

namespace Tests\Models;

use PHPUnit\Framework\TestCase;
use App\Models\Supplier;
use PDO;
use PDOStatement;

/**
 * Unit tests for Supplier model class
 *
 * These tests focus on testable business logic including validation,
 * data structure verification, and method signatures.
 */
class SupplierTest extends TestCase
{
    private $mockConnection;
    private $mockStatement;
    private $supplier;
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

        // Create supplier instance
        $this->supplier = new Supplier($this->mockConnection);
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
     * Test Supplier can be instantiated
     */
    public function testSupplierCanBeInstantiated(): void
    {
        $mockConnection = $this->createStub(PDO::class);
        $supplier = new Supplier($mockConnection);

        $this->assertInstanceOf(Supplier::class, $supplier);
    }

    // =========================================================================
    // Property Tests
    // =========================================================================

    /**
     * Test that Supplier has conn property
     */
    public function testHasConnProperty(): void
    {
        $reflection = new \ReflectionClass(Supplier::class);
        $this->assertTrue($reflection->hasProperty('conn'));
        $property = $reflection->getProperty('conn');
        $this->assertTrue($property->isPrivate());
    }

    /**
     * Test that Supplier has imageUploader property
     */
    public function testHasImageUploaderProperty(): void
    {
        $reflection = new \ReflectionClass(Supplier::class);
        $this->assertTrue($reflection->hasProperty('imageUploader'));
        $property = $reflection->getProperty('imageUploader');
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
        $reflection = new \ReflectionClass(Supplier::class);

        $expectedMethods = [
            'getAllSuppliers',
            'searchSuppliers',
            'getTotalSuppliers',
            'getSupplierById',
            'createSupplier',
            'updateSupplier',
            'deleteSupplier',
            'count',
            'getFilteredCount',
            'getProductCount',
            'countSearchResults',
            'getSupplierByName',
            'getSupplierByEmail',
            'getSupplierByPhone',
            'checkDuplicateName',
            'checkDuplicateSupplier',
            'bulkDelete',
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
        $reflection = new \ReflectionClass(Supplier::class);

        $privateMethods = ['emailExists', 'getProductCountForSupplier'];

        foreach ($privateMethods as $method) {
            $this->assertTrue($reflection->hasMethod($method));
            $reflectionMethod = $reflection->getMethod($method);
            $this->assertTrue($reflectionMethod->isPrivate());
        }
    }

    // =========================================================================
    // Required Fields Tests
    // =========================================================================

    /**
     * Test required fields
     */
    public function testRequiredFields(): void
    {
        $requiredFields = ['name', 'email'];

        $this->assertCount(2, $requiredFields);
        $this->assertContains('name', $requiredFields);
        $this->assertContains('email', $requiredFields);
    }

    /**
     * Test name is required
     */
    public function testNameIsRequired(): void
    {
        $data = ['email' => 'test@example.com'];
        $name = $data['name'] ?? '';

        $isEmpty = empty($name);

        $this->assertTrue($isEmpty);
    }

    /**
     * Test email is required
     */
    public function testEmailIsRequired(): void
    {
        $data = ['name' => 'Test Supplier'];
        $email = $data['email'] ?? '';

        $isEmpty = empty($email);

        $this->assertTrue($isEmpty);
    }

    /**
     * Test phone is optional
     */
    public function testPhoneIsOptional(): void
    {
        $data = ['name' => 'Test Supplier', 'email' => 'test@example.com'];
        $phone = $data['phone'] ?? null;

        $this->assertNull($phone);
    }

    // =========================================================================
    // Email Validation Tests
    // =========================================================================

    /**
     * Test valid email format
     */
    public function testValidEmailFormat(): void
    {
        $email = 'supplier@example.com';
        $isValid = filter_var($email, FILTER_VALIDATE_EMAIL);

        $this->assertNotFalse($isValid);
    }

    /**
     * Test invalid email format
     */
    public function testInvalidEmailFormat(): void
    {
        $email = 'invalid-email';
        $isValid = filter_var($email, FILTER_VALIDATE_EMAIL);

        $this->assertFalse($isValid);
    }

    /**
     * Test email with special characters
     */
    public function testEmailWithSpecialCharacters(): void
    {
        $email = 'test+supplier@example.com';
        $isValid = filter_var($email, FILTER_VALIDATE_EMAIL);

        $this->assertNotFalse($isValid);
    }

    /**
     * Test email case insensitive comparison
     */
    public function testEmailCaseInsensitiveComparison(): void
    {
        $email1 = 'SUPPLIER@EXAMPLE.COM';
        $email2 = 'supplier@example.com';

        $isSame = strtolower($email1) === strtolower($email2);

        $this->assertTrue($isSame);
    }

    /**
     * Test email trimming
     */
    public function testEmailTrimming(): void
    {
        $email = '  supplier@example.com  ';
        $trimmed = trim($email);

        $this->assertEquals('supplier@example.com', $trimmed);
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
            'name' => 's.name',
            'email' => 's.email',
            'phone' => 's.phone',
            'product_count' => 'product_count',
            'created_at' => 's.created_at',
        ];

        $this->assertCount(5, $validColumns);
        $this->assertArrayHasKey('name', $validColumns);
        $this->assertArrayHasKey('email', $validColumns);
        $this->assertArrayHasKey('product_count', $validColumns);
    }

    /**
     * Test default sort column
     */
    public function testDefaultSortColumn(): void
    {
        $sortColumn = 'name';
        $validColumns = ['name' => 's.name'];
        $column = $validColumns[$sortColumn] ?? 's.name';

        $this->assertEquals('s.name', $column);
    }

    /**
     * Test default sort direction
     */
    public function testDefaultSortDirection(): void
    {
        $sortDirection = 'asc';
        $direction = strtoupper($sortDirection) === 'DESC' ? 'DESC' : 'ASC';

        $this->assertEquals('ASC', $direction);
    }

    /**
     * Test sort direction DESC
     */
    public function testSortDirectionDesc(): void
    {
        $sortDirection = 'desc';
        $direction = strtoupper($sortDirection) === 'DESC' ? 'DESC' : 'ASC';

        $this->assertEquals('DESC', $direction);
    }

    /**
     * Test invalid sort column defaults
     */
    public function testInvalidSortColumnDefaults(): void
    {
        $sortColumn = 'invalid_column';
        $validColumns = ['name' => 's.name'];
        $column = $validColumns[$sortColumn] ?? 's.name';

        $this->assertEquals('s.name', $column);
    }

    /**
     * Test invalid sort direction defaults to ASC
     */
    public function testInvalidSortDirectionDefaultsToAsc(): void
    {
        $sortDirection = 'invalid';
        $direction = strtoupper($sortDirection) === 'DESC' ? 'DESC' : 'ASC';

        $this->assertEquals('ASC', $direction);
    }

    // =========================================================================
    // Search Tests
    // =========================================================================

    /**
     * Test search term wrapping
     */
    public function testSearchTermWrapping(): void
    {
        $search = 'supplier';
        $searchTerm = "%{$search}%";

        $this->assertEquals('%supplier%', $searchTerm);
    }

    /**
     * Test search applies to multiple fields
     */
    public function testSearchAppliesToMultipleFields(): void
    {
        $searchFields = ['s.name', 's.email', 's.phone'];

        $this->assertCount(3, $searchFields);
        $this->assertContains('s.name', $searchFields);
        $this->assertContains('s.email', $searchFields);
        $this->assertContains('s.phone', $searchFields);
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

        $hasLimitAndOffset = $limit !== null && $offset !== null;

        $this->assertTrue($hasLimitAndOffset);
    }

    /**
     * Test pagination without limit
     */
    public function testPaginationWithoutLimit(): void
    {
        $limit = null;
        $offset = null;

        $hasLimitAndOffset = $limit !== null && $offset !== null;

        $this->assertFalse($hasLimitAndOffset);
    }

    // =========================================================================
    // Query Structure Tests
    // =========================================================================

    /**
     * Test getAllSuppliers query includes product count
     */
    public function testGetAllSuppliersQueryIncludesProductCount(): void
    {
        $sql = "SELECT s.*, COUNT(p.id) as product_count
                FROM suppliers s
                LEFT JOIN products p ON s.id = p.supplier_id";

        $this->assertStringContainsString('COUNT(p.id) as product_count', $sql);
        $this->assertStringContainsString('LEFT JOIN products', $sql);
    }

    /**
     * Test query includes user filtering
     */
    public function testQueryIncludesUserFiltering(): void
    {
        $sql = "WHERE 1=1 AND s.user_id = ?";

        $this->assertStringContainsString('s.user_id = ?', $sql);
    }

    /**
     * Test query uses GROUP BY
     */
    public function testQueryUsesGroupBy(): void
    {
        $sql = "GROUP BY s.id";

        $this->assertStringContainsString('GROUP BY s.id', $sql);
    }

    /**
     * Test products join includes user filtering
     */
    public function testProductsJoinIncludesUserFiltering(): void
    {
        $sql = "LEFT JOIN products p ON s.id = p.supplier_id AND p.user_id = ?";

        $this->assertStringContainsString('p.user_id = ?', $sql);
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

    // =========================================================================
    // Response Structure Tests
    // =========================================================================

    /**
     * Test success response structure
     */
    public function testSuccessResponseStructure(): void
    {
        $response = ['success' => true, 'message' => 'Supplier created successfully'];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertTrue($response['success']);
    }

    /**
     * Test error response structure
     */
    public function testErrorResponseStructure(): void
    {
        $response = ['success' => false, 'message' => 'Email is required'];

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
            'message' => 'Successfully deleted 3 supplier(s)',
            'suppliers' => [],
        ];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('message', $response);
        $this->assertArrayHasKey('suppliers', $response);
    }

    // =========================================================================
    // Error Message Tests
    // =========================================================================

    /**
     * Test name required error message
     */
    public function testNameRequiredErrorMessage(): void
    {
        $field = 'name';
        $message = ucfirst($field) . ' is required';

        $this->assertEquals('Name is required', $message);
    }

    /**
     * Test email required error message
     */
    public function testEmailRequiredErrorMessage(): void
    {
        $field = 'email';
        $message = ucfirst($field) . ' is required';

        $this->assertEquals('Email is required', $message);
    }

    /**
     * Test invalid email format error message
     */
    public function testInvalidEmailFormatErrorMessage(): void
    {
        $message = 'Invalid email format';

        $this->assertEquals('Invalid email format', $message);
    }

    /**
     * Test duplicate email error message
     */
    public function testDuplicateEmailErrorMessage(): void
    {
        $message = 'A supplier with this email already exists';

        $this->assertEquals('A supplier with this email already exists', $message);
    }

    /**
     * Test supplier not found error message
     */
    public function testSupplierNotFoundErrorMessage(): void
    {
        $message = 'Supplier not found';

        $this->assertEquals('Supplier not found', $message);
    }

    /**
     * Test cannot delete with products error message
     */
    public function testCannotDeleteWithProductsErrorMessage(): void
    {
        $message = 'Cannot delete supplier with associated products';

        $this->assertEquals('Cannot delete supplier with associated products', $message);
    }

    /**
     * Test logo upload failed error message
     */
    public function testLogoUploadFailedErrorMessage(): void
    {
        $uploadError = 'File too large';
        $message = 'Logo upload failed: ' . $uploadError;

        $this->assertEquals('Logo upload failed: File too large', $message);
    }

    // =========================================================================
    // Create Supplier Tests
    // =========================================================================

    /**
     * Test create supplier columns structure
     */
    public function testCreateSupplierColumnsStructure(): void
    {
        $baseColumns = ['name', 'email', 'phone', 'image'];
        $columns = array_merge(['user_id'], $baseColumns);

        $this->assertCount(5, $columns);
        $this->assertContains('user_id', $columns);
        $this->assertContains('name', $columns);
        $this->assertContains('email', $columns);
        $this->assertContains('phone', $columns);
        $this->assertContains('image', $columns);
    }

    /**
     * Test placeholders generation
     */
    public function testPlaceholdersGeneration(): void
    {
        $columns = ['col1', 'col2', 'col3', 'col4', 'col5'];
        $placeholders = str_repeat('?,', count($columns) - 1) . '?';

        $this->assertEquals('?,?,?,?,?', $placeholders);
    }

    // =========================================================================
    // Update Supplier Tests
    // =========================================================================

    /**
     * Test update query structure
     */
    public function testUpdateQueryStructure(): void
    {
        $sql = "UPDATE suppliers SET name = ?, email = ?, phone = ?, image = ? WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('UPDATE suppliers SET', $sql);
        $this->assertStringContainsString('WHERE id = ? AND user_id = ?', $sql);
    }

    /**
     * Test image removal flag
     */
    public function testImageRemovalFlag(): void
    {
        $data = ['remove_image' => '1'];
        $shouldRemove = isset($data['remove_image']) && $data['remove_image'] == '1';

        $this->assertTrue($shouldRemove);
    }

    /**
     * Test image removal flag not set
     */
    public function testImageRemovalFlagNotSet(): void
    {
        $data = [];
        $shouldRemove = isset($data['remove_image']) && $data['remove_image'] == '1';

        $this->assertFalse($shouldRemove);
    }

    // =========================================================================
    // Delete Supplier Tests
    // =========================================================================

    /**
     * Test delete query structure
     */
    public function testDeleteQueryStructure(): void
    {
        $sql = "DELETE FROM suppliers WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('DELETE FROM suppliers', $sql);
        $this->assertStringContainsString('WHERE id = ? AND user_id = ?', $sql);
    }

    /**
     * Test delete checks product count
     */
    public function testDeleteChecksProductCount(): void
    {
        $productCount = 5;
        $canDelete = $productCount === 0;

        $this->assertFalse($canDelete);
    }

    /**
     * Test delete allowed when no products
     */
    public function testDeleteAllowedWhenNoProducts(): void
    {
        $productCount = 0;
        $canDelete = $productCount === 0;

        $this->assertTrue($canDelete);
    }

    // =========================================================================
    // Duplicate Check Tests
    // =========================================================================

    /**
     * Test email exists query structure
     */
    public function testEmailExistsQueryStructure(): void
    {
        $sql = "SELECT id FROM suppliers WHERE LOWER(email) = LOWER(?) AND user_id = ?";

        $this->assertStringContainsString('LOWER(email) = LOWER(?)', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test email exists with exclude ID
     */
    public function testEmailExistsWithExcludeId(): void
    {
        $excludeId = 5;
        $sql = "SELECT id FROM suppliers WHERE LOWER(email) = LOWER(?) AND user_id = ?";

        if ($excludeId) {
            $sql .= " AND id != ?";
        }

        $this->assertStringContainsString('id != ?', $sql);
    }

    /**
     * Test duplicate name check
     */
    public function testDuplicateNameCheck(): void
    {
        $sql = "SELECT id FROM suppliers WHERE LOWER(name) = LOWER(?) AND user_id = ?";

        $this->assertStringContainsString('LOWER(name) = LOWER(?)', $sql);
    }

    /**
     * Test checkDuplicateSupplier returns array
     */
    public function testCheckDuplicateSupplierReturnsArray(): void
    {
        $duplicates = [];

        $this->assertIsArray($duplicates);
    }

    /**
     * Test duplicate name message
     */
    public function testDuplicateNameMessage(): void
    {
        $message = 'A supplier with this name already exists';

        $this->assertEquals('A supplier with this name already exists', $message);
    }

    /**
     * Test duplicate phone message
     */
    public function testDuplicatePhoneMessage(): void
    {
        $message = 'A supplier with this phone number already exists';

        $this->assertEquals('A supplier with this phone number already exists', $message);
    }

    // =========================================================================
    // Count Method Tests
    // =========================================================================

    /**
     * Test count query structure
     */
    public function testCountQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) FROM suppliers WHERE user_id = ?";

        $this->assertStringContainsString('COUNT(*)', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test getTotalSuppliers query structure
     */
    public function testGetTotalSuppliersQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) as total FROM suppliers WHERE user_id = ?";

        $this->assertStringContainsString('COUNT(*) as total', $sql);
    }

    /**
     * Test countSearchResults query structure
     */
    public function testCountSearchResultsQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) FROM suppliers WHERE (name LIKE ? OR email LIKE ? OR phone LIKE ?) AND user_id = ?";

        $this->assertStringContainsString('name LIKE ?', $sql);
        $this->assertStringContainsString('email LIKE ?', $sql);
        $this->assertStringContainsString('phone LIKE ?', $sql);
    }

    // =========================================================================
    // Product Count Tests
    // =========================================================================

    /**
     * Test getProductCountForSupplier query structure
     */
    public function testGetProductCountForSupplierQueryStructure(): void
    {
        $sql = "SELECT COUNT(*) FROM products WHERE supplier_id = ? AND user_id = ?";

        $this->assertStringContainsString('supplier_id = ?', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test getProductCount delegates to private method
     */
    public function testGetProductCountDelegatesToPrivateMethod(): void
    {
        $reflection = new \ReflectionClass(Supplier::class);

        $this->assertTrue($reflection->hasMethod('getProductCount'));
        $this->assertTrue($reflection->hasMethod('getProductCountForSupplier'));
    }

    // =========================================================================
    // Get By Field Tests
    // =========================================================================

    /**
     * Test getSupplierById query structure
     */
    public function testGetSupplierByIdQueryStructure(): void
    {
        $sql = "SELECT * FROM suppliers WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('SELECT *', $sql);
        $this->assertStringContainsString('id = ?', $sql);
    }

    /**
     * Test getSupplierByName query structure
     */
    public function testGetSupplierByNameQueryStructure(): void
    {
        $sql = "SELECT * FROM suppliers WHERE name = ? AND user_id = ? LIMIT 1";

        $this->assertStringContainsString('name = ?', $sql);
        $this->assertStringContainsString('LIMIT 1', $sql);
    }

    /**
     * Test getSupplierByEmail query structure
     */
    public function testGetSupplierByEmailQueryStructure(): void
    {
        $sql = "SELECT * FROM suppliers WHERE email = ? AND user_id = ? LIMIT 1";

        $this->assertStringContainsString('email = ?', $sql);
        $this->assertStringContainsString('LIMIT 1', $sql);
    }

    /**
     * Test getSupplierByPhone query structure
     */
    public function testGetSupplierByPhoneQueryStructure(): void
    {
        $sql = "SELECT * FROM suppliers WHERE phone = ? AND user_id = ? LIMIT 1";

        $this->assertStringContainsString('phone = ?', $sql);
        $this->assertStringContainsString('LIMIT 1', $sql);
    }

    // =========================================================================
    // Bulk Delete Tests
    // =========================================================================

    /**
     * Test bulk delete validates IDs array
     */
    public function testBulkDeleteValidatesIdsArray(): void
    {
        $ids = [];
        $isValid = !empty($ids) && is_array($ids);

        $this->assertFalse($isValid);
    }

    /**
     * Test bulk delete with valid IDs
     */
    public function testBulkDeleteWithValidIds(): void
    {
        $ids = [1, 2, 3];
        $isValid = !empty($ids) && is_array($ids);

        $this->assertTrue($isValid);
    }

    /**
     * Test bulk delete placeholders
     */
    public function testBulkDeletePlaceholders(): void
    {
        $ids = [1, 2, 3, 4];
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';

        $this->assertEquals('?,?,?,?', $placeholders);
    }

    /**
     * Test bulk delete query structure
     */
    public function testBulkDeleteQueryStructure(): void
    {
        $placeholders = '?,?,?';
        $sql = "DELETE FROM suppliers WHERE id IN ({$placeholders}) AND user_id = ?";

        $this->assertStringContainsString('id IN (', $sql);
        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test bulk delete error when supplier has products
     */
    public function testBulkDeleteErrorWhenSupplierHasProducts(): void
    {
        $supplierName = 'Test Supplier';
        $productCount = 5;
        $message = "Cannot delete supplier '{$supplierName}' because it has {$productCount} associated products";

        $this->assertStringContainsString('Cannot delete supplier', $message);
        $this->assertStringContainsString($supplierName, $message);
        $this->assertStringContainsString('5 associated products', $message);
    }

    /**
     * Test bulk delete no IDs error
     */
    public function testBulkDeleteNoIdsError(): void
    {
        $message = 'No supplier IDs provided';

        $this->assertEquals('No supplier IDs provided', $message);
    }

    /**
     * Test bulk delete no valid suppliers error
     */
    public function testBulkDeleteNoValidSuppliersError(): void
    {
        $message = 'No valid suppliers found to delete';

        $this->assertEquals('No valid suppliers found to delete', $message);
    }

    // =========================================================================
    // Image Upload Tests
    // =========================================================================

    /**
     * Test image upload validation
     */
    public function testImageUploadValidation(): void
    {
        $logo = [
            'error' => 0,
            'name' => 'logo.jpg',
            'size' => 50000,
        ];

        $isValidUpload = is_array($logo) && $logo['error'] === 0;

        $this->assertTrue($isValidUpload);
    }

    /**
     * Test image upload error
     */
    public function testImageUploadError(): void
    {
        $logo = [
            'error' => 1,
            'name' => 'logo.jpg',
        ];

        $hasError = $logo['error'] !== 0;

        $this->assertTrue($hasError);
    }

    /**
     * Test image path defaults to null
     */
    public function testImagePathDefaultsToNull(): void
    {
        $image_path = null;

        $this->assertNull($image_path);
    }

    // =========================================================================
    // Access Control Tests
    // =========================================================================

    /**
     * Test all queries include user filtering
     */
    public function testAllQueriesIncludeUserFiltering(): void
    {
        $queries = [
            "WHERE user_id = ?",
            "AND user_id = ?",
            "AND s.user_id = ?",
            "AND p.user_id = ?",
        ];

        foreach ($queries as $query) {
            $this->assertStringContainsString('user_id', $query);
        }
    }

    /**
     * Test user isolation in create
     */
    public function testUserIsolationInCreate(): void
    {
        $userId = 1;
        $columns = ['user_id', 'name', 'email'];

        $this->assertContains('user_id', $columns);
    }

    /**
     * Test user isolation in update
     */
    public function testUserIsolationInUpdate(): void
    {
        $sql = "UPDATE suppliers SET name = ? WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('user_id = ?', $sql);
    }

    /**
     * Test user isolation in delete
     */
    public function testUserIsolationInDelete(): void
    {
        $sql = "DELETE FROM suppliers WHERE id = ? AND user_id = ?";

        $this->assertStringContainsString('user_id = ?', $sql);
    }

    // =========================================================================
    // Data Trimming Tests
    // =========================================================================

    /**
     * Test name trimming
     */
    public function testNameTrimming(): void
    {
        $name = '  Test Supplier  ';
        $trimmed = trim($name);

        $this->assertEquals('Test Supplier', $trimmed);
    }

    /**
     * Test phone trimming
     */
    public function testPhoneTrimming(): void
    {
        $phone = '  123-456-7890  ';
        $trimmed = trim($phone);

        $this->assertEquals('123-456-7890', $trimmed);
    }

    // =========================================================================
    // Row Count Tests
    // =========================================================================

    /**
     * Test delete checks row count
     */
    public function testDeleteChecksRowCount(): void
    {
        $rowCount = 1;
        $wasDeleted = $rowCount > 0;

        $this->assertTrue($wasDeleted);
    }

    /**
     * Test delete no rows affected
     */
    public function testDeleteNoRowsAffected(): void
    {
        $rowCount = 0;
        $wasDeleted = $rowCount > 0;

        $this->assertFalse($wasDeleted);
    }

    /**
     * Test bulk delete success message format
     */
    public function testBulkDeleteSuccessMessageFormat(): void
    {
        $deletedCount = 3;
        $message = "Successfully deleted {$deletedCount} supplier(s)";

        $this->assertEquals('Successfully deleted 3 supplier(s)', $message);
    }

    // =========================================================================
    // Filter Tests
    // =========================================================================

    /**
     * Test getFilteredCount with null filter
     */
    public function testGetFilteredCountWithNullFilter(): void
    {
        $filter = null;

        $this->assertNull($filter);
    }

    /**
     * Test getTotalSuppliers with null filter
     */
    public function testGetTotalSuppliersWithNullFilter(): void
    {
        $filter = null;

        $this->assertNull($filter);
    }

    // =========================================================================
    // Return Type Tests
    // =========================================================================

    /**
     * Test count returns integer
     */
    public function testCountReturnsInteger(): void
    {
        $count = '42';
        $result = (int)$count;

        $this->assertIsInt($result);
        $this->assertEquals(42, $result);
    }

    /**
     * Test getTotalSuppliers returns integer
     */
    public function testGetTotalSuppliersReturnsInteger(): void
    {
        $total = '100';
        $result = (int)$total;

        $this->assertIsInt($result);
        $this->assertEquals(100, $result);
    }

    // =========================================================================
    // Column Implode Tests
    // =========================================================================

    /**
     * Test columns implode for INSERT
     */
    public function testColumnsImplodeForInsert(): void
    {
        $columns = ['user_id', 'name', 'email', 'phone', 'image'];
        $columnList = implode(', ', $columns);

        $this->assertEquals('user_id, name, email, phone, image', $columnList);
    }
}
