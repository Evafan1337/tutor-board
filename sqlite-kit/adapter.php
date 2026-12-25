<?php

// Заглушка: те же вызовы mysqli_*, данные в файле SQLite.

class TutorSqliteConnection
{
    public function __construct(public PDO $pdo)
    {
    }
}

class TutorSqliteException extends RuntimeException
{
}

final class TutorSqliteStatement
{
    public array $bound = [];
    public string $types = '';
    public string $error = '';

    public function __construct(public PDOStatement $pdo)
    {
    }
}

final class TutorSqliteResult
{
    public int $index = 0;

    public function __construct(public array $rows)
    {
    }
}

function sqlite_pdo(TutorSqliteConnection $link): PDO
{
    return $link->pdo;
}

function sqlite_rewrite_sql(string $sql): string
{
    if (!preg_match('/^\s*INSERT\s+INTO\s+(\w+)\s+SET\s+(.+)$/is', $sql, $match)) {
        return $sql;
    }
    $columns = [];
    $values = [];
    foreach (preg_split('/\s*,\s*/', trim($match[2])) as $part) {
        if (!preg_match('/^(\w+)\s*=\s*(\?)$/', trim($part), $item)) {
            return $sql;
        }
        $columns[] = $item[1];
        $values[] = $item[2];
    }
    return 'INSERT INTO ' . $match[1] . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ')';
}

function sqlite_result_from_statement(PDOStatement $statement): TutorSqliteResult|false
{
    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
    return $rows === false ? false : new TutorSqliteResult($rows);
}

function tutor_sqlite_report(int $level): bool
{
    return true;
}

function tutor_sqlite_set_charset(TutorSqliteConnection $link, string $charset): bool
{
    return true;
}

function tutor_sqlite_error(TutorSqliteConnection $link): string
{
    return sqlite_pdo($link)->errorInfo()[2] ?? '';
}

function tutor_sqlite_insert_id(TutorSqliteConnection $link): int
{
    return (int) sqlite_pdo($link)->lastInsertId();
}

function tutor_sqlite_query(TutorSqliteConnection $link, string $sql)
{
    $result = sqlite_pdo($link)->query(sqlite_rewrite_sql($sql));
    if ($result === false) {
        return false;
    }
    if ($result->columnCount() === 0) {
        return true;
    }
    return sqlite_result_from_statement($result);
}

function tutor_sqlite_prepare(TutorSqliteConnection $link, string $sql)
{
    $statement = sqlite_pdo($link)->prepare(sqlite_rewrite_sql($sql));
    return $statement === false ? false : new TutorSqliteStatement($statement);
}

function tutor_sqlite_stmt_bind_param(TutorSqliteStatement $stmt, string $types, mixed &...$vars): bool
{
    $stmt->types = $types;
    $stmt->bound = $vars;
    return true;
}

function tutor_sqlite_stmt_execute(TutorSqliteStatement $stmt): bool
{
    $values = [];
    foreach ($stmt->bound as $index => $value) {
        $values[] = ($stmt->types[$index] ?? 's') === 'i' ? (int) $value : $value;
    }
    try {
        $ok = $stmt->pdo->execute($values);
        if ($ok === false) {
            $stmt->error = $stmt->pdo->errorInfo()[2] ?? '';
            return false;
        }
        $stmt->error = '';
        return true;
    } catch (PDOException $exception) {
        $stmt->error = $exception->getMessage();
        return false;
    }
}

function tutor_sqlite_stmt_get_result(TutorSqliteStatement $stmt): TutorSqliteResult|false
{
    return sqlite_result_from_statement($stmt->pdo);
}

function tutor_sqlite_stmt_error(TutorSqliteStatement $stmt): string
{
    return $stmt->error;
}

function tutor_sqlite_stmt_close(TutorSqliteStatement $stmt): bool
{
    return true;
}

function tutor_sqlite_fetch_assoc(TutorSqliteResult|false|null $result): ?array
{
    if (!$result instanceof TutorSqliteResult) {
        return null;
    }
    if (!isset($result->rows[$result->index])) {
        return null;
    }
    return $result->rows[$result->index++];
}

function tutor_sqlite_num_rows(TutorSqliteResult $result): int
{
    return count($result->rows);
}
