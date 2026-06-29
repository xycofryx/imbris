<?php
/**
 * Advanced Date Element for Fabrik
 *
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.element.advanceddate
 */

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Date\Date;
use Joomla\Utilities\ArrayHelper;
use Fabrik\Helpers\Php;

class PlgFabrik_ElementAdvanceddate extends PlgFabrik_ElementList
{
	protected $resetToGMT = true;

	public function getFieldDescription()
	{
		return "DATETIME";
	}

	public function renderListData($data, stdClass &$thisRow, $opts = array())
	{
		if ($data == '') return parent::renderListData($data, $thisRow, $opts);

		$timeZone = new \DateTimeZone($this->config->get('offset'));
		$params   = $this->getParams();
		$data     = FabrikWorker::JSONtoData($data, true);
		
		$f = $params->get('advanceddate_table_format', 'Y-m-d');
		if ($params->get('advanceddate_showtime', 0)) {
		    $f .= ' ' . ($params->get('advanceddate_time_24', 1) ? 'H:i' : 'h:i A');
		}

		$format = array();
		foreach ($data as $d)
		{
			if (FabrikWorker::isDate($d)) {
				$date = Factory::getDate($d);
				if ($this->shouldApplyTz('list')) {
					$date->setTimeZone($timeZone);
				}
				$format[] = $date->format($f, true);
			} else {
				$format[] = '';
			}
		}

		$data = json_encode($format);
		return parent::renderListData($data, $thisRow, $opts);
	}

