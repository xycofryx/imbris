<?php
/**
 * @package     Joomla.Site
 * @subpackage  mod_ut_login
 * @author      Unitemplates http://www.unitemplates.com
 * @copyright   Copyright (C) 2020 - 2024 Unitemplates. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.keepalive');
?>
<div class="mod-ut-login <?php echo $moduleclass_sfx;?>">
	<a href="#" data-bs-toggle="modal"  aria-label="<?php echo Text::_('JLOGOUT');?>" data-bs-target="#ut-login-<?php echo $module->id;?>" <?php echo $class;?>><?php echo $logintext; ?></a>
	<div class="ut-login modal fade <?php echo $moduleclass_sfx;?>" id="<?php echo 'ut-login-'.$module->id;?>" tabindex="-1">
		<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
			<span aria-hidden="true">&times;</span>
		</button>
		<div class="modal-dialog modal-dialog-centered <?php echo $params->get('login_width');?>">
			<div class="modal-content">
				<div class="modal-body">        
					<form class="form-vertical" action="<?php echo Route::_('index.php', true); ?>" method="post" id="login-form-<?php echo $module->id; ?>">
					<?php if ($params->get('greeting')) : ?>
						<div class="login-greeting mb-3">
						<?php if ($params->get('name') == 0) : ?>
							<?php echo Text::sprintf('MOD_UT_LOGIN_HINAME', htmlspecialchars($user->get('name'), ENT_COMPAT, 'UTF-8')); ?>
						<?php else : ?>
							<?php echo Text::sprintf('MOD_UT_LOGIN_HINAME', htmlspecialchars($user->get('username'), ENT_COMPAT, 'UTF-8')); ?>
						<?php endif; ?>
						</div>
					<?php endif; ?>
					<?php if ($params->get('profilelink')) : ?>
						<ul class="list-group mb-3">
							<li class="list-group-item">
								<a href="<?php echo Route::_('index.php?option=com_users&view=profile'); ?>">
								<?php echo Text::_('MOD_UT_LOGIN_PROFILE'); ?></a>
							</li>
						</ul>
					<?php endif; ?>
						<div class="logout-button">
							<input type="submit" name="Submit" class="btn btn-primary w-100" value="<?php echo Text::_('JLOGOUT'); ?>" />
							<input type="hidden" name="option" value="com_users" />
							<input type="hidden" name="task" value="user.logout" />
							<input type="hidden" name="return" value="<?php echo $return; ?>" />
							<?php echo HTMLHelper::_('form.token'); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
