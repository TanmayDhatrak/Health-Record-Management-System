<?php
declare(strict_types=1);

namespace App\Core;

/** Search, filters, paging and CSV export for every list page. */
final class Listing
{
    private const PER_PAGE = 15;

    /**
     * Keys: title, select, from, where (sql => params), search (columns), order,
     * filters (name => [column, label, options]), columns, create, actions, note.
     */
    public static function render(array $list): string
    {
        $where = $params = [];
        foreach ($list['where'] ?? [] as $sql => $values) {
            $where[] = "($sql)";
            array_push($params, ...$values);
        }
        $q = trim(self::query('q'));
        if ($q !== '' && !empty($list['search'])) {
            // Each word must match somewhere, so "Christine Moore" finds first and last name.
            foreach (array_slice(preg_split('/\s+/', $q), 0, 5) as $word) {
                $where[] = '(' . implode(' OR ', array_map(static fn($c) => "$c LIKE ?", $list['search'])) . ')';
                array_push($params, ...array_fill(0, count($list['search']), '%' . addcslashes($word, '%_\\') . '%'));
            }
        }
        foreach ($list['filters'] ?? [] as $name => [$column, , $options]) {
            $value = self::query($name);
            if ($value !== '' && array_key_exists($value, $options)) {
                $where[] = "$column = ?";
                $params[] = $value;
            }
        }
        $sql = " FROM {$list['from']}" . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        $query = "SELECT {$list['select']}$sql ORDER BY {$list['order']}";

        if (self::query('export') === 'csv') {
            self::csv($list, Db::run($query, $params));
        }

        $total = (int) Db::value("SELECT COUNT(*)$sql", $params);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) self::query('page')));
        $rows = Db::all($query . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . ($page - 1) * self::PER_PAGE, $params);
        return View::render('partials/list', compact('list', 'rows', 'total', 'page', 'pages', 'q') + ['title' => $list['title']]);
    }

    private static function query(string $name): string
    {
        $value = $_GET[$name] ?? '';
        return is_string($value) ? $value : '';
    }

    private static function csv(array $list, \PDOStatement $rows): never
    {
        Audit::log('export', null, $list['title']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9]+/', '-', strtolower($list['title'])) . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // lets Excel read UTF-8
        fputcsv($out, array_column($list['columns'], 0), ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map(
                static fn($key) => self::csvCell((string) ($row[$key] ?? '')),
                array_keys($list['columns'])
            ), ',', '"', '');
        }
        exit;
    }

    /** A leading = + - @ would run as a formula when the file is opened in a spreadsheet. */
    private static function csvCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) && !is_numeric($value) ? "'" . $value : $value;
    }

    /** Current address with some query values replaced, for paging and export links. */
    public static function link(array $changes): string
    {
        return 'index.php?' . http_build_query(array_filter(
            array_merge($_GET, $changes),
            static fn($v) => is_scalar($v) && $v !== ''
        ));
    }
}
