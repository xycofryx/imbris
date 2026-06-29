<?php
/**
 * Database Join Plus Element
 *
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.element.databasejoinplus
 * @copyright   Copyright (C) 2005-2026  Media A-Team, Inc. - All rights reserved.
 * @license     GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Layout\LayoutInterface;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Profiler\Profiler;
use Joomla\String\StringHelper;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Fabrik\Helpers\Php;

/**
 * Plugin element to render list of data looked up from a database table
 * Can render as checkboxes, radio buttons, select lists, multi select lists and auto-complete
 *
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.element.databasejoinplus
 * @since       3.0
 */
class PlgFabrik_ElementDatabasejoinplus extends PlgFabrik_ElementList
{
	protected $cn = null;
	protected $joinDb = null;
	protected $join = null;
	protected $sql = array();
	protected $optionVals = array();
	protected $optionLabels = array();
	protected $linkedForms = null;
	public $autocomplete_where = '';
	protected $dbname = null;
	protected $labelParam = 'join_val_column';
	protected $concatLabelParam = 'join_val_column_concat';
	protected $valueFormat = 'array';
	protected $orderBy = '';
	public $_rawFilter = false;
	public $labelParamVal = null;
	public $joinLabelCols = null;

	public function getAsField_html(&$aFields, &$aAsFields, $opts = array())
	{
		if ($this->isJoin())
		{
			return parent::getAsField_html($aFields, $aAsFields, $opts);
		}

		$table      = $this->actualTableName();
		$params     = $this->getParams();
		$db         = FabrikWorker::getDbo();
		$listModel  = $this->getlistModel();
		$element    = $this->getElement();
		$connection = $listModel->getConnection();

		$fullElName = FArrayHelper::getValue($opts, 'alias', $table . '___' . $element->name);

		if ($params->get('join_conn_id') == $connection->get('id') || $element->plugin != 'databasejoinplus')
		{
			$join = $this->getJoin();

			if (!$join)
			{
				return false;
			}

			$tables = $this->getFormModel()->getLinkedFabrikLists($params->get('join_db_name'));

			$keyTable = isset($join->keytable) ? $join->keytable : $join->join_from_table;
			$k        = FabrikString::safeColName($keyTable . '.' . $element->name);
			$k2       = $this->getJoinLabelColumn();

			if (FArrayHelper::getValue($opts, 'inc_raw', true))
			{
				$aFields[]   = $k . ' AS ' . $db->qn($fullElName . '_raw');
				$aAsFields[] = $db->qn($fullElName . '_raw');
			}

			$aFields[]   = $k2 . ' AS ' . $db->qn($fullElName);
			$aAsFields[] = $db->qn($fullElName);
		}
		else
		{
			$aFields[]   = $db->qn($table . '.' . $element->name) . ' AS ' . $db->qn($fullElName);
			$aAsFields[] = $db->qn($fullElName);
		}
	}

	public function getSlugName($raw = false)
	{
		return $raw ? parent::getSlugName($raw) : $this->getJoinLabelColumn();
	}

	public function getRawColumn($useStep = true)
	{
		$join = $this->getJoin();

		if (!$join)
		{
			return;
		}

		$element = $this->getElement();
		$k       = isset($join->keytable) ? $join->keytable : $join->join_from_table;
		$name    = $element->name . '_raw';

		return $useStep ? $k . '___' . $name : FabrikString::safeColName($k . '.' . $name);
	}

	protected function filterValueList_Exact($normal, $tableName = '', $label = '', $id = '', $incjoin = true)
	{
		if ($this->isJoin())
		{
			$fbConfig = ComponentHelper::getParams('com_fabrik');
			$limit    = $fbConfig->get('filter_list_max', 100);
			$rows     = array_values($this->checkboxRows(null, null, null, null, 0, $limit));
		}
		else
		{
			if ($this->app->input->get('method') === 'autocomplete_options')
			{
				$data = array();
				$opts = array();
				$v    = $this->app->input->get('value', '', 'string');

				$params                   = $this->getParams();
				$this->autocomplete_where = $this->_autocompleteWhere($params->get('dbjoin_autocomplete_how', 'contains'), $label, $v);
				$rows                     = $this->_getOptionVals($data, 0, true, $opts);
			}
			else
			{
				$rows = parent::filterValueList_Exact($normal, $tableName, $label, $id, $incjoin);
			}
		}

		return $rows;
	}

	public function getJoinLabelColumn($useStep = false)
	{
		if (!isset($this->joinLabelCols))
		{
			$this->joinLabelCols = array();
		}

		if (array_key_exists((int) $useStep, $this->joinLabelCols))
		{
			return $this->joinLabelCols[(int) $useStep];
		}

		$params = $this->getParams();
		$db     = $this->getDb();
		$join   = $this->getJoin();

		if (is_object($join) && ($params->get($this->concatLabelParam) != ''))
		{
			if ($this->app->input->get('override_join_val_column_concat', '0') !== '1')
			{
				$val                                 = $this->parseThisTable($params->get($this->concatLabelParam), $join);
				$w                                   = new FabrikWorker;
				$val                                 = $w->parseMessageForPlaceHolder($val, array(), false, false, null, false);
				$this->joinLabelCols[(int) $useStep] = 'CONCAT_WS(\'\', ' . $val . ')';

				return 'CONCAT_WS(\'\', ' . $val . ')';
			}
		}

		$label = $this->getJoinLabel();

		$label                               = $params->get($label, $label);
		$joinTableName                       = is_object($join) ? $join->table_join_alias : '';
		$this->joinLabelCols[(int) $useStep] = $useStep ? $joinTableName . '___' . $label : $db->qn($joinTableName . '.' . $label);

		return $this->joinLabelCols[(int) $useStep];
	}

	protected function parseThisTable($string, $join = null, $alias = null)
	{
		if (is_null($join))
		{
			$join = $this->getJoin();
		}

		if (is_null($alias))
		{
			$alias = $join->table_join_alias;
		}

		return str_replace('{thistable}', FabrikString::safeNameQuote($alias), $string);
	}

	protected function getJoinLabel()
	{
		$join = $this->getJoin();

		if (!$join)
		{
			return false;
		}

		$label = FabrikString::shortColName($join->params->get('join-label'));

		if ($label == '')
		{
			if (!$this->isJoin())
			{
			    throw new RuntimeException('db join: Could not find the join label for ' .
					$this->getElement()->get('name') . ' try unlinking and saving it',500);																   
			}

			$label = $this->getElement()->name;
		}

		return $label;
	}

	public function getAsField_csv(&$aFields, &$aAsFields, $table = '')
	{
		$this->getAsField_html($aFields, $aAsFields, $table);
	}

	protected function getJoin()
	{
		if (isset($this->join))
		{
			return $this->join;
		}

		$input   = $this->app->input;
		$element = $this->getElement();

		if ($element->get('published') == 0)
		{
			return false;
		}

		if (!$this->getFormModel()->getForm()->record_in_database)
		{
			$joinModel  = BaseDatabaseModel::getInstance('Join', 'FabrikFEModel');
			$this->join = $joinModel->getJoinFromKey('element_id', $element->get('id'));

			return $this->join;
		}
		else
		{
			$listModel = $this->getlistModel();
			$table     = $listModel->getTable();
			$joins     = $listModel->getJoins();

			foreach ($joins as $join)
			{
				if ($join->element_id == $element->get('id'))
				{
					$this->join = $join;

					if (is_string($this->join->params))
					{
						$this->join->params = new Registry($this->join->params);
					}

					return $this->join;
				}
			}

			$config        = array();
			$config['dbo'] = FabrikWorker::getDbo(true);
			$this->join    = Table::getInstance('Join', 'FabrikTable', $config);

			if ($this->join->load(array('element_id' => $element->get('id'))))
			{
				if (is_string($this->join->params))
				{
					$this->join->params = new Registry($this->join->params);
				}

				return $this->join;
			}
		}

		$data       = array('id' => 0, 'group_id' => $element->get('group_id'));
		$this->join = $this->updateFabrikJoin($data, $element->get('id'), $this->getDbName(), $this->getJoinValueFieldName(), $this->getLabelParamVal());

		$this->getlistModel()->getJoins();
		$j         = (object) $this->join->getProperties();
		$j->params = (string) $j->params;
		$this->getlistModel()->makeJoinAliases($j);

		if ($this->join)
		{
			return $this->join;
		}

		if (!in_array($input->get('task'), array('inlineedit', 'form.inlineedit')) && $input->get('format') !== 'raw')
		{
			throw new RuntimeException('unable to process db join element id:' . $element->id, 500);
		}

		return false;
	}

	public function getJoins()
	{
		$db = FabrikWorker::getDbo(true);

		if (!isset($this->_aJoins))
		{
			$query = $db->getQuery(true);
			$query->select('*')->from('#__fabrik_joins')->where('element_id = ' . (int) $this->id)->orderby('id');
			$db->setQuery($query);
			$this->_aJoins = $db->LoadObjectList();
		}

		return $this->_aJoins;
	}

	public function getJoinsToThisKey(&$table)
	{
		$db    = FabrikWorker::getDbo(true);
		$query = $db->getQuery(true);
		$query->select('*, t.label AS tablelabel')->from('#__fabrik_elements AS el')
			->join('LEFT', '#__fabrik_formgroup AS fg ON fg.group_id = el.group_id')
			->join('LEFT', '#__fabrik_forms AS f ON f.id = fg.form_id')
			->join('LEFT', ' #__fabrik_tables AS t ON t.form_id = f.id')
			->where('plugin = ' . $db->quote('databasejoinplus'))
			->where('join_db_name = ' . $db->quote($table->get('db_table_name')))
			->where('join_conn_id = ' . (int) $table->get('connection_id'));
		$db->setQuery($query);

		return $db->loadObjectList();
	}

	protected function evalOptions(&$opts)
	{
		$params = $this->getParams();
		$eval   = $params->get('dabase_join_label_eval');

		if (trim($eval) !== '')
		{
			foreach ($opts as $key => &$opt)
			{
				FabrikWorker::clearEval();
				if (Php::Eval(['code' => $eval, 'vars'=>['opt'=>$opt, 'data'=>$this->data]]) === false) 
				{
					unset($opts[$key]);
				}
				FabrikWorker::logEval(false, 'Caught exception on eval of databasejoinplus option' . $key . ': %s');
			}
		}
	}

