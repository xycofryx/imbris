<?php
/**
 * Bootstrap Tabs Form Template - actions
 *
 * @package     Joomla
 * @subpackage  Fabrik
 * @copyright   Copyright (C) 2005-2020  Media A-Team, Inc. - All rights reserved.
 * @license     GNU/GPL http://www.gnu.org/copyleft/gpl.html
 * @since       3.1
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

$app = \Joomla\CMS\Factory::getApplication();
$isMapBubble = $app->input->getInt('is_map_bubble', 0);
$form = $this->form;

if ($this->hasActions) : ?>
<div class="fabrikActions form-actions">
	<div class="row-fluid">
		<div class="col-sm-4 btn-group">
			<?php
			echo $form->submitButton. ' ';
			echo $form->applyButton . ' ';
			echo $form->copyButton;
			?>
		</div>
		<?php if (($isMapBubble ? '' : $form->gobackButton) . $form->resetButton . $form->deleteButton !== '') : ?>
		<div class="col-sm-4"></div>
		<div class="col-sm-4">
			<div class="pull-right btn-group">
				<?php
				echo ($isMapBubble ? '' : $form->gobackButton . ' ') . $this->message;
				echo $form->resetButton . ' ';
				echo $form->deleteButton;
				?>
			</div>
		</div>
		<?php endif; ?>
	</div>
</div>
<?php endif;