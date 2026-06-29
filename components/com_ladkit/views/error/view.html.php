<?php
/********************************************************************
Product		: LadKit
Date		: 1 December 2023
Copyright	: Les Arbres Design 2017-2023
Contact    : https://remository.com
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;

class LadkitViewError extends HtmlView
{
function display($tpl = null)
{
	echo '<h1>Generate a PHP Error</h1>';
	echo '<p>PHP: '.PHP_VERSION.'</p>';
	echo '<form method="post" >';
	echo '<input type="hidden" name="option" value="com_ladkit">';
	echo '<input type="hidden" name="task" value="error">';
	echo '<select name="error_type" style="height:36px;font-size:18px;border:1px solid lightgray;border-radius:3px;width:auto">';
	echo '<option value="1">Undefined variable</option>';
    if (version_compare(PHP_VERSION,"8.0.0","<"))
		echo '<option value="2">Array syntax deprecated in PHP 7.4</option>';
	else
		echo '<option value="2">Array syntax unsupported in PHP 8</option>';
	echo '<option value="3">Creating default object from empty value</option>';
	echo '<option value="4">Call to undefined function</option>';
	echo '<option value="5">Divide by zero</option>';
	echo '<option value="6">Unhandled exception</option>';
	echo '<option value="7">Unsupported operand types in PHP 8</option>';
	echo '<option value="8">Strftime deprecated in PHP 8.1</option>';
	
	echo '</select>';
	echo '<br><input type="submit" value="Go" style="margin-top:10px;height:36px;padding:5px 20px;background-color:#90a4ae;color:white;font-size:18px;border:1px solid gray;border-radius:3px;cursor:pointer;">';
	echo "</form>";
}

}
