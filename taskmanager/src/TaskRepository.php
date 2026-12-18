<?php

// CRUD on TASK and the two link tables (TO_BELONG_TO, TASK_TAG).
class TaskRepository
{
    // Only the columns of TASK here. The categories and tags of each task are
    // loaded after, in loadLinks(), with two small queries per task.
    // My first version joined TO_BELONG_TO and TASK_TAG directly in this query but
    // then a task with 2 categories and 3 tags came back 6 times, so I gave up on that.
    private const SELECT = "
        SELECT t.TaskID, t.TaskName, t.TaskDescription, t.DateMade, t.UpdatedAt, t.Deadline,
               t.CompletedAt, t.Progress, t.IsArchived, t.PriorityID, t.StatusID, t.DifficultyID
    ";

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    // one page of tasks for the current filter
    public function search(TaskFilter $filter, bool $paginate = true): array
    {
        [$where, $params] = $filter->where();
        $sql = self::SELECT . ' ' . TaskFilter::FROM . " $where " . $filter->orderBy();
        if ($paginate) {
            $sql .= ' LIMIT :limit OFFSET :offset';
        }
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        if ($paginate) {
            $stmt->bindValue(':limit', TaskFilter::PER_PAGE, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $filter->offset(), PDO::PARAM_INT);
        }
        $stmt->execute();

        $tasks = [];
        foreach ($stmt->fetchAll() as $row) {
            $tasks[] = $this->loadLinks(Task::fromRow($row));
        }
        return $tasks;
    }

