<div class="page-head"><h1>Dashboard</h1>
    <?php if (can('patients.manage')): ?><a class="btn btn-primary" href="<?= e(url('patients.create')) ?>">Register patient</a><?php endif ?>
</div>
<?php if ($tiles): ?>
<div class="tiles">
    <?php foreach ($tiles as [$text, $number, $link]): ?>
        <a class="card tile" href="<?= e($link) ?>"><span><?= e($text) ?></span><strong><?= number_format($number) ?></strong></a>
    <?php endforeach ?>
</div>
<?php else: ?>
<div class="card empty">Use the menu to open the pages for your role.</div>
<?php endif ?>
<div class="columns">
<?php if ($visits !== null):
    $peak = max(1, ...array_values($visits));
    [$width, $height, $slot] = [560, 170, 40];
?>
    <section class="card">
        <h2>New visits, last 14 days</h2>
        <svg class="chart" viewBox="0 0 <?= $width ?> <?= $height + 24 ?>" role="img" aria-label="New visits per day. The numbers are in the table below.">
            <line x1="0" y1="<?= $height ?>" x2="<?= $width ?>" y2="<?= $height ?>" class="axis"/>
            <?php $i = 0; foreach ($visits as $day => $number):
                $bar = (int) round($number / $peak * ($height - 26));
                $x = $i * $slot + 9; $y = $height - $bar; $r = min(4, $bar);
            ?>
                <g class="bar" data-tip="<?= e(fmt_date($day) . ': ' . $number . ($number === 1 ? ' visit' : ' visits')) ?>">
                    <rect x="<?= $i * $slot ?>" y="0" width="<?= $slot ?>" height="<?= $height ?>" class="hit"/>
                    <?php if ($bar): ?><path d="M<?= $x ?> <?= $height ?>V<?= $y + $r ?>q0 -<?= $r ?> <?= $r ?> -<?= $r ?>h<?= 22 - 2 * $r ?>q<?= $r ?> 0 <?= $r ?> <?= $r ?>V<?= $height ?>z"/><?php endif ?>
                    <?php if ($number === $peak && $number > 0): ?><text x="<?= $x + 11 ?>" y="<?= $y - 7 ?>"><?= $number ?></text><?php endif ?>
                </g>
                <?php if ($i % 3 === 1): ?><text class="tick" x="<?= $x + 11 ?>" y="<?= $height + 18 ?>"><?= e(date('j M', strtotime($day))) ?></text><?php endif ?>
            <?php $i++; endforeach ?>
        </svg>
        <details><summary>Show as table</summary>
            <table><thead><tr><th scope="col">Day</th><th scope="col" class="num">Visits</th></tr></thead><tbody>
            <?php foreach ($visits as $day => $number): ?><tr><td><?= e(fmt_date($day)) ?></td><td class="num"><?= $number ?></td></tr><?php endforeach ?>
            </tbody></table>
        </details>
    </section>
<?php endif ?>
<?php if ($recent !== null): ?>
    <section class="card">
        <h2>Recently registered</h2>
        <?php if (!$recent): ?><p class="muted">No patients yet.</p><?php endif ?>
        <ul class="plain">
            <?php foreach ($recent as $p): ?>
                <li><a href="<?= e(url('patients.show', ['id' => $p['id']])) ?>"><?= e("{$p['first_name']} {$p['last_name']}") ?></a> <span class="muted"><?= e($p['ailment']) ?></span> <?= badge($p['status']) ?></li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
<?php if ($lowStock): ?>
    <section class="card">
        <h2>Running low</h2>
        <ul class="plain">
            <?php foreach ($lowStock as $m): ?>
                <li><?= e($m['name']) ?> <span class="muted"><?= (int) $m['quantity'] ?> left, reorder at <?= (int) $m['reorder_level'] ?></span></li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
</div>
