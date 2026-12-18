<?php

// One row of TAG. Many-to-many with TASK through TASK_TAG.
class Tag
{
    public const NAME_MAX = 30;
    public const PER_TASK_MAX = 8;

    public function __construct(
        public ?int $id,
        public string $name,
        public int $taskCount = 0
    ) {}

    // tags with their task count, most used first
    public static function allWithCounts(): array
    {
        $rows = Database::connection()->query('
            SELECT g.TagID, g.TagName, COUNT(tt.TaskID) AS TaskCount
              FROM TAG g
              LEFT JOIN TASK_TAG tt ON tt.TagID = g.TagID
             GROUP BY g.TagID, g.TagName
             ORDER BY TaskCount DESC, g.TagName
        ')->fetchAll();
        return array_map(fn($r) => new Tag((int) $r['TagID'], $r['TagName'], (int) $r['TaskCount']), $rows);
    }

    // just the names, for the autocomplete in the form
    public static function names(): array
    {
        return Database::connection()->query('SELECT TagName FROM TAG ORDER BY TagName')->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function find(int $id): ?Tag
    {
        $stmt = Database::connection()->prepare('SELECT TagID, TagName FROM TAG WHERE TagID = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? new Tag((int) $row['TagID'], $row['TagName']) : null;
    }

    // normalises one tag name: lowercase, single spaces, only letters/digits/spaces/hyphens
    public static function normalize(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = preg_replace('/\s+/u', ' ', $name);
        return preg_replace('/[^\p{L}\p{N} \-]/u', '', $name);
    }

    // "exam, Reading,  exam" -> ['exam', 'reading']
    // returns [names, errorMessage] (error is null when everything is fine)
    public static function parseList(string $input): array
    {
        $names = [];
        foreach (explode(',', $input) as $part) {
            $name = self::normalize($part);
            if ($name === '') {
                continue;
            }
            if (mb_strlen($name) > self::NAME_MAX) {
                return [[], 'A tag can be at most ' . self::NAME_MAX . ' characters.'];
            }
            $names[$name] = true;
        }
        $names = array_keys($names);
        if (count($names) > self::PER_TASK_MAX) {
            return [[], 'A task can have at most ' . self::PER_TASK_MAX . ' tags.'];
        }
        return [$names, null];
    }

    // gives back the ids for these names, and creates the tags that don't exist yet
    public static function idsFor(array $names): array
    {
        $db = Database::connection();
        $find = $db->prepare('SELECT TagID FROM TAG WHERE TagName = ?');
        $insert = $db->prepare('INSERT INTO TAG (TagName) VALUES (?)');
        $ids = [];
        foreach ($names as $name) {
            $find->execute([$name]);
            $id = $find->fetchColumn();
            if ($id === false) {
                $insert->execute([$name]);
                $id = $db->lastInsertId();
            }
            $ids[] = (int) $id;
        }
        return $ids;
    }

    public function rename(string $newName): ?string
    {
        $newName = self::normalize($newName);
        if ($newName === '') {
            return 'The tag name is required.';
        }
        if (mb_strlen($newName) > self::NAME_MAX) {
            return 'A tag can be at most ' . self::NAME_MAX . ' characters.';
        }
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM TAG WHERE TagName = ? AND TagID <> ?');
        $stmt->execute([$newName, $this->id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return 'The tag "' . $newName . '" already exists.';
        }
        Database::connection()->prepare('UPDATE TAG SET TagName = ? WHERE TagID = ?')->execute([$newName, $this->id]);
        $this->name = $newName;
        return null;
    }

    // TASK_TAG rows disappear too thanks to ON DELETE CASCADE
    public function delete(): void
    {
        Database::connection()->prepare('DELETE FROM TAG WHERE TagID = ?')->execute([$this->id]);
    }

    // cleanup: tags with no task left
    public static function deleteUnused(): int
    {
        return Database::connection()->exec('DELETE FROM TAG WHERE TagID NOT IN (SELECT TagID FROM TASK_TAG)');
    }
}
