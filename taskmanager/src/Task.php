<?php

// A task + the business rules.
// Whatever the browser sends is re-checked here, the HTML validation is only for comfort.
class Task
{
    public const NAME_MAX = 100;
    public const DESCRIPTION_MAX = 2000;

    public ?int $id = null;
    public string $name = '';
    public string $description = '';
    public string $dateMade = '';
    public string $updatedAt = '';
    public ?string $deadline = null;
    public ?string $completedAt = null;
    public int $progress = 0;
    public bool $archived = false;
    public string $priority = 'medium';
    public string $status = Status::PENDING;
    public int $difficulty = 2;
    // ids of the categories
    public array $categoryIds = [];
    // tag names (strings, the ids are handled in Tag)
    public array $tagNames = [];

    // [id, name, color] of each category, only used for display (badges in the table)
    public array $categories = [];

    private string $rawDeadline = '';
    private ?string $tagError = null;

    public static function fromRow(array $row): Task
    {
        $task = new Task();
        $task->id = (int) $row['TaskID'];
        $task->name = $row['TaskName'];
        $task->description = (string) $row['TaskDescription'];
        $task->dateMade = $row['DateMade'];
        $task->updatedAt = $row['UpdatedAt'];
        $task->deadline = $row['Deadline'];
        $task->completedAt = $row['CompletedAt'];
        $task->progress = (int) $row['Progress'];
        $task->archived = (bool) $row['IsArchived'];
        $task->priority = $row['PriorityID'];
        $task->status = $row['StatusID'];
        $task->difficulty = (int) $row['DifficultyID'];

        // categories and tags are added by TaskRepository::loadLinks()
        return $task;
    }

    // copies the POST values on the object. Nothing is trusted until validate() has run.
    public function fill(array $input): void
    {
        $this->name = trim((string) ($input['name'] ?? ''));
        $this->description = trim((string) ($input['description'] ?? ''));
        $this->rawDeadline = trim((string) ($input['deadline'] ?? ''));
        $this->deadline = $this->rawDeadline === '' ? null : $this->rawDeadline;
        $this->priority = (string) ($input['priority'] ?? '');
        $this->status = (string) ($input['status'] ?? '');
        $difficulty = filter_var($input['difficulty'] ?? '', FILTER_VALIDATE_INT);
        $this->difficulty = $difficulty === false ? -1 : $difficulty;
        $progress = filter_var($input['progress'] ?? 0, FILTER_VALIDATE_INT);
        $this->progress = $progress === false ? -1 : $progress;
        $this->categoryIds = Category::filterExisting((array) ($input['categories'] ?? []));
        [$this->tagNames, $this->tagError] = Tag::parseList((string) ($input['tags'] ?? ''));
        if ($this->tagError !== null) {
            $this->tagNames = array_filter(array_map('trim', explode(',', (string) ($input['tags'] ?? ''))));
        }
        $this->applyRules();
    }

    // keeps status / progress / dates coherent:
    //  - completed => 100 %, and 100 % => completed (unless it's cancelled)
    //  - pending with progress > 0 => in progress
    //  - CompletedAt is set when completed, cleared otherwise
    //  - an open task can't stay archived
    public function applyRules(): void
    {
        if ($this->status === Status::COMPLETED) {
            $this->progress = 100;
        } elseif ($this->progress === 100 && $this->status !== Status::CANCELLED) {
            $this->status = Status::COMPLETED;
        } elseif ($this->status === Status::PENDING && $this->progress > 0) {
            $this->status = Status::IN_PROGRESS;
        }

        if ($this->status === Status::COMPLETED) {
            $this->completedAt ??= date('Y-m-d H:i:s');
        } else {
            $this->completedAt = null;
        }

        if (Status::exists($this->status) && !$this->isClosed()) {
            $this->archived = false;
        }
    }

    // returns the errors keyed by field name, empty array = valid
    public function validate(): array
    {
        $errors = [];

        if ($this->name === '') {
            $errors['name'] = 'The task title is required.';
        } elseif (mb_strlen($this->name) > self::NAME_MAX) {
            $errors['name'] = 'The title can be at most ' . self::NAME_MAX . ' characters.';
        }

        if (mb_strlen($this->description) > self::DESCRIPTION_MAX) {
            $errors['description'] = 'The description can be at most ' . self::DESCRIPTION_MAX . ' characters.';
        }

        if (!Priority::exists($this->priority)) {
            $errors['priority'] = 'Choose a priority.';
        }
        if (!Status::exists($this->status)) {
            $errors['status'] = 'Choose a status.';
        }
        if (!Difficulty::exists($this->difficulty)) {
            $errors['difficulty'] = 'Choose a difficulty.';
        }
        if ($this->progress < 0 || $this->progress > 100) {
            $errors['progress'] = 'Progress must be between 0 and 100.';
        }
        if (count($this->categoryIds) === 0) {
            $errors['categories'] = 'Choose at least one category.';
        }
        if ($this->tagError !== null) {
            $errors['tags'] = $this->tagError;
        }

        if ($this->deadline !== null) {
            $date = DateTime::createFromFormat('!Y-m-d', $this->deadline);
            if (!$date || $date->format('Y-m-d') !== $this->deadline) {
                $errors['deadline'] = 'Enter a valid date or leave it empty.';
            } else {
                // a new task can't be due in the past, an old one can't be due before it was created
                $limit = $this->id === null ? date('Y-m-d') : substr($this->dateMade, 0, 10);
                if ($this->deadline < $limit) {
                    $errors['deadline'] = $this->id === null
                        ? 'The due date cannot be in the past.'
                        : 'The due date cannot be before the task was created (' . formatDate($limit) . ').';
                }
            }
        }

        return $errors;
    }

    public function statusObject(): Status
    {
        return Status::get($this->status);
    }

    public function priorityObject(): Priority
    {
        return Priority::get($this->priority);
    }

    public function difficultyObject(): Difficulty
    {
        return Difficulty::get($this->difficulty);
    }

    public function isClosed(): bool
    {
        return $this->statusObject()->closed;
    }

    public function deadlineInput(): string
    {
        return $this->deadline ?? $this->rawDeadline;
    }

    public function daysLeft(): ?int
    {
        if ($this->deadline === null) {
            return null;
        }
        $today = new DateTime('today');
        return (int) $today->diff(new DateTime($this->deadline))->format('%r%a');
    }

    public function isOverdue(): bool
    {
        return !$this->isClosed() && $this->deadline !== null && $this->daysLeft() < 0;
    }

    // text for the "due" column, e.g. "Due in 3 days"
    public function dueText(): string
    {
        if ($this->deadline === null) {
            return 'No due date';
        }
        if ($this->isClosed()) {
            return formatDate($this->deadline);
        }
        $days = $this->daysLeft();
        if ($days < 0) {
            return 'Overdue by ' . plural(-$days, 'day');
        }
        if ($days === 0) {
            return 'Due today';
        }
        if ($days === 1) {
            return 'Due tomorrow';
        }
        return 'Due in ' . $days . ' days';
    }

    // css class for the colour of that text
    public function dueClass(): string
    {
        if ($this->deadline === null || $this->isClosed()) {
            return 'due-neutral';
        }
        $days = $this->daysLeft();
        if ($days < 0) {
            return 'due-overdue';
        }
        return $days <= 2 ? 'due-soon' : 'due-later';
    }

    public function tagString(): string
    {
        return implode(', ', $this->tagNames);
    }
}