	protected function _getOptionVals($data = array(), $repeatCounter = 0, $incWhere = true, $opts = array())
	{
		$params = $this->getParams();
		$db     = $this->getDb();
		$displayType = $this->getDisplayType();
		$value       = (array) $this->getValue($data, $repeatCounter, $opts);

		if ($displayType === 'auto-complete' && empty($this->autocomplete_where))
		{
			if (!empty($value) && $value[0] !== '')
			{
				$quoteV = array();

				foreach ($value as $v)
				{
					$quoteV[] = $db->quote($v);
				}

				$this->autocomplete_where = $this->getJoinValueColumn() . ' IN (' . implode(', ', $quoteV) . ')';
			}
			else
			{
				$this->autocomplete_where = '7 = -7';
			}
		}

		$opts['repeatCounter'] = $repeatCounter;
		$sql = $this->buildQuery($data, $incWhere, $opts);

		if (!$sql)
		{
			return array();
		}
		$sqlKey = (string) $sql;

		if (isset($this->optionVals[$sqlKey]))
		{
			return $this->optionVals[$sqlKey];
		}

		$db->setQuery($sql);
		FabrikHelperHTML::debug((string) $db->getQuery(), $this->getElement()->name . ' databasejoinplus element: get options query');
		$this->optionVals[$sqlKey] = $db->loadObjectList();
		FabrikHelperHTML::debug($this->optionVals, 'databasejoinplus elements');

		if (!is_array($this->optionVals[$sqlKey]))
		{
			$this->optionVals[$sqlKey] = array();
		}

		$eval = $params->get('dabase_join_label_eval');

		foreach ($this->optionVals[$sqlKey] as $key => &$opt)
		{
			if ($this->emptyConcatString($opt->text))
			{
				$opt->text = '';
			}

			if (!empty($eval) && trim($eval) !== '')
			{
				FabrikWorker::clearEval();
				if (Php::Eval(['code' => $eval, 'vars'=>['opt'=>$opt, 'data'=>$data]]) === false)
				{
					unset($this->optionVals[$sqlKey][$key]);
				}
				FabrikWorker::logEval(false, 'Caught exception on eval of databasejoinplus label' . $key . ': %s');
			}
		}

		$displayType = $this->getDisplayType();

		if ($this->canUse() && $displayType != 'radio' && $displayType != 'checkbox')
		{
			foreach ($this->optionVals[$sqlKey] as $key => &$opt)
			{
				$opt->text = strip_tags($opt->text??'');
			}
		}

		return $this->optionVals[$sqlKey];
	}

	protected function emptyConcatString($label)
	{
		$params = $this->getParams();
		$concat = $params->get($this->concatLabelParam, '');

		if ($concat === '' || !$params->get('clean_concat', false))
		{
			return false;
		}

		$bits      = explode(',', $concat);
		$countBits = count($bits);

		for ($i = 0; $i < $countBits; $i++)
		{
			if (strstr(trim($bits[$i]), '{thistable}.'))
			{
				unset($bits[$i]);
			}
			else
			{
				$bits[$i] = FabrikString::ltrimword($bits[$i], "'");
				$bits[$i] = FabrikString::rtrimword($bits[$i], "'");
			}
		}

		if ($label == implode($bits))
		{
			return true;
		}

		return false;
	}

	private function addSpaceToEmptyLabels(&$rows, $txt = 'text')
	{
		foreach ($rows as &$t)
		{
			if ($t->$txt == '')
			{
				$t->$txt = '&nbsp;';
			}
		}
	}

	protected function _getOptions($data = array(), $repeatCounter = 0, $incWhere = true, $opts = array())
	{
		$params = $this->getParams();
		$this->getDb();
		$tmp     = array();
		$aDdObjs = $this->_getOptionVals($data, $repeatCounter, $incWhere, $opts);

		foreach ($aDdObjs as &$o)
		{
			$o->text = html_entity_decode($o->text, ENT_QUOTES | ENT_XML1, 'UTF-8');

			if ($this->getDisplayType() != 'radio' && $this->getDisplayType() != 'checkbox')
			{
				$o->text = htmlspecialchars($o->text, ENT_NOQUOTES, 'UTF-8', false);
			}

			$o->text = Text::_($o->text);
		}

		if (is_array($aDdObjs))
		{
			$tmp = array_merge($tmp, $aDdObjs);
		}

		$this->addSpaceToEmptyLabels($tmp);

		if ($this->showPleaseSelect())
		{
			array_unshift($tmp, HTMLHelper::_('select.option', $params->get('database_join_noselectionvalue', 0), $this->_getSelectLabel()));
			if ($params->get('join_desc_column', '') !== '')
			{
				$tmp[0]->description = '';
			}
		}

		return $tmp;
	}

	protected function _getSelectLabel($filter = false)
	{
		$params = $this->getParams();
		$label  = $params->get('database_join_noselectionlabel');

		if (!empty($label) && strstr($label, '::'))
		{
			$labels = explode('::', $label);
			$label  = $filter ? $labels[1] : $labels[0];
		}

		if (!$filter && $label == '')
		{
			$label = 'COM_FABRIK_PLEASE_SELECT';
		}

		return Text::_($label);
	}

	protected function showPleaseSelect()
	{
		$params      = $this->getParams();
		$displayType = $this->getDisplayType();

		if ($displayType == 'dropdown' && $params->get('database_join_show_please_select', true))
		{
			return true;
		}

		return false;
	}

	protected function mustApplyWhere($gid, $ref)
	{
		$params    = $this->getParams();
		$whereWhen = $params->get('database_join_where_when', '3');
		$invertAccess = $params->get('database_join_where_access_invert', '0') === '1';
		$isNew     = $this->getFormModel()->isNewRecord();

		if ($isNew && $whereWhen == '2')
		{
			return false;
		}
		elseif (!$isNew && $whereWhen == '1')
		{
			return false;
		}

		if (!$invertAccess)
		{
			return in_array($gid, $this->user->getAuthorisedViewLevels());
		}
		else
		{
			return !in_array($gid, $this->user->getAuthorisedViewLevels());
		}
	}

	protected function buildQuery($data = array(), $incWhere = true, $opts = array())
	{
		$sig = isset($this->autocomplete_where) ? $this->autocomplete_where . '.' . $incWhere : $incWhere;
		$sig .= '.' . serialize($opts);
		$db    = FabrikWorker::getDbo();
		$query = $db->getQuery(true);

		if (isset($this->sql[$sig]))
		{
			return $this->sql[$sig];
		}

		$params = $this->getParams();
		$query  = $this->buildQueryWhere($data, $incWhere, null, $opts, $query);

		$table = $params->get('join_db_name');
		$key   = $this->getJoinValueColumn();
		$val   = $this->getLabelOrConcatVal();
		$join  = $this->getJoin();

		if ($table == '')
		{
			$table = $join->table_join;
			$key   = $join->table_join_alias . '.' . $join->table_join_key;
			$val   = $join->params->get('join-label', $val);
		}

		if ($key == '' || $val == '')
		{
			return false;
		}

		if (!strstr($val, 'CONCAT'))
		{
			$val = $db->qn($val);
		}

		$query->select('DISTINCT(' . $key . ') AS value, ' . $val . ' AS text');
		$this->buildQueryDescription($query, $data);
		$additionalFields = $this->getAdditionalQueryFields();

		if ($additionalFields != '')
		{
			$query->select($additionalFields);
		}

		$query->from($db->qn($table) . ' AS ' . $db->qn($join->table_join_alias));
		$query = $this->buildQueryJoin($query);

		$query           = $this->getOrderBy('', $query);
		$this->sql[$sig] = $query;

		return $this->sql[$sig];
	}

	protected function buildQueryDescription(&$query, $data)
	{
		$params = $this->getParams();
		$desc   = $params->get('join_desc_column', '');

		if ($desc !== '')
		{
			$db   = FabrikWorker::getDbo();
			$w    = new FabrikWorker;
			$data = is_array($data) ? $data : array();
			$desc = $w->parseMessageForPlaceHolder($desc, $data, false);
			$desc = FabrikString::isConcat($desc) ? $desc : $db->qn($desc);
			$desc = "REPLACE(" . $desc . ", '\n', '<br />')";
			$query->select($desc . ' AS description');
		}
	}

	protected function getAdditionalQueryFields()
	{
		return '';
	}

	protected function buildQueryJoin($query = false)
	{
		if ($query !== false)
		{
			$params     = $this->getParams();
			$query_join = $params->get('database_join_join_sql');
			if (empty($query_join)) return $query;

			$re   = array();
			$re[] = '(LEFT\s+JOIN)';
			$re[] = '(LEFT\s+OUTER\s+JOIN)';
			$re[] = '(RIGHT\s+JOIN)';
			$re[] = '(RIGHT\s+OUTER\s+JOIN)';
			$re[] = '(INNER\s+JOIN)';
			$re[] = '(CROSS\s+JOIN)';
			$re[] = '(STRAIGHT_JOIN)';
			$re[] = '(NATURAL\s+JOIN)';
			$re[] = '(NATURAL\s+LEFT\s+JOIN)';
			$re[] = '(NATURAL\s+RIGHT\s+JOIN)';
			$re[] = '(NATURAL\s+LEFT\s+OUTER\s+JOIN)';
			$re[] = '(NATURAL\s+RIGHT\s+OUTER\s+JOIN)';
			$re   = implode('|', $re);

			$joins = preg_split("#$re#i", $query_join, 0, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE);

			if (!empty($joins))
			{
				$ojoin      = $this->getJoin();
				$join_types = array();
				$join_exprs = array();

				foreach ($joins as $index => $join)
				{
					if (!($index & 1))
					{
						if (!stristr($join, 'join'))
						{
							return $query;
						}
						$join         = preg_replace("#\s+JOIN\s*#i", '', $join);
						$join_types[] = trim($join);
					}
					else
					{
						$join         = $this->parseThisTable($join, $ojoin);
						$join_exprs[] = trim($join);
					}
				}
				foreach ($join_types as $index => $join_type)
				{
					$join_expr = $join_exprs[$index];
					$query->join($join_type, $join_expr);
				}
			}

			return $query;
		}

		return '';
	}

	protected function buildQueryWhere($data = array(), $incWhere = true, $thisTableAlias = null, $opts = array(), $query = false)
	{
		$params         = $this->getParams();
		$element        = $this->getElement();
		$filterWhere    = trim($params->get('database_join_filter_where_sql', ''));
		$whereAccess    = $params->get('database_join_where_access', 26);
		$where          = '';

		if (FArrayHelper::getValue($opts, 'mode', '') !== 'filter' || empty($filterWhere))
		{
			$where = ($this->mustApplyWhere($whereAccess, $element->id) && $incWhere) ? $params->get('database_join_where_sql') : '';
		}

		$join           = $this->getJoin();
		$thisTableAlias = is_null($thisTableAlias) ? $join->table_join_alias : $thisTableAlias;
		$repeatCounter  = FArrayHelper::getValue($opts, 'repeatCounter', 0);

		if (!empty($where) && preg_match('/(ORDER\s+BY)(.*)/is', $where, $matches))
		{
			$this->orderBy = $this->parseThisTable($matches[0], $join);
			$where         = str_replace($this->orderBy, '', $where);
			$where         = str_replace($matches[0], '', $where);
		}

		if (!empty($this->autocomplete_where))
		{
			$mode        = FArrayHelper::getValue($opts, 'mode', 'form');
			$displayType = $params->get('database_join_display_type', 'dropdown');
			$filterType  = $element->filter_type;

			if (($mode == 'filter' && $filterType == 'auto-complete')
				|| ($mode == 'form' && $displayType == 'auto-complete')
				|| ($mode == 'filter' && $displayType == 'auto-complete')
			)
			{
				$where .= StringHelper::stristr($where, 'WHERE') ? ' AND ' . $this->autocomplete_where : ' WHERE ' . $this->autocomplete_where;
			}
		}

		if (FArrayHelper::getValue($opts, 'mode', '') === 'filter' && !empty($filterWhere))
		{
			if (preg_match('/(ORDER\s+BY)(.*)/is', $filterWhere, $matches))
			{
				$this->orderBy = $this->parseThisTable($matches[0], $join);
				$filterWhere         = str_replace($this->orderBy, '', $filterWhere);
				$filterWhere         = str_replace($matches[0], '', $filterWhere);
			}
			$where .= !empty($where) ? ' AND ' . $filterWhere : ' WHERE ' . $filterWhere;
		}

		if ($where == '')
		{
			return $query ? $query : $where;
		}

		$where = $this->parseThisTable($where, $join, $thisTableAlias);
		$w     = new FabrikWorker;
		$data  = is_array($data) ? $data : array();

		if (!isset($data['lang']))
		{
			$data['lang'] = $this->lang->getTag();
		}

		$where = $w->parseMessageForRepeats($where, $data, $this, $repeatCounter);
		$where = $w->parseMessageForPlaceHolder($where, $data, false, false, null, false);

		if (!$query)
		{
			return $where;
		}
		else
		{
			$where = FabrikString::ltrimword($where, 'WHERE', true);
			$query->where($where);

			return $query;
		}
	}

