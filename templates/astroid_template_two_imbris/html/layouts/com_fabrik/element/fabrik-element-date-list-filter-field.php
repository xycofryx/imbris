<?php
defined('JPATH_BASE') or die;

use Joomla\Utilities\ArrayHelper;

$d    = $displayData;
$from = $d->from;

$calOpts = ArrayHelper::toString($d->calOpts);

// Use Bootstrap 5 input group button
$from->img = '<button id="' . $from->id . '_cal_img" class="btn btn-outline-secondary calendarbutton" type="button">' . $from->img . '</button>';
?>

<div class="fabrik_filter_container">
	<div class="input-group">
		<input type="text" name="<?php echo $from->name; ?>" id="<?php echo $from->id; ?>"
			value="<?php echo $from->value; ?>" <?php echo $calOpts; ?> class="form-control" />
		<?php echo $from->img; ?>
	</div>
	<br />
</div>
