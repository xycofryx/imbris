<?php
/**
 * Fabrik Advance Map Viz Plug-in Model
 *
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.visualization.advancemap
 * @copyright   Copyright (C) 2005-2026  Media A-Team, Inc. - All rights reserved.
 * @license     GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Filesystem\File;
use Joomla\String\StringHelper;
use Fabrik\Helpers\Googlemap;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Language\Text;
use Fabrik\Helpers\Php;
use Joomla\CMS\Uri\Uri;

jimport('joomla.application.component.model');

require_once JPATH_SITE . '/components/com_fabrik/models/visualization.php';

/**
 * Fabrik Advance Map Plug-in Model
 *
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.visualization.advancemap
 * @since       4.0
 */
class FabrikModelAdvancemap extends FabrikFEModelVisualization
{
	protected $txt = null;
	protected $markerSizes = array();
	protected $recordCount = 0;
	protected $iconRowData = null;

	public function getText()
	{
		return $this->txt;
	}

	public function getJs()
	{
		$this->setPrefilters();
		$params = $this->getParams();

		if (!$this->getRequiredFiltersFound() && $params->get('fb_gm_always_show_map', '0') != '1')
		{
			return '';
		}

		$input  = $this->app->input;
		$params = $this->getParams();
		$viz    = $this->getVisualization();

		$opts            = new stdClass;
		$opts->lat       = floatval($params->get('fb_gm_default_lat', 0));
		$opts->lon       = floatval($params->get('fb_gm_default_lon', 0));
		$opts->ajaxDefer = (bool) $params->get('fb_gm_ajax_defer', '0');

		if ($params->get('fb_gm_ajax_defer', '0') !== '1')
		{
			$opts->icons = $this->getJSIcons();
		}
		else
		{
			$opts->icons = array();
		}

		$opts->polyline        = $this->getPolyline();
		$opts->id              = $viz->id;
		$opts->zoomlevel       = (int) $params->get('fb_gm_zoomlevel', 4);
		$opts->fitbounds       = (bool) $params->get('fb_gm_fitbounds');
		$opts->scalecontrol    = (bool) $params->get('fb_gm_scalecontrol');
		$opts->scrollwheel     = (bool) $params->get('fb_gm_scrollwheelcontrol');
		$opts->maptypecontrol  = (bool) $params->get('fb_gm_maptypecontrol');
		$opts->maptypeids      = $params->get('fb_gm_maptypecontroloptions');
		$opts->traffic         = (bool) $params->get('fb_gm_trafficlayer', '0');
		$opts->overviewcontrol = (bool) $params->get('fb_gm_overviewcontrol');
		$opts->streetView      = (bool) $params->get('street_view');
		$opts->center          = $params->get('fb_gm_center');

		if ($opts->center == 'querystring')
		{
			$opts->lat       = $input->get('latitude', '') == '' ? $opts->lat : (float) $input->get('latitude');
			$opts->lon       = $input->get('longitude', '') == '' ? $opts->lon : (float) $input->get('longitude');
			$opts->zoomlevel = $input->get('zoom', '') == '' ? $opts->zoomlevel : $input->get('zoom');
		}

		$opts->ajax_refresh                = (bool) $params->get('fb_gm_ajax_refresh', false);
		$opts->ajax_refresh_center         = (bool) $params->get('fb_gm_ajax_refresh_center', true);
		$opts->maptype                     = $params->get('fb_gm_maptype', 'G_NORMAL_MAP');
		$opts->clustering                  = (bool) $params->get('fb_gm_clustering', '0') == '1';
		$opts->cluster_splits              = $params->get('fb_gm_cluster_splits');
		$opts->icon_increment              = $params->get('fb_gm_cluster_icon_increment');
		$opts->refresh_rate                = $params->get('fb_gm_ajax_refresh_rate', 10000);
		$opts->use_cookies                 = (bool) $params->get('fb_gm_use_cookies');
		$opts->container                   = $this->getContainerId();
		$opts->polylinewidth               = (array) $params->get('fb_gm_polyline_width');
		$opts->polylinecolour              = (array) $params->get('fb_gm_polyline_colour');
		$usePolygon                        = (array) $params->get('fb_gm_use_polygon');
		$opts->use_polygon                 = (bool) FArrayHelper::getValue($usePolygon, 0, true);
		$opts->polygonopacity              = $params->get('fb_gm_polygon_fillOpacity', 0.35);
		$opts->polygonfillcolour           = (array) $params->get('fb_gm_polygon_fillColor');
		$opts->overlay_urls                = (array) $params->get('fb_gm_overlay_urls');
		$opts->overlay_labels              = (array) $params->get('fb_gm_overlay_labels');
		$opts->overlay_preserveviewports   = (array) $params->get('fb_gm_overlay_preserveviewport');
		$opts->overlay_suppressinfowindows = (array) $params->get('fb_gm_overlay_suppressinfowindows');
		$opts->use_overlays                = (int) $params->get('fb_gm_use_overlays', '0');

		if ($opts->use_overlays)
		{
			$opts->overlay_urls                = (array) $params->get('fb_gm_overlay_urls');
			$opts->overlay_labels              = (array) $params->get('fb_gm_overlay_labels');
			$opts->overlay_preserveviewports   = (array) $params->get('fb_gm_overlay_preserveviewport');
			$opts->overlay_suppressinfowindows = (array) $params->get('fb_gm_overlay_suppressinfowindows');

			$overlayCode = trim($params->get('fb_gm_overlay_code', ''));

			if (!empty($overlayCode))
			{
				$overlayArray = Php::Eval(['code' => $overlayCode]);

				if (is_array($overlayArray))
				{
					if (array_key_exists('urls', $overlayArray) && is_array($overlayArray['urls']))
					{
						$opts->overlay_urls = array_merge($opts->overlay_urls, $overlayArray['urls']);
					}

					if (array_key_exists('labels', $overlayArray))
					{
						$opts->overlay_labels = array_merge($opts->overlay_labels, $overlayArray['labels']);
					}

					if (array_key_exists('preserveViewports', $overlayArray))
					{
						$opts->overlay_preserveviewports = array_merge($opts->overlay_preserveviewports, $overlayArray['preserveViewports']);
					}

					if (array_key_exists('suppressInfoWindows', $overlayArray))
					{
						$opts->overlay_suppressinfowindows = array_merge($opts->overlay_suppressinfowindows, $overlayArray['suppressInfoWindows']);
					}
				}
			}

			$this->overlayData = array(
				'urls'                => $opts->overlay_urls,
				'labels'              => $opts->overlay_labels,
				'preserveViewports'   => $opts->overlay_preserveviewports,
				'suppressInfoWindows' => $opts->overlay_suppressinfowindows
			);
		}
		else
		{
			$opts->overlay_urls                = array();
			$opts->overlay_labels              = array();
			$opts->overlay_preserveviewports   = array();
			$opts->overlay_suppressinfowindows = array();
			$this->overlayData                 = array(
				'urls'                => array(),
				'labels'              => array(),
				'preserveViewports'   => array(),
				'suppressInfoWindows' => array()
			);
		}

		$opts->use_overlays_sidebar = $opts->use_overlays && (int) $params->get('fb_gm_use_overlays_sidebar', '0');
		$opts->use_groups           = (bool) $params->get('fb_gm_group_sidebar', 0);
		$opts->groupTemplates       = $this->getGroupTemplates();
		$opts->zoomStyle            = (int) $params->get('fb_gm_zoom_control_style', 0);
		$opts->zoom                 = $params->get('fb_gm_zoom', 1);
		$opts->show_radius          = $params->get('fb_gm_use_radius', '1') == '1' ? true : false;
		$opts->heatmap              = $params->get('fb_gm_heatmap', '0') == '1' ? true : false;

		if ($opts->heatmap)
		{
			$opts->clustering = false;
		}

		$opts->radius_defaults      = (array) $params->get('fb_gm_radius_default');
		$opts->radius_fill_colors   = (array) $params->get('fb_gm_radius_fill_color');
		$opts->styles               = Googlemap::styleJs($params);
		$config                     = ComponentHelper::getParams('com_fabrik');
		$apiKey                     = trim($config->get('google_api_key', ''));
		$opts->key                  = empty($apiKey) ? false : $apiKey;
		$opts->language             = trim(strtolower($config->get('google_api_language', '')));
		$opts->showLocation         = $params->get('fb_gm_show_location', '0') === '1';
		$opts                       = json_encode($opts);
		$ref                        = $this->getJSRenderContext();
		$js                         = array();
		$js[]                       = "\t$ref = new FbAdvanceMapViz('table_map_{$ref}', {$opts});";
		$js[]                       = "\t" . "Fabrik.addBlock('$ref', $ref);";
		$js[]                       = "\n";

		return implode("\n", $js);
	}

