<?php
/********************************************************************
Product		: LADkit
Date		: 1 December 2023
Copyright	: Les Arbres Design 2016-2023
Contact    : https://remository.com
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\Controller\BaseController;

class LADkitController extends BaseController
{
function display($cachable = false, $urlparams = false)
{
    $view = $this->input->get('view','info', 'STRING');
	LAK_helper::addSubMenu($view);
	$view = $this->getView($view, 'html');
	$view->display();
}

}