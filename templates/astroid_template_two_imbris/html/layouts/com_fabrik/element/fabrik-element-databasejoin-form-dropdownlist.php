<?php
defined('JPATH_BASE') or die;
use Joomla\CMS\HTML\HTMLHelper;

$d = $displayData;

// We iterate manually to add 'data-icon' attributes for the JS to read
?>
<select id="<?php echo $d->id; ?>" 
        name="<?php echo $d->name; ?>" 
        <?php echo $d->attributes; ?>>
    <?php foreach ($d->options as $option) : ?>
        <option value="<?php echo $option->value; ?>" 
                <?php echo in_array($option->value, $d->default) ? 'selected="selected"' : ''; ?>
                data-icon="<?php echo $option->value; ?>">
            <?php echo $option->text; ?>
        </option>
    <?php endforeach; ?>
</select>