	protected function setListIds()
	{
		if (!isset($this->listids))
		{
			$params = $this->getParams();
			$this->listids = (array) $params->get('googlemap_table');
		}
	}

	protected function getPolyline()
	{
		$params = $this->getParams();
		$lines = array();
		$polyElements = (array) $params->get('fb_gm_polyline_element');
		$listModels = $this->getlistModels();
		$c = 0;

		foreach ($listModels as $listModel)
		{
			$k = FabrikString::safeColName(FabrikString::rtrimword($polyElements[$c], '[]'));

			if ($k == '``')
			{
				$c++;
				continue;
			}

			$mapsElements = [];
			$pluginTypes = ['advancedmap', 'advancemap', 'googlemap'];
			
			foreach ($pluginTypes as $pluginType)
			{
				try 
				{
					$mapsElements = $this->getElements($listModel, array('plugin' => $pluginType, 'published' => 1));
					if (!empty($mapsElements)) break;
				} 
				catch (\Exception $e) {}
			}

			if (empty($mapsElements))
			{
				$c++;
				continue;
			}
			
			$coordColumn = $mapsElements[0]->getFullName(false, false);
			$table = $listModel->getTable();

			$db = $listModel->getDb();
			$query = $db->getQuery(true);
			$query->select($coordColumn . ' AS coords')->from($table->db_table_name)->order($k);
			$query = $listModel->buildQueryWhere(true, $query);
			$query = $listModel->buildQueryJoin($query);
			$db->setQuery($query);
			$data = $db->loadObjectList();
			$points = array();

			foreach ($data as $d)
			{
				$coords = $this->getCordsFromData($d->coords);

				if ($coords == array(0, 0)) continue;

				$points[] = $coords;
			}

			$lines[] = $points;
			$c++;
		}

		return $lines;
	}