	public function render($data, $repeatCounter = 0)
	{
		$document = Factory::getDocument();
		
		// Load Flatpickr & FontAwesome natively
		$document->addStyleSheet('https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css');
		$document->addScript('https://cdn.jsdelivr.net/npm/flatpickr');
		$document->addStyleSheet('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css');

		// CRITICAL CSS FIX: Protect Flatpickr's Year input from Joomla/Bootstrap global CSS overrides
		$document->addStyleDeclaration("
			.flatpickr-calendar .flatpickr-current-month .numInputWrapper {
				display: inline-block !important;
				width: 6.5ch !important;
				visibility: visible !important;
			}
			.flatpickr-calendar .flatpickr-current-month input.cur-year {
				display: inline-block !important;
				width: 100% !important;
				height: auto !important;
				padding: 0 0 0 0.5ch !important;
				margin: 0 !important;
				background: transparent !important;
				border: none !important;
				box-shadow: none !important;
				color: inherit !important;
				font-family: inherit !important;
				font-size: inherit !important;
				font-weight: bold !important;
				line-height: inherit !important;
				vertical-align: baseline !important;
				visibility: visible !important;
				opacity: 1 !important;
			}
		");

		$name   = $this->getHTMLName($repeatCounter);
		$id     = $this->getHTMLId($repeatCounter);
		$params = $this->getParams();
		
		$format = $params->get('advanceddate_form_format', 'Y-m-d');
		$showTime = $params->get('advanceddate_showtime', 0);
		if ($showTime) {
		    $format .= ' ' . ($params->get('advanceddate_time_24', 1) ? 'H:i' : 'h:i A');
		    if ($params->get('advanceddate_show_seconds', 0)) $format .= ':s';
		}

		$gmt = $this->getValue($data, $repeatCounter);
		$val = '';
		
		if (FabrikWorker::isDate($gmt)) {
			$localDate = $this->displayDate($gmt);
			$val = $localDate->format($format, true);
		}

		if (!$this->isEditable()) {
			return $val;
		}

		$layout = $this->getLayout('form');
		$displayData = new stdClass;
		$displayData->id = $id;
		$displayData->name = $name;
		$displayData->value = $val;
		$displayData->showTime = $showTime;
		$displayData->allowTyping = (bool) $params->get('advanceddate_allow_typing_in_field', 1);
		$displayData->placeholder = $params->get('placeholder', 'Select date...');
		$displayData->readonly = !$displayData->allowTyping;

		return $layout->render($displayData);
	}

	public function elementJavascript($repeatCounter)
	{
		$params = $this->getParams();
		$id     = $this->getHTMLId($repeatCounter);
		$opts   = $this->getElementJSOptions($repeatCounter);

		$opts->showtime    = (bool) $params->get('advanceddate_showtime', 0);
		$opts->time_24hr   = (bool) $params->get('advanceddate_time_24', 1);
		$opts->showSeconds = (bool) $params->get('advanceddate_show_seconds', 0);
		
		$format = $params->get('advanceddate_form_format', 'Y-m-d');
		if ($opts->showtime) {
		    $format .= ' ' . ($opts->time_24hr ? 'H:i' : 'h:i K'); // K is Flatpickr AM/PM
		    if ($opts->showSeconds) $format .= ':S';
		}
		
		$opts->dateFormat = $format;
		$opts->minDate    = $params->get('advanceddate_min_date', '');
		$opts->maxDate    = $params->get('advanceddate_max_date', '');
		$opts->allowedDates = $this->getAllowedPHPDates();

		return array('FbAdvancedDate', $id, $opts);
	}

	protected function displayDate($gmt)
	{
		$date = Factory::getDate($gmt);
		if ($this->shouldApplyTz()) {
			$timeZone = new \DateTimeZone($this->config->get('offset'));
			$date->setTimeZone($timeZone);
		}
		return $date;
	}

	protected function shouldApplyTz($view = 'form')
	{
		if ($view == 'email') return false;

		$formModel    = $this->getFormModel();
		$params       = $this->getParams();
		$storeAsLocal = (bool) $params->get('advanceddate_store_as_local', 0);
		$newRecord    = $formModel->isNewRecord();
		$alwaysToday  = $params->get('advanceddate_alwaystoday', false);
		$defaultToday = $params->get('advanceddate_defaulttotoday', false);

		if ($storeAsLocal) {
			if ($view === 'list') return false;
			if ($newRecord && ($alwaysToday || $defaultToday || $formModel->hasErrors())) return true;
			if (!$newRecord) return false;
		} else {
			if ($newRecord && ($alwaysToday || $defaultToday || $formModel->hasErrors() || $view === 'list')) return true;
			if (!$newRecord) return true;
		}
		return false;
	}

	public function storeDatabaseFormat($val, $data)
	{
		$val = is_array($val) ? array_shift($val) : urldecode($val);
		$params = $this->getParams();
		
		if ($params->get('advanceddate_alwaystoday', false)) {
			$date = Factory::getDate('now', $params->get('advanceddate_store_as_local', 0) ? new \DateTimeZone($this->config->get('offset')) : null);
			return $date->toSql(true);
		}

		if (!FabrikWorker::isDate($val)) return null;

		$timeZone = new \DateTimeZone($this->config->get('offset'));
		$val = Factory::getDate($val, $timeZone)->toSql((bool) $params->get('advanceddate_store_as_local', false));
		return $val;
	}

	public function getValue($data, $repeatCounter = 0, $opts = array())
	{
		$params       = $this->getParams();
		$alwaysToday  = $params->get('advanceddate_alwaystoday', false);
		$defaultToday = $params->get('advanceddate_defaulttotoday', false);
		$formModel    = $this->getFormModel();
		$value        = parent::getValue($data, $repeatCounter, $opts);

		$value = is_array($value) ? array_shift($value) : trim($value??"", "'");
        $value = $value == "" ? null : $value;

		if (FabrikWorker::inFormProcess()) return $value;

		if ($formModel->isEditable() && ($alwaysToday || (($formModel->isNewRecord() || $this->newGroup) && $defaultToday))){
			$value = 'now';
		}

		if ($value === null) return $value;

		$timeZone = new \DateTimeZone($this->config->get('offset'));
		$date     = Factory::getDate($value, $timeZone);

		if ($formModel->isNewRecord() && $value !== '') {
			if (!$defaultToday && !$formModel->failedValidation()) {
				return $date->format('Y-m-d H:i:s');
			}
			$date->setTimeZone(new \DateTimeZone('UTC'));
			return $date->format('Y-m-d H:i:s');
		}

		$local = $formModel->hasErrors() ? false : ($params->get('advanceddate_store_as_local', 0) == 1);
		if ($formModel->hasErrors() && $params->get('advanceddate_store_as_local', 0) == 0) $local = false;		
		
		return $date->toSQL($local);
	}

	protected function getAllowedPHPDates()
	{
		$params = $this->getParams();
		$php    = $params->get('advanceddate_allow_php_func', '');
		if ($php === '') return array();

		FabrikWorker::clearEval();
		$dates = Php::Eval(['code' => $php, 'vars'=>['data'=>$this->getFormModel()->data]]);
		return is_array($dates) ? array_values($dates) : array();
	}
	
	public function preProcess($c)
	{
		$form = $this->getFormModel();
		$data = unserialize(serialize($form->formData));
		$key  = $this->getFullName(true, false);
		
		if (empty($data[$key])) {
			$form->updateFormData($key, null);
			$form->updateFormData($key . '_raw', null);
			$this->app->input->post->set($key, null);
			$this->app->input->post->set($key . '_raw', null);
		}
	}
}