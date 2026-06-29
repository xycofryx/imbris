<?php
/********************************************************************
Product		: LADkit
Date		: 1 December 2023
Copyright	: Les Arbres Design 2016-2023
Contact    : https://remository.com
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access'); 

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Toolbar\ToolbarHelper;

class LadkitViewDirAdmin extends HtmlView
{
function display($tpl = null)
{
	LAK_helper::viewStart();
	ToolbarHelper::title("LadKit: ".Text::_('COM_LADKIT_FILE_MANAGER'), 'lad.png');
    $url = Uri::root(true).'/administrator/components/com_ladkit/helpers/file-manager-editable.php';
    echo '<iframe src="'.$url.'" width="100%" height="750" style="border:1px solid lightgray;">Frames not supported</iframe>';
    LAK_helper::viewEnd();
}

}