	private function getCordsFromData($d)
	{
		if (empty($d)) return [0,0];

		$json = json_decode($d, true);
		if (json_last_error() === JSON_ERROR_NONE && is_array($json))
		{
			$lat = null;
			$lon = null;

			$latKeys = ['lat', 'latitude', 'x'];
			$lonKeys = ['lng', 'lon', 'longitude', 'y'];

			foreach ($latKeys as $k) {
				if (isset($json[$k])) { $lat = $json[$k]; break; }
			}
			foreach ($lonKeys as $k) {
				if (isset($json[$k])) { $lon = $json[$k]; break; }
			}

			if ($lat === null || $lon === null) {
				foreach ($json as $val) {
					if (is_array($val)) {
						foreach ($latKeys as $k) {
							if (isset($val[$k])) { $lat = $val[$k]; break; }
						}
						foreach ($lonKeys as $k) {
							if (isset($val[$k])) { $lon = $val[$k]; break; }
						}
					}
				}
			}

            if ($lat === null || $lon === null) {
                $paths = null;
                if (isset($json['shapes']) && is_array($json['shapes']) && !empty($json['shapes'])) {
                    $shape = $json['shapes'][0];
                    if (isset($shape['points'])) $paths = $shape['points'];
                    elseif (isset($shape['paths'])) $paths = $shape['paths'];
                } elseif (isset($json['features']) && is_array($json['features'])) {
                    if (isset($json['features'][0]['geometry']['coordinates'])) {
                        $coords = $json['features'][0]['geometry']['coordinates'];
                        while (is_array($coords) && is_array($coords[0])) {
                            $coords = $coords[0];
                        }
                        if (isset($coords[0]) && is_numeric($coords[0])) {
                            $lon = $coords[0];
                            $lat = $coords[1];
                        }
                    }
                }
                
                if ($paths && is_array($paths) && !empty($paths)) {
                    $pt = is_array($paths[0]) && isset($paths[0][0]) ? $paths[0][0] : $paths[0];
                    if (isset($pt['lat'])) $lat = $pt['lat'];
                    if (isset($pt['lng'])) $lon = $pt['lng'];
                    if (isset($pt['lon'])) $lon = $pt['lon'];
                }
            }

			if ($lat !== null && $lon !== null) {
				return [(float)$lat, (float)$lon];
			}
		}
		
		$v = str_replace(' ', '', $d);
		$v = trim($v);
		$v = FabrikString::ltrimword($v, "(");

		if (strstr($v, ","))
		{
			if (strstr($v, ":"))
			{
				$ar = explode(":", $v);
				array_pop($ar);
				$v = explode(",", $ar[0]);
			}
			else
			{
				$v = explode(",", $v);
			}

			$v[1] = FabrikString::rtrimword($v[1], ")");
			return [(float)$v[0], (float)$v[1]];
		}

		return [0, 0];
	}

