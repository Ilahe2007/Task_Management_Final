<?php

// One row of PRIORITY. Rank 1 = most important.
class Priority
{
    private static ?array $cache = null;

    public function __construct(
        public readonly string $id,
        public readonly int $rank
    ) {}

    public function label(): string
    {
        return ucfirst($this->id);
    }

    // all priorities keyed by id, most important first
    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            $rows = Database::connection()
                ->query('SELECT PriorityID, PriorityRank FROM PRIORITY ORDER BY PriorityRank')
                ->fetchAll();
            foreach ($rows as $row) {
                self::$cache[$row['PriorityID']] = new Priority($row['PriorityID'], (int) $row['PriorityRank']);
            }
        }
        return self::$cache;
    }

    public static function exists(string $id): bool
    {
        return isset(self::all()[$id]);
    }

    public static function get(string $id): Priority
    {
        return self::all()[$id] ?? new Priority($id, 99);
    }
}
