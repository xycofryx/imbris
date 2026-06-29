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
namespace RegularLabs\Library\Form\Field;

defined('_JEXEC') or die;
use Joomla\CMS\Language\Text as JText;
use RegularLabs\Library\Message;
class DependencyFieldHelper
{
    public static function setMessage(string $file, string $name): void
    {
        if (empty($file)) {
            return;
        }
        $file = JPATH_SITE . '/' . trim($file, '/');
        if (file_exists($file)) {
            return;
        }
        $msg = JText::sprintf('RL_THIS_EXTENSION_NEEDS_THE_MAIN_EXTENSION_TO_FUNCTION', JText::_($name));
        $messageQueue = Message::getQueue();
        foreach ($messageQueue as $queue_message) {
            if ($queue_message['type'] == 'error' && $queue_message['message'] == $msg) {
                return;
            }
        }
        Message::enqueue($msg, 'error');
    }
}
