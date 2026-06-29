<?php
namespace Joomla\Plugin\System\Fabrikgroupicon;

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Factory;

class PlgSystemFabrikgroupicon extends CMSPlugin
{
    public function onContentPrepareForm(Form $form, $data)
    {
        // 1. Only run in backend
        $app = Factory::getApplication();
        if (!$app->isClient('administrator')) {
            return true;
        }

        // 2. We remove the name check temporarily to FORCE it to show 
        // on EVERY form in the admin. If it doesn't show now, the plugin 
        // path is wrong.

        $xml = '
        <form>
            <fields name="params">
                <fieldset name="details">
                    <field name="group_icon" 
                           type="list" 
                           label="Group Icon" 
                           description="Standard Joomla List Test"
                           insertBefore="name">
                        <option value="fas fa-home">Home Icon</option>
                        <option value="fas fa-user">User Icon</option>
                        <option value="fas fa-cog">Settings Icon</option>
                    </field>
                </fieldset>
            </fields>
        </form>';

        $form->load($xml, false);
        return true;
    }
}