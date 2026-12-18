<?php

// One row of CATEGORY. Many-to-many with TASK through TO_BELONG_TO.
class Category
{
    public const NAME_MAX = 30;

    // colours the user can pick for a category (I checked them for colour blindness, pink first because why not)
    public const COLORS = [
        '#ee7fac' => 'Pink',
        '#257de0' => 'Blue',
        '#f47230' => 'Orange',
        '#00b894' => 'Aqua',
        '#f2a600' => 'Yellow',
        '#008a17' => 'Green',
        '#6a4ce2' => 'Violet',
        '#ec4647' => 'Red',
    ];

    public function __construct(
        public ?int $id,
        public string $name,
        public string $color = '#ee7fac',
        public int $taskCount = 0
    ) {}

    private static function fromRow(array $row): Category
    {
        return new Category((int) $row['CategoryID'], $row['CategoryName'], $row['Color'], (int) ($row['TaskCount'] ?? 0));
    }

    // all categories, array keyed by id
    public static function all(): array
    {
        $rows = Database::connection()
            ->query('SELECT CategoryID, CategoryName, Color FROM CATEGORY ORDER BY CategoryName')
            ->fetchAll();
        $list = [];
        foreach ($rows as $row) {
            $list[(int) $row['CategoryID']] = self::fromRow($row);
        }
        return $list;
    }

    // categories + how many tasks each one has. LEFT JOIN so an empty category still shows 0
    public static function allWithCounts(): array
    {
        $rows = Database::connection()->query('
            SELECT c.CategoryID, c.CategoryName, c.Color, COUNT(b.TaskID) AS TaskCount
              FROM CATEGORY c
              LEFT JOIN TO_BELONG_TO b ON b.CategoryID = c.CategoryID
             GROUP BY c.CategoryID, c.CategoryName, c.Color
             ORDER BY c.CategoryName
        ')->fetchAll();
        return array_map(fn($row) => self::fromRow($row), $rows);
    }

    public static function find(int $id): ?Category
    {
        $stmt = Database::connection()->prepare('
            SELECT c.CategoryID, c.CategoryName, c.Color,
                   (SELECT COUNT(*) FROM TO_BELONG_TO b WHERE b.CategoryID = c.CategoryID) AS TaskCount
              FROM CATEGORY c WHERE c.CategoryID = ?
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    // drops ids that are not in the table (someone could edit the checkboxes in dev tools)
    public static function filterExisting(array $ids): array
    {
        $valid = array_keys(self::all());
        return array_values(array_unique(array_intersect(array_map('intval', $ids), $valid)));
    }

    public function validate(): array
    {
        $errors = [];
        if ($this->name === '') {
            $errors[] = 'The category name is required.';
        } elseif (mb_strlen($this->name) > self::NAME_MAX) {
            $errors[] = 'A category name can be at most ' . self::NAME_MAX . ' characters.';
        } else {
            $stmt = Database::connection()->prepare(
                'SELECT COUNT(*) FROM CATEGORY WHERE CategoryName = ? AND CategoryID <> ?'
            );
            $stmt->execute([$this->name, $this->id ?? 0]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'A category called "' . $this->name . '" already exists.';
            }
        }
        if (!array_key_exists($this->color, self::COLORS)) {
            $errors[] = 'Choose one of the colours.';
        }
        return $errors;
    }

    public function save(): void
    {
        $db = Database::connection();
        if ($this->id === null) {
            $db->prepare('INSERT INTO CATEGORY (CategoryName, Color) VALUES (?, ?)')
               ->execute([$this->name, $this->color]);
            $this->id = (int) $db->lastInsertId();
        } else {
            $db->prepare('UPDATE CATEGORY SET CategoryName = ?, Color = ? WHERE CategoryID = ?')
               ->execute([$this->name, $this->color, $this->id]);
        }
    }

    // rule from the brief: you can't delete a category while tasks still use it
    public function delete(): ?string
    {
        if ($this->taskCount > 0) {
            return 'Move the ' . plural($this->taskCount, 'task') . ' out of "' . $this->name . '" before deleting it.';
        }
        Database::connection()->prepare('DELETE FROM CATEGORY WHERE CategoryID = ?')->execute([$this->id]);
        return null;
    }
}
