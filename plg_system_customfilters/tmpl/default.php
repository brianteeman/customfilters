<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  System.customfilters
 *
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$filters = $displayData['filters'] ?? [];
?>

<form class="com-content-custom-filters" method="get" action="<?php echo htmlspecialchars($displayData['action'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo Text::_('PLG_SYSTEM_CUSTOMFILTERS_FORM_LABEL'); ?>">

    <div class="row g-3 align-items-end">
        <?php foreach ($filters as $filter) : ?>
            <fieldset class="col-sm-6 col-lg-3">
                <legend class="fs-6"><?php echo htmlspecialchars($filter['title'], ENT_QUOTES, 'UTF-8'); ?></legend>
                <div class="d-flex flex-column gap-1">
                    <?php foreach ($filter['options'] as $index => $option) : ?>
                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="<?php echo htmlspecialchars($option['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                name="<?php echo htmlspecialchars($filter['alias'], ENT_QUOTES, 'UTF-8'); ?>[]"
                                value="<?php echo htmlspecialchars($option['value'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-url-value="<?php echo htmlspecialchars($option['urlValue'], ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $option['selected'] ? 'checked' : ''; ?>
                            >
                            <label class="form-check-label" for="<?php echo htmlspecialchars($option['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($option['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endforeach; ?>

        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary"><?php echo Text::_('PLG_SYSTEM_CUSTOMFILTERS_APPLY'); ?></button>
            <a class="btn btn-outline-secondary" href="<?php echo htmlspecialchars($displayData['clearUrl'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo Text::_('PLG_SYSTEM_CUSTOMFILTERS_CLEAR'); ?>
            </a>
        </div>
    </div>

</form>

<script>
document.querySelectorAll('.com-content-custom-filters').forEach((form) => {
    form.addEventListener('submit', (event) => {
        event.preventDefault();

        const url = new URL(form.action, window.location.href);
        const filters = new Map();

        form.querySelectorAll('input[type="checkbox"]:checked').forEach((checkbox) => {
            const name = checkbox.name.replace(/\[\]$/, '');

            if (!filters.has(name)) {
                filters.set(name, []);
            }

            filters.get(name).push(checkbox.dataset.urlValue);
        });

        const query = [];

        filters.forEach((values, name) => {
            query.push(encodeURIComponent(name) + '=' + values.map((value) => encodeURIComponent(value)).join(','));
        });

        window.location.href = url.origin + url.pathname + '?' + query.join('&') + url.hash;
    });
});
</script>
