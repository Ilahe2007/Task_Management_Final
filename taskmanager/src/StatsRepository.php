<?php

// Aggregate queries for the dashboard and the stats page.
// Everything is counted in SQL (COUNT, SUM, AVG, GROUP BY), with the same
// TaskFilter as the list. PHP just encodes the result as JSON for Chart.js.
class StatsRepository
{
    private PDO $db;
    private string $where;
    private array $params;

    public function __construct(private TaskFilter $filter)
    {
        $this->db = Database::connection();
        [$this->where, $this->params] = $filter->where();
    }

    // the big numbers at the top. Cancelled tasks don't count in the completion rate.
    public function summary(): array
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total,
                   COALESCE(SUM(t.StatusID = 'completed'), 0) AS completed,
                   COALESCE(SUM(t.StatusID = 'cancelled'), 0) AS cancelled,
                   COALESCE(SUM(s.IsClosed = 0), 0) AS open,
                   COALESCE(SUM(s.IsClosed = 0 AND t.Deadline < CURDATE()), 0) AS overdue,
                   COALESCE(SUM(s.IsClosed = 0 AND t.Deadline BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY), 0) AS dueWeek,
                   COALESCE(ROUND(AVG(CASE WHEN s.IsClosed = 0 THEN t.Progress END)), 0) AS avgProgress,
                   COALESCE(ROUND(AVG(CASE WHEN t.StatusID = 'completed'
                                           THEN TIMESTAMPDIFF(HOUR, t.DateMade, t.CompletedAt) / 24 END), 1), 0) AS avgDays,
                   COALESCE(SUM(t.StatusID = 'completed' AND t.Deadline IS NOT NULL), 0) AS completedWithDue,
                   COALESCE(SUM(t.StatusID = 'completed' AND DATE(t.CompletedAt) <= t.Deadline), 0) AS onTime,
                   COALESCE(SUM(t.CompletedAt >= DATE_FORMAT(CURDATE(), '%Y-%m-01')), 0) AS completedThisMonth
              " . TaskFilter::FROM . " {$this->where}
        ");
        $stmt->execute($this->params);
        $row = $stmt->fetch();
        $row = array_map(fn($v) => $v + 0, $row);

        $countable = $row['total'] - $row['cancelled'];
        $row['completionRate'] = $countable > 0 ? (int) round($row['completed'] * 100 / $countable) : 0;
        $row['onTimeRate'] = $row['completedWithDue'] > 0 ? (int) round($row['onTime'] * 100 / $row['completedWithDue']) : null;
        return $row;
    }

    public function byStatus(): array
    {
        return $this->rows("
            SELECT st.StatusID AS label, COUNT(x.TaskID) AS total
              FROM STATUS st
              LEFT JOIN (SELECT t.TaskID, t.StatusID " . TaskFilter::FROM . " {$this->where}) x ON x.StatusID = st.StatusID
             GROUP BY st.StatusID, st.StatusOrder
             ORDER BY st.StatusOrder
        ");
    }

    public function byPriority(): array
    {
        return $this->rows("
            SELECT pr.PriorityID AS label, COUNT(x.TaskID) AS total,
                   COALESCE(SUM(x.IsClosed = 0), 0) AS open
              FROM PRIORITY pr
              LEFT JOIN (SELECT t.TaskID, t.PriorityID, s.IsClosed " . TaskFilter::FROM . " {$this->where}) x
                     ON x.PriorityID = pr.PriorityID
             GROUP BY pr.PriorityID, pr.PriorityRank
             ORDER BY pr.PriorityRank
        ");
    }

    // tasks per category. A task in 2 categories is counted in both, that's intended.
    public function byCategory(): array
    {
        return $this->rows("
            SELECT c.CategoryName AS label, c.Color AS color,
                   COUNT(x.TaskID) AS total,
                   COALESCE(SUM(x.StatusID = 'completed'), 0) AS completed,
                   COALESCE(ROUND(AVG(CASE WHEN x.StatusID <> 'cancelled' THEN x.Progress END)), 0) AS progress
              FROM CATEGORY c
              LEFT JOIN TO_BELONG_TO b ON b.CategoryID = c.CategoryID
              LEFT JOIN (SELECT t.TaskID, t.StatusID, t.Progress " . TaskFilter::FROM . " {$this->where}) x
                     ON x.TaskID = b.TaskID
             GROUP BY c.CategoryID, c.CategoryName, c.Color
             ORDER BY total DESC, c.CategoryName
        ");
    }

    // most used tags among the filtered tasks
    public function topTags(int $limit = 8): array
    {
        $stmt = $this->db->prepare("
            SELECT g.TagName AS label, COUNT(*) AS total
              FROM TAG g
              JOIN TASK_TAG tt ON tt.TagID = g.TagID
              JOIN (SELECT t.TaskID " . TaskFilter::FROM . " {$this->where}) x ON x.TaskID = tt.TaskID
             GROUP BY g.TagID, g.TagName
             ORDER BY total DESC, g.TagName
             LIMIT $limit
        ");
        $stmt->execute($this->params);
        return $stmt->fetchAll();
    }

    // created vs completed per month for the last $months months.
    // Months with nothing are filled with 0 in PHP (easier than generating them in SQL).
    public function monthly(int $months = 6): array
    {
        $start = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));

        $created = $this->monthCounts('t.DateMade', $start);
        $completed = $this->monthCounts('t.CompletedAt', $start);

        $result = [];
        for ($i = 0; $i < $months; $i++) {
            $key = date('Y-m', strtotime("$start +$i months"));
            $result[] = [
                'month' => $key,
                'label' => date('M Y', strtotime($key . '-01')),
                'created' => $created[$key] ?? 0,
                'completed' => $completed[$key] ?? 0,
            ];
        }
        return $result;
    }

    private function monthCounts(string $column, string $start): array
    {
        $extra = $this->where === '' ? 'WHERE' : $this->where . ' AND';
        $stmt = $this->db->prepare("
            SELECT DATE_FORMAT($column, '%Y-%m') AS month, COUNT(*) AS total
              " . TaskFilter::FROM . "
              $extra $column >= :monthStart
             GROUP BY month
        ");
        $stmt->execute($this->params + [':monthStart' => $start]);
        return array_map('intval', array_column($stmt->fetchAll(), 'total', 'month'));
    }

    private function rows(string $sql): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->params);
        return array_map(function ($row) {
            foreach ($row as $key => $value) {
                if (is_numeric($value) && $key !== 'label') {
                    $row[$key] = $value + 0;
                }
            }
            return $row;
        }, $stmt->fetchAll());
    }
}
