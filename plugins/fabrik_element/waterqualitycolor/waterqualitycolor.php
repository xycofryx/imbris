<?php
/**
 * Water Quality Color Element
 *
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.element.waterqualitycolor
 * @copyright   Copyright (C) 2005-2026  Media A-Team, Inc. - All rights reserved.
 * @license     GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Profiler\Profiler;

class PlgFabrik_ElementWaterqualitycolor extends PlgFabrik_Element
{
	protected $fieldDesc = 'CHAR(%s)';
	protected $fieldSize = '10';

	/**
	 * Helper function to lookup the label of a specific RGB string from the swatch file
	 */
	protected function getColorLabel($rgb)
	{
		if (empty($rgb) || $rgb == '0,0,0') {
			return 'Unspecified';
		}
		
		$params = $this->getParams();
		$swatch = $params->get('waterqualitycolor-swatch', 'waterquality.js');
		if (empty($swatch)) {
		    $swatch = 'waterquality.js';
		}
		
		$swatchFile = JPATH_ROOT . '/plugins/fabrik_element/waterqualitycolor/swatches/' . $swatch;
		
		if (file_exists($swatchFile)) {
		    $json = file_get_contents($swatchFile);
		    $decoded = json_decode($json, true);
		    if (is_array($decoded)) {
		        foreach ($decoded as $group) {
		            if (isset($group[$rgb])) {
		                return $group[$rgb];
		            }
		        }
		    }
		}
		
		// Fallback for custom colors (returns Hex)
		$parts = explode(',', $rgb);
		if (count($parts) == 3) {
		    return 'Custom: ' . strtoupper(sprintf('#%02x%02x%02x', $parts[0], $parts[1], $parts[2]));
		}
		
		return 'Custom';
	}

	public function renderListData($data, stdClass &$thisRow, $opts = array())
	{
        $profiler = Profiler::getInstance('Application');
        JDEBUG ? $profiler->mark("renderListData: {$this->element->plugin}: start: {$this->element->name}") : null;

        $data              = FabrikWorker::JSONtoData($data, true);
		$layout            = $this->getLayout('list');
		$displayData       = new stdClass;
		
		$formattedData = array();
		foreach ($data as $d) {
		    $obj = new stdClass;
		    $obj->rgb = $d;
		    $obj->label = $this->getColorLabel($d);
		    $formattedData[] = $obj;
		}
		
		$displayData->data = $formattedData;

		return $layout->render($displayData);
	}

	public function storeDatabaseFormat($val, $data)
	{
		$val = parent::storeDatabaseFormat($val, $data);
		return $val;
	}

	public function elementJavascript($repeatCounter)
	{
		if (!$this->isEditable())
		{
			return array();
		}

		$params = $this->getParams();
		$id     = $this->getHTMLId($repeatCounter);
		$data   = $this->getFormModel()->data;
		$value  = $this->getValue($data, $repeatCounter);

		if ($value == 'none' || empty($value))
		{
			$value = '0,0,0'; 
		}

		$vars = explode(",", $value);
		$vars = array_pad($vars, 3, 0);
		$opts = $this->getElementJSOptions($repeatCounter);
		$c    = new stdClass;

		$c->red                 = (int) $vars[0];
		$c->green               = (int) $vars[1];
		$c->blue                = (int) $vars[2];
		$opts->colour           = $c;
		$opts->value            = $vars;
		$opts->showPicker       = (bool) $params->get('show_picker', 1);
		$opts->swatchSizeWidth  = $params->get('swatch_size_width', '25px');
		$opts->swatchSizeHeight = $params->get('swatch_size_height', '25px');
		$opts->swatchWidth      = $params->get('swatch_width', '100%');

		$swatch       = $params->get('waterqualitycolor-swatch', 'waterquality.js');
		if (empty($swatch)) {
		    $swatch = 'waterquality.js';
		}
		
		$swatchFile   = JPATH_ROOT . '/plugins/fabrik_element/waterqualitycolor/swatches/' . $swatch;
		
		$opts->swatch = array();
		if (file_exists($swatchFile)) {
		    $json = file_get_contents($swatchFile);
		    $decoded = json_decode($json, true);
		    if (is_array($decoded)) {
		        $opts->swatch = $decoded;
		    }
		}

		return array('WaterQualityColor', $id, $opts);
	}

	public function getValue($data, $repeatCounter = 0, $opts = array())
	{
		$value = parent::getValue($data, $repeatCounter, $opts);
		$value = strstr($value, '#') ? FabrikString::hex2rgb($value) : $value;
		return $value;
	}

	public function render($data, $repeatCounter = 0)
	{
		$value  = $this->getValue($data, $repeatCounter);
		$params = $this->getParams();

		$layout          = $this->getLayout('form');
		$displayData     = new stdClass;
		$displayData->id = $this->getHTMLId($repeatCounter);
		$displayData->name = $this->getHTMLName($repeatCounter);
		$displayData->value      = empty($value) ? '0,0,0' : $value;
		$displayData->label      = $this->getColorLabel($displayData->value);
		$displayData->editable   = $this->isEditable();
		$displayData->showPicker = (bool) $params->get('show_picker', 1);

		return $layout->render($displayData);
	}

	public function getFieldDescription()
	{
		if ($this->encryptMe())
		{
			return 'BLOB';
		}
		return 'VARCHAR(30)';
	}
}