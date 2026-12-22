<fieldset class="items" data-items>
    <legend>Medicines from the pharmacy <span class="muted">(optional)</span></legend>
    <?php if ($error): ?><p class="field-error"><?= e($error) ?></p><?php endif ?>
    <?php foreach ($items as $item): ?>
        <div class="item-row">
            <select name="medicine_id[]" aria-label="Medicine"><option value="">Choose a medicine…</option>
                <?php foreach ($medicines as $key => $text): ?><option value="<?= e($key) ?>"<?= (string) $key === (string) $item['medicine_id'] ? ' selected' : '' ?>><?= e($text) ?></option><?php endforeach ?>
            </select>
            <input name="dosage[]" value="<?= e($item['dosage']) ?>" maxlength="150" placeholder="Dosage, e.g. 1 tablet twice a day" aria-label="Dosage">
            <input name="item_quantity[]" value="<?= e($item['quantity']) ?>" type="number" min="1" max="10000" placeholder="Quantity" aria-label="Quantity">
            <button class="btn btn-small" type="button" data-remove>Remove</button>
        </div>
    <?php endforeach ?>
    <button class="btn btn-small" type="button" data-add>Add another medicine</button>
</fieldset>
