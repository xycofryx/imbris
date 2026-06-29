<?php
/**
 * @package         Modals
 * @version         15.0.0
 * 
 * @author          Peter van Westen <info@regularlabs.com>
 * @link            https://regularlabs.com
 * @copyright       Copyright © 2025 Regular Labs All Rights Reserved
 * @license         GNU General Public License version 2 or later
 */

namespace RegularLabs\Plugin\EditorButton\Modals;

defined('_JEXEC') or die;

use RegularLabs\Library\Document as RL_Document;
use RegularLabs\Library\Plugin\EditorButtonPopup as RL_EditorButtonPopup;

class Popup extends RL_EditorButtonPopup
{
    protected $extension         = 'modals';
    protected $require_core_auth = false;

    protected function loadScripts(): void
    {
        RL_Document::script('regularlabs.regular');
        RL_Document::script('regularlabs.admin-form');
        RL_Document::script('regularlabs.admin-form-descriptions');
        RL_Document::script('modals.popup');

        $script = "document.addEventListener('DOMContentLoaded', function(){RegularLabs.ModalsPopup.init()});";
        RL_Document::scriptDeclaration($script, 'Modals Button', true, 'after');
    }
}
