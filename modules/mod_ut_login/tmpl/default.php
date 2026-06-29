<?php
/**
 * @package     Joomla.Site
 * @subpackage  mod_ut_login
 * @author      Unitemplates http://www.unitemplates.com
 * @copyright   Copyright (C) 2020 - 2024 Unitemplates. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;

$app->getDocument()->getWebAssetManager()
	->useScript('core')
	->useScript('keepalive')
	->useScript('field.passwordview');

Text::script('JSHOWPASSWORD');
Text::script('JHIDEPASSWORD');
?>
		<div style="background-color: red; color: white; padding: 15px; text-align: center; z-index: 9999; position: relative;">
			🚨 CORE FILE IS WORKING! 🚨
		</div>

<div class="mod-ut-login <?php echo $moduleclass_sfx;?>">
	<a href="#" data-bs-toggle="modal" aria-label="<?php echo Text::_('JLOGIN');?>" data-bs-target="#ut-login-<?php echo $module->id;?>" <?php echo $class;?>><?php echo $logintext; ?></a>
	<div class="ut-login modal fade <?php echo $moduleclass_sfx;?>" id="<?php echo 'ut-login-'.$module->id;?>" tabindex="-1" aria-hidden="true">
		<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
			<span aria-hidden="true">&times;</span>
		</button>
		<div class="modal-dialog modal-dialog-centered <?php echo $params->get('login_width');?>">
			<div class="modal-content">
				<div class="modal-body">
					<div><img src="/images/mbscmo-dd01a119.png"></div><br>       
					<form id="login-form-<?php echo $module->id; ?>" action="<?php echo Route::_('index.php', true); ?>" method="post">
						<div id="form-login-username" class="form-group mb-3">
							<?php if (!$params->get('usetext')) : ?>
								<div class="input-group">
									<label for="modlgn-username-<?php echo $module->id; ?>" class="visually-hidden"><?php echo Text::_('MOD_UT_LOGIN_VALUE_USERNAME'); ?></label>
									<span class="input-group-text" title="<?php echo Text::_('MOD_UT_LOGIN_VALUE_USERNAME'); ?>"><span class="fas fa-user" aria-hidden="true"></span></span>
									<input id="modlgn-username-<?php echo $module->id; ?>" type="text" name="username" class="form-control" autocomplete="username" placeholder="<?php echo Text::_('MOD_UT_LOGIN_VALUE_USERNAME'); ?>" />
								</div>
							<?php else : ?>
								<label for="modlgn-username-<?php echo $module->id; ?>"><?php echo Text::_('MOD_UT_LOGIN_VALUE_USERNAME'); ?></label>
								<input id="modlgn-username-<?php echo $module->id; ?>" type="text" name="username" class="form-control" autocomplete="username" placeholder="<?php echo Text::_('MOD_UT_LOGIN_VALUE_USERNAME'); ?>" />
							<?php endif; ?>
						</div>

						<div id="form-login-password" class="form-group mb-3">
							<?php if (!$params->get('usetext')) : ?>
								<div class="input-group">
									<label for="modlgn-passwd-<?php echo $module->id; ?>" class="visually-hidden"><?php echo Text::_('JGLOBAL_PASSWORD'); ?></label>
									<span class="input-group-text" title="<?php echo Text::_('JGLOBAL_PASSWORD'); ?>"><span class="fas fa-lock" aria-hidden="true"></span></span>
									<input id="modlgn-passwd-<?php echo $module->id; ?>" type="password" name="password" autocomplete="current-password" class="form-control" placeholder="<?php echo Text::_('JGLOBAL_PASSWORD'); ?>" />
									<button type="button" class="btn btn-secondary input-password-toggle">
										<span class="icon-eye icon-fw" aria-hidden="true"></span>
										<span class="visually-hidden"><?php echo Text::_('JSHOWPASSWORD'); ?></span>
									</button>
								</div>
							<?php else : ?>
								<label for="modlgn-passwd-<?php echo $module->id; ?>"><?php echo Text::_('JGLOBAL_PASSWORD'); ?></label>
								<input id="modlgn-passwd-<?php echo $module->id; ?>" type="password" name="password" autocomplete="current-password" class="form-control" placeholder="<?php echo Text::_('JGLOBAL_PASSWORD'); ?>" />
							<?php endif; ?>
						</div>

						<?php if (count($twofactormethods) > 1) : ?>
							<div id="form-login-secretkey" class="form-group mb-3">
								<?php if (!$params->get('usetext')) : ?>
									<div class="input-group">
										<label for="modlgn-secretkey-<?php echo $module->id; ?>" class="visually-hidden"><?php echo Text::_('JGLOBAL_SECRETKEY'); ?></label>
										<span class="input-group-text" title="<?php echo Text::_('JGLOBAL_SECRETKEY'); ?>"><span class="fas fa-star" aria-hidden="true"></span></span>
										<input id="modlgn-secretkey-<?php echo $module->id; ?>" autocomplete="one-time-code" type="text" name="secretkey" class="form-control" placeholder="<?php echo Text::_('JGLOBAL_SECRETKEY'); ?>" />
										<button class="btn btn-secondary hasTooltip" type="button" title="<?php echo Text::_('JGLOBAL_SECRETKEY_HELP'); ?>">
											<span class="fas fa-life-ring"></span>
										</button>									</div>
								<?php else : ?>
									<label for="modlgn-secretkey-<?php echo $module->id; ?>"><?php echo Text::_('JGLOBAL_SECRETKEY'); ?></label>
									<input id="modlgn-secretkey-<?php echo $module->id; ?>" autocomplete="one-time-code" type="text" name="secretkey" class="form-control" placeholder="<?php echo Text::_('JGLOBAL_SECRETKEY'); ?>" />
									<small class="form-text text-muted"><span class="fa fa-asterisk" aria-hidden="true"></span> <?php echo Text::_('JGLOBAL_SECRETKEY_HELP'); ?></small>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php if (PluginHelper::isEnabled('system', 'remember')) : ?>
							<div id="form-login-remember-<?php echo $module->id; ?>" class="form-group form-check mb-3">
								<input id="modlgn-remember" type="checkbox" name="remember" class="form-check-input" value="yes"/>
								<label for="modlgn-remember" class="control-label"><?php echo Text::_('MOD_UT_LOGIN_REMEMBER_ME'); ?></label>
							</div>
						<?php endif; ?>

						<?php foreach($extraButtons as $button):
							$dataAttributeKeys = array_filter(array_keys($button), function ($key) {
								return substr($key, 0, 5) == 'data-';
							});
							?>
							<div class="mod-login__submit form-group">
								<!-- <button type="button"
										class="btn btn-secondary w-100 mt-4 <?php echo $button['class'] ?? '' ?>"
										<?php foreach ($dataAttributeKeys as $key): ?>
										<?php echo $key ?>="<?php echo $button[$key] ?>"
										<?php endforeach; ?>
										<?php if ($button['onclick']): ?>
										onclick="<?php echo $button['onclick'] ?>"
										<?php endif; ?>
										title="<?php echo Text::_($button['label']) ?>"
										id="<?php echo $button['id'] ?>"
										>
									<?php if (!empty($button['icon'])): ?>
										<span class="<?php echo $button['icon'] ?>"></span>
									<?php elseif (!empty($button['image'])): ?>
										<?php echo $button['image']; ?>
									<?php elseif (!empty($button['svg'])): ?>
										<?php echo $button['svg']; ?>
									<?php endif; ?>
									<?php echo Text::_($button['label']) ?>
								</button> -->

								<button type="button"
										class="btn btn-dark w-100 <?php echo $button['class'] ?? '' ?>"
										<?php foreach ($dataAttributeKeys as $key): ?>
										<?php echo $key ?>="<?php echo $button[$key] ?>"
										<?php endforeach; ?>
										<?php if ($button['onclick']): ?>
										onclick="<?php echo $button['onclick'] ?>"
										<?php endif; ?>
										title="<?php echo Text::_($button['label']) ?>"
										id="<?php echo $button['id'] ?>"
										>
									<!-- <?php if (!empty($button['icon'])): ?>
										<span class="<?php echo $button['icon'] ?>"></span>
									<?php elseif (!empty($button['image'])): ?>
										<?php echo $button['image']; ?>
									<?php elseif (!empty($button['svg'])): ?>
										<?php echo $button['svg']; ?>
									<?php endif; ?> -->
									<?php echo Text::_($button['label']) ?>
								</button>
							</div>
						<?php endforeach; ?>

						<div id="form-login-submit-<?php echo $module->id; ?>" class="form-group mb-3">
							<button type="submit" name="Submit" class="btn btn-primary w-100 login-button"><?php echo Text::_('JLOGIN'); ?></button>
						</div>

						<?php $usersConfig = ComponentHelper::getParams('com_users'); ?>
						<ul class="list-group">
							<?php if ($usersConfig->get('allowUserRegistration')) : ?>
								<li class="list-group-item">
									<a href="<?php echo Route::_($registerLink); ?>">
									<?php echo Text::_('MOD_UT_LOGIN_REGISTER'); ?> <span class="fas fa-arrow-right" aria-hidden="true"></span></a>
								</li>
							<?php endif; ?>
							<li class="list-group-item">
								<a href="<?php echo Route::_('index.php?option=com_users&view=remind'); ?>">
								<?php echo Text::_('MOD_UT_LOGIN_FORGOT_YOUR_USERNAME'); ?></a>
							</li>
							<li class="list-group-item">
								<a href="<?php echo Route::_('index.php?option=com_users&view=reset'); ?>">
								<?php echo Text::_('MOD_UT_LOGIN_FORGOT_YOUR_PASSWORD'); ?></a>
							</li>
						</ul>

						<input type="hidden" name="option" value="com_users" />
						<input type="hidden" name="task" value="user.login" />
						<input type="hidden" name="return" value="<?php echo $return; ?>" />
						<?php echo HTMLHelper::_('form.token'); ?>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
