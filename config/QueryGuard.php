<?php

/**
 * QueryGuard - Enforces user_id WHERE clauses on all queries
 *
 * This class wraps PDO and ensures that all SELECT, UPDATE, DELETE queries
 * include a WHERE clause filtering by user_id to prevent data leakage
 * between users in a shared database environment.
 */
class QueryGuard extends PDO
{
    private $userId;
    private $realPdo;
    private $exemptTables = ['users', 'password_reset_codes', 'remember_me_tokens', 'currencies', 'login_attempts'];

    /**
     * @param PDO $pdo The real PDO connection
     * @param int $userId The current user's ID
     */
    public function __construct(PDO $pdo, $userId)
    {
        $this->realPdo = $pdo;
        $this->userId = $userId;
    }

    /**
     * Intercept prepare() calls to validate queries
     */
    #[\ReturnTypeWillChange]
    public function prepare(string $query, array $options = [])
    {
        $this->validateQuery($query);
        return new GuardedPDOStatement($this->realPdo->prepare($query, $options), $this->userId, $query);
    }

    /**
     * Intercept exec() calls to validate queries
     */
    public function exec(string $query): int|false
    {
        $this->validateQuery($query);
        return $this->realPdo->exec($query);
    }

    /**
     * Intercept query() calls to validate queries
     */
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): \PDOStatement|false
    {
        $this->validateQuery($query);
        return $this->realPdo->query($query, $fetchMode, ...$fetchModeArgs);
    }

    /**
     * Validate that a query includes proper WHERE clause for user_id
     *
     * @param string $query The SQL query to validate
     * @throws Exception if query is unsafe
     */
    private function validateQuery($query)
    {
        // Normalize query for analysis
        $normalizedQuery = preg_replace('/\s+/', ' ', strtoupper(trim($query)));

        // Extract the query type
        $queryType = $this->getQueryType($normalizedQuery);

        // Skip validation for certain query types
        if (in_array($queryType, ['INSERT', 'CREATE', 'ALTER', 'DROP', 'SHOW', 'DESCRIBE', 'SET'])) {
            return;
        }

        // Extract table names from query
        $tables = $this->extractTables($normalizedQuery, $queryType);

        // Check if any table requires user_id filtering
        $requiresUserFilter = false;
        foreach ($tables as $table) {
            if (!in_array($table, $this->exemptTables)) {
                $requiresUserFilter = true;
                break;
            }
        }

        if (!$requiresUserFilter) {
            return; // All tables are exempt
        }

        // For SELECT, UPDATE, DELETE - ensure WHERE clause exists
        if (in_array($queryType, ['SELECT', 'UPDATE', 'DELETE'])) {
            if (!$this->hasWhereClause($normalizedQuery)) {
                throw new Exception(
                    "SECURITY: Query on user data must include WHERE clause. Query: " .
                        substr($query, 0, 100) . "..."
                );
            }

            // Check if WHERE clause includes user_id
            if (!$this->hasUserIdInWhere($normalizedQuery)) {
                throw new Exception(
                    "SECURITY: Query must filter by user_id in WHERE clause. Query: " .
                        substr($query, 0, 100) . "..."
                );
            }
        }
    }

    /**
     * Get the query type (SELECT, INSERT, UPDATE, etc.)
     */
    private function getQueryType($normalizedQuery)
    {
        if (preg_match('/^(SELECT|INSERT|UPDATE|DELETE|CREATE|ALTER|DROP|SHOW|DESCRIBE|SET|TRUNCATE)/', $normalizedQuery, $matches)) {
            return $matches[1];
        }
        return 'UNKNOWN';
    }

    /**
     * Extract table names from query
     */
    private function extractTables($normalizedQuery, $queryType)
    {
        $tables = [];

        switch ($queryType) {
            case 'SELECT':
                // Match FROM clause and JOINs
                if (preg_match_all('/FROM\s+([a-zA-Z0-9_]+)|JOIN\s+([a-zA-Z0-9_]+)/i', $normalizedQuery, $matches)) {
                    $tables = array_merge($matches[1], $matches[2]);
                    $tables = array_filter($tables);
                    $tables = array_map('strtolower', $tables);
                }
                break;

            case 'UPDATE':
                // Match UPDATE table
                if (preg_match('/UPDATE\s+([a-zA-Z0-9_]+)/i', $normalizedQuery, $matches)) {
                    $tables[] = strtolower($matches[1]);
                }
                break;

            case 'DELETE':
                // Match DELETE FROM table
                if (preg_match('/DELETE\s+FROM\s+([a-zA-Z0-9_]+)/i', $normalizedQuery, $matches)) {
                    $tables[] = strtolower($matches[1]);
                }
                break;
        }

        return array_unique($tables);
    }

    /**
     * Check if query has WHERE clause
     */
    private function hasWhereClause($normalizedQuery)
    {
        return stripos($normalizedQuery, 'WHERE') !== false;
    }

    /**
     * Check if WHERE clause includes user_id
     */
    private function hasUserIdInWhere($normalizedQuery)
    {
        // Look for user_id in WHERE clause (with or without table alias)
        // Matches: user_id, p.user_id, products.user_id, etc.
        return preg_match('/WHERE.*?([a-zA-Z0-9_]*\.)?USER_ID/i', $normalizedQuery) === 1;
    }

    /**
     * Get the user ID for this connection
     */
    public function getUserId()
    {
        return $this->userId;
    }

    /**
     * Pass through all other PDO methods to the real connection
     */
    public function __call($method, $arguments)
    {
        return call_user_func_array([$this->realPdo, $method], $arguments);
    }

    /**
     * Get PDO attribute
     */
    public function getAttribute(int $attribute): mixed
    {
        return $this->realPdo->getAttribute($attribute);
    }

    /**
     * Set PDO attribute
     */
    public function setAttribute(int $attribute, mixed $value): bool
    {
        return $this->realPdo->setAttribute($attribute, $value);
    }

    /**
     * Begin transaction
     */
    public function beginTransaction(): bool
    {
        return $this->realPdo->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit(): bool
    {
        return $this->realPdo->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollBack(): bool
    {
        return $this->realPdo->rollBack();
    }

    /**
     * Get last insert ID
     */
    public function lastInsertId(?string $name = null): string|false
    {
        return $this->realPdo->lastInsertId($name);
    }

    /**
     * Check if in transaction
     */
    public function inTransaction(): bool
    {
        return $this->realPdo->inTransaction();
    }
}

/**
 * GuardedPDOStatement - Wraps PDOStatement to maintain security context
 */
class GuardedPDOStatement
{
    private $realStatement;
    private $userId;
    private $query;

    public function __construct($statement, $userId, $query)
    {
        $this->realStatement = $statement;
        $this->userId = $userId;
        $this->query = $query;
    }

    /**
     * Pass through all PDOStatement methods
     */
    public function __call($method, $arguments)
    {
        return call_user_func_array([$this->realStatement, $method], $arguments);
    }

    /**
     * Wrap execute to ensure it's called properly
     */
    public function execute($params = null)
    {
        return $this->realStatement->execute($params);
    }

    /**
     * Bind value
     */
    public function bindValue($parameter, $value, $data_type = PDO::PARAM_STR)
    {
        return $this->realStatement->bindValue($parameter, $value, $data_type);
    }

    /**
     * Bind param
     */
    public function bindParam($parameter, &$variable, $data_type = PDO::PARAM_STR, $length = 0, $driver_options = null)
    {
        // Only pass length and driver_options if they are explicitly set
        if ($length > 0 && $driver_options !== null) {
            return $this->realStatement->bindParam($parameter, $variable, $data_type, $length, $driver_options);
        } elseif ($length > 0) {
            return $this->realStatement->bindParam($parameter, $variable, $data_type, $length);
        } else {
            return $this->realStatement->bindParam($parameter, $variable, $data_type);
        }
    }

    /**
     * Fetch
     */
    public function fetch($fetch_style = null, $cursor_orientation = PDO::FETCH_ORI_NEXT, $cursor_offset = 0)
    {
        if ($fetch_style === null) {
            return $this->realStatement->fetch();
        }
        return $this->realStatement->fetch($fetch_style, $cursor_orientation, $cursor_offset);
    }

    /**
     * Fetch all
     */
    public function fetchAll($fetch_style = null, ...$args)
    {
        if ($fetch_style === null) {
            return $this->realStatement->fetchAll();
        }
        return $this->realStatement->fetchAll($fetch_style, ...$args);
    }

    /**
     * Fetch column
     */
    public function fetchColumn($column_number = 0)
    {
        return $this->realStatement->fetchColumn($column_number);
    }

    /**
     * Row count
     */
    public function rowCount()
    {
        return $this->realStatement->rowCount();
    }
}