	protected function getFullLabelOrConcat()
	{
		$params    = $this->getParams();
		$join      = $this->getJoin();
		$joinTable = $join->table_join_alias;
		$label     = $this->getLabelOrConcatVal();

		if ($params->get($this->concatLabelParam) == '')
		{
			$label = $joinTable . '.' . $this->getLabelParamVal();
		}

		return $label;
	}

	protected function getLabelOrConcatVal()
	{
		$params = $this->getParams();
		$join   = $this->getJoin();

		if ($params->get($this->concatLabelParam) == '' || $this->app->input->get('override_join_val_column_concat', '0') === '1')
		{
			return $this->getLabelParamVal();
		}
		else
		{
			$val = $this->parseThisTable($params->get($this->concatLabelParam), $join);
			$w   = new FabrikWorker;
			$val = $w->parseMessageForPlaceHolder($val, array(), false, false, null, false);

			return 'CONCAT_WS(\'\', ' . $val . ')';
		}
	}

	public function getDb()
	{
		$cn = $this->getConnection();

		if (!$this->joinDb)
		{
			$this->joinDb = $cn->getDb();
		}

		return $this->joinDb;
	}

	public function &getConnection()
	{
		if (is_null($this->cn))
		{
			$this->loadConnection();
		}

		return $this->cn;
	}

	protected function connectionParam()
	{
		return 'join_conn_id';
	}

	protected function loadConnection()
	{
		$params = $this->getParams();
		$id     = $params->get('join_conn_id');
		$cid    = $this->getlistModel()->getConnection()->getConnection()->id;

		if ($cid == $id)
		{
			$this->cn = $this->getlistModel()->getConnection();
		}
		else
		{
			$this->cn = BaseDatabaseModel::getInstance('Connection', 'FabrikFEModel');
			$this->cn->setId($id);
		}

		return $this->cn->getConnection();
	}

	public function getROValue($data, $repeatCounter = 0)
	{
		$v = $this->getValue($data, $repeatCounter);

		return $this->getLabelForValue($v, $v);
	}

	public function render($data, $repeatCounter = 0)
	{
		unset($this->autocomplete_where);

		if ($this->isJoin())
		{
			$this->hasSubElements = true;
		}

		$params        = $this->getParams();
		$formModel     = $this->getFormModel();
		$displayType   = $this->getDisplayType();
		$default       = (array) $this->getValue($data, $repeatCounter, array('raw' => true));
		$defaultLabels = (array) $this->getValue($data, $repeatCounter, array('raw' => false));
		$defaultLabels = array_values($defaultLabels);

		$tmp     = $this->_getOptions($data, $repeatCounter);
		$w       = new FabrikWorker;
		$default = $w->parseMessageForPlaceHolder($default);
		$id      = $this->getHTMLId($repeatCounter);
		$html    = array();

        $layout                        = $this->getLayout('form-final');
        $displayData                   = new stdClass;

		if (!$formModel->isEditable() || !$this->isEditable())
		{
			if (FArrayHelper::getValue($defaultLabels, 0) === $params->get('database_join_noselectionlabel', Text::_('COM_FABRIK_PLEASE_SELECT')))
			{
				unset($defaultLabels[0]);
			}

			if ($formModel->failedValidation())
			{
				$newLabels = array();

				foreach ($tmp as $t)
				{
					if (in_array($t->value, $defaultLabels))
					{
						$newLabels[] = $t->text;
					}
				}

				if (!empty($newLabels))
				{
					$defaultLabels = $newLabels;
				}
			}

			if ($formModel->getRowId() == '')
			{
				foreach ($defaultLabels as $key => $val)
				{
					if (!empty($val))
					{
						foreach ($tmp as $t)
						{
							if ($t->value == $val)
							{
								$defaultLabels[$key] = $t->text;
								break;
							}
						}
					}
				}
			}

			$targetIds = $this->multiOptionTargetIds($data, $repeatCounter);

			if ($this->isJoin() && FArrayHelper::emptyIsh($targetIds, true) && $formModel->getRowId() != '')
			{
				return '';
			}

			$targetIds = FArrayHelper::emptyIsh($targetIds, true) ? $default : $targetIds;

			$formModel->tmplData[$id . '_raw'] = $targetIds;
			$formModel->data[$id . '_raw']     = $targetIds;

			$i = 0;
			foreach ($targetIds as $tkey => $targetId)
			{
				$tmpLabel = FArrayHelper::getValue($defaultLabels, $i, 'unknown label');

				if ($this->emptyConcatString($tmpLabel))
				{
					$tmpLabel = '';
				}

				$defaultLabels[$i] = $this->getReadOnlyOutput($targetId, $tmpLabel);
				$i++;
			}

			foreach ($defaultLabels as $k => $label)
			{
				$defaultLabels[$k] = Text::_($label);
			}

			$this->addReadOnlyLinks($defaultLabels, $targetIds);

			$displayData->control = count($defaultLabels) < 2 ? implode(' ', $defaultLabels) : '<ul><li>' . implode('<li>', $defaultLabels) . '</li></ul>';
            $displayData->frontEndSelect = '';
		}
		else
		{
			if ($this->canUse())
			{
				switch ($displayType)
				{
					case 'dropdown':
					default:
						$this->renderDropdownList($data, $repeatCounter, $html, $tmp, $default);
						break;
					case 'radio':
						$this->renderRadioList($data, $repeatCounter, $html, $tmp, FArrayHelper::getValue($default, 0));
						break;
					case 'checkbox':
						$this->renderCheckBoxList($data, $repeatCounter, $html, $tmp, $default);
						break;
					case 'multilist':
						$this->renderMultiSelectList($data, $repeatCounter, $html, $tmp, $default);
						break;
					case 'auto-complete':
						$this->renderAutoComplete($data, $repeatCounter, $html, $default);
						break;
				}

				$displayData->control = implode("\n", $html);
                $displayData->frontEndSelect = $this->renderFrontEndSelect($data, $repeatCounter);
			}
			elseif ($this->canView())
			{
				$oData = ArrayHelper::toObject($data);
				$displayData->control = $this->renderListData($default, $oData);
				$displayData->frontEndSelect = '';
			}
		}

		$displayData->description = $this->renderDescription($tmp, $default);

        return $layout->render($displayData);
	}

	protected function renderFrontEndSelect($data, $repeatCounter = 0)
	{
		$params                      = $this->getParams($data);
		$displayData                 = new stdClass;
		$displayData->rowData        = $data;
		$displayData->frontEndSelect = $params->get('fabrikdatabasejoin_frontend_select');
		$displayData->frontEndAdd    = $params->get('fabrikdatabasejoin_frontend_add');
		$forms                       = $this->getLinkedForms();
		$popupForm                   = (int) $params->get('databasejoin_popupform');
		$popupListId                 = (empty($popupForm) || !isset($forms[$popupForm])) ? '' : $forms[$popupForm]->listid;
		$layout                      = $this->getLayout('form-front-end-select');
		$displayData->tmpl           = $this->tmpl;
		$displayData->repeatCounter  = $repeatCounter;

		if ($this->app->isClient('administrator'))
		{
			$displayData->chooseUrl = 'index.php?option=com_fabrik&amp;task=list.view&amp;listid=' . $popupListId . '&amp;tmpl=component&amp;ajax=1&amp;noredirect=1';
		}
		else
		{
			$displayData->chooseUrl = 'index.php?option=com_' . $this->package . '&amp;view=list&amp;listid=' . $popupListId . '&amp;tmpl=component&amp;ajax=1&amp;noredirect=1';
		}

		$popupForm           = (int) $params->get('databasejoin_popupform');
		$displayData->addURL = 'index.php?option=com_fabrik';
		$displayData->addURL .= $this->app->isClient('administrator') ? '&amp;task=form.view' : '&amp;view=form';
		$displayData->addURL .= '&amp;tmpl=component&amp;ajax=1&amp;formid=' . $popupForm . '&amp;noredirect=1';
		$displayData->editable = $this->isEditable();

		return $layout->render($displayData);
	}

	protected function renderDescription($options = array(), $default = array())
	{
		$params = $this->getParams();

		if ($params->get('join_desc_column', '') !== '')
		{
			$displayData                   = new stdClass;
			$descDivLayout = 'fabrik-element-' . $this->getPluginName() . '-form-description-div';
			FabrikHelperHTML::jLayoutJs($descDivLayout, $descDivLayout, $displayData, array($this->layoutBasePath()));
			$layout                        = $this->getLayout('form-description');
			$displayData->opts             = $options;
			$displayData->default          = FArrayHelper::getValue($default, 0);
			$displayData->editable         = $this->isEditable();
			$displayData->showPleaseSelect = $this->showPleaseSelect();

			return $layout->render($displayData);
		}

		return '';
	}

	protected function addReadOnlyLinks(&$defaultLabels, $defaultValues)
	{
		$params = $this->getParams();

		if ($this->app->input->get('print', '') !== '1' && $params->get('databasejoin_readonly_link') == 1)
		{
			if ($popUrl = $this->popUpFormUrl())
			{
				for ($i = 0; $i < count($defaultLabels); $i++)
				{
					$value = FArrayHelper::getValue($defaultValues, $i, '');

					if (is_object($value))
					{
						$value = FArrayHelper::getValue($value, 0, '');
					}

					$url               = $popUrl . $value;
					$defaultLabels[$i] = '<a href="' . Route::_($url) . '">' . FArrayHelper::getValue($defaultLabels, $i) . '</a>';
				}
			}
		}
	}

