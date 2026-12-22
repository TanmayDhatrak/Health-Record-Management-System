<?php
use App\Core\Listing;

$filtered = $q !== '';
foreach (array_keys($list['filters'] ?? []) as $name) {
    $filtered = $filtered || !empty($_GET[$name]);
}
$cell = static function (array $row, string $key, array $column): string {
    $value = $row[$key] ?? null;
    $html = match ($column[1] ?? 'text') {
        'date' => e(fmt_date($value)),
        'datetime' => e(fmt_datetime($value)),
        'money' => e(money($value)),
        'badge' => badge($value),
        'label' => e(label($value)),
        'excerpt' => e(mb_strimwidth(str_replace("\n", ', ', (string) $value), 0, 80, '…')),
        default => $value === null || $value === '' ? '—' : e($value),
    };
    $link = isset($column[2]) ? $column[2]($row) : null;
    return $link ? '<a href="' . e($link) . "\">$html</a>" : $html;
};
$numeric = static fn(array $column): string => in_array($column[1] ?? '', ['number', 'money'], true) ? ' class="num"' : '';
?>
<div class="page-head">
    <h1><?= e($title) ?></h1>
    <div class="actions">
        <?php if (!empty($list['extra'])): ?><a class="btn" href="<?= e($list['extra'][1]) ?>"><?= e($list['extra'][0]) ?></a><?php endif ?>
        <a class="btn" href="<?= e(Listing::link(['export' => 'csv', 'page' => ''])) ?>">Export CSV</a>
        <?php if (!empty($list['create'])): ?><a class="btn btn-primary" href="<?= e($list['create'][1]) ?>"><?= e($list['create'][0]) ?></a><?php endif ?>
    </div>
</div>
<?php if (!empty($list['note'])): ?><p class="muted"><?= e($list['note']) ?></p><?php endif ?>
<?php if (!empty($list['search']) || !empty($list['filters'])): ?>
<form class="filters" method="get" action="index.php" role="search">
    <input type="hidden" name="r" value="<?= e($_GET['r'] ?? '') ?>">
    <?php if (($_GET['archived'] ?? '') === '1'): ?><input type="hidden" name="archived" value="1"><?php endif ?>
    <?php if (!empty($list['search'])): ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search" aria-label="Search"><?php endif ?>
    <?php foreach ($list['filters'] ?? [] as $name => [, $text, $options]): ?>
        <select name="<?= e($name) ?>" aria-label="<?= e($text) ?>">
            <option value=""><?= e($text) ?>: all</option>
            <?php foreach ($options as $key => $option): ?><option value="<?= e($key) ?>"<?= ($_GET[$name] ?? '') === (string) $key ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach ?>
        </select>
    <?php endforeach ?>
    <button class="btn">Search</button>
    <?php if ($filtered): ?><a href="<?= e(url((string) $_GET['r'])) ?>">Clear</a><?php endif ?>
</form>
<?php endif ?>
<?php if (!$rows): ?>
    <div class="card empty"><?= $filtered ? 'Nothing matches your search.' : 'Nothing here yet.' ?></div>
<?php else: ?>
<div class="table-wrap">
    <table>
        <thead><tr>
            <?php foreach ($list['columns'] as $column): ?><th scope="col"<?= $numeric($column) ?>><?= e($column[0]) ?></th><?php endforeach ?>
            <?php if (!empty($list['actions'])): ?><th scope="col"><span class="sr">Actions</span></th><?php endif ?>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <?php foreach ($list['columns'] as $key => $column): ?><td<?= $numeric($column) ?>><?= $cell($row, $key, $column) ?></td><?php endforeach ?>
                <?php if (!empty($list['actions'])): ?><td class="row-actions"><?= $list['actions']($row) ?></td><?php endif ?>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<div class="pager">
    <span class="muted"><?= $total ?> <?= $total === 1 ? 'result' : 'results' ?><?= $pages > 1 ? " · page $page of $pages" : '' ?></span>
    <?php if ($page > 1): ?><a class="btn btn-small" href="<?= e(Listing::link(['page' => $page - 1])) ?>">Previous</a><?php endif ?>
    <?php if ($page < $pages): ?><a class="btn btn-small" href="<?= e(Listing::link(['page' => $page + 1])) ?>">Next</a><?php endif ?>
</div>
<?php endif ?>
