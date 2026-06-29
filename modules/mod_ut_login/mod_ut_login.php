<?php
/**
 * @package     Joomla.Site
 * @subpackage  mod_login
 * @author      Unitemplates http://www.unitemplates.com
 * @copyright   Copyright (C) 2020 - 2024 Unitemplates. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\AuthenticationHelper;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\Module\UtLogin\Site\Helper\UtLoginHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

$params->def('greeting', 1);

// HTML IDs
$formId           = 'login-form-' . $module->id;
$type             = UtLoginHelper::getType();
$return           = UtLoginHelper::getReturnUrl($params, $type);
$registerLink     = UtLoginHelper::getRegistrationUrl($params);
$twofactormethods = AuthenticationHelper::getTwoFactorMethods();
$extraButtons     = AuthenticationHelper::getLoginButtons($formId);
$user             = Factory::getUser();
$layout           = $params->get('layout', 'default');

HTMLHelper::_('stylesheet', 'modules/mod_ut_login/css/ut_login.min.css', [], ['rel' => 'preload', 'as' => 'style', 'onload' =>'this.onload=null;this.rel="stylesheet"']);

$moduleclass_sfx = $params->get( 'moduleclass_sfx' );
//Access text and icons
$text = $params->get('login_text');

if($text == 'icon'){
	$logintext = '<i class="fas fa-user"></i>';
} elseif ($text =='text' || $text == 'button'){
	$logintext =  (!$user->guest) ? Text::_('JLOGOUT') : Text::_('JLOGIN');	
} else {
	$logintext =  (!$user->guest) ? Text::_('JLOGOUT').' <i class="fas fa-sign-out-alt"></i>' : '<i class="fas fa-sign-in-alt"></i> '.Text::_('JLOGIN');
}

$button_size = 'btn-'.$params->get('button_size');
$button_color = 'btn-'.$params->get('button_color');
$class = (($text == 'button') || ($text == 'buttonicon')) ? ' class="btn '.$button_color. ' '. $button_size.'"' : '';

// Logged users must load the logout sublayout
if (!$user->guest)
{
	$layout .= '_logout';
}

require ModuleHelper::getLayoutPath('mod_ut_login', $layout);
?>

<script>
	window.addEventListener('load', function () {
		// 1. Safely move the login module
		const loginModule = document.getElementById('ut-login-<?php echo $module->id;?>');
		if (loginModule) {
			document.body.append(loginModule);
		}

		// 2. Safely check for scrollbar and update header
		const header = document.getElementById('sp-header');
		const hasScrollbar = window.innerWidth > document.documentElement.clientWidth;

		// The '&&' ensures we only call .classList if 'header' is not null
		if (header && hasScrollbar) {
			header.classList.add('modal-scroll');
		}
	});

	// window.addEventListener('load', function () {
	// 	document.body.append(document.getElementById('ut-login-<?php echo $module->id;?>'));
	// 	let hasScrollbar = window.innerWidth > document.documentElement.clientWidth;
	// 	if(hasScrollbar){
	// 		document.getElementById('sp-header').classList.add('modal-scroll');
	// 	}
	// });
</script>
