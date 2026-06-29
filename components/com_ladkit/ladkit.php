<?php
/********************************************************************
Product		: LadKit
Date		: 1 December 2023
Copyright	: Les Arbres Design 2009-2023
Contact    : https://remository.com
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Factory;

require_once( JPATH_SITE.'/components/com_ladkit/controller.php' );
$controller = new LadKitController();

$input = Factory::getApplication()->input;
$task = $input->get('task', '', 'STRING');
$view = $input->get('view', '', 'STRING');
$entry = $input->get('entry', '', 'STRING');

$app = Factory::getApplication();
$secret = $app->get('secret');

if (($view != 'error') && ($entry != $secret))  // requests from the back end must supply the secret parameter
    {
    http_response_code(400);    // bad request
    exit;
    }

$controller->execute($task);

$controller->redirect();
