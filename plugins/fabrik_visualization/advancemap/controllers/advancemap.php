<?php
/**
 * Fabrik Advance Map Viz Controller
 *
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.visualization.advancemap
 * @copyright   Copyright (C) 2005-2026  Media A-Team, Inc. - All rights reserved.
 * @license     GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

jimport('joomla.application.component.controller');

/**
 * Fabrik Advance Map Viz Controller
 *
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.visualization.advancemap
 * @since       4.0
 */
class FabrikControllerVisualizationadvancemap extends FabrikControllerVisualization
{
	/**
	 * Ajax markers
	 *
	 * @param   string $tmpl Template
	 *
	 * @return  void
	 */
	public function ajax_getMarkers($tmpl = 'default')
	{
		$viewName = 'advancemap';
		$model    = $this->getModel($viewName);
		$id       = $this->input->getInt('visualizationid', 0);
		$model->setId($id);
		$model->onAjax_getMarkers();
	}
}