	protected function popUpFormUrl()
	{
		$params      = $this->getParams();
		$popupFormId = (int) $params->get('databasejoin_popupform');

		if ($popupFormId === 0)
		{
			return false;
		}

		$db = FabrikWorker::getDbo(true);
		$query = $db->getQuery(true);
		$query->select('id')->from('#__fabrik_lists')->where('form_id =' . $popupFormId);
		$db->setQuery($query);
		$listId = $db->loadResult();

		$itemId = FabrikWorker::itemId($listId);
		$task   = $this->app->isClient('administrator') ? 'task=details.view' : 'view=details';
		$url    = 'index.php?option=com_' . $this->package . '&' . $task . '&formid=' . $popupFormId . '&listid=' . $listId;

		if (!$this->app->isClient('administrator'))
		{
			$url .= '&Itemid=' . $itemId;
		}

		$url .= '&rowid=';

		return $url;
	}

	protected function renderReadOnlyTrimOptions(&$tmp, $defaultValue)
	{
		$defaultValue = (array) $defaultValue;

		if (!$this->isEditable())
		{
			foreach ($tmp as $tmpKey => $tmpVal)
			{
				if (!in_array($tmpVal->value, $defaultValue))
				{
					unset($tmp[$tmpKey]);
				}
			}
		}
	}

	protected function renderDropdownList($data, $repeatCounter, &$html, $tmp, $defaultValue)
	{
		$id      = $this->getHTMLId($repeatCounter);
		$name    = $this->getHTMLName($repeatCounter);
		$params  = $this->getParams();
		$default = (array) $defaultValue;

		$layout                  = $this->getLayout('form-dropdownlist');
		$displayData             = new stdClass;
		$displayData->id         = $id;
		$displayData->options    = $tmp;
		$displayData->default    = $default;
		$displayData->name       = $name;
		$displayData->editable   = $this->isEditable();
		$displayData->attributes = 'class="fabrikinput form-select inputbox input ' . $this->getAdvancedSelectClass() . ' ' . $params->get('bootstrap_class', 'col-sm-8') . '" size="1"';
		$html[]                  = $layout->render($displayData);
	}

	protected function renderRadioList($data, $repeatCounter, &$html, $tmp, $defaultValue)
	{
		$id         = $this->getHTMLId($repeatCounter);
		$thisElName = $this->getHTMLName($repeatCounter);
		$params     = $this->getParams();
		$attributes = 'class="fabrikinput inputbox" size="1" id="' . $id . '"';

		if ($defaultValue == '' && !empty($tmp))
		{
			$defaultValue = $tmp[0]->value;
		}

		$this->renderReadOnlyTrimOptions($tmp, $defaultValue);
		$layout                    = $this->getLayout('form-radiolist');
		$displayData               = new stdClass;
		$displayData->options      = $tmp;
		$displayData->default      = (array) $defaultValue;
		$displayData->optsPerRow   = (int) $params->get('dbjoin_options_per_row', 1);
		$displayData->name         = $thisElName;
		$displayData->editable     = $this->isEditable();
		$displayData->optionLayout = $this->getLayout('form-radio');
		$singleLayout              = 'fabrik-element-' . $this->getPluginName() . '-form-radio';
		FabrikHelperHTML::jLayoutJs($singleLayout . '_' . $id, $singleLayout, $displayData, array($this->layoutBasePath()));
		$rowOptsLayout = 'fabrik-element-' . $this->getPluginName() . '-form-rowopts';
		FabrikHelperHTML::jLayoutJs($rowOptsLayout, $rowOptsLayout, $displayData, array($this->layoutBasePath()));

		$html[] = '<div class="fabrikSubElementContainer" id="' . $id . '">';
		$html[] = $layout->render($displayData);
		$html[] = '</div>';
	}

	protected function renderAutoComplete($data, $repeatCounter, &$html, $default)
	{
		$formModel  = $this->getFormModel();
		$thisElName = $this->getHTMLName($repeatCounter);
		$params     = $this->getParams();
		$id         = $this->getHTMLId($repeatCounter);

		$label = (array) $this->getValue($data, $repeatCounter, array('valueFormat' => 'label'));

		if (array_key_exists('referring_table', $data))
		{
			$label = (array) $this->getLabelForValue($default[0], $default[0], true);
		}
		else
		{
			if ($formModel->hasErrors() || $formModel->getRowId() === '')
			{
				$label = (array) $this->getLabelForValue($label[0], $label[0], true);
			}
		}

		$class = ' class="fabrikinput inputbox autocomplete-trigger ' . $params->get('bootstrap_class', 'col-sm-8') . '"';

		$placeholder      = ' placeholder="' . htmlspecialchars($params->get('placeholder', ''), ENT_COMPAT) . '"';
		$autoCompleteName = str_replace('[]', '', $thisElName) . '-auto-complete';
		$html[]           = '<input type="text" size="' . $params->get('dbjoin_autocomplete_size', '20') . '" name="' . $autoCompleteName . '" id="' . $id
			. '-auto-complete" value="' . htmlspecialchars(FArrayHelper::getValue($label, 0)) . '"' . $class . $placeholder . '/>';

		$html[] = '<input type="hidden" tabindex="-1" class="fabrikinput" name="' . $thisElName . '" id="' . $id . '" value="'
			. FArrayHelper::getValue($default, 0, '') . '"/>';
	}

	/**
	 * Render multi-select list in form (FIXED: Grid class properly configured to bootstrap_class with w-100 & form-select)
	 */
	protected function renderMultiSelectList($data, $repeatCounter, &$html, $tmp, $default)
	{
		$elName     = $this->getHTMLName($repeatCounter);
		$params     = $this->getParams();
		$id         = $this->getHTMLId($repeatCounter);
		$optsPerRow = intval($params->get('dbjoin_options_per_row', 0));
		$targetIds  = $this->multiOptionTargetIds($data, $repeatCounter);
		
		// Use user provided bootstrap_class, default col-md-12, combined with form-select and w-100 to fix width issues
		$bootstrapClass = $params->get('bootstrap_class', 'col-md-12');
		$class      = 'fabrikinput inputbox form-select form-control w-100 ' . $bootstrapClass;

		if (!FArrayHelper::emptyIsh($targetIds, true))
		{
			$default = $targetIds;
		}

		if ($this->isEditable())
		{
			$multiSize     = (int) $params->get('dbjoin_multilist_size', 6);
			$multiMax      = $params->get('dbjoin_multiselect_max', '0');
			$advancedClass = $this->getAdvancedSelectClass();
			$attributes    = 'class="' . $class . ' ' . $advancedClass . '" size="' . $multiSize . '" multiple="true" style="width:100%;"';

			if (!empty($advancedClass) && (int)$multiMax > 0)
			{
				$attributes .= ' data-chosen-options=\'{"max_selected_options":' . $multiMax . '}\'';
			}

			$html[]        = HTMLHelper::_('select.genericlist', $tmp, $elName, $attributes, 'value', 'text', $default, $id);
		}
		else
		{
			$attributes = 'class="' . $class . '" size="1" id="' . $id . '"';
			$html[]     = FabrikHelperHTML::aList('multilist', $tmp, $elName, $attributes, $default, 'value', 'text', $optsPerRow, $this->isEditable());
		}
	}

	protected function renderCheckBoxList($data, $repeatCounter, &$html, $tmp, $default)
	{
		$id     = $this->getHTMLId($repeatCounter);
		$name   = $this->getHTMLName($repeatCounter);
		$params = $this->getParams();

		$attributes = 'class="fabrikinput inputbox" id="' . $id . '"';

		$name = FabrikString::rtrimword($name, '[]');

		if (!$this->getFormModel()->isNewRecord())
		{
			$targetIds = $this->multiOptionTargetIds($data, $repeatCounter);

			if (!FArrayHelper::emptyIsh($targetIds, true))
			{
				$default = $targetIds;
			}
		}

		$this->renderReadOnlyTrimOptions($tmp, $default);
		$layout                    = $this->getLayout('form-checkboxlist');
		$displayData               = new stdClass;
		$displayData->options      = $tmp;
		$displayData->default      = (array) $default;
		$displayData->optsPerRow   = (int) $params->get('dbjoin_options_per_row', 1);
		$displayData->name         = $name;
		$displayData->editable     = $this->isEditable();
		$displayData->optionLayout = $this->getLayout('form-checkbox');

		$html[]       = '<div class="fabrikSubElementContainer" id="' . $id . '">';
		$singleLayout = 'fabrik-element-' . $this->getPluginName() . '-form-checkbox';
		FabrikHelperHTML::jLayoutJs($singleLayout . '_' . $id, $singleLayout, $displayData, array($this->layoutBasePath()));
		$rowOptsLayout = 'fabrik-element-' . $this->getPluginName() . '-form-rowopts';
		FabrikHelperHTML::jLayoutJs($rowOptsLayout, $rowOptsLayout, $displayData, array($this->layoutBasePath()));

		$html[] = $layout->render($displayData);
		$html[] = '</div>';
	}

	protected function getValueFullName($opts)
	{
		$name = $this->getFullName(true, false);

		if (!$this->isJoin() && FArrayHelper::getValue($opts, 'valueFormat', 'raw') == 'raw')
		{
			$name .= '_raw';
		}

		return $name;
	}

	public function getTitlePart($data, $repeatCounter = 0, $opts = array())
	{
		$opts['raw'] = '1';
		$titleParts  = (array) $this->getValue($data, $repeatCounter, $opts);

		foreach ($titleParts as &$titlePart)
		{
			$titlePart = $this->getLabelForValue($titlePart, $titlePart, true);
		}

		return implode(', ', $titleParts);
	}

	protected function getLinkedForms()
	{
		if (!isset($this->linkedForms))
		{
			$db     = FabrikWorker::getDbo(true);
			$params = $this->getParams();

			$query = $db->getQuery(true);
			$query->select('f.id AS value, f.label AS text, l.id AS listid')->from('#__fabrik_forms AS f')
				->join('LEFT', '#__fabrik_lists As l ON f.id = l.form_id')
				->where('f.published = 1 AND l.db_table_name = ' . $db->quote($params->get('join_db_name')))->order('f.label');
			$db->setQuery($query);
			$this->linkedForms = $db->loadObjectList('value');
		}

		return $this->linkedForms;
	}

	public function getFieldDescription()
	{
		if ($this->encryptMe())
		{
			return 'BLOB';
		}

		$params = $this->getParams();
		$db     = $this->getDb();

		$join = \FabTable::getInstance('Join', 'FabrikTable');

		if ((int) $this->id !== 0)
		{
			$join->load(array('element_id' => $this->id));

			if ($join->get('table_join', '') == '')
			{
				$dbName  = $params->get('join_db_name', $this->getDbName());
				$joinKey = $params->get('join_key_column');
			}
			else
			{
				$dbName  = $join->get('table_join');
				$joinKey = $join->get('table_join_key');
			}
		}
		else
		{
			$dbName  = $params->get('join_db_name', $this->getDbName());
			$joinKey = $params->get('join_key_column');
		}

		try
		{
			$db->setQuery('DESCRIBE ' . $db->qn($dbName));
			$fields = $db->loadObjectList();

			if (is_array($fields))
			{
				foreach ($fields as $field)
				{
					if ($field->Field == $joinKey)
					{
						return $field->Type;
					}
				}
			}
		} catch (Exception $e)
		{
		}

		return 'VARCHAR(255)';
	}