	public function getJSIcons()
	{
		$input = $this->app->input;
		$icons = array();
		$w = new FabrikWorker;
		$uri = Uri::getInstance();
		$params = $this->getParams();
		
		$templates = (array) $params->get('fb_gm_detailtemplate');
		$templates_cm = (array) $params->get('fb_gm_detailtemplate_cm');
		$use_tinymce = (array) $params->get('fb_gm_detailtemplate_use_tinymce');
		$templates_nl2br = (array) $params->get('fb_gm_detailtemplate_nl2br');
        $useDetailsToggle = (array) $params->get('fb_gm_bubble_default_details');
		
		$listIds = (array) $params->get('googlemap_table');

		$aIconImgs = (array) $params->get('fb_gm_iconimage');
		$markerImages = (array) $params->get('fb_gm_iconimage2');
		$markerImagesPath = (array) $params->get('fb_gm_iconimage2_path');

		$letters = (array) $params->get('fb_gm_icon_letter');
		$aFirstIcons = (array) $params->get('fb_gm_first_iconimage');
		$aLastIcons = (array) $params->get('fb_gm_last_iconimage');
		$titleElements = (array) $params->get('fb_gm_title_element');
		$radiusElements = (array) $params->get('fb_gm_radius_element');
		$radiusDefaults = (array) $params->get('fb_gm_radius_default');
		$radiusUnits = (array) $params->get('fb_gm_radius_unit');
		$groupClass = (array) $params->get('fb_gm_group_class');
		$heatmapWeightingElements = (array) $params->get('fb_gm_heatmap_weighting_element');

		$c = 0;
		$this->recordCount = 0;

		$maxMarkers = $params->get('fb_gm_markermax', 0);
		$recLimit = count($listIds) == 1 ? $maxMarkers : 0;
		$limitMessageShown = false;
		$limitMessage = $params->get('fb_gm_markermax_message');
		$groupedIcons = array();

		foreach ($listIds as $listId)
		{
			$listModel = $this->getlistModel($listId, $c);
			
			$useMce = FArrayHelper::getValue($use_tinymce, $c, '1') == '1';
			$template = $useMce ? FArrayHelper::getValue($templates, $c, '') : FArrayHelper::getValue($templates_cm, $c, '');
			$template_nl2br = FArrayHelper::getValue($templates_nl2br, $c, '1') == '1';
            $useDetails = FArrayHelper::getValue($useDetailsToggle, $c, '0') == '1';
			
			$mapsElements = [];
			$pluginTypes = ['advancedmap', 'advancemap', 'googlemap'];
			
			foreach ($pluginTypes as $pluginType)
			{
				try 
				{
					$mapsElements = $this->getElements($listModel, array('plugin' => $pluginType, 'published' => 1));
					if (!empty($mapsElements)) break;
				} 
				catch (\Exception $e) {}
			}

			if (empty($mapsElements))
			{
				$listName = $listModel->getTable()->label;
				$this->app->enqueueMessage('AdvanceMap Visualization: List "' . $listName . '" missing published element of type advancedmap/googlemap.', 'warning');
				$c++;
				continue;
			}
			
			$coordColumnRaw = $mapsElements[0]->getFullName(true, false) . "_raw";
			$coordColumn    = $mapsElements[0]->getFullName(true, false);

			$listModel->_randomRecords = ($params->get('fb_gm_random_marker') == 1 && $recLimit != 0) ? true : false;

			$input->set('limit' . $listId, $recLimit);
			$listModel->setLimits(0, $recLimit);
			$listModel->getPagination(0, 0, $recLimit);
            
            // FORCE FULL DATA LOAD to ensure attachments, plugins, and related data are fully rendered
			$data = $listModel->getData(array(
                'rollover' => false,
                'custom_layout' => true,
                'add_box_and_links' => true
            ));
            
			$this->txt = array();
			$k = 0;

			foreach ($data as $groupKey => $group)
			{
				foreach ($group as $row)
				{
					$customImageFound = false;
					$iconImg = FArrayHelper::getValue($aIconImgs, $c, '');

					if ($k == 0)
					{
						$firstIcon = FArrayHelper::getValue($aFirstIcons, $c, $iconImg);
						if ($firstIcon !== '') $iconImg = $firstIcon;
					}

					if (!empty($iconImg)) $iconImg = '/media/com_fabrik/images/' . $iconImg;

					$coordData = isset($row->$coordColumnRaw) ? $row->$coordColumnRaw : (isset($row->$coordColumn) ? $row->$coordColumn : null);
					$v = $this->getCordsFromData($coordData);

					if ($v == array(0, 0)) continue;

                    // Essential: Pass original GeoJSON/Polygon string data for Javascript drawing map logic
                    $vectorData = $coordData; 

					$rowData = ArrayHelper::fromObject($row);
					$rowData['rowid'] = $rowData['__pk_val'];

					$matches = array();

					if (preg_match('/\{coords:(\d+)\}/', $template, $matches))
					{
						$rowData[trim($matches[0],'{}')] = sprintf('%.' . $matches[1] . 'f', $v[0]) . ',' . sprintf('%.' . $matches[1] . 'f', $v[1]);
					}

					$rowData['coords'] = $v[0] . ',' . $v[1];
					$rowData['nav_url'] = "http://maps.google.com/maps?q=loc:" . $rowData['coords'] . "&navigate=yes";

                    $html = '';

                    if ($useDetails) 
                    {
                        $formId = isset($listModel->getTable()->form_id) ? $listModel->getTable()->form_id : 0;
                        
                        $rowId = 0;
                        if (isset($rowData['__pk_val']) && !empty($rowData['__pk_val'])) {
                            $rowId = is_array($rowData['__pk_val']) ? $rowData['__pk_val'][0] : $rowData['__pk_val'];
                        } elseif (isset($rowData['rowid']) && !empty($rowData['rowid'])) {
                            $rowId = is_array($rowData['rowid']) ? $rowData['rowid'][0] : $rowData['rowid'];
                        } else {
                            $pk = isset($listModel->getTable()->db_primary_key) ? $listModel->getTable()->db_primary_key : '';
                            $pk_safe = str_replace('.', '___', $pk);
                            if (isset($row->{$pk_safe . '_raw'})) {
                                $rowId = $row->{$pk_safe . '_raw'};
                            } elseif (isset($row->$pk_safe)) {
                                $rowId = $row->$pk_safe;
                            } elseif (isset($row->id)) {
                                $rowId = $row->id;
                            }
                        }
                        if (is_array($rowId)) {
                            $rowId = array_shift($rowId);
                        }

                        // Explicitly extract integer ID to strip away slug params so attachments/joins can natively load their records
                        $rowIdInt = (int) explode(':', $rowId)[0];
                        
                        // Only pass tmpl=component to ensure Joomla loads the full component rendering context without suppressing attachments
                        $iframeSrc = Uri::root() . "index.php?option=com_fabrik&view=details&formid={$formId}&rowid={$rowIdInt}&tmpl=component&is_map_bubble=1";
                        
                        // Enforce generous height to accommodate tabs naturally in component view
                        $html = '<iframe src="' . $iframeSrc . '" class="fabrikMapIframe custom-scroll" style="width:100%; height:65vh; min-height: 400px; border:none; display: block; margin: 0; padding: 0; border-radius: 8px;" allowfullscreen></iframe>';
                        $template_nl2br = false;
                    } 
                    else 
                    {
                        $html = $w->parseMessageForPlaceHolder($template, $rowData);
                        FabrikHelperHTML::runContentPlugins($html, true);

                        if (empty($html) && (array_key_exists('fabrik_view', $rowData) || array_key_exists('fabrik_edit', $rowData)))
                        {
                            if (array_key_exists('fabrik_edit', $rowData))
                            {
                                if ($rowData['fabrik_edit'] != '') $html .= "<br />";
                                $html .= $rowData['fabrik_edit'];
                            }
                            else
                            {
                                if ($rowData['fabrik_view'] != '') $html .= "<br />";
                                $html .= $rowData['fabrik_view'];
                            }
                            $template_nl2br = false;
                        }
                    }

					$titleElement = FArrayHelper::getValue($titleElements, $c, '');
					$title = $titleElement == '' ? '' : html_entity_decode(strip_tags($row->$titleElement),ENT_COMPAT, 'UTF-8');

					if ($template_nl2br) $html = FabrikString::safeNl2br($html);
					$html = str_replace("'", '"', $html);
					$this->txt[] = $html;

					if ($iconImg == '')
					{
						$iconImgParam = FArrayHelper::getValue($markerImages, $c, '');

						if ($iconImgParam != '')
						{
							$iconImgRaw = $iconImgParam . '_raw';
							$val = FArrayHelper::getValue($rowData, $iconImgRaw, FArrayHelper::getValue($rowData, $iconImgParam, ''));

                            $iconImgPath = FArrayHelper::getValue($markerImagesPath, $c, 'media');
                            $iconImg = $val;

                            switch ($iconImgPath) {
                                case 'media':
                                default:
                                    $iconImg = 'media/com_fabrik/images/' . ltrim($iconImg, '/');
                                    break;
                                case 'jroot':
                                    break;
                                case 'absolute':
                                    $iconImg = str_replace(JPATH_BASE, '', $iconImg);
                                    break;
                                case 'url':
                                    $iconImg = str_replace(COM_FABRIK_LIVESITE, '', $iconImg);
                                    break;
                                case 'img':
                                    preg_match('/src=["|\'](.*?)["|\']/', $iconImg, $matches);
                                    if (array_key_exists(1, $matches)) $iconImg = $matches[1];
                                    $iconImg = str_replace(COM_FABRIK_LIVESITE, '', $iconImg);
                                    break;
                            }

                            if (strstr($iconImg, 'http://') || strstr($iconImg, 'https://') || File::exists(JPATH_BASE . $iconImg))
                            {
                                $customImageFound = true;
                            }
						}

						if ($iconImg != '' && !(strstr($iconImg, 'http://') || strstr($iconImg, 'https://')))
						{
							list($width, $height) = $this->markerSize(JPATH_BASE . $iconImg);
						}
						else
						{
                            // 50% scale fallback for missing image (20x34 is default)
							$width = 10;
							$height = 17;
						}
					}
					else
					{
						list($width, $height) = $this->markerSize(JPATH_BASE . $iconImg);
					}

					$gClass = FArrayHelper::getValue($groupClass, 0, '');

					if (!empty($gClass))
					{
						$gClass .= '_raw';
						$gClass = (isset($row->$gClass)) ? $row->$gClass : '';
					}

					if (array_key_exists($v[0] . $v[1], $icons))
					{
						$existingIcon = $icons[$v[0] . $v[1]];

						if ($existingIcon['groupkey'] == $groupKey)
						{
							if ($html != '') $html = "<br />" . $html;
							$icons[$v[0] . $v[1]][2] = $icons[$v[0] . $v[1]][2] . $html;

							if ($customImageFound) $icons[$v[0] . $v[1]][3] = $iconImg;
                            
                            if ($vectorData) $icons[$v[0] . $v[1]]['vector_data'] = $vectorData;
						}
						else
						{
							$groupedIcons[] = array($v[0], $v[1], $html, $iconImg, $width, $height, 'groupkey' => $groupKey, 'listid' => $listId, 'title' => $title, 'groupClass' => 'type' . $gClass, 'vector_data' => $vectorData);
						}
					}
					else
					{
						if (FArrayHelper::getValue($letters, $c, '') != '')
						{
							$iconImg = $uri->getScheme() . '://www.google.com/mapfiles/marker' . StringHelper::strtoupper($letters[$c]) . '.png';
						}

						$icons[$v[0] . $v[1]] = array($v[0], $v[1], $html, $iconImg, $width, $height, 'groupkey' => $groupKey, 'listid' => $listId, 'title' => $title, 'groupClass' => 'type' . $gClass, 'vector_data' => $vectorData);
					}

					if ($params->get('fb_gm_use_radius', '0') == '1')
					{
						$radiusElement = FArrayHelper::getValue($radiusElements, $c, '');
						$radiusUnits = FArrayHelper::getValue($radiusUnits, $c, 'k');
						$radiusMeters = $radiusUnits == 'k' ? 1000 : 1609.34;

						if (!empty($radiusElement))
						{
							$radius = (float) $row->$radiusElement;
							$radius *= $radiusMeters;
							$icons[$v[0] . $v[1]]['radius'] = $radius;
						}
						else
						{
							$default = (float) ArrayHelper::getvalue($radiusDefaults, $c, 50);
							$default *= $radiusMeters;
							$icons[$v[0] . $v[1]]['radius'] = $default;
						}
					}

					if ($params->get('fb_gm_heatmap', '0') == '1')
					{
						$heatmapWeightingElement = FArrayHelper::getValue($heatmapWeightingElements, $c, '');

						if (!empty($heatmapWeightingElement))
						{
							$heatmapWeighting = (float) $row->$heatmapWeightingElement;
							$icons[$v[0] . $v[1]]['heatmapWeighting'] = $heatmapWeighting;
						}
						else
						{
							$icons[$v[0] . $v[1]]['heatmapWeighting'] = 1;
						}
					}

					$icons[$v[0] . $v[1]]['c'] = $c;
					$this->recordCount++;
					$k++;
				}
			}
			$iconImg = FArrayHelper::getValue($aLastIcons, $c, '');

			if ($iconImg != '' && !empty($icons))
			{
				list($width, $height) = $this->markerSize(JPATH_SITE . '/media/com_fabrik/images/' . $iconImg);
				$icons[$v[0] . $v[1]][3] = '/media/com_fabrik/images/' . $iconImg;
				$icons[$v[0] . $v[1]][4] = $width;
				$icons[$v[0] . $v[1]][5] = $height;
			}

			$c++;
		}
		
		// Ensure output array is valid to prevent JSON string failure
		if (!is_array($icons) && !is_array($groupedIcons)) return array();
		
		$icons = array_values($icons);
		$icons = array_merge($icons, $groupedIcons);

		if ($maxMarkers != 0 && $maxMarkers < count($icons))
		{
			$icons = array_slice($icons, -$maxMarkers);
		}

		if (!($k >= $recLimit) && $recLimit !== 0 && $limitMessage != '')
		{
			$this->app->enqueueMessage($limitMessage);
		}

		FabrikHelperHTML::debug($icons, 'map');

		return $icons;
	}

