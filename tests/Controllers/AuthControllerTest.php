<?php

namespace Tests\Controllers;

use PHPUnit\Framework\TestCase;
use App\Controllers\AuthController;

/**
 * Unit tests for AuthController class
 *
 * These tests focus on static utility methods that can be tested without database dependencies.
 * Tests cover session management, authentication state, and user data retrieval.
 */
class AuthControllerTest extends TestCase
{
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

        // Clear session data before each test
        $_SESSION = [];
        $_POST = [];
        $_GET = [];
        $_SERVER = [];
        $_COOKIE = [];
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
        $_COOKIE = [];
    }

    // =========================================================================
    // isLoggedIn() Tests
    // =========================================================================

    /**
     * Test isLoggedIn returns false when session is empty
     */
    public function testIsLoggedInReturnsFalseWhenSessionEmpty(): void
    {
        $_SESSION = [];
        $this->assertFalse(AuthController::isLoggedIn());
    }

    /**
     * Test isLoggedIn returns false when user_id is not set
     */
    public function testIsLoggedInReturnsFalseWhenUserIdNotSet(): void
    {
        $_SESSION['email'] = 'test@example.com';
        $this->assertFalse(AuthController::isLoggedIn());
    }

    /**
     * Test isLoggedIn returns false when user_id is null
     */
    public function testIsLoggedInReturnsFalseWhenUserIdNull(): void
    {
        $_SESSION['user_id'] = null;
        $this->assertFalse(AuthController::isLoggedIn());
    }

    /**
     * Test isLoggedIn returns false when user_id is empty string
     */
    public function testIsLoggedInReturnsFalseWhenUserIdEmpty(): void
    {
        $_SESSION['user_id'] = '';
        $this->assertFalse(AuthController::isLoggedIn());
    }

    /**
     * Test isLoggedIn returns false when user_id is zero
     */
    public function testIsLoggedInReturnsFalseWhenUserIdZero(): void
    {
        $_SESSION['user_id'] = 0;
        $this->assertFalse(AuthController::isLoggedIn());
    }

    /**
     * Test isLoggedIn returns true when user_id is set and valid
     */
    public function testIsLoggedInReturnsTrueWhenUserIdValid(): void
    {
        $_SESSION['user_id'] = 123;
        $this->assertTrue(AuthController::isLoggedIn());
    }

    /**
     * Test isLoggedIn returns true with string user_id
     */
    public function testIsLoggedInReturnsTrueWithStringUserId(): void
    {
        $_SESSION['user_id'] = '456';
        $this->assertTrue(AuthController::isLoggedIn());
    }

    // =========================================================================
    // getCurrentUserId() Tests
    // =========================================================================

    /**
     * Test getCurrentUserId returns null when not logged in
     */
    public function testGetCurrentUserIdReturnsNullWhenNotLoggedIn(): void
    {
        $_SESSION = [];
        $this->assertNull(AuthController::getCurrentUserId());
    }

    /**
     * Test getCurrentUserId returns null when user_id not set
     */
    public function testGetCurrentUserIdReturnsNullWhenUserIdNotSet(): void
    {
        $_SESSION['email'] = 'test@example.com';
        $this->assertNull(AuthController::getCurrentUserId());
    }

    /**
     * Test getCurrentUserId returns user ID when logged in
     */
    public function testGetCurrentUserIdReturnsIdWhenLoggedIn(): void
    {
        $_SESSION['user_id'] = 789;
        $this->assertEquals(789, AuthController::getCurrentUserId());
    }

    /**
     * Test getCurrentUserId returns correct ID for different users
     */
    public function testGetCurrentUserIdReturnsCorrectIdForDifferentUsers(): void
    {
        // First user
        $_SESSION['user_id'] = 100;
        $this->assertEquals(100, AuthController::getCurrentUserId());

        // Change to different user
        $_SESSION['user_id'] = 200;
        $this->assertEquals(200, AuthController::getCurrentUserId());
    }

    // =========================================================================
    // getCurrentUser() Tests
    // =========================================================================

    /**
     * Test getCurrentUser returns null when not logged in
     */
    public function testGetCurrentUserReturnsNullWhenNotLoggedIn(): void
    {
        $_SESSION = [];
        $this->assertNull(AuthController::getCurrentUser());
    }

    /**
     * Test getCurrentUser returns null when user_id is empty
     */
    public function testGetCurrentUserReturnsNullWhenUserIdEmpty(): void
    {
        $_SESSION['user_id'] = null;
        $this->assertNull(AuthController::getCurrentUser());
    }

    /**
     * Test getCurrentUser returns user data when logged in
     */
    public function testGetCurrentUserReturnsUserDataWhenLoggedIn(): void
    {
        $_SESSION['user_id'] = 123;
        $_SESSION['email'] = 'test@example.com';
        $_SESSION['first_name'] = 'John';
        $_SESSION['last_name'] = 'Doe';
        $_SESSION['user_database'] = 'test_db';
        $_SESSION['created_at'] = '2024-01-01 00:00:00';
        $_SESSION['oauth_provider'] = null;
        $_SESSION['auth_method'] = 'password';

        $user = AuthController::getCurrentUser();

        $this->assertIsArray($user);
        $this->assertEquals(123, $user['user_id']);
        $this->assertEquals('test@example.com', $user['email']);
        $this->assertEquals('John', $user['first_name']);
        $this->assertEquals('Doe', $user['last_name']);
        $this->assertEquals('test_db', $user['user_database']);
        $this->assertEquals('2024-01-01 00:00:00', $user['created_at']);
        $this->assertNull($user['oauth_provider']);
        $this->assertEquals('password', $user['auth_method']);
    }

    /**
     * Test getCurrentUser returns data with OAuth provider
     */
    public function testGetCurrentUserReturnsDataWithOAuthProvider(): void
    {
        $_SESSION['user_id'] = 456;
        $_SESSION['email'] = 'oauth@example.com';
        $_SESSION['first_name'] = 'Jane';
        $_SESSION['last_name'] = 'Smith';
        $_SESSION['oauth_provider'] = 'google';
        $_SESSION['auth_method'] = 'oauth';

        $user = AuthController::getCurrentUser();

        $this->assertIsArray($user);
        $this->assertEquals('google', $user['oauth_provider']);
        $this->assertEquals('oauth', $user['auth_method']);
    }

    /**
     * Test getCurrentUser handles missing optional fields
     */
    public function testGetCurrentUserHandlesMissingOptionalFields(): void
    {
        $_SESSION['user_id'] = 789;
        $_SESSION['email'] = 'minimal@example.com';
        // Don't set optional fields

        $user = AuthController::getCurrentUser();

        $this->assertIsArray($user);
        $this->assertEquals(789, $user['user_id']);
        $this->assertEquals('minimal@example.com', $user['email']);
        $this->assertNull($user['first_name']);
        $this->assertNull($user['last_name']);
        $this->assertNull($user['user_database']);
    }

    /**
     * Test getCurrentUser derives auth_method from oauth_provider
     */
    public function testGetCurrentUserDerivesAuthMethodFromOAuthProvider(): void
    {
        $_SESSION['user_id'] = 999;
        $_SESSION['email'] = 'facebook@example.com';
        $_SESSION['oauth_provider'] = 'facebook';
        // Don't set auth_method explicitly

        $user = AuthController::getCurrentUser();

        $this->assertEquals('oauth', $user['auth_method']);
    }

    /**
     * Test getCurrentUser defaults to password auth when no oauth_provider
     */
    public function testGetCurrentUserDefaultsToPasswordAuth(): void
    {
        $_SESSION['user_id'] = 888;
        $_SESSION['email'] = 'regular@example.com';
        // Don't set oauth_provider or auth_method

        $user = AuthController::getCurrentUser();

        $this->assertEquals('password', $user['auth_method']);
    }

    /**
     * Test getCurrentUser returns all expected keys
     */
    public function testGetCurrentUserReturnsAllExpectedKeys(): void
    {
        $_SESSION['user_id'] = 555;
        $_SESSION['email'] = 'complete@example.com';
        $_SESSION['first_name'] = 'Complete';
        $_SESSION['last_name'] = 'User';
        $_SESSION['user_database'] = 'complete_db';
        $_SESSION['created_at'] = '2024-12-24 00:00:00';
        $_SESSION['oauth_provider'] = 'google';
        $_SESSION['auth_method'] = 'oauth';

        $user = AuthController::getCurrentUser();

        $expectedKeys = [
            'user_id',
            'first_name',
            'last_name',
            'email',
            'user_database',
            'created_at',
            'oauth_provider',
            'auth_method'
        ];

        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $user, "Missing key: {$key}");
        }
    }

    // =========================================================================
    // checkRememberMe() Tests
    // =========================================================================

    /**
     * Test checkRememberMe returns false when no cookie exists
     */
    public function testCheckRememberMeReturnsFalseWhenNoCookie(): void
    {
        $_SESSION = [];
        $_COOKIE = [];

        $result = AuthController::checkRememberMe();

        $this->assertFalse($result);
    }

    /**
     * Test checkRememberMe returns false when already logged in
     */
    public function testCheckRememberMeReturnsFalseWhenAlreadyLoggedIn(): void
    {
        $_SESSION['user_id'] = 123;
        $_COOKIE['remember_me_token'] = 'test_token';

        $result = AuthController::checkRememberMe();

        $this->assertFalse($result);
    }

    /**
     * Test checkRememberMe skips processing when logged in
     */
    public function testCheckRememberMeSkipsWhenUserLoggedIn(): void
    {
        $_SESSION['user_id'] = 999;
        $_SESSION['email'] = 'existing@example.com';
        $_COOKIE['remember_me_token'] = 'some_token';

        $result = AuthController::checkRememberMe();

        // Should return false and not modify existing session
        $this->assertFalse($result);
        $this->assertEquals(999, $_SESSION['user_id']);
        $this->assertEquals('existing@example.com', $_SESSION['email']);
    }

    // =========================================================================
    // Integration Tests - Multiple Methods
    // =========================================================================

    /**
     * Test authentication flow: not logged in -> log in -> check status
     */
    public function testAuthenticationFlowComplete(): void
    {
        // Initially not logged in
        $this->assertFalse(AuthController::isLoggedIn());
        $this->assertNull(AuthController::getCurrentUser());
        $this->assertNull(AuthController::getCurrentUserId());

        // Simulate login
        $_SESSION['user_id'] = 100;
        $_SESSION['email'] = 'flow@example.com';
        $_SESSION['first_name'] = 'Flow';
        $_SESSION['last_name'] = 'Test';
        $_SESSION['auth_method'] = 'password';

        // Now logged in
        $this->assertTrue(AuthController::isLoggedIn());
        $this->assertEquals(100, AuthController::getCurrentUserId());

        $user = AuthController::getCurrentUser();
        $this->assertIsArray($user);
        $this->assertEquals(100, $user['user_id']);
        $this->assertEquals('flow@example.com', $user['email']);
    }

    /**
     * Test session data persistence across multiple getCurrentUser calls
     */
    public function testSessionDataPersistsAcrossMultipleCalls(): void
    {
        $_SESSION['user_id'] = 777;
        $_SESSION['email'] = 'persist@example.com';
        $_SESSION['first_name'] = 'Persist';

        $user1 = AuthController::getCurrentUser();
        $user2 = AuthController::getCurrentUser();

        $this->assertEquals($user1, $user2);
        $this->assertEquals(777, $user1['user_id']);
        $this->assertEquals('persist@example.com', $user1['email']);
    }
}
