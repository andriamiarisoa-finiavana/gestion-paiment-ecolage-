<?php
/** Accès base de données (PDO / MySQL-MariaDB). */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (DB_DSN !== '') {
            $pdo = new PDO(DB_DSN, null, null, $options);
        } else {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
            $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, $options);
        }
    }
    return $pdo;
}

function db_driver(): string
{
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME);
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params) === $params ? $params : $params);
    return $st;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function q_val(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function q_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        $table,
        implode(', ', $cols),
        implode(', ', array_fill(0, count($cols), '?'))
    );
    q($sql, array_values($data));
    return (int) db()->lastInsertId();
}

function q_update(string $table, array $data, string $where, array $whereParams): void
{
    $sets = implode(', ', array_map(fn($c) => "$c = ?", array_keys($data)));
    q("UPDATE $table SET $sets WHERE $where", array_merge(array_values($data), $whereParams));
}

function db_transaction(callable $fn)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Ajoute uniquement les colonnes optionnelles de cette version (identique à la version Python).
 * Aucun changement n'est effectué si la colonne existe déjà.
 */
function ensure_compatibility_updates(): void
{
    if (db_driver() !== 'mysql') {
        return;
    }
    try {
        $tables = array_map('strtolower', q_all('SHOW TABLES') ? array_map(fn($r) => array_values($r)[0], q_all('SHOW TABLES')) : []);
        $cols = function (string $t): array {
            return array_map(fn($r) => $r['Field'], q_all("SHOW COLUMNS FROM `$t`"));
        };
        if (in_array('etudiant', $tables, true)) {
            $c = $cols('etudiant');
            if (!in_array('adresse', $c, true)) db()->exec('ALTER TABLE etudiant ADD COLUMN adresse VARCHAR(255) NULL');
            if (!in_array('photo', $c, true)) db()->exec('ALTER TABLE etudiant ADD COLUMN photo VARCHAR(255) NULL');
        }
        if (in_array('inscription', $tables, true)) {
            if (!in_array('code_classe', $cols('inscription'), true)) {
                db()->exec('ALTER TABLE inscription ADD COLUMN code_classe VARCHAR(20) NULL AFTER niveau_id');
            }
        }
        if (in_array('paiement', $tables, true)) {
            $c = $cols('paiement');
            if (!in_array('droit_inscription', $c, true)) db()->exec('ALTER TABLE paiement ADD COLUMN droit_inscription DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER montant_total');
            if (!in_array('frais_generaux', $c, true)) db()->exec('ALTER TABLE paiement ADD COLUMN frais_generaux DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER droit_inscription');
        }
    } catch (Throwable $e) {
        error_log('Mise à niveau optionnelle non appliquée : ' . $e->getMessage());
    }
}
