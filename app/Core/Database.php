<?php
namespace App\Core;

require_once __DIR__ . '/../Config/config.php';

use InvalidArgumentException;
use PDO;
use PDOException;
use PDOStatement;

class Database
{
    private PDO $conn;

    public function __construct()
    {
        try {
            $this->conn = new PDO(
                "mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USERNAME,
                DB_PASSWORD,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            // Log the real reason, never show host/user details to the visitor.
            error_log("Database connection error: " . $e->getMessage());
            http_response_code(500);
            exit("Database connection error.");
        }
    }

    /**
     * Execute an SQL query.
     *
     * @param string $sql The SQL statement.
     * @param array $params Parameters for the prepared statement.
     * @return PDOStatement The executed statement.
     * @throws PDOException When the query fails.
     */
    public function execute(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new PDOException("Query Error: " . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    /**
     * Retrieve records from a database table.
     *
     * @param string $table Table name.
     * @param string $columns Comma-separated column names to select (default: "*").
     * @param string $condition WHERE clause with "?" placeholders (default: none).
     * @param array $params Values for the placeholders in the condition.
     * @return array The result set.
     */
    public function select(string $table, string $columns = "*", string $condition = "", array $params = []): array
    {
        return $this->execute(
            "SELECT " . $this->columnList($columns) . " FROM " . $this->identifier($table)
                . ($condition ? " WHERE $condition" : ""),
            $params
        )->fetchAll();
    }

    /**
     * Insert a new record into a table.
     *
     * @param string $table Table name.
     * @param array $data Associative array of column => value.
     * @return string The last inserted ID.
     */
    public function insert(string $table, array $data): string
    {
        if (!$data) {
            throw new InvalidArgumentException("Insert data must not be empty.");
        }

        $keys = implode(', ', array_map(fn($k) => $this->identifier($k), array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $this->execute(
            "INSERT INTO " . $this->identifier($table) . " ($keys) VALUES ($placeholders)",
            array_values($data)
        );
        return $this->conn->lastInsertId();
    }

    /**
     * Update existing records in a table.
     *
     * @param string $table Table name.
     * @param array $data Associative array of columns and values to update.
     * @param string $condition WHERE clause with "?" placeholders.
     * @param array $params Values for the placeholders in the condition.
     * @return int Number of affected rows.
     */
    public function update(string $table, array $data, string $condition, array $params = []): int
    {
        if (!$data) {
            throw new InvalidArgumentException("Update data must not be empty.");
        }

        $set = implode(", ", array_map(fn($k) => $this->identifier($k) . " = ?", array_keys($data)));
        return $this->execute(
            "UPDATE " . $this->identifier($table) . " SET $set WHERE $condition",
            array_merge(array_values($data), $params)
        )->rowCount();
    }

    /**
     * Delete records from a table.
     *
     * @param string $table Table name.
     * @param string $condition WHERE clause with "?" placeholders.
     * @param array $params Values for the placeholders in the condition.
     * @return int Number of deleted rows.
     */
    public function delete(string $table, string $condition, array $params = []): int
    {
        return $this->execute(
            "DELETE FROM " . $this->identifier($table) . " WHERE $condition",
            $params
        )->rowCount();
    }

    /**
     * Count the number of records in a table.
     *
     * @param string $table Table name.
     * @param string $condition Optional WHERE clause with "?" placeholders.
     * @param array $params Values for the placeholders in the condition.
     * @return int The count of matching records.
     */
    public function count(string $table, string $condition = "", array $params = []): int
    {
        return (int) $this->execute(
            "SELECT COUNT(*) AS total FROM " . $this->identifier($table)
                . ($condition ? " WHERE $condition" : ""),
            $params
        )->fetch()['total'];
    }

    /**
     * Generate a CSRF token and store it in the session.
     *
     * @return string The generated CSRF token.
     */
    public function generate_csrf_token(): string
    {
        return $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    /**
     * Check a submitted CSRF token against the one in the session.
     *
     * @param mixed $token The token sent with the request.
     * @return bool True when the token matches.
     */
    public function verify_csrf_token($token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    // ============================== //
    //        TRANSACTION METHODS     //
    // ============================== //

    public function beginTransaction(): void
    {
        $this->conn->beginTransaction();
    }

    public function commit(): void
    {
        $this->conn->commit();
    }

    public function rollback(): void
    {
        $this->conn->rollBack();
    }

    // ============================== //
    //            HELPERS             //
    // ============================== //

    /**
     * Validate and quote a table or column name ("name" or "table.name").
     * Values are always bound as parameters; only names are inlined, so they must be plain identifiers.
     */
    private function identifier(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $name)) {
            throw new InvalidArgumentException("Invalid identifier: $name");
        }

        return implode('.', array_map(fn($part) => "`$part`", explode('.', $name)));
    }

    /**
     * Validate a column list such as "*", "id, name" or "users.email".
     */
    private function columnList(string $columns): string
    {
        $columns = trim($columns);
        if ($columns === '*') {
            return '*';
        }

        return implode(', ', array_map(fn($column) => $this->identifier(trim($column)), explode(',', $columns)));
    }
}