	public function getEmailValue($value, $data = array(), $repeatCounter = 0)
	{
		$tmp = $this->_getOptions($data, $repeatCounter, true, array('emailValue' => true));

		$name = $this->getFullName(false, true);

		if ($this->isJoin())
		{
			if (is_array($value))
			{
				foreach ($value as &$v2)
				{
					foreach ($tmp as $v)
					{
						if ($v->value == $v2)
						{
							$v2 = $v->text;
							break;
						}
					}
				}
			}

			$oData = FArrayHelper::toObject($data);
			$val = $this->renderListData($value, $oData);
		}
		else
		{
			if (is_array($value))
			{
				foreach ($value as &$v2)
				{
					foreach ($tmp as $v)
					{
						if ($v->value == $v2)
						{
							$v2 = $v->text;
							break;
						}
					}
				}

				$oData = FArrayHelper::toObject($data);
				$val   = $this->renderListData($value, $oData);
			}
			else
			{
				foreach ($tmp as $v)
				{
					if ($v->value == $value)
					{
						$value = $v->text;
						break;
					}
				}

				$oData = new stdClass;
				$val = $this->renderListData($value, $oData);
			}
		}

		if ($val === $this->_getSelectLabel())
		{
			$val = '';
		}

		return $val;
	}

	public function renderListData($data, stdClass &$thisRow, $opts = array())
	{
        $profiler = Profiler::getInstance('Application');
        JDEBUG ? $profiler->mark("renderListData: {$this->element->plugin}: start: {$this->element->name}") : null;

        $groupModel = $this->getGroupModel();
		$labelData  = array();

		if (!$groupModel->isJoin() && $groupModel->canRepeat())
		{
			$opts = $this->_getOptionVals();
			$name = $this->getFullName(false, true) . '_raw';

			if (isset($thisRow->$name))
			{
				$data = $thisRow->$name;
			}

			if (!is_array($data))
			{
				$data = json_decode($data, true);
			}

			foreach ($data as $d)
			{
				foreach ($opts as $opt)
				{
					if ($opt->value == $d)
					{
						$labelData[] = $opt->text;
						break;
					}
				}
			}

			$data = json_encode($labelData);
		}

		$data = FabrikWorker::JSONtoData($data, true);

		foreach ($data as $k => $label)
		{
            if (is_array($label)) {
                $parts = [];
                foreach($label as $p) {
                    $parts[] = Text::_($p);
                }
                $label = implode(',',$parts);
                $data[$k] = $label;
            }
            else {
                $data[$k] = Text::_($label);
			}
		}

		$data = json_encode($data);

		return parent::renderListData($data, $thisRow, $opts);
	}

	protected function listPreformat(&$data, $thisRow)
	{
		$raw         = $this->getFullName(true, false);
		$displayType = $this->getDisplayType();
		$raw .= ($displayType == 'checkbox' || $displayType == 'multilist') ? '_id' : '_raw';
		$values = isset($thisRow->$raw) ? FabrikWorker::JSONtoData($thisRow->$raw, true) : array();

		foreach ($data as $key => $value)
		{
			if (array_key_exists($key, $data) && $this->emptyConcatString($data[$key]))
			{
				$data[$key] = '';
			}
		}

		$this->addReadOnlyLinks($data, $values);
	}

	protected function modHTMLId(&$id)
	{
		$displayType = $this->getDisplayType();

		if ($displayType === 'auto-complete')
		{
			$id = $id . '-auto-complete';
		}
	}

	protected function getFilterCondition()
	{
		$match = $this->isExactMatch(array('match' => $this->getElement()->filter_exact_match));

		return ($match == 1) ? '=' : 'contains';
	}

	protected function getDefaultFilterVal($normal = true, $counter = 0)
	{
		$default = parent::getDefaultFilterVal($normal, $counter);
		$element = $this->getElement();

		if ($element->filter_type == 'field')
		{
			$default = $this->getLabelForValue($default, $default);
		}

		return $default;
	}

	public function getFilter($counter = 0, $normal = true, $container = '')
	{
		$params                    = $this->getParams();
		$element                   = $this->getElement();
		$elName                    = $this->getFilterFullName();
		$v                         = $this->filterName($counter, $normal);
		$return                    = array();
		$default                   = $this->getDefaultFilterVal($normal, $counter);
		$this->filterDisplayValues = array($default);
		$rows                      = array();

		if (in_array($element->get('filter_type'), array('range', 'dropdown', '', 'checkbox', 'multiselect')))
		{
			$joinVal = $this->getJoinLabelColumn();
			$incJoin = (trim($params->get($this->concatLabelParam,'')) == '' && trim($params->get('database_join_where_sql','') == '')) ? false : true;
			$rows    = $this->filterValueList($normal, null, $joinVal, '', $incJoin);

			foreach ($rows as &$r)
			{
				$r->text = Text::_($r->text);

				$r->text = html_entity_decode($r->text, ENT_QUOTES | ENT_XML1, 'UTF-8');

				if (!in_array($element->get('filter_type'), array('checkbox')))
				{
					$r->text = strip_tags($r->text);
					$r->text = htmlspecialchars($r->text, ENT_NOQUOTES, 'UTF-8', false);
				}
			}

			$this->getFilterDisplayValues($default, $rows);
			$this->unmergeFilterSplits($rows);
			$this->reapplyFilterLabels($rows);

			if (!in_array($element->filter_type, array('checkbox', 'multiselect')))
			{
				array_unshift($rows, HTMLHelper::_('select.option', '', $this->filterSelectLabel()));
			}
		}

		switch ($element->filter_type)
		{
			case 'checkbox':
				$return[] = $this->checkboxFilter($rows, $default, $v);
				break;
			case 'dropdown':
			default:
			case '':
			case 'multiselect':
				$this->addSpaceToEmptyLabels($rows, 'text');
				$return[] = $this->selectFilter($rows, $default, $v);
				break;

			case 'field':
				$return[] = $this->singleFilter($default, $v);
				$return[] = $this->filterHiddenFields();
				break;

			case 'hidden':
				$return[] = $this->singleFilter($default, $v, 'hidden');
				$return[] = $this->filterHiddenFields();
				break;
			case 'auto-complete':
				$defaultLabel = $this->getLabelForValue($default);
				$autoComplete = $this->autoCompleteFilter($default, $v, $defaultLabel, $normal, $container);
				$return       = array_merge($return, $autoComplete);
				break;
		}

		if ($normal)
		{
			$return[] = $this->getFilterHiddenFields($counter, $elName, false, $normal);
		}
		else
		{
			$return[] = $this->getAdvancedFilterHiddenFields();
		}

		return implode("\n", $return);
	}

	protected function filterHiddenFields()
	{
		$params   = $this->getParams();
		$elName   = FabrikString::safeColNameToArrayKey($this->getFilterFullName());
		$return   = array();
		$return[] = '<input type="hidden" name="' . $elName . '[join_db_name]" value="' . $params->get('join_db_name') . '" />';
		$return[] = '<input type="hidden" name="' . $elName . '[join_key_column]" value="' . $params->get('join_key_column') . '" />';
		$return[] = '<input type="hidden" name="' . $elName . '[join_val_column]" value="' . $this->getLabelParamVal() . '" />';

		return implode("\n", $return);
	}

	protected function filterSelectLabel()
	{
		$params = $this->getParams();

		$label = $this->_getSelectLabel(true);

		if ($label == '')
		{
			$label = $params->get('filter_required') == 1 ? Text::_('COM_FABRIK_PLEASE_SELECT') : Text::_('COM_FABRIK_FILTER_PLEASE_SELECT');
		}

		return $label;
	}

	protected function buildFilterJoin()
	{
		$joinTable     = FabrikString::safeColName($this->getDbName());
		$join          = $this->getJoin();
		$joinTableName = FabrikString::safeColName($join->table_join_alias);
		$joinKey       = $this->getJoinValueColumn();
		$elName        = FabrikString::safeColName($this->getFullName(true, false));

		return 'INNER JOIN ' . $joinTable . ' AS ' . $joinTableName . ' ON ' . $joinKey . ' = ' . $elName;
	}

	protected function filterValueList_All($normal, $tableName = '', $label = '', $id = '', $incjoin = true)
	{
		if ($this->isJoin())
		{
			$rows = array_values($this->checkboxRows());

			return $rows;
		}

		$listModel     = $this->getlistModel();
		$fabrikDb      = $listModel->getDb();
		$params        = $this->getParams();
		$joinTable     = $params->get('join_db_name');
		$joinKey       = $this->getJoinValueColumn();
		$joinVal       = $this->getJoinLabelColumn();
		$join          = $this->getJoin();
		$joinTableName = $join->table_join_alias;

		if ($joinTable == '')
		{
			$joinTable = $joinTableName;
		}

		$sql   = "SELECT DISTINCT( $joinVal ) AS text, $joinKey AS value \n FROM " . $fabrikDb->qn($joinTable) . ' AS '
			. $fabrikDb->qn($joinTableName) . " \n ";
		$where = $this->buildQueryWhere(array(), true, null, array('mode' => 'filter'));

		$preFilterWhere = $listModel->buildQueryPrefilterWhere($this);
		$elementName    = FabrikString::safeColName($this->getFullName(false, false));
		$preFilterWhere = str_replace($elementName, $joinKey, $preFilterWhere);

		if (trim($where??'') == '')
		{
			$preFilterWhere = str_replace('AND', 'WHERE', $preFilterWhere);
		}
		else
		{
			if (!preg_match('/^\s*WHERE\s+/i', $where))
			{
				$where = 'WHERE ' . $where;
			}
		}

		$where .= $preFilterWhere;
		$sql .= $where;

		if (!StringHelper::stristr($where, 'order by'))
		{
			$sql .= $this->getOrderBy('filter');
		}

		$sql = $listModel->pluginQuery($sql);
		$fabrikDb->setQuery($sql);
		FabrikHelperHTML::debug((string) $fabrikDb->getQuery(), 'fabrikdatabasejoin getFilter');

		return $fabrikDb->loadObjectList();
	}

