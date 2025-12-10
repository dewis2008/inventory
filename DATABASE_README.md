# Single Shared Database with QueryGuard

## Overview

Your inventory system now uses a **single shared database** where all users' data is stored together. Data is separated by `user_id` columns, and **QueryGuard** automatically enforces WHERE clauses to prevent data leakage between users.

## Setup

### First Time Setup

Run the setup script to create the database:

```bash
php setup_database.php
```

This creates:
- Database: `inventory_shared`
- All tables with `user_id` columns
- Proper indexes and foreign keys

## How It Works

### 1. Single Database Structure

```
inventory_shared
├── users (no user_id - contains all user accounts)
├── categories (with user_id)
├── suppliers (with user_id)
├── products (with user_id)
├── stock_movements (with user_id)
├── activity_log (with user_id)
├── woocommerce_apis (with user_id)
└── settings (with user_id)
```

### 2. QueryGuard Security

QueryGuard wraps all database connections and validates queries:

**✅ ALLOWED:**
```php
// SELECT with WHERE user_id
SELECT * FROM products WHERE user_id = ? AND status = 'active'

// UPDATE with WHERE user_id
UPDATE products SET stock = ? WHERE user_id = ? AND id = ?

// DELETE with WHERE user_id
DELETE FROM products WHERE user_id = ? AND id = ?

// INSERT (always allowed)
INSERT INTO products (user_id, name, sku, price) VALUES (?, ?, ?, ?)
```

**❌ BLOCKED:**
```php
// No WHERE clause
SELECT * FROM products

// WHERE without user_id
SELECT * FROM products WHERE status = 'active'

// UPDATE without user_id
UPDATE products SET stock = 100 WHERE id = ?
```

### 3. Database Configuration

**config/database.php** provides three functions:

```php
// Get user's protected connection (with QueryGuard)
$conn = getConnection();

// Get unprotected connection (for auth operations only)
$conn = getMasterConnection();

// Get database manager instance
$manager = getDatabaseManager();
```

## Writing Queries

### Pattern 1: SELECT Queries

Always include `user_id` in WHERE clause:

```php
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM products WHERE user_id = ?");
$stmt->execute([$userId]);
```

### Pattern 2: INSERT Queries

Always include `user_id` in the INSERT:

```php
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("INSERT INTO products (user_id, name, sku, price) VALUES (?, ?, ?, ?)");
$stmt->execute([$userId, $name, $sku, $price]);
```

### Pattern 3: UPDATE Queries

Include `user_id` in WHERE clause:

```php
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("UPDATE products SET stock = ? WHERE user_id = ? AND id = ?");
$stmt->execute([$newStock, $userId, $productId]);
```

### Pattern 4: DELETE Queries

Include `user_id` in WHERE clause:

```php
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("DELETE FROM products WHERE user_id = ? AND id = ?");
$stmt->execute([$userId, $productId]);
```

### Pattern 5: JOIN Queries

Apply `user_id` filter to main table:

```php
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("
  SELECT p.*, c.name as category_name, s.name as supplier_name
  FROM products p
  LEFT JOIN categories c ON p.category_id = c.id
  LEFT JOIN suppliers s ON p.supplier_id = s.id
  WHERE p.user_id = ?
");
$stmt->execute([$userId]);
```

## Testing QueryGuard

Run the test script to verify security:

```bash
php test_query_guard.php
```

Expected output:
```
✓ PASS: SELECT without WHERE clause (should BLOCK)
✓ PASS: SELECT with WHERE user_id (should ALLOW)
...
🎉 All tests passed! QueryGuard is working correctly.
```

## Key Files

| File | Purpose |
|------|---------|
| `config/QueryGuard.php` | Security layer that enforces WHERE clauses |
| `config/user_database.php` | Database manager (SingleDatabaseManager) |
| `config/database.php` | Connection functions |
| `setup_database.php` | Initial database setup script |
| `test_query_guard.php` | Security test suite |

## Database Schema

### Users Table (No user_id)
```sql
CREATE TABLE users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(50) UNIQUE NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  first_name VARCHAR(50),
  last_name VARCHAR(50),
  status ENUM('active', 'inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  -- ... other fields
);
```

### Data Tables (With user_id)
```sql
CREATE TABLE products (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  name VARCHAR(50) NOT NULL,
  sku VARCHAR(16) NOT NULL,
  price DECIMAL(10,2) DEFAULT 0.00,
  stock INT DEFAULT 0,
  -- ... other fields
  UNIQUE KEY unique_sku_per_user (user_id, sku),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_id (user_id)
);
```

All data tables follow this pattern with `user_id` column.

## Session Management

Store only `user_id` in session:

```php
// Login
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];

// No need for 'user_database' anymore!
```

## Troubleshooting

### Error: "Query must include WHERE clause"

**Fix**: Add WHERE clause with user_id:
```php
// Wrong
SELECT * FROM products

// Correct
SELECT * FROM products WHERE user_id = ?
```

### Error: "Query must filter by user_id"

**Fix**: Add user_id to WHERE clause:
```php
// Wrong
SELECT * FROM products WHERE status = 'active'

// Correct
SELECT * FROM products WHERE user_id = ? AND status = 'active'
```

### Users Can See Other Users' Data

**Check**:
1. Query includes `user_id` in WHERE clause
2. Correct `user_id` value is passed in execute()
3. QueryGuard is active (connection from getConnection())

## Security Notes

- QueryGuard prevents **ALL** queries without proper user_id filtering
- `users`, `password_reset_codes`, and `remember_me_tokens` tables are exempt (don't require user_id)
- INSERT queries are always allowed (user_id must be in the INSERT values)
- Security is enforced at the connection level, transparent to application code

## Benefits

✅ **Simplified Management**: One database instead of many
✅ **Better Performance**: Reduced connection overhead
✅ **Easier Backups**: Single database to backup
✅ **Automatic Security**: QueryGuard enforces data separation
✅ **Cost Effective**: Lower hosting requirements

---

**Database**: `inventory_shared`
**Security**: QueryGuard enforced WHERE clauses
**Setup**: Run `php setup_database.php`
**Test**: Run `php test_query_guard.php`
