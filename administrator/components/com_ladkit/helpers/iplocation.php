<?php
/********************************************************************
Product		: LADkit
Date        : 25 June 2024
Copyright	: Les Arbres Design 2009-2024
Contact    : https://remository.com
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Language\Text;

class LAK_IPlocation
{
var $request_url = null;

// -------------------------------------------------------------------------------
// Get a country code for an IP address
//
function get_location($key, $ip_address)
{
	if (empty($ip_address))
		return '';
	if (empty($key))
		$key_length = 0;
	else
		$key_length = strlen($key);
	switch ($key_length)
		{
		case 0: 
		case 32: $ip_info = self::ip2location($ip_address, $key); break;
		case 64: $ip_info = self::ipinfodb($ip_address, $key); break;
		default: $ip_info = "IP location key must be 32 or 64 characters";
		}
	return $ip_info;
}

// -------------------------------------------------------------------------------
// Call api.ipinfodb.com
//
function ipinfodb($ip_address, $key)
{
	if (empty($key))
		return '';
	$url = 'https://api.ipinfodb.com/v3/ip-city/?key='.$key.'&ip='.$ip_address;  // use ip-country for less detail
	$this->request_url = $url;
    try
        {
        $http = HttpFactory::getHttp();
        $response_array = $http->get($url, array(), 20);
        }
    catch (RuntimeException $e)
		{
        return 'IP Location error: '.$e->getMessage();
		}

// The response should be like: "OK;;183.89.119.34;FR;France"

	if (substr($response_array->body,0,2) != 'OK')
		return $response_array->body;	// some error
	$parts = explode(';',$response_array->body);
	if (count($parts) >= 5)
		return $parts;
	else
		return $response_array->body;  // error
}

// -------------------------------------------------------------------------------
// Call api.ip2location.io
//
function ip2location($ip_address, $key)
{
	if (empty($key))
		{
		$info = 'ip2location (keyless)';
		$key_param = '';
		}
	else
		{
		$info = 'ip2location';
		$key_param = '&key='.$key;
		}
	$url = 'https://api.ip2location.io/?ip='.$ip_address.$key_param;
	$this->request_url = $url;
    try
        {
        $http = HttpFactory::getHttp();
        $response_array = $http->get($url, array(), 20);
        }
    catch (RuntimeException $e)
		{
        return 'IP Location error: '.$e->getMessage();
		}

// response should be a JSON string

	$parts = json_decode($response_array->body);
	if (is_object($parts))
		return $parts;
	else
		return $response_array->body;	// error
}

//-------------------------------------------------------------------------------
// Get client's IP address
//
static function getIPaddress()
{
	$input = Factory::getApplication()->input;
	if (!empty($input->server->getString('REMOTE_ADDR','')))
		$ip = $input->server->getString('REMOTE_ADDR','');
	elseif (!empty($input->server->getString('HTTP_X_FORWARDED_FOR','')))
		$ip = $input->server->getString('HTTP_X_FORWARDED_FOR','');
	else $ip = $input->server->getString('HTTP_CLIENT_IP','');
	return filter_var($ip, FILTER_VALIDATE_IP);
}

//-------------------------------------------------------------------------------
// Get the external IP address
//
static function getExternalIPaddress()
{
	$url = 'https://ipecho.net/plain';
    try
        {
        $http = HttpFactory::getHttp();
        $response_array = $http->get($url, array(), 20);
        }
    catch (RuntimeException $e)
		{
        return 'IP Location error: '.$e->getMessage();
		}
	return $response_array->body;
}

}