	protected function getOrderBy($view = '', $query = false)
	{
		if ($view == 'filter')
		{
			$params    = $this->getParams();
			$joinKey   = $this->getJoinValueColumn();
			$joinLabel = $this->getJoinLabelColumn();
			$order     = '';

			switch ($params->get('filter_groupby', 'text'))
			{
				case 'text':
					if ($this->isJoin())
					{
						if (stristr($joinLabel, "CONCAT"))
						{
							$join      = $this->getJoin();
							$to        = $this->getDbName();
							$joinLabel = str_replace($join->table_join_alias, $to, $joinLabel);
							$joinLabel = str_replace($join->table_join, $to, $joinLabel);
						}
					}
					$order = $joinLabel . ' ASC ';
					break;
				case 'value':
					$order = $joinKey . ' ASC ';
					break;
				case '-1':
				default:
					$orders = array();
					$joinWhere = $params->get('database_join_where_sql');

					if (StringHelper::stristr($joinWhere, 'ORDER BY'))
					{
						$joinWhere = str_replace('order by', 'ORDER BY', $joinWhere);
						$joinWhere = explode('ORDER BY', $joinWhere);

						if (count($joinWhere) > 1)
						{
							$orders[] = $joinWhere[count($joinWhere) - 1];
						}
					}

					$filterWhere = trim($params->get('database_join_filter_where_sql', ''));

					if (StringHelper::stristr($filterWhere, 'ORDER BY'))
					{
						$filterWhere = str_replace('order by', 'ORDER BY', $filterWhere);
						$filterWhere = explode('ORDER BY', $filterWhere);

						if (count($filterWhere) > 1)
						{
							$orders[] = $filterWhere[count($filterWhere) - 1];
						}
					}

					$order = implode(', ', $orders);

					break;
			}

			if (!$query)
			{
				return $order === '' ? '' : ' ORDER BY ' . $order;
			}
			else
			{
				if ($order !== '')
				{
					$query->order($order);
				}

				return $query;
			}
		}
		else
		{
			if (!empty($this->orderBy))
			{
				$w 	       = new FabrikWorker;
				$this->orderBy = $w->replaceWithLanguageTags($this->orderBy);
				
				if (!$query)
				{
					return $this->orderBy;
				}
				else
				{
					$order = StringHelper::str_ireplace('ORDER BY', '', $this->orderBy);
					$query->order($order);

					return $query;
				}
			}
			else
			{
				if (!$query)
				{
					return "ORDER BY text ASC ";
				}
				else
				{
					$query->order('text ASC');

					return $query;
				}
			}
		}
	}

	protected function getJoinValueColumn()
	{
		$join = $this->getJoin();
		$db   = FabrikWorker::getDbo();

		if ((string) $join->table_join_alias === '')
		{
			return '';
		}

		return $db->qn($join->table_join_alias . '.' . $this->getJoinValueFieldName());
	}

	protected function getJoinValueFieldName()
	{
		$params = $this->getParams();

		return FabrikString::shortColName($params->get('join_key_column'));
	}

	public function getFilterValue($value, $condition, $eval)
	{
		$fType = $this->getElement()->get('filter_type');

		if ($fType == 'auto-complete')
		{
			$stringComparisons = array('begins', 'contains', 'equals', 'ends');

			if (in_array($condition, $stringComparisons))
			{
				$condition = '=';
			}
		}

		return parent::getFilterValue($value, $condition, $eval);
	}

	public function getFilterQuery($key, $condition, $value, $originalValue, $type = 'normal', $evalFilter = '0')
	{
		$params = $this->getParams();

		if ($this->isJoin())
		{
			$key = $this->buildQueryElementConcat($key, false);
		}
		else
		{
			if ($type == 'querystring')
			{
				if (!$this->_rawFilter)
				{
					$k = $this->_db->qn($params->get('join_db_name')) . '.' . $this->_db->qn($this->getLabelParamVal());
				}
				else
				{
					$k = $key;
				}

				$this->encryptFieldName($k);

				return "$k $condition $value";
			}
		}

		$this->encryptFieldName($key);

		if (!$this->_rawFilter && ($type === 'searchall' || ($type === 'prefilter') || $type === 'menuPrefilter'))
		{
			if ($type !== 'prefilter' && $type !== 'menuPrefilter')
			{
				if (!$this->isJoin())
				{
					$join = $this->getJoin();
					$key  = $this->getLabelOrConcatVal();

					if (!strstr($key, 'CONCAT'))
					{
						$key = FabrikString::safeColName($join->table_join_alias) . '.' . $this->_db->qn($key);
					}
				}
			}
			else
			{
				if (!$this->_rawFilter)
				{
					$key = $this->_db->qn($params->get('join_db_name')) . '.' . $this->_db->qn($this->getLabelParamVal());
				}
			}

			$key = 'LOWER(' . $key . ')';
			$str = "$key $condition $value";
		}
		else
		{
			$group = $this->getGroup();
			$exactMatch = $this->getElement()->get('filter_exact_match');

			if (!$group->isJoin() && $group->canRepeat())
			{
				$fval = $exactMatch ? $originalValue : $value;
				$str  = " ($key = $fval OR $key LIKE \"$originalValue',%\"" . " OR $key LIKE \"%:'$originalValue',%\""
					. " OR $key LIKE \"%:'$originalValue'\"" . " )";
			}
			else
			{
				$dbName = $this->getDbName();
				$fType  = $this->getElement()->filter_type;

				if ($this->isJoin())
				{
					if ($fType == 'field')
					{
						$where = $this->_db->qn($dbName . '.' . $this->getLabelParamVal());
					}
					else
					{
						$where = $this->_db->qn($dbName . '.' . $this->getJoinValueFieldName());
					}

					if (($fType === 'multiselect' || $fType === 'checkbox') && $exactMatch)
					{
						$rows    = $this->checkboxRows('id', $condition, $value, $where);
						$joinIds = array();
						$matches = array();

						foreach ($rows as $row)
						{
							if (!array_key_exists($row->parent_id, $matches))
							{
								$matches[$row->parent_id] = array();
							}

							$matches[$row->parent_id][] = $row->value;
						}

						foreach ($matches as $joinId => $match)
						{
							$diff = array_diff($originalValue, $match);

							if (empty($diff))
							{
								$joinIds[] = $joinId;
							}
						}
					}
					else
					{
						$groupBy = $this->_db->qn($dbName . '.parent_id');
						$rows    = $this->checkboxRows($groupBy, $condition, $value, $where);
						$joinIds = array_keys($rows);
					}

					if (!empty($joinIds))
					{
						$groupJoinModel = $group->getJoinModel();
						$groupPk        = $groupJoinModel->getForeignID('.');
						$lookupTable    = $group->isJoin() ? $groupPk : $this->getListModel()->getPrimaryKey();
						$str            = $lookupTable . ' IN (' . implode(', ', $joinIds) . ')';
					}
					else
					{
						$str = '5 = -5';
					}
				}
				else
				{
					if ($fType === 'auto-complete')
					{
						$key = $this->_db->qn($this->getFullName(false, false));
					}

					$str = "$key $condition $value";
				}
			}
		}

		return $str;
	}

	protected function checkboxRows($groupBy = null, $condition = null, $value = null, $where = null, $offset = 0, $limit = 0)
	{
		$db        = $this->getDb();
		$query     = $db->getQuery(true);
		$join      = $this->getJoin();
		$joinTable = $db->qn($join->table_join);
		$shortName = $db->qn($this->getElement()->name);
		$tableAlias = $join->table_join;

		if (is_null($groupBy))
		{
			$groupBy = 'value';
		}

		$to    = $this->getDbName();
		$key   = $db->qn($to . '.' . $this->getJoinValueFieldName());
		$label = $db->qn($to . '.' . $this->getLabelParamVal());
		$v     = $joinTable . '.' . $shortName;
		$query->select($joinTable . '.id AS id');

		if ($this->isJoin())
		{
			$jKey  = $this->getLabelOrConcatVal();
			$jKey  = !strstr($jKey, 'CONCAT') ? $label : $jKey;
			$label = str_replace($join->table_join_alias, $to, $jKey);
			$label = str_replace($join->table_join, $to, $label);
			$tableAlias = $to;
		}

		$query->select($joinTable . '.parent_id, ' . $v . ' AS `value`, ' . $label . ' AS `text`')->from($joinTable)
			->join('LEFT', $to . ' ON ' . $key . ' = ' . $joinTable . '.' . $shortName);

		$this->buildQueryWhere(array(), true, $tableAlias, array('mode' => 'filter'), $query);

		if (!is_null($condition) && !is_null($value))
		{
			if (is_null($where))
			{
				$where = $label;
			}

			$query->where($where . ' ' . $condition . ' ' . $value);
		}

		$this->getOrderBy('filter', $query);

		$db->setQuery($query, $offset, $limit);
		$sql     = (string) $query;
		FabrikHelperHTML::debug($sql, 'join checkboxRows:');
		$groupBy = FabrikString::shortColName($groupBy);
		$rows    = $db->loadObjectList($groupBy);

		return $rows;
	}

	public function getFilterFullName()
	{
		$element = $this->getElement();
		$params  = $this->getParams();
		$fields  = array('auto-complete', 'field');

		if ($params->get($this->concatLabelParam, '') !== '' && in_array($element->get('filter_type'), $fields))
		{
			return htmlspecialchars($this->getJoinLabelColumn(), ENT_QUOTES);
		}
		else
		{
			$join_db_name = $params->get('join_db_name');
			$listModel    = $this->getlistModel();
			$joins        = $listModel->getJoins();

			foreach ($joins as $join)
			{
				if ($join->element_id == $element->id)
				{
					$join_db_name = $join->table_join_alias;
				}
			}

			if ($element->filter_type == 'field')
			{
				$elName = $join_db_name . '___' . $this->getLabelParamVal();
			}
			else
			{
				$elName = parent::getFilterFullName();
			}
		}

		return FabrikString::safeColName($elName);
	}

	protected function getLabelParamVal()
	{
		if (isset($this->labelParamVal))
		{
			return $this->labelParamVal;
		}

		$params              = $this->getParams();
		$label               = $params->get($this->labelParam);
		$label               = FabrikString::shortColName($label);
		$this->labelParamVal = $label;

		return $this->labelParamVal;
	}

	public function getFilterLabel($rawval)
	{
		$db     = $this->getDb();
		$params = $this->getParams();
		$k      = $params->get('join_key_column');
		$l      = $this->getLabelParamVal();
		$t      = $params->get('join_db_name');

		if ($k != '' && $l != '' & $t != '' && $rawval != '')
		{
			$query = $db->getQuery(true);
			$query->select($l)->from($t)->where($k . ' = ' . $rawval);
			$db->setQuery($query);

			return $db->loadResult();
		}
		else
		{
			return $rawval;
		}
	}

	public function dataConsideredEmpty($data, $repeatCounter)
	{
		if (is_array($data))
		{
			if ($this->isJoin())
			{
				return FArrayHelper::emptyIsh($data);
			}
			else
			{
				return empty($data[0]);
			}
		}

		if (empty($data) || $data == '-1')
		{
			return true;
		}

		return false;
	}

	public function elementJavascript($repeatCounter)
	{
		$id = $this->getHTMLId($repeatCounter);

		if ($this->getParams()->get('database_join_display_type', 'dropdown') == 'auto-complete')
		{
            $usersConfig           = ComponentHelper::getParams('com_fabrik');
            $autoOpts                            = array();
			$autoOpts['max']                     = $this->getParams()->get(
			    'dbjoin_autocomplete_rows',
                $usersConfig->get('autocomplete_max_rows', '10')
            );
			$autoOpts['storeMatchedResultsOnly'] = true;
			FabrikHelperHTML::autoComplete($id, $this->getElement()->get('id'), $this->getFormModel()->getId(), 'databasejoinplus', $autoOpts);
		}

		$opts = $this->elementJavascriptOpts($repeatCounter);

		return array('FbDatabasejoinplus', $id, $opts);
	}

