<?php
/********************************************************************
Product		: LADkit
Date		: 25 June 2024
Copyright	: Les Arbres Design 2016-2024
Contact    : https://remository.com
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access'); 

require_once JPATH_ADMINISTRATOR.'/components/com_ladkit/helpers/iplocation.php';
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

class LadkitViewIpLoc extends HtmlView
{
function display($tpl = null)
{
	LAK_helper::viewStart();
	ToolBarHelper::title("LadKit: ".Text::_('COM_LADKIT_IP_LOCATION'), 'lad.png');
	ToolBarHelper::preferences(LAK_COMPONENT);
    $browser_ip_address = LAK_IPlocation::getIPaddress();
    $external_ip_address = LAK_IPlocation::getExternalIPaddress();
    $host_name = gethostbyaddr($external_ip_address);
    echo '<table class="table table-striped table-bordered table-condensed width-auto">';
    echo '<tr><td>'.Text::_('COM_LADKIT_IP_BROWSER').'</td><td>'.$browser_ip_address.'</td></tr>';
    echo '<tr><td>'.Text::_('COM_LADKIT_IP_SERVER').'</td><td>'.$external_ip_address.'</td></tr>';
    echo '<tr><td>'.Text::_('COM_LADKIT_HOST_NAME').'</td><td>'.$host_name.'</td></tr>';
    echo '</table>';
    
// the default IP address in the input field should be the browser address, unless it's a LAN address,
// in which case it should be the external address

    if (($browser_ip_address == '') || ($browser_ip_address == '::1') || ($browser_ip_address == '127.0.0.1'))
        $default_ip_address = $external_ip_address;
    else
        $default_ip_address = $browser_ip_address;
        
// if we have an IPinfoDB Key in Component Configuration, default it into the input field
// if not, tell the user to go and get a key

    $params = ComponentHelper::getParams(LAK_COMPONENT);
    $ipinfodb_key = $params->get('ipinfodb_key','');
    $mapbox_key = $params->get('mapbox_key','');
    $google_maps_key = $params->get('google_maps_key','');
    if (empty($ipinfodb_key))
        echo '<p>'.Text::_('COM_LADKIT_IP_LOCATION_KEY_INFO').'</p>';
    if (empty($mapbox_key) && empty($google_maps_key))
        echo '<p>'.Text::_('COM_LADKIT_MAP_KEY_INFO').'</p>';

// get input from the form

    $input = Factory::getApplication()->input;
    $input_ip_address = $input->get('ip_address', '', 'string');
    $submit = $input->get('submit', '', 'string');
    if (!empty($input_ip_address))
        $default_ip_address = $input_ip_address;
	echo '<form method="post" name="adminForm" id="adminForm">';
	echo HTMLHelper::_('form.token');
	echo '<input type="hidden" name="option" value="com_ladkit">';
	echo '<input type="hidden" name="task" value="display">';
	echo '<input type="hidden" name="view" value="iploc">';
    echo '<h3>'.Text::_('COM_LADKIT_LOCATE_IP_ADDRESS').'</h3>';
    echo Text::_('COM_LADKIT_IP_ADDRESS').': ';
    echo '<input type="text" name="ip_address" value="'.$default_ip_address.'" class="form-control lad-input-inline input-medium" style="vertical-align:middle">';
	echo ' <input id="go" type="submit" name="go" value="'.Text::_('COM_LADKIT_GO').'" class="btn btn-info">';
    echo '</form>';

// if the form hasn't been submitted yet, don't go any further

    $go = $input->get('go', '', 'string');     // $go will be non-blank if we came here as a result of the Go button
    if (empty($go))
        return;
    LAK_helper::checkToken();
        
// if we got here, the user has hit the Go button        
// no point trying to get the location of a local ip address

    if (($input_ip_address == '') || ($input_ip_address == '::1') || ($input_ip_address == '127.0.0.1'))
		return '';

// ok, we have an ip address - try to get a location

    $ip_info = new LAK_IPlocation;
    $ip_response = $ip_info->get_location($ipinfodb_key, $input_ip_address);
    echo '<div class="lad-fieldset lad-half">';
    echo '<h3>'.Text::_('COM_LADKIT_REQUEST').'</h3>';
    echo '<span class="lad-break-word">'.$ip_info->request_url.'</span>';
    echo '<h3>'.Text::_('COM_LADKIT_RESPONSE').'</h3>';
    if (is_scalar($ip_response))
        {
        echo '<br>'.$ip_response;
        return;
        }
    else
        echo '<pre>'.print_r($ip_response,true).'</pre>';
    if (is_array($ip_response) && isset($ip_response[8]) && isset($ip_response[9]))
        {
        $city = $ip_response[6];
        $latitude = $ip_response[8];
        $longitude = $ip_response[9];
        }
    if (is_object($ip_response) && isset($ip_response->latitude) && isset($ip_response->longitude))
        {
        $city = $ip_response->city_name;
        $latitude = $ip_response->latitude;
        $longitude = $ip_response->longitude;
        }
    echo '</div>';
    if (empty($latitude) || empty($longitude))
        return;

// if we have a location, draw a map
    
    echo '<div class="lad-fieldset lad-half">';
    echo self::draw_map($city, $latitude, $longitude);
    echo '</div>';
    LAK_helper::viewEnd();
}

//-------------------------------------------------------------------------------
// Draw a Google map of the location
//
static function draw_map($marker_title, $latitude, $longitude)
{
    $params = ComponentHelper::getParams(LAK_COMPONENT);
    $mapbox_key = $params->get('mapbox_key','');
    if (!empty($mapbox_key))
        return self::draw_mapbox_map($marker_title, $latitude, $longitude, $mapbox_key);
    $google_maps_key = $params->get('google_maps_key','');
    return self::draw_google_map($marker_title, $latitude, $longitude, $google_maps_key);
}

//-------------------------------------------------------------------------------
// Draw a Google map of the location
//
static function draw_google_map($marker_title, $latitude, $longitude, $google_maps_key)
{
	$map_script = '<script>
function initMap() {
   var mapProps = {center:new google.maps.LatLng('.$latitude.','.$longitude.'), zoom:6, mapTypeId:google.maps.MapTypeId.ROADMAP};
   var map=new google.maps.Map(document.getElementById("map"),mapProps);
   var marker1 = new google.maps.Marker({position:{lat:'.$latitude.',lng:'.$longitude.'},map:map,title:"'.$marker_title.'"});
   }
google.maps.event.addDomListener(window, \'load\', initMap);
</script>';
	$document = Factory::getDocument();
    if ($google_maps_key == '')
        $document->addScript("https://maps.googleapis.com/maps/api/js");
    else
        $document->addScript("https://maps.googleapis.com/maps/api/js?key=".$google_maps_key);
	$document->addCustomTag($map_script);
	return '<div id="map" style="width:600px;height:400px"></div>';
}

//-------------------------------------------------------------------------------
// Draw a Mapbox map of the location
//
static function draw_mapbox_map($marker_title, $latitude, $longitude, $mapbox_key)
{
	$map_script = "<script>
function initMap() {
   mapboxgl.accessToken = '".$mapbox_key."';
   var map = new mapboxgl.Map({container:'map', style:'mapbox://styles/mapbox/streets-v12', center:[".$longitude.", ".$latitude."], zoom:9});
   var marker1 = new mapboxgl.Marker().setLngLat([".$longitude.", ".$latitude."]).addTo(map);
   }
jQuery(document).ready(function(){initMap()});   
</script>";
	$document = Factory::getDocument();
    $document->addScript("https://api.mapbox.com/mapbox-gl-js/v2.12.0/mapbox-gl.js");
	$document->addCustomTag($map_script);
    $document->addStyleSheet("https://api.mapbox.com/mapbox-gl-js/v2.12.0/mapbox-gl.css");
	return '<div id="map" style="width:600px;height:400px"></div>';
}

}