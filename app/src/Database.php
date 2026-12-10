<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

/**
 * Thin wrapper around PDO (pdo_sqlsrv) that only runs stored procedures.
 * The application's SQL login has EXECUTE permission only, so raw table
 * queries would be rejected by SQL Server anyway.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $c = Config::database();
            $dsn = sprintf(
                'sqlsrv:Server=%s,%d;Database=%s;Encrypt=%s;TrustServerCertificate=%s;LoginTimeout=10',
                $c['host'],
                $c['port'],
                $c['name'],
                $c['encrypt'] ? 'yes' : 'no',
                $c['trustCert'] ? 'yes' : 'no'
            );
            // Retry briefly: right after SQL Server starts, the database can
            // still be recovering for a few seconds.
            for ($attempt = 1; ; $attempt++) {
                try {
                    self::$pdo = new PDO($dsn, $c['user'], $c['password'], [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE => true,
                    ]);
                    break;
                } catch (PDOException $e) {
                    if ($attempt < 3) {
                        usleep(700000);
                        continue;
                    }
                    error_log('Database connection failed: ' . $e->getMessage());
                    throw new DbException('The database is not reachable. Check that the database container is running.', 0, false, $e);
                }
            }
        }
        return self::$pdo;
    }

    /**
     * Executes a stored procedure and returns every result set.
     *
     * @param string $procedure e.g. "dbo.usp_Item_List"
     * @param array<string, scalar|null> $params parameter name (without @) => value
     * @return list<list<array<string, mixed>>>
     */
    public static function call(string $procedure, array $params = []): array
    {
        if (!preg_match('/^dbo\.usp_[A-Za-z]+(_[A-Za-z]+)*$/', $procedure)) {
            throw new \InvalidArgumentException("Invalid procedure name: {$procedure}");
        }

        $assignments = [];
        foreach (array_keys($params) as $name) {
            if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', (string) $name)) {
                throw new \InvalidArgumentException("Invalid parameter name: {$name}");
            }
            $assignments[] = "@{$name} = :{$name}";
        }
        $sql = 'SET NOCOUNT ON; EXEC ' . $procedure . ($assignments ? ' ' . implode(', ', $assignments) : '');

        try {
            $stmt = self::connection()->prepare($sql);
            foreach ($params as $name => $value) {
                if (is_bool($value)) {
                    $stmt->bindValue(':' . $name, $value ? 1 : 0, PDO::PARAM_INT);
                } elseif (is_int($value)) {
                    $stmt->bindValue(':' . $name, $value, PDO::PARAM_INT);
                } elseif ($value === null) {
                    $stmt->bindValue(':' . $name, null, PDO::PARAM_NULL);
                } else {
                    $stmt->bindValue(':' . $name, (string) $value, PDO::PARAM_STR);
                }
            }
            $stmt->execute();

            $sets = [];
            do {
                if ($stmt->columnCount() > 0) {
                    $sets[] = $stmt->fetchAll();
                }
            } while ($stmt->nextRowset());
            $stmt->closeCursor();
            return $sets;
        } catch (PDOException $e) {
            throw DbException::fromPdo($e, $procedure);
        }
    }

    /** First result set. */
    public static function rows(string $procedure, array $params = []): array
    {
        return self::call($procedure, $params)[0] ?? [];
    }

    /** First row of the first result set, or null. */
    public static function row(string $procedure, array $params = []): ?array
    {
        return self::rows($procedure, $params)[0] ?? null;
    }
}