	protected function containerClass($element)
	{
		$c   = explode(' ', parent::containerClass($element));
		$c[] = 'mode-' . $this->getDisplayType();

		return implode(' ', $c);
	}

	public function jsJLayout()
	{
		$opts = $this->elementJavascriptOpts();
		$params = $this->getParams();

		if ($opts->allowadd)
		{
			$modalOpts = array(
				'content' => '',
				'id' => $opts->modalId,
				'title' => '',
				'modal' => false,
				'expandable' => true
			);
			FabrikHelperHTML::jLayoutJs($opts->modalId, 'fabrik-modal', (object) $modalOpts);
		}

		if ($params->get('fabrikdatabasejoin_frontend_select'))
		{
			$modalOpts = array(
				'content' => '',
				'id' => 'db_join_select',
				'title' => '',
				'modal' => false,
				'expandable' => true
			);
			FabrikHelperHTML::jLayoutJs('db_join_select', 'fabrik-modal', (object) $modalOpts);
		}
	}

	protected function elementJavascriptOpts($repeatCounter = 0)
	{
		$params                   = $this->getParams();
		$modalId                  = 'dbjoin_popupform';
		$opts                     = $this->_getOptionVals();
		$data                     = $this->getFormModel()->data;
		$arSelected               = $this->getValue($data, $repeatCounter, array('raw' => true));
		$table                    = $params->get('join_db_name');
		$opts                     = $this->getElementJSOptions($repeatCounter);
		$forms                    = $this->getLinkedForms();
		$popupForm                = (int) $params->get('databasejoin_popupform');
		$popupListId              = (empty($popupForm) || !isset($forms[$popupForm])) ? '' : $forms[$popupForm]->listid;
		$opts->id                 = $this->id;
		$opts->modalId            = $modalId;
		$opts->fullName           = $this->getFullName(true, false);
		$opts->key                = $table . '___' . $params->get('join_key_column');
		$opts->label              = $table . '___' . $this->getLabelParamVal();
		$opts->formid             = $this->getFormModel()->getForm()->get('id');
		$opts->listid             = $popupListId;
		$opts->listRef            = '_com_fabrik_' . $opts->listid;
		$opts->value              = $arSelected;
		$opts->defaultVal         = $this->getDefaultValue($data);
		$opts->popupform          = $popupForm;
		$opts->windowwidth        = $params->get('join_popupwidth', 360);
		$opts->displayType        = $this->getDisplayType();
		$opts->show_please_select = $params->get('database_join_show_please_select') === '1';
		$opts->showDesc           = $params->get('join_desc_column', '') === '' ? false : true;
		$opts->autoCompleteOpts   = $opts->displayType == 'auto-complete'
			? FabrikHelperHTML::autoCompleteOptions($opts->id, $this->getElement()->get('id'), $this->getFormModel()->getId(), 'databasejoinplus') : null;
		$opts->allowadd           = $params->get('fabrikdatabasejoin_frontend_add', 0) == 0 ? false : true;
		$opts->listName           = $this->getListModel()->getTable()->db_table_name;
		$this->elementJavascriptJoinOpts($opts);
		$opts->isJoin   = $this->isJoin();
		$opts->advanced = $this->getAdvancedSelectClass() != '';

		$obs = array();

		if ($params->get('databasejoin_where_ajax', '0') === '1')
		{
			$whereSql = $params->get('database_join_where_sql', '');

			if (preg_match_all("/{[^}\s]+}/i", $whereSql, $matches) !== 0)
			{
				$obs = $matches[0];
			}

			$concatSql = $params->get($this->concatLabelParam, '');

			if (!empty($concatSql))
			{
				if (preg_match_all("/{[^}\s]+}/i", $concatSql, $matches) !== 0)
				{
					$obs = array_merge($obs, $matches[0]);
				}
			}

			$obs = array_unique($obs);

			foreach ($obs as $key => &$m)
			{
				if (empty($m))
				{
					unset($obs[$key]);
					continue;
				}

				$m = str_replace(array('{', '}'), '', $m);

                $bits = explode('||', $m);

                if (count($bits) > 1)
                {
                    $m = $bits[0];
                }

				$m = preg_replace('#_raw$#', '', $m);
			}

			$obs = array_diff($obs, array('thistable'));
		}

		$opts->observe = array_values($obs);
		$opts->ajaxOnLoad = (bool) $params->get('databasejoin_where_ajax_on_load', false);

		$opts->changeEvent = $this->getChangeEvent();

		return $opts;
	}

	public function getChangeEvent()
	{
		$params = $this->getParams();

		switch ($params->get('database_join_display_type', 'dropdown'))
		{
			case 'dropdown':
				$trigger = 'change';
				break;
			case 'auto-complete':
				$trigger = 'blur';
				break;
			default:
				$trigger = 'click';
				break;
		}

		return $trigger;
	}

	protected function elementJavascriptJoinOpts(&$opts)
	{
		if ($this->isJoin())
		{
			$element         = $this->getElement();
			$join            = $this->getJoin();
			$opts->joinTable = $join->table_join;

			$opts->elementName      = $join->table_join . '___' . $element->name;
			$opts->elementShortName = $element->name;
			$opts->joinId           = $join->id;
			$opts->isJoin           = true;
		}
	}

	public function onAjax_getOptions()
	{
		$this->id = $this->app->input->getInt('element_id');
		$this->loadMeForAjax();
		$this->getElement(true);
		$params = $this->getParams();
		$filter  = InputFilter::getInstance();
		$request = $filter->clean($_REQUEST, 'array');
		$groupModel = $this->getGroupModel();

		if ($groupModel->isJoin())
		{
			if ($groupModel->canRepeat())
			{
				$groupElements = $groupModel->getMyElements();
				$repeatCounter = $this->app->input->get('repeatCounter', '0');

				foreach ($groupElements as $elementModel)
				{
					$name = $elementModel->getFullName(true, false);
					$request[$name] = FArrayHelper::getValue($request, $name . '_' . $repeatCounter, '');
					$request[$name . '_raw'] = FArrayHelper::getValue($request, $name . '_' . $repeatCounter . '_raw', '');
				}
			}
		}

		$options = $this->_getOptions($request);
		$eval = $params->get('databasejoin_where_ajax_default_eval');

		if (!empty($eval))
		{
			FabrikWorker::clearEval();
			$default = Php::Eval(['code' => $eval]);
			FabrikWorker::logEval($default, 'Caught exception on eval of ' . $this->element->name . ': %s');

			if (!empty($default))
			{
				foreach ($options as $opt)
				{
					if ($opt->value === $default)
					{
						$opt->selected = true;
					}
				}
			}
		}

		echo json_encode($options);
	}

	public function onSave($data)
	{
		$params = json_decode($data['params']);

		if (!$this->canEncrypt() && !empty($params->encrypt))
		{
			throw new RuntimeException('The encryption option is only available for field and text area plugins');

			return false;
		}

		if (!$this->isJoin())
		{
			$this->updateFabrikJoins($data, $this->getDbName(), $this->getJoinValueFieldName(), $this->getLabelParamVal());
		}

		return parent::onSave($data);
	}

	protected function getDbName()
	{
		if (!isset($this->dbname) || $this->dbname == '')
		{
			$params = $this->getParams();
			$id     = $params->get('join_db_name');

			if (is_numeric($id))
			{
				if ($id == '')
				{
					JError::raiseWarning(500, 'Unable to get table for cascading dropdown (ignore if creating a new element)');

					return false;
				}

				$db    = FabrikWorker::getDbo(true);
				$query = $db->getQuery(true);
				$query->select('db_table_name')->from('#__fabrik_lists')->where('id = ' . (int) $id);
				$db->setQuery($query);
				$this->dbname = $db->loadResult();
			}
			else
			{
				$this->dbname = $id;
			}
		}

		return $this->dbname;
	}

	protected function updateFabrikJoins($data, $tableJoin, $keyCol, $label)
	{
		$this->updateFabrikJoin($data, $this->id, $tableJoin, $keyCol, $label);
		$children = $this->getElementDescendents($this->id);

		foreach ($children as $id)
		{
			$elementModel     = FabrikWorker::getPluginManager()->getElementPlugin($id);
			$data['group_id'] = $elementModel->getElement()->get('group_id');
			$data['id']       = $id;
			$this->updateFabrikJoin($data, $id, $tableJoin, $keyCol, $label);
		}
	}

	protected function updateFabrikJoin($data, $elementId, $tableJoin, $keyCol, $label)
	{
		$element = $this->getElement();
		$join    = \FabTable::getInstance('Join', 'FabrikTable');

		if ($data['id'] == 0)
		{
			$key = array('element_id' => $data['id'], 'list_id' => 0);
		}
		else
		{
			$key = array('element_id' => $data['id']);
		}

		$join->load($key);

		if ($join->element_id == 0)
		{
			$join->element_id = $elementId;
		}

		$join->table_join      = $tableJoin;
		$join->join_type       = 'left';
		$join->group_id        = $data['group_id'];
		$join->table_key       = str_replace('`', '', $element->name);
		$join->table_join_key  = $keyCol;
		$join->join_from_table = '';

		$pk      = $this->getListModel()->getPrimaryKeyAndExtra($join->table_join);
		$join_pk = $join->table_join;
		$join_pk .= '.' . $pk[0]['colname'];
		$db      = FabrikWorker::getDbo(true);
		$join_pk = $db->qn($join_pk);

		$o            = new stdClass;
		$l            = 'join-label';
		$o->$l        = $label;
		$o->type      = 'element';
		$o->pk        = $join_pk;
		$join->params = json_encode($o);
		$join->store();
		$join->params = new Registry($join->params);

		return $join;
	}

	public function onRemove($drop = false)
	{
		$this->deleteJoins((int) $this->id);
		parent::onRemove($drop);
	}

	public function getValidationWatchElements($repeatCounter)
	{
		$id     = $this->getHTMLId($repeatCounter);
		$params = $this->getParams();

		switch ($params->get('database_join_display_type', 'dropdown'))
		{
			case 'dropdown':
				$trigger = 'change';
				break;
			case 'auto-complete':
				$trigger = 'blur';
				$id      = str_replace('[]', '', $id) . '-auto-complete';
				break;
			default:
				$trigger = 'click';
				break;
		}

		$ar = array();

		if ($trigger !== '')
		{
			$ar[] = array('id' => $id, 'triggerEvent' => $trigger);
		}

		return $ar;
	}

