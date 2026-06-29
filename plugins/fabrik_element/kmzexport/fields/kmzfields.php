<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.element.kmzexport
 * @copyright   Copyright (C) 2026
 * @license     GNU/GPL
 */

defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;

class JFormFieldKmzfields extends ListField
{
    protected $type = 'kmzfields';

    protected function getOptions()
    {
        $options = [];
        $db = Factory::getContainer()->get('DatabaseDriver');
        $input = Factory::getApplication()->getInput();
        $jform = $input->get('jform', [], 'array');
        
        $groupId = (int)($jform['group_id'] ?? $input->getInt('group_id', 0));
        
        // Recover group ID if editing an existing element
        if ($groupId === 0) {
            $elementId = (int)($jform['id'] ?? $input->getInt('id', 0) ?? $input->getInt('elementId', 0));
            if ($elementId > 0) {
                $q = $db->getQuery(true)->select('group_id')->from('#__fabrik_elements')->where('id = ' . $elementId);
                $db->setQuery($q);
                $groupId = (int)$db->loadResult();
            }
        }

        // FIXED: Changed g.title to g.name to match Fabrik's actual database schema
        $query = $db->getQuery(true)
            ->select('e.name AS value, e.name AS text, g.name AS group_title')
            ->from('#__fabrik_elements AS e')
            ->join('INNER', '#__fabrik_groups AS g ON e.group_id = g.id')
            ->where('e.published = 1');

        // Filter elements only for the current form
        if ($groupId > 0) {
            $query->where('e.group_id IN (' . 
                $db->getQuery(true)->select('group_id')->from('#__fabrik_formgroup')->where('form_id = (' . 
                    $db->getQuery(true)->select('form_id')->from('#__fabrik_formgroup')->where('group_id = ' . $groupId)
                . ')')
            . ')');
        }

        // FIXED: Changed g.title to g.name here as well
        $query->order('g.name ASC, e.name ASC');
        $db->setQuery($query);
        
        try {
            $rows = $db->loadObjectList();
            
            // Failsafe: if isolated context fails, load all elements
            if (empty($rows)) {
                $fallback = clone $query;
                $fallback->clear('where')->where('e.published = 1');
                $db->setQuery($fallback);
                $rows = $db->loadObjectList() ?: [];
            }

            foreach ($rows as $row) {
                // Formats it nicely like "element_name [Group Name]"
                $options[] = HTMLHelper::_('select.option', $row->value, $row->text . ' [' . $row->group_title . ']');
            }
        } catch (\Exception $e) {
            // Failsafe continuity
        }

        return array_merge(parent::getOptions(), $options);
    }

    protected function getInput()
    {
        $defaultAll = (string)($this->element['default_all'] ?? 'false');
        $isNew = empty($this->form->getValue('id')); 
        
        // Populate all options if 'default_all' is true and the element is new
        if ($isNew && $defaultAll === 'true' && empty($this->value)) {
            $allValues = [];
            foreach ($this->getOptions() as $option) {
                if (!empty($option->value)) {
                    $allValues[] = $option->value;
                }
            }
            $this->value = $allValues;
        }
        
        return parent::getInput();
    }
}