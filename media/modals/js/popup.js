/**
 * @package         Modals
 * @version         15.0.0
 * 
 * @author          Peter van Westen <info@regularlabs.com>
 * @link            https://regularlabs.com
 * @copyright       Copyright © 2025 Regular Labs All Rights Reserved
 * @license         GNU General Public License version 2 or later
 */

(function() {
    'use strict';

    window.RegularLabs = window.RegularLabs || {};

    window.RegularLabs.ModalsPopup = window.RegularLabs.ModalsPopup || {
        form: null,

        init: function() {
            if ( ! parent.RegularLabs.ModalsButton) {
                document.querySelector('body').innerHTML = '<div class="alert alert-error">This page cannot function on its own.</div>';
                return;
            }


            this.form         = document.getElementById('modalsForm');


            parent.RegularLabs.ModalsButton.setForm(this.form);
        }
    };
})();