	private function markerSize($iconImg)
	{
		if (!array_key_exists($iconImg, $this->markerSizes))
		{
			@$size = getimagesize($iconImg);
			$width = is_array($size) ? $size[0] : 40;
			$height = is_array($size) ? $size[1] : 40;

            // Dynamically Force the maker icon size to exactly 50% of the original
			$width = (int) floor($width * 0.50);
			$height = (int) floor($height * 0.50);

			$this->markerSizes[$iconImg] = array($width, $height);
		}

		return $this->markerSizes[$iconImg];
	}

    // Enforce pure JSON response without PHP warnings breaking the frontend JS parser
	public function onAjax_getMarkers()
	{
        if (ob_get_length()) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
		echo json_encode($this->getJSIcons());
        exit;
	}

	public function getStaticMap()
	{
		$params = $this->getParams();
		$icons = $this->getJSIcons();
		$iconStr = '';
		$lat = 0;
		$lon = 0;

		if (!empty($icons))
		{
			$first = $icons[0];
			$bounds = array('lat' => array($first[0], $first[0]), 'lon' => array($first[1], $first[1]));
			$c = 1;

			foreach ($icons as $i)
			{
				if ($c >= 50) break;

				$iconStr .= "&markers=" . trim($i[0]) . ',' . trim($i[1]);

				if ($i[0] < $bounds['lat'][0]) $bounds['lat'][0] = $i[0];
				if ($i[0] > $bounds['lat'][1]) $bounds['lat'][1] = $i[0];
				if ($i[1] < $bounds['lon'][0]) $bounds['lon'][0] = $i[1];
				if ($i[1] > $bounds['lon'][1]) $bounds['lon'][1] = $i[1];

				$c++;
			}

			if ($params->get('fb_gm_center') != 'middle')
			{
				$i = array_pop($icons);
				$lat = $i[0];
				$lon = $i[1];
			}
			else
			{
				$lat = ($bounds['lat'][1] + $bounds['lat'][0]) / 2;
				$lon = ($bounds['lon'][1] + $bounds['lon'][0]) / 2;
			}
		}

		$w = $params->get('fb_gm_mapwidth', 640);
		$h = $params->get('fb_gm_mapheight', 640);
		$z = $params->get('fb_gm_zoomlevel', 4);

		if ($w > 640) $w = 640;
		if ($h > 640) $h = 640;

		$uri = Uri::getInstance();
		$src = $uri->getScheme() . "://maps.google.com/staticmap?center=$lat,$lon&zoom={$z}&size={$w}x{$h}&maptype=mobile$iconStr";

		$config = ComponentHelper::getParams('com_fabrik');
		$apiKey = trim($config->get('google_api_key', ''));
		$client = $config->get('google_buisness_client_id', '');
		$signature = $config->get('google_buisness_signature', '');

		if ($client !== '')
		{
			if ($signature === '') throw new Exception('You have entered a Google Maps Business Client id, but have not supplied a signature value');
			$src .= '&client=' . $client;
			$src .= '&signature=' . $signature;
		}
		elseif ($apiKey !== '')
		{
			$src .= '&key=' . $apiKey;
		}

		return '<img src="' . $src . '" alt="static map" />';
	}

