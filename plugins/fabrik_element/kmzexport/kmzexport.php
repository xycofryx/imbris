<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Fabrik.element.kmzexport
 * @copyright   Copyright (C) 2026
 * @license     GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\Filesystem\File;

require_once JPATH_SITE . '/components/com_fabrik/models/element.php';

class PlgFabrik_ElementKmzexport extends PlgFabrik_Element
{
    public function getForm($data = array(), $loadData = true)
    {
        $fieldPath = __DIR__ . '/fields/kmzfields.php';
        if (file_exists($fieldPath)) {
            require_once $fieldPath;
        }
        return parent::getForm($data, $loadData);
    }

    private function cleanRenderPath($data)
    {
        if (empty($data)) return '';
        if (is_array($data)) $data = reset($data);
        if (is_string($data) && str_starts_with(trim($data), '[')) {
            $decoded = json_decode($data, true);
            if (is_array($decoded)) $data = reset($decoded);
        }
        $data = str_replace('\\/', '/', (string)$data);
        return trim((string)$data, ' "\[]');
    }

    public function renderListData($data, stdClass &$thisRow, $opts = [])
    {
        $cleanPath = $this->cleanRenderPath($data);
        if (empty($cleanPath)) return '';
        
        $url = \Joomla\CMS\Uri\Uri::root() . ltrim((string)$cleanPath, '/');
        return '<a href="' . $url . '" class="btn btn-sm btn-primary" download><i class="fa-solid fa-file-zipper"></i> Download KMZ</a>';
    }

    public function render($data, $repeatCounter = 0)
    {
        $value = $this->getValue($data, $repeatCounter);
        $cleanPath = $this->cleanRenderPath($value);
        
        if ($this->isEditable()) {
            return '<div class="alert alert-info">KMZ will be generated automatically upon saving.</div>' . 
                   '<input type="hidden" name="' . $this->getHTMLName($repeatCounter) . '" value="' . htmlspecialchars((string)$cleanPath, ENT_QUOTES) . '" />';
        }
        
        if (!empty($cleanPath)) {
            $url = \Joomla\CMS\Uri\Uri::root() . ltrim((string)$cleanPath, '/');
            return '<a href="' . $url . '" class="btn btn-primary" download><i class="fa-solid fa-file-zipper"></i> Download KMZ</a>';
        }
        
        return 'No KMZ available.';
    }

    private function resolveFormDataValue($elementKey, $data, $formData)
    {
        if (empty($elementKey)) return '';
        $cleanKey = trim(is_array($elementKey) ? (string)reset($elementKey) : (string)$elementKey);

        foreach ([(array)$data, (array)$formData] as $dataset) {
            if (isset($dataset[$cleanKey]) && $dataset[$cleanKey] !== '') return $dataset[$cleanKey];
            if (isset($dataset[$cleanKey . '_raw']) && $dataset[$cleanKey . '_raw'] !== '') return $dataset[$cleanKey . '_raw'];
            
            $suffix = '___' . $cleanKey;
            foreach ($dataset as $key => $val) {
                if ((strval($key) === $cleanKey || str_ends_with(strval($key), $suffix)) && $val !== '') return $val;
                if (str_ends_with(strval($key), $suffix . '_raw') && $val !== '') return $val;
            }
        }
        return '';
    }

    private function resolveFormDataLabel($elementKey, $formModel, $data, $formData)
    {
        if (empty($elementKey)) return '';
        $cleanKey = trim(is_array($elementKey) ? (string)reset($elementKey) : (string)$elementKey);

        $elementModel = $formModel->getElement($cleanKey);
        if ($elementModel && method_exists($elementModel, 'getEmailValue')) {
            $val = $formData[$cleanKey . '_raw'] ?? $data[$cleanKey . '_raw'] ?? $formData[$cleanKey] ?? $data[$cleanKey] ?? '';
            $label = $elementModel->getEmailValue($val, $formData, 0);
            
            if ($label !== '' && $label !== null) {
                if (is_array($label)) $label = implode(', ', $label);
                elseif (is_string($label) && (str_starts_with(trim($label), '[') || str_starts_with(trim($label), '{'))) {
                    $decoded = json_decode($label, true);
                    if (is_array($decoded)) $label = implode(', ', $decoded);
                }
                $label = str_replace(['*-*', '//**//'], ', ', (string)$label);
                return trim(strip_tags((string)$label));
            }
        }

        foreach ([(array)$formData, (array)$data] as $dataset) {
            if (isset($dataset[$cleanKey]) && $dataset[$cleanKey] !== '') {
                $val = $dataset[$cleanKey];
                if (is_array($val)) return implode(', ', $val);
                $val = str_replace(['*-*', '//**//'], ', ', (string)$val);
                return trim(strip_tags((string)$val));
            }
        }

        return $this->resolveFormDataValue($cleanKey, $data, $formData);
    }