    // fills $task->categories, categoryIds and tagNames.
    // Yes it's 2 extra queries per task, but there are max 20 tasks on a page so it's ok.
    private function loadLinks(Task $task): Task
    {
        $stmt = $this->db->prepare('
            SELECT c.CategoryID, c.CategoryName, c.Color
              FROM TO_BELONG_TO b
              JOIN CATEGORY c ON c.CategoryID = b.CategoryID
             WHERE b.TaskID = :id
             ORDER BY c.CategoryName
        ');
        $stmt->execute([':id' => $task->id]);
        foreach ($stmt->fetchAll() as $row) {
            $task->categories[] = ['id' => (int) $row['CategoryID'], 'name' => $row['CategoryName'], 'color' => $row['Color']];
            $task->categoryIds[] = (int) $row['CategoryID'];
        }

        $stmt = $this->db->prepare('
            SELECT g.TagName
              FROM TASK_TAG tt
              JOIN TAG g ON g.TagID = tt.TagID
             WHERE tt.TaskID = :id
             ORDER BY g.TagName
        ');
        $stmt->execute([':id' => $task->id]);
        $task->tagNames = $stmt->fetchAll(PDO::FETCH_COLUMN);

        return $task;
    }

    public function count(TaskFilter $filter): int
    {
        [$where, $params] = $filter->where();
        $stmt = $this->db->prepare('SELECT COUNT(*) ' . TaskFilter::FROM . " $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function find(int $id): ?Task
    {
        $stmt = $this->db->prepare(self::SELECT . ' FROM TASK t WHERE t.TaskID = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return $this->loadLinks(Task::fromRow($row));
    }

    // counts per status for the tabs. The status filter is ignored here on purpose,
    // otherwise the other tabs would all show 0 once you click one.
    public function countByStatus(TaskFilter $filter): array
    {
        $f = clone $filter;
        $f->status = '';
        [$where, $params] = $f->where();
        $stmt = $this->db->prepare("
            SELECT st.StatusID, COUNT(x.TaskID) AS Total
              FROM STATUS st
              LEFT JOIN (SELECT t.TaskID, t.StatusID " . TaskFilter::FROM . " $where) x ON x.StatusID = st.StatusID
             GROUP BY st.StatusID, st.StatusOrder
             ORDER BY st.StatusOrder
        ");
        $stmt->execute($params);
        return array_map('intval', array_column($stmt->fetchAll(), 'Total', 'StatusID'));
    }

    public function archivedCount(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM TASK WHERE IsArchived = 1')->fetchColumn();
    }

    // open tasks that are late (days < 0) or due in the next $days days
    public function dueList(string $which, int $limit = 5): array
    {
        $condition = $which === 'overdue'
            ? 't.Deadline < CURDATE()'
            : 't.Deadline BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY';
        $stmt = $this->db->prepare(self::SELECT . ' ' . TaskFilter::FROM . "
             WHERE t.IsArchived = 0 AND s.IsClosed = 0 AND $condition
             ORDER BY t.Deadline ASC, p.PriorityRank ASC
             LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $tasks = [];
        foreach ($stmt->fetchAll() as $row) {
            $tasks[] = $this->loadLinks(Task::fromRow($row));
        }
        return $tasks;
    }

    // the two numbers for the reminder banner
    public function dueAlerts(): array
    {
        $row = $this->db->query("
            SELECT COALESCE(SUM(t.Deadline < CURDATE()), 0) AS overdue,
                   COALESCE(SUM(t.Deadline = CURDATE()), 0) AS today,
                   COALESCE(SUM(t.Deadline = CURDATE() + INTERVAL 1 DAY), 0) AS tomorrow
              " . TaskFilter::FROM . "
             WHERE t.IsArchived = 0 AND s.IsClosed = 0
        ")->fetch();
        return array_map('intval', $row);
    }

    // active tasks grouped by status, for the board columns
    public function board(int $category = 0): array
    {
        $filter = TaskFilter::fromArray(['category' => $category, 'sort' => 'priority']);
        $columns = array_fill_keys(array_keys(Status::all()), []);
        foreach ($this->search($filter, false) as $task) {
            $columns[$task->status][] = $task;
        }
        return $columns;
    }

    public function create(Task $task): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('
                INSERT INTO TASK (TaskName, TaskDescription, Deadline, CompletedAt, Progress, IsArchived,
                                  PriorityID, StatusID, DifficultyID)
                VALUES (:name, :description, :deadline, :completed, :progress, 0, :priority, :status, :difficulty)
            ');
            $stmt->execute($this->taskParams($task));
            $task->id = (int) $this->db->lastInsertId();
            $this->saveLinks($task);
            $this->db->commit();
            return $task->id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(Task $task): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('
                UPDATE TASK
                   SET TaskName = :name, TaskDescription = :description, Deadline = :deadline,
                       CompletedAt = :completed, Progress = :progress, IsArchived = :archived,
                       PriorityID = :priority, StatusID = :status, DifficultyID = :difficulty
                 WHERE TaskID = :id
            ');
            $stmt->execute($this->taskParams($task) + [':archived' => (int) $task->archived, ':id' => $task->id]);
            $this->saveLinks($task);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // status change from the dashboard select or the board drag and drop.
    // Goes through the same rules as the form so progress and dates stay coherent.
    // returns [errorMessage or null, updated task]
    public function updateStatus(int $id, string $status): array
    {
        $task = $this->find($id);
        if (!$task) {
            return ['That task no longer exists.', null];
        }
        if (!Status::exists($status)) {
            return ['Unknown status.', $task];
        }
        if ($task->archived) {
            return ['Restore "' . $task->name . '" from the archive before changing it.', $task];
        }
        if ($task->status === $status) {
            return [null, $task];
        }

        // reopening a finished task: it gets its progress back from before
        if ($task->status === Status::COMPLETED && !Status::get($status)->closed) {
            $task->progress = $status === Status::PENDING ? 0 : min($task->progress, 90);
        }
        $task->status = $status;
        $task->applyRules();

        $stmt = $this->db->prepare('
            UPDATE TASK SET StatusID = :status, Progress = :progress, CompletedAt = :completed WHERE TaskID = :id
        ');
        $stmt->execute([
            ':status' => $task->status, ':progress' => $task->progress,
            ':completed' => $task->completedAt, ':id' => $task->id,
        ]);
        return [null, $task];
    }

    // rule: only completed or cancelled tasks can be archived
    public function setArchived(int $id, bool $archived): ?string
    {
        $task = $this->find($id);
        if (!$task) {
            return 'That task no longer exists.';
        }
        if ($archived && !$task->isClosed()) {
            return 'Only completed or cancelled tasks can be archived.';
        }
        $this->db->prepare('UPDATE TASK SET IsArchived = ? WHERE TaskID = ?')->execute([(int) $archived, $id]);
        return null;
    }

    // "tidy up" button: archives closed tasks finished more than $days days ago
    public function archiveOld(int $days = 30): int
    {
        $stmt = $this->db->prepare('
            UPDATE TASK t JOIN STATUS s ON s.StatusID = t.StatusID
               SET t.IsArchived = 1
             WHERE t.IsArchived = 0 AND s.IsClosed = 1
               AND COALESCE(t.CompletedAt, t.UpdatedAt) < NOW() - INTERVAL :days DAY
        ');
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount();
    }

    // duplicate: new pending task with the same categories and tags
    public function duplicate(int $id): ?int
    {
        $task = $this->find($id);
        if (!$task) {
            return null;
        }
        $copy = clone $task;
        $copy->id = null;
        $copy->name = mb_substr('Copy of ' . $task->name, 0, Task::NAME_MAX);
        $copy->status = Status::PENDING;
        $copy->progress = 0;
        $copy->completedAt = null;
        $copy->archived = false;
        if ($copy->deadline !== null && $copy->deadline < date('Y-m-d')) {
            $copy->deadline = null;
        }
        return $this->create($copy);
    }

    // the link rows go away with ON DELETE CASCADE
    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM TASK WHERE TaskID = ?')->execute([$id]);
    }

    private function taskParams(Task $task): array
    {
        return [
            ':name' => $task->name,
            ':description' => $task->description === '' ? null : $task->description,
            ':deadline' => $task->deadline,
            ':completed' => $task->completedAt,
            ':progress' => $task->progress,
            ':priority' => $task->priority,
            ':status' => $task->status,
            ':difficulty' => $task->difficulty,
        ];
    }

    // delete + reinsert the rows of this task in both link tables (simpler than diffing)
    private function saveLinks(Task $task): void
    {
        $this->db->prepare('DELETE FROM TO_BELONG_TO WHERE TaskID = ?')->execute([$task->id]);
        $this->db->prepare('DELETE FROM TASK_TAG WHERE TaskID = ?')->execute([$task->id]);

        $addCategory = $this->db->prepare('INSERT INTO TO_BELONG_TO (TaskID, CategoryID) VALUES (?, ?)');
        foreach ($task->categoryIds as $categoryId) {
            $addCategory->execute([$task->id, $categoryId]);
        }
        $addTag = $this->db->prepare('INSERT INTO TASK_TAG (TaskID, TagID) VALUES (?, ?)');
        foreach (Tag::idsFor($task->tagNames) as $tagId) {
            $addTag->execute([$task->id, $tagId]);
        }
    }
}
