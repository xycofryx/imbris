<?php

/**
 * @package         Regular Labs Library
 * @version         26.5.22170
 * 
 * @author          Peter van Westen <info@regularlabs.com>
 * @link            https://regularlabs.com
 * @copyright       Copyright © 2026 Regular Labs All Rights Reserved
 * @license         GNU General Public License version 2 or later
 */
namespace RegularLabs\Library;

defined('_JEXEC') or die;
class Message
{
    public static function enqueue(string $message, string $type = 'message'): void
    {
        \RegularLabs\Library\Runtime::getApplication()->enqueueMessage($message, $type);
    }
    public static function getQueue(): array
    {
        return \RegularLabs\Library\Runtime::getApplication()->getMessageQueue();
    }
}
