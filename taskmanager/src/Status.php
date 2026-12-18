<?php

// One row of STATUS, in the order of the workflow. "closed" = completed or cancelled.
class Status
{
    public const PENDING     = 'pending';
    public const IN_PROGRESS = 'in progress';
    public const COMPLETED   = 'completed';
    public const CANCELLED   = 'cancelled';

    private static ?array $cache = null;

    public function __construct(
        public readonly string $id,
        public readonly int $order,
        public readonly bool $closed
    ) {}

    public function label(): string
    {
        return ucfirst($this->id);
    }

    // "in progress" -> "in-progress", for CSS classes
    public function slug(): string
    {
        return str_replace(' ', '-', $this->id);
    }

    // all statuses keyed by id
    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            $rows = Database::connection()
                ->query('SELECT StatusID, StatusOrder, IsClosed FROM STATUS ORDER BY StatusOrder')
                ->fetchAll();
            foreach ($rows as $row) {
                self::$cache[$row['StatusID']] = new Status($row['StatusID'], (int) $row['StatusOrder'], (bool) $row['IsClosed']);
            }
        }
        return self::$cache;
    }

    public static function exists(string $id): bool
    {
        return isset(self::all()[$id]);
    }

    public static function get(string $id): Status
    {
        return self::all()[$id] ?? new Status($id, 99, false);
    }
}
