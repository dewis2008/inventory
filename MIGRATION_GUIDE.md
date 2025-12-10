# Migration Guide: Multi-Database to Single Shared Database

## Overview

This guide explains how to migrate your inventory system from the old **multi-database architecture** (one database per user) to the new **single shared database architecture** with user_id filtering and WHERE clause enforcement.

## Why Migrate?

### Benefits of Single Database:
- **Simplified Management**: One database instead of hundreds/thousands
- **Better Performance**: Reduced connection overhead
- **Easier Backups**: Single database to backup and restore
- **Cross-User Analytics**: Ability to run reports across all users (with proper permissions)
- **Reduced Costs**: Lower database hosting requirements
- **Easier Maintenance**: Schema updates happen once, not per database

### Security Features:
- **QueryGuard**: Automatically enforces WHERE clauses with user_id filtering
- **Query Validation**: Blocks queries that don't include proper user filtering
- **Data Isolation**: Users can only see their own data
- **Transparent Security**: Security enforced at connection level, not in application code

## Architecture Comparison

### OLD: Multi-Database Architecture
```
inventory_users (master)
  └── users table

user_abc123_db (User 1's database)
  ├── products
  ├── categories
  ├── suppliers
  └── ...

user_def456_db (User 2's database)
  ├── products
  ├── categories
  ├── suppliers
  └── ...
```

### NEW: Single Shared Database
```
inventory_shared
  ├── users
  ├── products (with user_id column)
  ├── categories (with user_id column)
  ├── suppliers (with user_id column)
  └── ... (all tables have user_id)
```

## Migration Steps

### Step 1: Backup Your Data

**CRITICAL**: Backup all databases before proceeding!

```bash
# Backup all databases
mysqldump -u root --all-databases > backup_all_databases.sql

# Or backup individual databases
mysqldump -u root inventory_users > backup_users.sql
mysqldump -u root user_abc123_db > backup_user1.sql
# ... repeat for each user database
```

### Step 2: Test QueryGuard

Run the test script to verify QueryGuard is working:

```bash
php test_query_guard.php
```

Expected output:
```
✓ PASS: SELECT without WHERE clause (should BLOCK)
✓ PASS: SELECT with WHERE user_id (should ALLOW)
✓ PASS: UPDATE without WHERE clause (should BLOCK)
...
🎉 All tests passed! QueryGuard is working correctly.
```

### Step 3: Run Migration Script

Execute the migration script:

```bash
php migration_to_single_db.php
```

The script will:
1. Create the new `inventory_shared` database
2. Create all tables with `user_id` columns
3. Migrate data from each user's database
4. Add `user_id` to all migrated records
5. Optionally drop old databases

**Interactive Prompts**:
- "Do you want to proceed with the migration? (yes/no)": Type `yes`
- "Do you want to DROP old user databases after migration? (yes/no)":
  - Type `no` initially (keep old databases as backup)
  - After verifying migration, run again with `yes`

### Step 4: Verify Migration

Check the migration log:
```bash
cat migration_log_YYYY-MM-DD_HH-MM-SS.txt
```

Verify data in new database:
```sql
-- Connect to new database
USE inventory_shared;

-- Check user count
SELECT COUNT(*) FROM users;

-- Check products per user
SELECT user_id, COUNT(*) as product_count
FROM products
GROUP BY user_id;

-- Verify a sample product
SELECT * FROM products WHERE user_id = 1 LIMIT 5;
```

### Step 5: Switch to New System

Edit `config/database.php`:

```php
// Change this line from:
define('USE_SINGLE_DATABASE', false);

// To:
define('USE_SINGLE_DATABASE', true);
```

### Step 6: Test Your Application

1. **Test Login**: Ensure users can log in
2. **Test Product Listing**: Verify users see only their products
3. **Test CRUD Operations**: Create, read, update, delete products
4. **Test Search**: Search functionality works correctly
5. **Test WooCommerce Sync**: If applicable

### Step 7: Monitor for Errors

Check logs for any QueryGuard violations:

```bash
tail -f /Applications/XAMPP/xamppfiles/logs/php_error_log
```

If you see errors like:
```
SECURITY: Query must filter by user_id in WHERE clause
```

This means some code is missing proper user filtering. Fix the query.

### Step 8: Clean Up (Optional)

After 1-2 weeks of successful operation:

1. Drop old user databases:
```bash
php migration_to_single_db.php
# Answer "yes" to drop old databases
```

2. Remove old database manager:
```bash
# Optionally rename/archive old files
mv config/user_database.php config/user_database.php.old
```

## QueryGuard Security

### How It Works

QueryGuard wraps PDO connections and validates all queries before execution:

1. **INSERT queries**: Always allowed (user_id is set in the INSERT)
2. **SELECT/UPDATE/DELETE**: Must include WHERE clause with user_id
3. **Exempt tables**: `users`, `password_reset_codes`, `remember_me_tokens` don't require user_id

### Example Queries

#### ✅ ALLOWED Queries
```php
// Simple SELECT with user_id
$stmt = $conn->prepare("SELECT * FROM products WHERE user_id = ?");
$stmt->execute([$userId]);

// UPDATE with user_id
$stmt = $conn->prepare("UPDATE products SET stock = ? WHERE user_id = ? AND id = ?");
$stmt->execute([100, $userId, $productId]);

// DELETE with user_id
$stmt = $conn->prepare("DELETE FROM products WHERE user_id = ? AND id = ?");
$stmt->execute([$userId, $productId]);

// Complex JOIN with user_id
$stmt = $conn->prepare("
  SELECT p.*, c.name as category_name
  FROM products p
  LEFT JOIN categories c ON p.category_id = c.id
  WHERE p.user_id = ?
");
$stmt->execute([$userId]);

// INSERT (no WHERE needed)
$stmt = $conn->prepare("INSERT INTO products (user_id, name, sku) VALUES (?, ?, ?)");
$stmt->execute([$userId, 'Product Name', 'SKU123']);
```

