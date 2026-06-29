<?php
/**
 * Bootstrap Tabs Form Template - group details
 *
 * @package     Joomla
 * @subpackage  Fabrik
 * @copyright   Copyright (C) 2005-2020  Media A-Team, Inc. - All rights reserved.
 * @license     GNU/GPL http://www.gnu.org/copyleft/gpl.html
 * @since       3.1
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

foreach ($this->elements as $element) :
	if ($element->startRow) :?>
		<div class="row-fluid">
	<?php
	endif;

	if (!$element->hidden) :?>
		<div class="<?php echo $element->span;?>">
			<div class="row-fluid">
				<div class="col-sm-4"><em><?php echo $element->label_raw ?></em></div>
				<div class="col-sm-8">
                    <?php 
                    $elementHtml = $element->element;
                    if (strpos($elementHtml, 'fabrikElementReadOnly') !== false) {
                        $plugin = isset($element->plugin) ? $element->plugin : '';
                        
                        $elementHtml = preg_replace_callback(
                            '/<(div|span)([^>]*)class=["\']([^"\']*fabrikElementReadOnly[^"\']*)["\']([^>]*)>(.*?)<\/\1>/is',
                            function($matches) use ($plugin) {
                                $classes = trim($matches[3]);
                                $rawInnerHtml = trim($matches[5]);
                                $valueSafe = htmlspecialchars(strip_tags($rawInnerHtml), ENT_QUOTES, 'UTF-8');
                                
                                if (in_array($plugin, array('dropdown', 'databasejoin', 'cascadingdropdown'))) {
                                    return '<select disabled="disabled" class="' . $classes . ' form-select"' . $matches[2] . $matches[4] . '><option>' . $valueSafe . '</option></select>';
                                } elseif (in_array($plugin, array('yesno'))) {
                                    return '<div class="' . $classes . '"' . $matches[2] . $matches[4] . '><div class="switcher form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" checked="checked" disabled="disabled"><label class="form-check-label">' . $valueSafe . '</label></div></div>';
                                } elseif (in_array($plugin, array('radiobutton'))) {
                                    return '<div class="' . $classes . '"' . $matches[2] . $matches[4] . '><div class="form-check"><input class="form-check-input" type="radio" checked="checked" disabled="disabled"><label class="form-check-label">' . $valueSafe . '</label></div></div>';
                                } elseif (in_array($plugin, array('checkbox'))) {
                                    return '<div class="' . $classes . '"' . $matches[2] . $matches[4] . '><div class="form-check"><input class="form-check-input" type="checkbox" checked="checked" disabled="disabled"><label class="form-check-label">' . $valueSafe . '</label></div></div>';
                                } elseif (in_array($plugin, array('textarea'))) {
                                    return '<textarea disabled="disabled" class="' . $classes . ' form-control"' . $matches[2] . $matches[4] . '>' . $valueSafe . '</textarea>';
                                } elseif (in_array($plugin, array('slider', 'rating'))) {
                                    $numValue = (int) filter_var($valueSafe, FILTER_SANITIZE_NUMBER_INT);
                                    return '<input type="range" disabled="disabled" class="' . $classes . ' form-range"' . $matches[2] . $matches[4] . ' value="' . $numValue . '" />';
                                } elseif (in_array($plugin, array('fileupload', 'image'))) {
                                    return '<div class="' . $classes . '"' . $matches[2] . $matches[4] . '><input type="file" disabled="disabled" class="form-control mb-2" /><div>' . $rawInnerHtml . '</div></div>';
                                } elseif (in_array($plugin, array('button'))) {
                                    return '<button type="button" disabled="disabled" class="btn btn-secondary ' . $classes . '"' . $matches[2] . $matches[4] . '>' . $valueSafe . '</button>';
                                } elseif (in_array($plugin, array('picklist'))) {
                                    return '<select multiple="multiple" disabled="disabled" class="' . $classes . ' form-select"' . $matches[2] . $matches[4] . '><option>' . $valueSafe . '</option></select>';
                                } elseif (in_array($plugin, array('timer'))) {
                                    return '<div class="input-group ' . $classes . '"' . $matches[2] . $matches[4] . '><input type="text" disabled="disabled" class="form-control" value="' . $valueSafe . '" /><button class="btn btn-outline-secondary" type="button" disabled="disabled">Start/Stop</button></div>';
                                } elseif (in_array($plugin, array('captcha'))) {
                                    return '<input type="text" disabled="disabled" class="' . $classes . ' form-control"' . $matches[2] . $matches[4] . ' placeholder="Captcha (Disabled)" />';
                                } elseif (in_array($plugin, array('digitalsign'))) {
                                    return '<div class="' . $classes . '"' . $matches[2] . $matches[4] . '><div style="background-color:#e9ecef; border:1px solid #ced4da; padding: 10px; border-radius:4px; opacity: 0.6;"><canvas disabled="disabled" style="width:100%; height:60px; background:#fff; border: 1px dashed #adb5bd;"></canvas></div><div class="mt-2">' . $rawInnerHtml . '</div></div>';
                                } elseif (in_array($plugin, array('field', 'calc', 'date', 'jdate', 'user', 'time'))) {
                                    return '<input type="text" disabled="disabled" class="' . $classes . ' form-control"' . $matches[2] . $matches[4] . ' value="' . $valueSafe . '" />';
                                }
                                return $matches[0];
                            },
                            $elementHtml
                        );
                    }
                    echo $elementHtml;
                    ?>
                </div>
			</div>
		</div>

	<?php
	endif;
	if ($element->endRow) :?>
		</div>
	<?php
	endif;
endforeach;
?>