	public function getShowSideBar()
	{
		$params = $this->getParams();
		if ((int) $params->get('fb_gm_use_overlays', 0) === 1 && (int) $params->get('fb_gm_use_overlays_sidebar', 0) > 0) return true;
		if ((int) $params->get('fb_gm_group_sidebar', 0) === 1) return true;
		return false;
	}

	public function getGroupTemplates()
	{
		$models = $this->getListModels();
		$groupByTemplates = array();

		foreach ($models as $model)
		{
			$id = $model->getTable()->id;
			$templates = $model->groupTemplates;

			foreach ($templates as $k => $v)
			{
				$k = preg_replace('#[^0-9a-zA-Z_]#', '', $k);
				$groupByTemplates[$id][$k] = $v;
			}
		}

		return $groupByTemplates;
	}

	public static function getElements($listModel, $filter = array())
	{
		$found = array();
		$groups = $listModel->getFormGroupElementData();

		foreach ($groups as $groupModel)
		{
			$elementModels = $groupModel->getMyElements();

			foreach ($elementModels as $elementModel)
			{
				$item = $elementModel->getElement();
				$ok = true;

				foreach ($filter as $key => $val)
				{
					if ($item->$key != $val) $ok = false;
				}

				if ($ok) $found[] = $elementModel;
			}
		}

		if (empty($found))
		{
			$filterNames = implode(', ', $filter);
			throw new \Exception(Text::sprintf('COM_FABRIK_ERR_NO_ELEMENTS_MATCHED_FILTER', $filterNames));
		}

		return $found;
	}
}