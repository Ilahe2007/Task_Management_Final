<?php
// HTML bits reused on several pages. Everything goes through e().

function statusBadge(string $status): string
{
    $s = Status::get($status);
    return '<span class="badge status-' . e($s->slug()) . '"><span class="dot" aria-hidden="true"></span>' . e($s->label()) . '</span>';
}

function priorityBadge(string $priority): string
{
    $p = Priority::get($priority);
    $bars = '';
    $level = 5 - $p->rank; // urgent lights 4 bars, low lights 1
    for ($i = 1; $i <= 4; $i++) {
        $bars .= '<i' . ($i <= $level ? ' class="on"' : '') . '></i>';
    }
    return '<span class="priority priority-' . e($p->id) . '"><span class="bars" aria-hidden="true">' . $bars . '</span>' . e($p->label()) . '</span>';
}

function categoryChips(array $categories, bool $links = false): string
{
    $html = '';
    foreach ($categories as $c) {
        $inner = '<span class="swatch" style="background:' . e($c['color']) . '" aria-hidden="true"></span>' . e($c['name']);
        $html .= $links
            ? '<a class="chip" href="index.php?category=' . (int) $c['id'] . '">' . $inner . '</a>'
            : '<span class="chip">' . $inner . '</span>';
    }
    return $html;
}

function tagChips(array $tags): string
{
    $html = '';
    foreach ($tags as $tag) {
        $html .= '<span class="tag">#' . e($tag) . '</span>';
    }
    return $html;
}

function progressBar(int $progress, string $status): string
{
    $slug = str_replace(' ', '-', $status);
    return '<div class="progress status-' . e($slug) . '" role="progressbar" aria-valuenow="' . $progress
         . '" aria-valuemin="0" aria-valuemax="100" aria-label="Progress">'
         . '<span style="width:' . $progress . '%"></span></div>'
         . '<span class="progress-value">' . $progress . '%</span>';
}

// clickable <th> that sorts the table and keeps the other filters in the URL
function sortLink(TaskFilter $filter, string $key, string $label): string
{
    $active = $filter->sort === $key;
    $dir = $active && $filter->dir === 'asc' ? 'desc' : 'asc';
    $url = urlWith($filter->toArray(), ['sort' => $key, 'dir' => $dir, 'page' => '']);
    $arrow = $active ? icon($filter->dir === 'asc' ? 'arrow-up' : 'arrow-down', 'icon sort-icon') : '';
    return '<a class="sort-link' . ($active ? ' is-active' : '') . '" href="' . e($url) . '">' . e($label) . $arrow . '</a>';
}

function ariaSort(TaskFilter $filter, string $key): string
{
    if ($filter->sort !== $key) {
        return '';
    }
    return ' aria-sort="' . ($filter->dir === 'asc' ? 'ascending' : 'descending') . '"';
}

function fieldError(array $errors, string $field): string
{
    return isset($errors[$field])
        ? '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>'
        : '';
}
