<?php
/** Draws the inputs for a set of field definitions (see App\Core\Form). */
foreach ($fields as $name => $field):
    $type = $field['type'] ?? 'text';
    $value = $values[$name] ?? ($values ? '' : ($field['default'] ?? ''));
    $value = is_scalar($value) && $type !== 'password' ? (string) $value : '';
    if ($type === 'datetime-local' && $value !== '') {
        $value = str_replace(' ', 'T', substr($value, 0, 16));
    }
    $error = $errors[$name] ?? null;
    $described = trim(($error ? "$name-error " : '') . (isset($field['help']) ? "$name-help" : ''));
    $common = 'id="' . e($name) . '" name="' . e($name) . '"' . (!empty($field['required']) ? ' required' : '')
        . ($error ? ' aria-invalid="true"' : '') . ($described ? ' aria-describedby="' . e($described) . '"' : '');
    $wide = $type === 'textarea' || !empty($field['wide']);
?>
    <div class="field<?= $wide ? ' wide' : '' ?>">
        <label for="<?= e($name) ?>"><?= e($field['label']) ?><?php if (empty($field['required'])): ?> <span class="muted">(optional)</span><?php endif ?></label>
        <?php if ($type === 'textarea'): ?>
            <textarea <?= $common ?> rows="5" maxlength="<?= (int) ($field['max'] ?? 10000) ?>"><?= e($value) ?></textarea>
        <?php elseif ($type === 'select'): ?>
            <select <?= $common ?>>
                <option value="">Choose…</option>
                <?php foreach (App\Core\Form::options($field) as $key => $text): ?>
                    <option value="<?= e($key) ?>"<?= (string) $key === $value ? ' selected' : '' ?>><?= e($text) ?></option>
                <?php endforeach ?>
            </select>
        <?php elseif ($type === 'int' || $type === 'decimal'): ?>
            <input <?= $common ?> type="number" value="<?= e($value) ?>" min="<?= e($field['min'] ?? 0) ?>"<?= isset($field['max']) ? ' max="' . e($field['max']) . '"' : '' ?> step="<?= $type === 'int' ? '1' : e(10 ** -($field['scale'] ?? 2)) ?>">
        <?php else: ?>
            <input <?= $common ?> type="<?= e($type) ?>" value="<?= e($value) ?>"<?= $type === 'date' && isset($field['max']) ? ' max="' . e($field['max']) . '"' : '' ?><?= in_array($type, ['text', 'email', 'tel'], true) ? ' maxlength="' . (int) ($field['max'] ?? 200) . '"' : '' ?><?= isset($field['autocomplete']) ? ' autocomplete="' . e($field['autocomplete']) . '"' : '' ?>>
        <?php endif ?>
        <?php if ($error): ?><p class="field-error" id="<?= e($name) ?>-error"><?= e($error) ?></p><?php endif ?>
        <?php if (isset($field['help'])): ?><p class="help" id="<?= e($name) ?>-help"><?= e($field['help']) ?></p><?php endif ?>
    </div>
<?php endforeach ?>
