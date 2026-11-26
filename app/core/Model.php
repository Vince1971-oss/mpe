<?php

abstract class Model
{
    protected string $table;
    protected bool $soft = true;
    protected string $select = 't.*';
    protected string $joins = '';
    protected string $defaultOrder = 't.id DESC';

    public function table(): string
    {
        return $this->table;
    }

    public function isSoft(): bool
    {
        return $this->soft;
    }

    protected function base(string $where, bool $trashed = false): string
    {
        $conds = [];
        if ($this->soft) {
            $conds[] = $trashed ? 't.deleted_at IS NOT NULL' : 't.deleted_at IS NULL';
        }
        if ($where !== '') {
            $conds[] = "($where)";
        }
        return "FROM {$this->table} t {$this->joins}" . ($conds ? ' WHERE ' . implode(' AND ', $conds) : '');
    }

    public function find($id, bool $withTrashed = false): ?array
    {
        $sql = "SELECT {$this->select} FROM {$this->table} t {$this->joins} WHERE t.id = ?";
        if ($this->soft && !$withTrashed) {
            $sql .= ' AND t.deleted_at IS NULL';
        }
        return Database::one($sql, [$id]);
    }

    public function all(string $where = '', array $params = [], ?string $order = null, ?int $limit = null): array
    {
        $sql = "SELECT {$this->select} " . $this->base($where) . ' ORDER BY ' . ($order ?? $this->defaultOrder);
        if ($limit) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        return Database::all($sql, $params);
    }

    public function paginate(string $where, array $params, int $page, ?string $order = null, ?int $per = null): array
    {
        $per = $per ?? CONFIG['app']['per_page'];
        $page = max(1, $page);
        $total = (int) Database::value('SELECT COUNT(*) ' . $this->base($where), $params);
        $pages = max(1, (int) ceil($total / $per));
        $page = min($page, $pages);
        $sql = "SELECT {$this->select} " . $this->base($where) . ' ORDER BY ' . ($order ?? $this->defaultOrder)
            . ' LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per);
        return ['rows' => Database::all($sql, $params), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function count(string $where = '', array $params = []): int
    {
        return (int) Database::value('SELECT COUNT(*) ' . $this->base($where), $params);
    }

    public function trashed(): array
    {
        return Database::all("SELECT {$this->select} " . $this->base('', true) . ' ORDER BY t.deleted_at DESC');
    }

    public function insert(array $data): int
    {
        $cols = array_keys($data);
        $sql = "INSERT INTO {$this->table} (" . implode(',', array_map(fn($c) => "`$c`", $cols)) . ') VALUES ('
            . implode(',', array_fill(0, count($cols), '?')) . ')';
        Database::query($sql, array_values($data));
        return (int) Database::pdo()->lastInsertId();
    }

    public function update($id, array $data): void
    {
        if (!$data) {
            return;
        }
        $set = implode(',', array_map(fn($c) => "`$c` = ?", array_keys($data)));
        Database::query("UPDATE {$this->table} SET $set WHERE id = ?", [...array_values($data), $id]);
    }

    public function delete($id): void
    {
        if ($this->soft) {
            Database::query("UPDATE {$this->table} SET deleted_at = NOW() WHERE id = ?", [$id]);
        } else {
            $this->purge($id);
        }
    }

    public function restore($id): void
    {
        Database::query("UPDATE {$this->table} SET deleted_at = NULL WHERE id = ?", [$id]);
    }

    public function purge($id): void
    {
        Database::query("DELETE FROM {$this->table} WHERE id = ?", [$id]);
    }

    /** id => label, for select boxes. */
    public function options(string $labelSql, string $where = '', array $params = [], string $order = '2'): array
    {
        $sql = "SELECT t.id, $labelSql AS label " . $this->base($where) . " ORDER BY $order";
        $out = [];
        foreach (Database::all($sql, $params) as $r) {
            $out[$r['id']] = $r['label'];
        }
        return $out;
    }
}