	public function getLabelForValue($v, $defaultLabel = null, $forceCheck = false)
	{
		if (!is_array($v) && $v === $defaultLabel && !$forceCheck)
		{
			return $v;
		}

		$ckey = serialize($v);

		if (isset($this->optionLabels[$ckey]))
		{
			return $this->optionLabels[$ckey];
		}

		if ($this->isJoin())
		{
			if (is_array($v) && is_array($defaultLabel))
			{
				if ($v == $defaultLabel)
				{
					$this->optionLabels[$ckey] = $v;
					return $v;
				}
			}

			$rows = $this->checkboxRows('id');

			if (is_array($v) && count($v) === 0)
			{
				$v = '';
			}
			else
			{
				if (is_array($v))
				{
					$v = FArrayHelper::getValue($v, 0);
				}
			}

			if (is_array($rows) && array_key_exists($v, $rows))
			{
				$this->optionLabels[$ckey] = $rows[$v]->text;
				return $rows[$v]->text;
			}
		}

		$db    = $this->getDb();
		$query = $this->buildQuery(array(), false);

		if (!$query)
		{
			$this->optionLabels[$ckey] = '';
			return '';
		}
		$key = $this->getJoinValueColumn();
		$query->clear('where');

		if (is_array($v))
		{
			$v   = array_map(array($db, 'quote'), $v);
			$ins = implode(',', $v);

			if (trim($ins) === '')
			{
				$query->where('1=-1');
			}
			else
			{
				$query->where($key . ' IN (' . $ins . ')');
			}
		}
		else
		{
			$query->where($key . ' = ' . $db->quote($v));
		}

		$db->setQuery($query);
		$r = $db->loadObject();

		if (!$r)
		{
			$this->optionLabels[$ckey] = $defaultLabel;
			return $defaultLabel;
		}

		$r = isset($r->text) ? $r->text : $defaultLabel;
		$this->optionLabels[$ckey] = $r;

		return $r;
	}

	public function getDefaultFilterCondition()
	{
		return '=';
	}

	protected function inJDb()
	{
		return $this->getListModel()->inJDb();
	}

	public static function cacheAutoCompleteOptions($elementModel, $search, $opts = array())
	{
		$params = $elementModel->getParams();
		$c      = $elementModel->getLabelOrConcatVal();

		if (!strstr($c, 'CONCAT'))
		{
			$c = FabrikString::safeColName($c);
		}

		$filterMethod = $elementModel->getFilterBuildMethod();

		if ($filterMethod == 1)
		{
			$join      = $elementModel->getJoin();
			$joinTable = $join->table_join_alias;
			$opts      = array();

			if (!strstr($c, 'CONCAT'))
			{
				$opts['label'] = strstr($c, '.') ? $c : $joinTable . '.' . $c;
			}
			else
			{
				$opts['label'] = $c;
			}

			return parent::cacheAutoCompleteOptions($elementModel, $search, $opts);
		}
		$elementModel->autocomplete_where = $elementModel->_autocompleteWhere($params->get('dbjoin_autocomplete_how', 'contains'), $c, $search);
		$opts                             = array('mode' => 'filter');
		$tmp                              = $elementModel->_getOptions(array(), 0, true, $opts);

		return json_encode($tmp);
	}

	private function _autocompleteWhere($how, $field, $search)
	{
		$db     = FabrikWorker::getDbo();
		$search = mb_strtolower($search);
		$field  = 'LOWER(' . $field . ')';

		switch ($how)
		{
			case 'contains':
			default:
				$where = $field . ' LIKE ' . $db->quote('%' . $search . '%');
				break;
			case 'words':
				$words = array_filter(explode(' ', $search));

				foreach ($words as &$word)
				{
					$word = $db->quote('%' . $word . '%');
				}

				$where = $field . ' LIKE ' . implode(' AND ' . $field . ' LIKE ', $words);
				break;
			case 'starts_with':
				$where = $field . ' LIKE ' . $db->quote($search . '%');
				break;
		}

		return $where;
	}

	public function getOrderByName()
	{
		$join      = $this->getJoin();
		$joinTable = $join->table_join_alias;
		$joinVal   = $this->getLabelOrConcatVal();

		if (!strstr($joinVal, 'CONCAT'))
		{
			$return = strstr($joinVal, '___') ? FabrikString::safeColName($joinVal) : $joinTable . '.' . $joinVal;
		}
		else
		{
			$return = $joinVal;
		}

		if ($return == '.' || $this->isJoin())
		{
			$return = parent::getOrderByName();
		}

		return $return;
	}

	public function selfDiagnose()
	{
		$retStr = parent::selfDiagnose();

		if ($this->pluginName == 'databasejoinplus')
		{
			$params = $this->getParams();

			if (!$params->get('join_db_name'))
			{
				$retStr .= "\nMissing Table";
			}

			if (!$params->get('join_key_column'))
			{
				$retStr .= "\nMissing Key";
			}

			if ((!$params->get($this->labelParam)) && (!$params->get($this->concatLabelParam)))
			{
				$retStr = "\nMissing Label";
			}
		}

		return $retStr;
	}

	public function isJoin()
	{
		if (in_array($this->getDisplayType(), array('checkbox', 'multilist')))
		{
			return true;
		}
		else
		{
			return parent::isJoin();
		}
	}

	public function buildQueryElementConcat($jKey, $addAs = true)
	{
		$join      = $this->getJoin();
		$joinTable = $join->table_join;
		$joinAlias = $join->table_join_alias;
		$params    = $this->getParams();
		$jKey      = $this->getLabelOrConcatVal();
		$where     = $this->buildQueryWhere(array(), true, $params->get('join_db_name'));
		$where     = empty($where) ? '' : (StringHelper::stristr($where, 'order by') ? $where : '');
		$dbName    = $this->getDbName();

		$jKey = !strstr($jKey, 'CONCAT') ? 'lookup.' . $jKey : $jKey;

		if ($this->isJoin())
		{
			$jKey = str_replace($joinAlias, 'lookup', $jKey);
			$jKey = str_replace($joinTable, 'lookup', $jKey);
		}

		$parentKey  = $this->buildQueryParentKey();
		$fullElName = $this->_db->qn($this->getFullName(true, false));
		$sql        = "(SELECT GROUP_CONCAT(" . $jKey . " " . $where . " SEPARATOR '" . GROUPSPLITTER . "') FROM $joinTable
		LEFT JOIN " . $dbName . " AS lookup ON lookup." . $this->getJoinValueFieldName() . " = $joinTable." . $this->getElement()->name . " WHERE "
			. $joinTable . ".parent_id = " . $parentKey . ")";

		if ($addAs)
		{
			$sql .= ' AS ' . $fullElName;
		}

		return $sql;
	}

	protected function buildQueryParentKey()
	{
		$item      = $this->getListModel()->getTable();
		$parentKey = $item->db_primary_key;

		if ($this->isJoin())
		{
			$groupModel = $this->getGroupModel();

			if ($groupModel->isJoin())
			{
				$groupJoin = $groupModel->getJoinModel();
				$parentKey = $groupJoin->getJoin()->params->get('pk');
			}
		}

		return $parentKey;
	}

	protected function buildQueryElementConcatId()
	{
		$joinTable  = $this->getJoinModel()->getJoin()->table_join;
		$parentKey  = $this->buildQueryParentKey();
		$fullElName = $this->_db->qn($this->getFullName(true, false) . '_id');
		$str = "(SELECT GROUP_CONCAT(" . $this->element->name . " SEPARATOR '" . GROUPSPLITTER . "') FROM $joinTable WHERE " . $joinTable
			. ".parent_id = " . $parentKey . ") AS $fullElName";

		return $str;
	}

	public function getJoinDataNames()
	{
		$a = parent::getJoinDataNames();

		if ($this->isJoin())
		{
			$a[] = $this->getFullName(true, false) . '___repeatnum';
			$a[] = $this->getFullName(true, false) . '_id';
		}

		return $a;
	}

	public function getJoinRepeatCount($data, $oJoin)
	{
		$displayType = $this->getDisplayType();

		if ($displayType === 'multilist')
		{
			$join       = $this->getJoinModel()->getJoin();
			$repeatName = $join->table_join . '___' . $this->getElement()->name;

			return count(FArrayHelper::getValue($data, $repeatName, array()));
		}
		else
		{
			return parent::getJoinRepeatCount($data, $oJoin);
		}
	}

	protected function getDisplayType()
	{
		return $this->getParams()->get('database_join_display_type', 'dropdown');
	}

	protected function quoteLabel()
	{
		$params = $this->getParams();

		return $params->get($this->concatLabelParam, '') == '';
	}

	public function canIncludeInSearchAll($advancedMode)
	{
		if ($advancedMode)
		{
			$join       = $this->getJoinModel();
			$fields     = $join->getJoin()->getFields();
			$field      = ArrayHelper::fromObject(FArrayHelper::getValue($fields, $this->getLabelParamVal(), array()));
			$type       = FArrayHelper::getValue($field, 'Type', '');
			$notAllowed = array('int', 'double', 'decimal', 'date', 'serial', 'bit', 'boolean', 'real');

			foreach ($notAllowed as $test)
			{
				if (stristr($type, $test))
				{
					return false;
				}
			}
		}

		return parent::canIncludeInSearchAll($advancedMode);
	}

	public function dataIsNull($data, $val)
	{
		$default = (array) $this->getDefaultValue();
		$keys    = array_keys($default);

		if (is_array($default) && count($default) == 1 && $default[$keys[0]] == $val && $val == '')
		{
			return true;
		}

		return false;
	}

	protected function multiOptionTargetIds($data, $repeatCounter = 0)
	{
		$displayType = $this->getDisplayType();

		if ($displayType == 'checkbox' || $displayType == 'multilist')
		{
			$idName    = $this->getFullName(true, false) . '_id';
			$formModel = $this->getFormModel();

			if ($this->isJoin() && !$formModel->hasErrors())
			{
				if ($this->getGroupModel()->canRepeat())
				{
					$idName .= '.' . $repeatCounter;
				}

				$default = (array) FArrayHelper::getNestedValue($data, $idName, '');

				return $default;
			}
		}

		return false;
	}

	public function getValuesToEncrypt(&$values, $data, $c)
	{
		$displayType = $this->getDisplayType();

		if ($displayType == 'checkbox' || $displayType == 'multilist')
		{
			$name  = $this->getFullName(true, false);
			$group = $this->getGroup();

			if ($group->canRepeat())
			{
				if (!array_key_exists($name, $values))
				{
					$values[$name]['data'] = array();
				}

				$values[$name]['data'][$c] = $this->multiOptionTargetIds($data, $c);
			}
			else
			{
				$values[$name]['data'] = $this->multiOptionTargetIds($data, $c);
			}
		}
		else
		{
			parent::getValuesToEncrypt($values, $data, $c);
		}
	}

	public function onDeleteRows($groups)
	{
		if (!$this->isJoin())
		{
			return;
		}

		$join  = $this->getJoin();
		$keys = array();
		$fulName = $this->getFullName(true, false) . '_raw';

		foreach ($groups as $group)
		{
			foreach ($group as $row)
			{
				$keys = array_merge($keys, explode(GROUPSPLITTER, $row->$fulName));
			}
		}

		$db = $this->getDb();
		array_walk($keys, function (&$key) {
			$db = $this->getDb();
			$key = $db->q($key);
		});

		if (!empty($keys))
		{
			$query = $db->getQuery(true);
			$query->delete($db->qn($join->table_join))->where('id IN (' . implode(',', $keys) . ')');

			try
			{
				$db->setQuery($query)->execute();
			}
			catch (Exception $e)
			{
			}
		}

		return true;
	}
}