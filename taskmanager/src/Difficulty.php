<?php

// One row of DIFFICULTY, 0 = very easy ... 4 = very hard
class Difficulty
{
    private static ?array $cache = null;

    public function __construct(
        public readonly int $level,
        public readonly string $label
    ) {}

    // all levels keyed by their number
    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            $rows = Database::connection()
                ->query('SELECT DifficultyID, DifficultyLabel FROM DIFFICULTY ORDER BY DifficultyID')
                ->fetchAll();
            foreach ($rows as $row) {
                self::$cache[(int) $row['DifficultyID']] = new Difficulty((int) $row['DifficultyID'], $row['DifficultyLabel']);
            }
        }
        return self::$cache;
    }

    public static function exists(int $level): bool
    {
        return isset(self::all()[$level]);
    }

    public static function get(int $level): Difficulty
    {
        return self::all()[$level] ?? new Difficulty($level, 'Level ' . $level);
    }
}
