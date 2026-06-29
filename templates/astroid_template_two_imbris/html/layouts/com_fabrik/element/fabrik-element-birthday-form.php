<?php
defined('JPATH_BASE') or die;

use Joomla\CMS\HTML\HTMLHelper;

$d = $displayData;
?>

<div class="fabrikSubElementContainer" id="<?php echo $d->id;?>">
	<div class="row">
		<div class="col-md-3 col-3 mb-1">
			<?php echo HTMLHelper::_('select.genericlist', $d->day_options, $d->day_name, $d->attribs, 'value', 'text', $d->day_value, $d->day_id);?>
		</div>
		
		<div class="col-md-5 col-5 mb-1">
			<?php echo HTMLHelper::_('select.genericlist', $d->month_options, $d->month_name, $d->attribs, 'value', 'text', $d->month_value, $d->month_id); ?>
		</div>
		
		<div class="col-md-4 col-4 mb-1">
			<?php echo HTMLHelper::_('select.genericlist', $d->year_options, $d->year_name, $d->attribs, 'value', 'text', $d->year_value, $d->year_id); ?>
		</div>
	</div>
</div>