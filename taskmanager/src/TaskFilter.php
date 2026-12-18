<?php

// Builds the WHERE clause from the filters in the URL.
// User values always go through bound parameters. The sort column and direction
// are taken from the whitelists below, never directly from $_GET (SQL injection).
class TaskFilter
{
    public const PER_PAGE = 10;

    public const SORTS = [
        'due'      => 's.IsClosed ASC, t.Deadline IS NULL %1$s, t.Deadline %1$s',
        'created'  => 't.DateMade %1$s',
        'updated'  => 't.UpdatedAt %1$s',
        'title'    => 't.TaskName %1$s',
        'priority' => 'p.PriorityRank %1$s',
        'status'   => 's.StatusOrder %1$s',
        'progress' => 't.Progress %1$s',
    ];

    public const DATE_FIELDS = ['deadline' => 't.Deadline', 'created' => 'DATE(t.DateMade)', 'completed' => 'DATE(t.CompletedAt)'];
    public const DUE_OPTIONS = ['overdue' => 'Overdue', 'today' => 'Due today', 'week' => 'Due in the next 7 days', 'none' => 'No due date'];

    public string $search = '';
    public string $status = '';
    public string $priority = '';
    public int $category = 0;
    public int $tag = 0;
    public string $due = '';
    public string $from = '';
    public string $to = '';
    public string $dateField = 'deadline';
    public string $archived = '0';
    public string $sort = 'due';
    public string $dir = 'asc';
    public int $page = 1;

    // the FROM part shared by every filtered query
    public const FROM = 'FROM TASK t
        JOIN STATUS s ON s.StatusID = t.StatusID
        JOIN PRIORITY p ON p.PriorityID = t.PriorityID';

    public static function fromArray(array $input, array $defaults = []): TaskFilter
    {
        $input = array_merge($defaults, $input);
        $f = new TaskFilter();
        $f->search = mb_substr(trim((string) ($input['q'] ?? '')), 0, 100);
        $f->status = Status::exists((string) ($input['status'] ?? '')) ? (string) $input['status'] : '';
        $f->priority = Priority::exists((string) ($input['priority'] ?? '')) ? (string) $input['priority'] : '';
        $f->category = max(0, (int) ($input['category'] ?? 0));
        $f->tag = max(0, (int) ($input['tag'] ?? 0));
        $due = (string) ($input['due'] ?? '');
        $f->due = array_key_exists($due, self::DUE_OPTIONS) ? $due : '';
        $f->from = self::cleanDate($input['from'] ?? '');
        $f->to = self::cleanDate($input['to'] ?? '');
        $field = (string) ($input['field'] ?? 'deadline');
        $f->dateField = array_key_exists($field, self::DATE_FIELDS) ? $field : 'deadline';
        $archived = (string) ($input['archived'] ?? '0');
        $f->archived = in_array($archived, ['0', '1', 'all'], true) ? $archived : '0';
        $sort = (string) ($input['sort'] ?? 'due');
        $f->sort = array_key_exists($sort, self::SORTS) ? $sort : 'due';
        $f->dir = ($input['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $f->page = max(1, (int) ($input['page'] ?? 1));
        return $f;
    }

    // the current values, to rebuild links and to remember them in the session
    public function toArray(bool $withPage = false): array
    {
        $values = [
            'q' => $this->search, 'status' => $this->status, 'priority' => $this->priority,
            'category' => $this->category ?: '', 'tag' => $this->tag ?: '', 'due' => $this->due,
            'from' => $this->from, 'to' => $this->to,
            'field' => ($this->from !== '' || $this->to !== '') && $this->dateField !== 'deadline' ? $this->dateField : '',
            'archived' => $this->archived !== '0' ? $this->archived : '',
            'sort' => $this->sort !== 'due' ? $this->sort : '', 'dir' => $this->dir !== 'asc' ? $this->dir : '',
        ];
        if ($withPage && $this->page > 1) {
            $values['page'] = $this->page;
        }
        return array_filter($values, fn($v) => $v !== '' && $v !== null);
    }

    public function hasFilters(): bool
    {
        return $this->search !== '' || $this->status !== '' || $this->priority !== '' || $this->category > 0
            || $this->tag > 0 || $this->due !== '' || $this->from !== '' || $this->to !== '';
    }

    // returns [whereClause, params]. The clause can be an empty string.
    public function where(): array
    {
        $parts = [];
        $params = [];

        if ($this->archived !== 'all') {
            $parts[] = 't.IsArchived = :archived';
            $params[':archived'] = (int) $this->archived;
        }
        if ($this->search !== '') {
            $like = '%' . addcslashes($this->search, '%_\\') . '%';
            $parts[] = '(t.TaskName LIKE :q1 OR t.TaskDescription LIKE :q2
                         OR EXISTS (SELECT 1 FROM TASK_TAG sq JOIN TAG sg ON sg.TagID = sq.TagID
                                     WHERE sq.TaskID = t.TaskID AND sg.TagName LIKE :q3))';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if ($this->status !== '') {
            $parts[] = 't.StatusID = :status';
            $params[':status'] = $this->status;
        }
        if ($this->priority !== '') {
            $parts[] = 't.PriorityID = :priority';
            $params[':priority'] = $this->priority;
        }
        if ($this->category > 0) {
            $parts[] = 'EXISTS (SELECT 1 FROM TO_BELONG_TO fb WHERE fb.TaskID = t.TaskID AND fb.CategoryID = :category)';
            $params[':category'] = $this->category;
        }
        if ($this->tag > 0) {
            $parts[] = 'EXISTS (SELECT 1 FROM TASK_TAG ft WHERE ft.TaskID = t.TaskID AND ft.TagID = :tag)';
            $params[':tag'] = $this->tag;
        }
        switch ($this->due) {
            case 'overdue':
                $parts[] = 's.IsClosed = 0 AND t.Deadline < CURDATE()';
                break;
            case 'today':
                $parts[] = 's.IsClosed = 0 AND t.Deadline = CURDATE()';
                break;
            case 'week':
                $parts[] = 's.IsClosed = 0 AND t.Deadline BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY';
                break;
            case 'none':
                $parts[] = 't.Deadline IS NULL';
                break;
        }
        $column = self::DATE_FIELDS[$this->dateField];
        if ($this->from !== '') {
            $parts[] = "$column >= :from";
            $params[':from'] = $this->from;
        }
        if ($this->to !== '') {
            $parts[] = "$column <= :to";
            $params[':to'] = $this->to;
        }

        return [$parts ? 'WHERE ' . implode(' AND ', $parts) : '', $params];
    }

    public function orderBy(): string
    {
        return 'ORDER BY ' . sprintf(self::SORTS[$this->sort], strtoupper($this->dir)) . ', t.TaskID DESC';
    }

    public function offset(): int
    {
        return ($this->page - 1) * self::PER_PAGE;
    }

    private static function cleanDate(mixed $value): string
    {
        $value = (string) $value;
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return ($date && $date->format('Y-m-d') === $value) ? $value : '';
    }
}