#### ❌ BLOCKED Queries
```php
// No WHERE clause
$stmt = $conn->prepare("SELECT * FROM products");
// ❌ SECURITY: Query must include WHERE clause

// WHERE clause but no user_id
$stmt = $conn->prepare("SELECT * FROM products WHERE status = 'active'");
// ❌ SECURITY: Query must filter by user_id

// UPDATE without user_id
$stmt = $conn->prepare("UPDATE products SET stock = 100 WHERE id = ?");
// ❌ SECURITY: Query must filter by user_id
```

## Updating Existing Code

### Pattern 1: Simple Queries

**Before** (multi-database):
```php
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
```

**After** (single database):
```php
$stmt = $conn->prepare("SELECT * FROM products WHERE user_id = ? AND id = ?");
$stmt->execute([$userId, $id]);
```

### Pattern 2: INSERT Queries

**Before**:
```php
$stmt = $conn->prepare("INSERT INTO products (name, sku, price) VALUES (?, ?, ?)");
$stmt->execute([$name, $sku, $price]);
```

**After**:
```php
$stmt = $conn->prepare("INSERT INTO products (user_id, name, sku, price) VALUES (?, ?, ?, ?)");
$stmt->execute([$userId, $name, $sku, $price]);
```

### Pattern 3: Complex Queries

**Before**:
```php
$stmt = $conn->prepare("
  SELECT p.*, c.name as category_name
  FROM products p
  LEFT JOIN categories c ON p.category_id = c.id
  WHERE p.status = ?
");
$stmt->execute([$status]);
```

**After**:
```php
$stmt = $conn->prepare("
  SELECT p.*, c.name as category_name
  FROM products p
  LEFT JOIN categories c ON p.category_id = c.id
  WHERE p.user_id = ? AND p.status = ?
");
$stmt->execute([$userId, $status]);
```

## Session Changes

### OLD System
```php
$_SESSION['user_id']        // User ID
$_SESSION['user_database']  // User's database name
$_SESSION['username']       // Username
```

### NEW System
```php
$_SESSION['user_id']        // User ID (used for filtering)
// $_SESSION['user_database'] is NO LONGER NEEDED
$_SESSION['username']       // Username
```

Update your login handler to remove `$_SESSION['user_database']`:

```php
// Old login code
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_database'] = $user['database_name']; // REMOVE THIS

// New login code
$_SESSION['user_id'] = $user['id'];
```

## Rollback Plan

If something goes wrong, you can rollback:

### Immediate Rollback (Before Dropping Old Databases)

1. Change `config/database.php`:
```php
define('USE_SINGLE_DATABASE', false); // Switch back to old system
```

2. Your old databases are still intact, application will work normally

### Full Rollback (After Dropping Old Databases)

1. Stop the application
2. Restore from backup:
```bash
mysql -u root < backup_all_databases.sql
```
3. Change `config/database.php`:
```php
define('USE_SINGLE_DATABASE', false);
```
4. Restart application

## Troubleshooting

### Error: "Query must include WHERE clause"

**Cause**: Query on user data table without WHERE clause

**Fix**: Add WHERE clause with user_id:
```php
// Before
SELECT * FROM products

// After
SELECT * FROM products WHERE user_id = ?
```

### Error: "Query must filter by user_id"

**Cause**: WHERE clause exists but doesn't include user_id

**Fix**: Add user_id to WHERE clause:
```php
// Before
SELECT * FROM products WHERE status = 'active'

// After
SELECT * FROM products WHERE user_id = ? AND status = 'active'
```

### Users Can See Other Users' Data

**Cause**: QueryGuard not active or WHERE clause bypassed

**Check**:
1. Verify `USE_SINGLE_DATABASE = true` in config/database.php
2. Check query includes user_id in WHERE clause
3. Verify correct user_id is passed in execute()

### Migration Failed for Some Users

**Check**: Review migration log file
```bash
cat migration_log_YYYY-MM-DD_HH-MM-SS.txt
```

**Fix**: Manually migrate failed users or fix issues and re-run migration

## Performance Considerations

### Indexing

The new schema includes indexes on `user_id` for all tables:

```sql
INDEX idx_user_id (user_id)
```

### Query Optimization

Always include user_id as the first condition in WHERE clauses:

```sql
-- Good (indexed)
WHERE user_id = ? AND status = 'active'

-- Less optimal
WHERE status = 'active' AND user_id = ?
```

### Connection Pooling

With a single database, consider implementing connection pooling for better performance.

## Support

If you encounter issues:

1. Check the migration log file
2. Run the test script: `php test_query_guard.php`
3. Review error logs
4. Check QueryGuard source code for debugging

## Summary Checklist

- [ ] Backup all databases
- [ ] Test QueryGuard with test script
- [ ] Run migration script
- [ ] Verify migration log
- [ ] Check data in new database
- [ ] Switch USE_SINGLE_DATABASE to true
- [ ] Test application thoroughly
- [ ] Monitor for errors
- [ ] Update any custom queries
- [ ] Remove user_database from session handling
- [ ] After 1-2 weeks: drop old databases
- [ ] Update documentation
- [ ] Train team on new architecture

## Files Created

1. **config/QueryGuard.php**: Security layer enforcing WHERE clauses
2. **config/user_database_single.php**: Single database manager
3. **config/database.php**: Updated to support both systems
4. **migration_to_single_db.php**: Migration script
5. **test_query_guard.php**: Test suite for QueryGuard
6. **MIGRATION_GUIDE.md**: This documentation

---

**Last Updated**: 2025-12-10
**Version**: 1.0