    private function normalizeMultiParam($paramValue)
    {
        if (empty($paramValue)) return [];
        
        $safeTrim = fn($v) => trim(is_array($v) ? json_encode($v) : (string)$v);

        if (is_array($paramValue)) return array_filter(array_map($safeTrim, $paramValue));
        
        $decoded = json_decode((string)$paramValue, true);
        return is_array($decoded) 
            ? array_filter(array_map($safeTrim, $decoded)) 
            : array_filter(array_map($safeTrim, explode(',', (string)$paramValue)));
    }

    /**
     * Pass-through handler: Does not touch disk or run heavy lookups during validation routines.
     */
    public function storeDatabaseFormat($val, $data)
    {
        if (is_array($val)) {
            return json_encode($val);
        }
        return trim((string)$val);
    }

    /**
     * Core Lifecycle Hook: Executes exactly once per successful submission save event.
     */
    public function onAfterProcess()
    {
        $formModel = $this->getFormModel();
        $rowId = $formModel->getRowId();
        
        if (empty($rowId)) {
            return;
        }

        $params = $this->getParams();
        $formData = $formModel->formData ?? [];
        
        $sourceElement = $params->get('source_vector', '');
        $titleElement = $params->get('title_element', '');
        
        if (empty($sourceElement)) {
            return;
        }
        
        $db = Factory::getContainer()->get('DatabaseDriver');
        $listModel = $formModel->getListModel();
        $tableName = $listModel->getTable()->db_table_name;
        $elementName = $this->getElement()->name;
        
        // Fetch old file cell path direct from storage to perform a clean overwrite cycle
        $query = $db->getQuery(true)
            ->select($db->quoteName($elementName))
            ->from($db->quoteName($tableName))
            ->where($db->quoteName('id') . ' = ' . (int)$rowId);
        $db->setQuery($query);
        $oldFileRel = $this->cleanRenderPath($db->loadResult());

        $attributeElements = $this->normalizeMultiParam($params->get('attribute_elements', []));
        $attachmentElements = $this->normalizeMultiParam($params->get('attachment_elements', []));
        
        if (empty($attributeElements)) {
            foreach (array_keys($formData) as $key) {
                if (!str_ends_with(strval($key), '_raw') && str_contains(strval($key), '___') && $key !== $this->getElement()->name) {
                    $attributeElements[] = $key;
                }
            }
        }
        
        $repoPath = trim((string)$params->get('repo_path', 'files/kmz'), '/');
        $absoluteRepoPath = JPATH_SITE . '/' . $repoPath;
        
        if (!Folder::exists($absoluteRepoPath)) {
            if (!Folder::create($absoluteRepoPath)) {
                return;
            }
        }

        $geoJsonRaw = $this->resolveFormDataValue($sourceElement, $formData, $formData);
        
        if (is_string($geoJsonRaw) && !empty($geoJsonRaw)) {
            $geoJsonRaw = trim($geoJsonRaw);
            if (!str_starts_with($geoJsonRaw, '{') && !str_starts_with($geoJsonRaw, '[')) {
                $decodedB64 = base64_decode($geoJsonRaw, true);
                if ($decodedB64 !== false && (str_starts_with(trim((string)$decodedB64), '{') || str_starts_with(trim((string)$decodedB64), '['))) {
                    $geoJsonRaw = trim((string)$decodedB64);
                }
            }
            if (strpos($geoJsonRaw, '\"') !== false) {
                $geoJsonRaw = stripslashes($geoJsonRaw);
            }
            $geoJsonRaw = html_entity_decode($geoJsonRaw, ENT_QUOTES, 'UTF-8');
            $geoJsonRaw = trim($geoJsonRaw, "\xEF\xBB\xBF\x20\x09\x0A\x0D\0\x0B");
        }
        
        if (empty($geoJsonRaw)) {
            return;
        }
        
        if (is_array($geoJsonRaw)) $geoJsonRaw = json_encode($geoJsonRaw);
        $geoData = json_decode((string)$geoJsonRaw, true);
        
        if (json_last_error() !== JSON_ERROR_NONE || empty($geoData['features'])) {
            return; 
        }

        $titleRaw = $this->resolveFormDataLabel($titleElement, $formModel, $formData, $formData);
        if (empty($titleRaw)) {
            $titleRaw = 'Export';
        }
        $title = is_array($titleRaw) ? implode(', ', $titleRaw) : (string)$titleRaw;
        $safeTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', $title);

        $kml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $kml .= '<kml xmlns="http://www.opengis.net/kml/2.2">' . PHP_EOL;
        $kml .= '<Document>' . PHP_EOL;
        $kml .= '  <name>' . htmlspecialchars($title) . '</name>' . PHP_EOL;

        $extendedData = '<ExtendedData>' . PHP_EOL;
        foreach ($attributeElements as $attrElement) {
            $attrValueRaw = $this->resolveFormDataLabel($attrElement, $formModel, $formData, $formData);
            $attrValue = is_array($attrValueRaw) ? implode(', ', $attrValueRaw) : (string)$attrValueRaw;
            $cleanName = substr(strrchr((string)$attrElement, '___'), 3) ?: $attrElement; 
            
            $extendedData .= '    <Data name="' . htmlspecialchars((string)$cleanName) . '">' . PHP_EOL;
            $extendedData .= '      <value>' . htmlspecialchars($attrValue) . '</value>' . PHP_EOL;
            $extendedData .= '    </Data>' . PHP_EOL;
        }
        $extendedData .= '</ExtendedData>' . PHP_EOL;

        foreach ($geoData['features'] as $feature) {
            $kml .= '  <Placemark>' . PHP_EOL;
            $kml .= '    <name>' . htmlspecialchars($title) . '</name>' . PHP_EOL;
            $kml .= '    ' . $extendedData;
            $kml .= $this->geoJsonToKmlGeometry($feature['geometry'] ?? []);
            $kml .= '  </Placemark>' . PHP_EOL;
        }
        $kml .= '</Document></kml>';

        $zip = new ZipArchive();
        $kmzFilename = $safeTitle . '_' . uniqid() . '.kmz';
        $kmzAbsolutePath = $absoluteRepoPath . '/' . $kmzFilename;
        
        $tempKmzPath = sys_get_temp_dir() . '/' . $kmzFilename;

        if ($zip->open($tempKmzPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            
            $zip->addFromString('doc.kml', $kml);
            
            foreach ($attachmentElements as $attachElement) {
                $attachPath = $this->resolveFormDataValue($attachElement, $formData, $formData);
                if (!empty($attachPath)) {
                    $paths = is_array($attachPath) ? $attachPath : (json_decode((string)$attachPath, true) ?: explode('*-*', (string)$attachPath));
                    foreach ($paths as $path) {
                        $absoluteFilePath = JPATH_SITE . '/' . ltrim(trim((string)$path), '/');
                        if (File::exists($absoluteFilePath)) {
                            $zip->addFile($absoluteFilePath, 'files/' . basename($absoluteFilePath));
                        }
                    }
                }
            }
            
            if ($zip->close()) {
                if (File::move($tempKmzPath, $kmzAbsolutePath)) {
                    
                    if (!empty($oldFileRel)) {
                        $oldFileAbs = JPATH_SITE . '/' . ltrim($oldFileRel, '/');
                        if ($oldFileAbs !== $kmzAbsolutePath && File::exists($oldFileAbs)) {
                            File::delete($oldFileAbs);
                        }
                    }
                    
                    // Final Write Synchronization: Commit the single definitive path out to storage
                    $newDbPath = $repoPath . '/' . $kmzFilename;
                    $updateQuery = $db->getQuery(true)
                        ->update($db->quoteName($tableName))
                        ->set($db->quoteName($elementName) . ' = ' . $db->quote($newDbPath))
                        ->where($db->quoteName('id') . ' = ' . (int)$rowId);
                    $db->setQuery($updateQuery);
                    $db->execute();
                }
            }
        }
    }

    private function geoJsonToKmlGeometry($geometry)
    {
        $type = $geometry['type'] ?? '';
        $coords = $geometry['coordinates'] ?? [];
        if (empty($coords)) return '';

        $kmlGeometry = '';
        switch ($type) {
            case 'Point':
                $kmlGeometry .= "    <Point>\n      <coordinates>{$coords[0]},{$coords[1]},0</coordinates>\n    </Point>\n";
                break;
            case 'LineString':
                $coordStrings = array_map(fn($p) => "{$p[0]},{$p[1]},0", $coords);
                $kmlGeometry .= "    <LineString>\n      <tessellate>1</tessellate>\n      <coordinates>\n        " . implode(' ', $coordStrings) . "\n      </coordinates>\n    </LineString>\n";
                break;
            case 'Polygon':
                if (isset($coords[0]) && is_array($coords[0])) {
                    $coordStrings = array_map(fn($p) => "{$p[0]},{$p[1]},0", $coords[0]);
                    $kmlGeometry .= "    <Polygon>\n      <outerBoundaryIs>\n        <LinearRing>\n          <coordinates>\n            " . implode(' ', $coordStrings) . "\n          </coordinates>\n        </LinearRing>\n      </outerBoundaryIs>\n    </Polygon>\n";
                }
                break;
        }
        return $kmlGeometry;
    }
}