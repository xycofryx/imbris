/**
 * Kmzexport Element
 */

define(['jquery', 'fab/element'], function (jQuery, FbElement) {
    window.FbKmzexport = new Class({
        Extends   : FbElement,
        initialize: function (element, options) {
            this.parent(element, options);
            this.plugin = 'kmzexport';
        }
    });
    return window.FbKmzexport;
});