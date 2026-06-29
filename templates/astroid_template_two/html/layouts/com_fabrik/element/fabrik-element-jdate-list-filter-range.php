<?php
defined('JPATH_BASE') or die;

use Joomla\CMS\Language\Text;
use Joomla\Utilities\ArrayHelper;

$d    = $displayData;
$from = $d->from;
$to   = $d->to;

if ($d->filterType === 'range-hidden') :
	?>
	<input type="hidden" name="<?php echo $from->name; ?>"
		class="<?php echo $d->class; ?>"
		value="<?php echo $from->value; ?>"
		id="<?php echo $d->htmlId; ?>-0"
		placeholder="from" />

	<input type="hidden" name="<?php echo $to->name; ?>"
		class="<?php echo $d->class; ?>"
		value="<?php echo $to->value; ?>"
		id="<?php echo $d->htmlId; ?>-1" 
		placeholder="to" />
<?php
else :
	?>
<div class="fabrikDateListFilterRange" >
	<div class="row">
		<span class="col-md-6"><?php echo $d->jCalFrom; ?></span>&nbsp; _ &nbsp;<span class="col-md-6"><?php echo $d->jCalTo; ?></span>
	</div>
</div>
<?php
endif;