/**
 * Database Join Plus Element
 *
 * @copyright: Copyright (C) 2005-2026, fabrikar.com - All rights reserved.
 * @license:   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

define(['jquery', 'fab/element', 'fab/encoder', 'fab/fabrik', 'fab/autocomplete-bootstrap'],
    function (jQuery, FbElement, Encoder, Fabrik, AutoComplete) {
    window.FbDatabasejoinplus = new Class({
        Extends: FbElement,

        options: {
            'id'                : 0,
            'formid'            : 0,
            'key'               : '',
            'label'             : '',
            'windowwidth'       : 360,
            'displayType'       : 'dropdown',
            'popupform'         : 0,
            'listid'            : 0,
            'listRef'           : '',
            'joinId'            : 0,
            'isJoin'            : false,
            'canRepeat'         : false,
            'fullName'          : '',
            'show_please_select': false,
            'allowadd'          : false,
            'autoCompleteOpts'  : null,
            'observe'           : []
        },

        initialize: function (element, options) {
            this.activePopUp = false;
            this.activeSelect = false;
            this.setPlugin('databasejoinplus');
            this.parent(element, options);
            this.init();
        },

        watchAdd: function () {
            var self = this, c, b;
            if (c = this.getContainer()) {
                b = c.getElement('.toggle-addoption');
                b.removeEvent('click', this.watchAddEvent);
                this.watchAddEvent = this.start.bind(this);
                b.addEvent('click', this.watchAddEvent);

                b = c.getElement('.toggle-editoption');
                b.removeEvent('click', this.watchEditEvent);
                this.watchEditEvent = this.start.bind(this);
                b.addEvent('click', this.watchEditEvent);
            }
        },

        start: function (e, force) {
            if (!this.options.editable) {
                return;
            }

            var visible, destroy,
                c = this.getContainer();

            force = force ? true : false;

            var onContentLoaded = function () {
                this.close();
            };
            visible = false;
            if (e) {
                e.stop();
                onContentLoaded = function () {
                    this.fitToContent(false);
                };
                visible = true;
                this.activePopUp = true;
            }

            destroy = true;

            if (force === false && (this.options.popupform === 0 || this.options.allowadd === false)) {
                return;
            }

            if (this.element === null || c === null) {
                return;
            }

            var a = c.getElement('.toggle-addoption'),
                url = typeOf(a) === 'null' ? e.target.get('href') : a.get('href');

            var title = Joomla.JText._('PLG_ELEMENT_DBJOIN_ADD');

            if (e.target.closest('a').hasClass('toggle-editoption')) {
                url += '&rowid=' + this.getValue();
                title = Joomla.JText._('PLG_ELEMENT_DBJOIN_EDIT');
            }

            url += '&format=partial';

            var id = this.element.id + '-popupwin';
            this.windowopts = {
                'id'             : id,
                'data'           : this.form.getFormElementData(),
                'title'          : title,
                'contentType'    : 'xhr',
                'loadMethod'     : 'xhr',
                'contentURL'     : url,
                'height'         : 320,
                'minimizable'    : false,
                'collapsible'    : true,
                'visible'        : visible,
                modalId          : this.options.modalId,
                'onContentLoaded': onContentLoaded,
                destroy          : destroy
            };
            var winWidth = this.options.windowwidth;
            if (winWidth !== '') {
                this.windowopts.width = winWidth;
                this.windowopts.onContentLoaded = onContentLoaded;
            }

            this.win = Fabrik.getWindow(this.windowopts);
        },

        getBlurEvent: function () {
            if (this.options.displayType === 'auto-complete') {
                return 'change';
            }
            return this.parent();
        },

        removeOption: function (v, sel) {
            var el = document.id(this.element.id);
            switch (this.options.displayType) {
                case 'dropdown':
                case 'multilist':
                    var options = el.options;
                    for (var i = 0; i < options.length; i++) {
                        if (options[i].value === v) {
                            el.remove(i);
                            if (sel) {
                                el.selectedIndex = 0;
                            }
                            if (this.options.advanced) {
                                jQuery('#' + this.element.id).trigger('chosen:updated');
                            }
                            break;
                        }
                    }
                    break;
            }
        },

        addOption: function (v, l, autoCompleteUpdate) {
            var opt, rowOpt, selected, labelField;
            l = Encoder.htmlDecode(l);
            autoCompleteUpdate = typeof(autoCompleteUpdate) !== 'undefined' ? autoCompleteUpdate : true;

            switch (this.options.displayType) {
                case 'dropdown':
                case 'multilist':
                    var sel = jQuery.isArray(this.options.value) ? this.options.value : [this.options.value];
                    selected = (sel.contains(v.toInt()) || sel.contains(v.toString()) ) ? 'selected' : '';
                    opt = new Element('option', {'value': v, 'selected': selected}).set('text', l);
                    document.id(this.element.id).adopt(opt);
                    if (this.options.advanced) {
                        jQuery('#' + this.element.id).trigger('chosen:updated');
                    }
                    break;
                case 'auto-complete':
                    if (autoCompleteUpdate) {
                        labelField = this.element.getParent('.fabrikElement').getElement('input[name*=-auto-complete]');
                        this.element.value = v;
                        labelField.value = l;
                    }
                    break;
                case 'checkbox':
                    opt = this.getCheckboxTmplNode().clone();
                    rowOpt = jQuery(Fabrik.jLayouts['fabrik-element-' + this.getPlugin() + '-form-rowopts'])[0];
                    this._addOption(opt, l, v, rowOpt);
                    break;
                case 'radio':
                default:
                    opt = jQuery(Fabrik.jLayouts['fabrik-element-' + this.getPlugin() +
                    '-form-radio' + '_' + this.strElement])[0];
                    rowOpt = jQuery(Fabrik.jLayouts['fabrik-element-' + this.getPlugin() + '-form-rowopts'])[0];
                    this._addOption(opt, l, v, rowOpt);
                    break;
            }
        },

        _addOption: function (opt, l, v, rowOpt) {
            var sel = jQuery.isArray(this.options.value) ? this.options.value : [this.options.value],
                i = opt.getElement('input'),
                subOpts = this.getSubOptions(),
                subOptsRows = this.getSubOptsRow(),
                checked = sel.contains(v.toInt()) || sel.contains(v.toString()) ? true : false,
                nameIterator = this.options.displayType === 'radio' ? '' : subOpts.length;

            if (this.options.canRepeat) {
                i.name = this.options.fullName + '[' + this.options.repeatCounter + '][' + nameIterator + ']';
                var newid = this.options.fullName + '_' + this.options.repeatCounter + '_input_' + v;
            } else {
                i.name = this.options.fullName + '[' + nameIterator + ']';
                var newid = this.options.fullName +  '_input_' + v;
            }
			
            opt.getElement('span').set('html', l);
            opt.getElement('input').set('value', v);
            opt.getElement('input').set('id', newid);
            opt.getElement('label').set('for', newid);

            if (subOptsRows.length === 0) {
                rowOpt.inject(this.element, 'bottom');
            }

            var lastRow = jQuery(this.element).children('div.row').last()[0];
            var lastRowOpts = jQuery(lastRow).children('input[data-role=suboption]');

            if (lastRowOpts.length >= this.options.optsPerRow) {
                rowOpt.inject(this.element, 'bottom');
                lastRow = jQuery(this.element).children('div.row').last()[0];
            }

            opt.inject(lastRow, 'bottom');
            opt.getElement('input').checked = checked;
        },

        hasSubElements: function () {
            var d = this.options.displayType;
            if (d === 'checkbox' || d === 'radio') {
                return true;
            }
            return this.parent();
        },

        getCheckboxTmplNode: function () {
            if (Fabrik.bootstrapped) {
                this.chxTmplNode = jQuery(
                    Fabrik.jLayouts['fabrik-element-' + this.getPlugin() + '-form-checkbox' + '_' + this.strElement]
                )[0];
                if (!this.chxTmplNode && this.options.displayType === 'checkbox') {
                    var chxs = this.element.getElements('> .fabrik_subelement');
                    if (chxs.length === 0) {
                        this.chxTmplNode = this.element.getElement('.chxTmplNode').getChildren()[0].clone();
                        this.element.getElement('.chxTmplNode').destroy();
                    } else {
                        this.chxTmplNode = chxs.getLast().clone();
                    }
                }
            }
            return this.chxTmplNode;
        },

        getCheckboxRowOptsNode: function () {
            if (Fabrik.bootstrapped) {
                this.chxTmplNode = jQuery(Fabrik.jLayouts['fabrik-element-' + this.getPlugin() + '-form-rowopts'])[0];
            } else {
                if (!this.chxTmplNode && this.options.displayType === 'checkbox') {
                    var chxs = this.element.getElements('> .fabrik_subelement');
                    if (chxs.length === 0) {
                        this.chxTmplNode = this.element.getElement('.chxTmplNode').getChildren()[0].clone();
                        this.element.getElement('.chxTmplNode').destroy();
                    } else {
                        this.chxTmplNode = chxs.getLast().clone();
                    }
                }
            }
            return this.chxTmplNode;
        },

        updateFromServer: function (v) {
            var formdata = this.form.getFormElementData(),
                self = this,
                data = {
                    'option'    : 'com_fabrik',
                    'format'    : 'raw',
                    'task'      : 'plugin.pluginAjax',
                    'plugin'    : 'databasejoinplus',
                    'method'    : 'ajax_getOptions',
                    'element_id': this.options.id,
                    'formid'    : this.options.formid,
                    'repeatCounter' : this.options.repeatCounter
                };
            data = Object.append(formdata, data);

            if (this.options.displayType === 'auto-complete' && v === '') {
                this.addOption('', '', true);
                this.element.fireEvent('change', new Event.Mock(this.element, 'change'));
                this.element.fireEvent('blur', new Event.Mock(this.element, 'blur'));
                return;
            }
            if (v) {
                data[this.strElement + '_raw'] = v;
                data[this.options.fullName + '_raw'] = v;
            }

            Fabrik.loader.start(this.element.getParent(), Joomla.JText._('COM_FABRIK_LOADING'));

            new Request.JSON({
                url      : '',
                method   : 'post',
                'data'   : data,
                onSuccess: function (json) {
                    Fabrik.loader.stop(self.element.getParent());
                    var sel, changed = false, existingValues = self.getOptionValues();

                    if (self.options.displayType === 'auto-complete' && v === '' &&
                        existingValues.length === 0) {
                        return;
                    }

                    var jsonValues = [];
                    json.each(function (o) {
                        jsonValues.push(o.value);
                        if (!
						( existingValues.contains(o.value.toInt()) || existingValues.contains(o.value.toString()) ) 
						&& o.value !== null) {
                            if (o.selected) {
                                self.options.value = o.value;
                                changed = true;
                            }
                            sel = self.options.value == o.value;
                            if (sel && self.activePopUp) {
                                changed = true;
                            }
                            self.addOption(o.value, o.text, sel);
                        }
                        else {
                            if (o.selected) {
                                if (self.options.value != o.value) {
                                    changed = true;
                                    self.update(o.value);
                                }
                            }
                        }
                    });

                    existingValues.each(function (ev) {
                        if (!( jsonValues.contains(ev.toString()) || jsonValues.contains(ev.toInt() ))) {
                            sel = changed = self.getValue() == ev;
                            self.removeOption(ev, sel);
                        }
                    });

                    if (changed) {
                        self.element.fireEvent('change', new Event.Mock(self.element, 'change'));
                        self.element.fireEvent('blur', new Event.Mock(self.element, 'blur'));
                    }

                    if (self.options.showDesc)
                    {
                        var c = self.getContainer().getElement('.dbjoin-description');
                        jQuery(c).empty();
                        var descDiv = jQuery(Fabrik.jLayouts['fabrik-element-' + self.getPlugin() + '-form-description-div'])[0];
                        var i = 0;
                        json.each(function (o) {
                            var $desc = jQuery(descDiv).clone();
                            $desc.removeClass('description-0');
                            $desc.addClass('description-' + i++);
                            if (self.options.value == o.value) {
                                $desc.css('display','');
                            }
                            $desc.html(o.description);
                            jQuery(c).append($desc);
                        });
                    }

                    self.activePopUp = false;
                    Fabrik.fireEvent('fabrik.dbjoin.update', [self, json]);
                }
            }).post();
        },

        getSubOptions: function () {
            var o;
            switch (this.options.displayType) {
                case 'dropdown':
                case 'multilist':
                    o = this.element.getElements('option');
                    break;
                case 'checkbox':
                    o = this.element.getElements('input[type=checkbox]');
                    break;
                case 'radio':
                default:
                    o = this.element.getElements('input[type=radio]');
                    break;
            }
            return o;
        },

        getSubOptsRow: function () {
            var o;
            switch (this.options.displayType) {
                case 'dropdown':
                case 'multilist':
                default:
                    break;
                case 'checkbox':
                case 'radio':
                    o = this.element.getElements('div.row');
                    break;
            }
            return o;

        },

        getOptionValues: function () {
            var o = this.getSubOptions(),
                values = [];
            o.each(function (o) {
                values.push(o.get('value'));
            });
            return values.unique();
        },

        appendInfo: function (data) {
            var rowId = data.rowid,
                self = this,
                url = 'index.php?option=com_fabrik&view=form&format=raw',
                post = {
                    'formid': this.options.popupform,
                    'rowid' : rowId
                };
            new Request.JSON({
                url      : url,
                'data'   : post,
                onSuccess: function (r) {
                    var v = r.data[self.options.key];
                    var l = r.data[self.options.label];

                    switch (self.options.displayType) {
                        case 'dropdown':
                        case 'multilist':
                            var o = self.element.getElements('option').filter(function (o, x) {
                                if (o.get('value') === v) {
                                    self.options.displayType === 'dropdown' ?
                                        self.element.selectedIndex = x : o.selected = true;
                                    return true;
                                }
                            });
                            if (o.length === 0) {
                                self.addOption(v, l);
                            }
                            break;
                        case 'auto-complete':
                            self.addOption(v, l);
                            break;
                        case 'checkbox':
                            self.addOption(v, l);
                            break;
                        case 'radio':
                        default:
                            o = self.element.getElements('.fabrik_subelement').filter(function (o, x) {
                                if (o.get('value') == v) {
                                    o.checked = true;
                                    return true;
                                }
                            });
                            if (o.length === 0) {
                                self.addOption(v, l);
                            }
                            break;
                    }

                    if (typeOf(self.element) === 'null') {
                        return;
                    }
                    self.element.fireEvent('change', new Event.Mock(self.element, 'change'));
                    self.element.fireEvent('blur', new Event.Mock(self.element, 'blur'));
                }
            }).send();
        },

        watchSelect: function () {
            var c, winId,
                self = this;
            if (c = this.getContainer()) {
                var sel = c.getElement('.toggle-selectoption');
                if (typeOf(sel) !== 'null') {
                    sel.addEvent('click', function (e) {
                        self.selectRecord(e);
                    });
                    Fabrik.addEvent('fabrik.list.row.selected', function (json) {
                        if (self.options.listid.toInt() === json.listid.toInt() && self.activeSelect) {
                            self.update(json.rowid);
                            winId = self.element.id + '-popupwin-select';
                            if (Fabrik.Windows[winId]) {
                                Fabrik.Windows[winId].close();
                            }
	                        self.element.fireEvent('change', new Event.Mock(self.element, 'change'));
	                        self.element.fireEvent('blur', new Event.Mock(self.element, 'blur'));
                        }
                    });

                    this.unactiveFn = function () {
                        self.activeSelect = false;
                    };
                    window.addEvent('fabrik.dbjoin.unactivate', this.unactiveFn);
                    this.selectThenAdd();
                }
                this.selectThenAdd();
            }
        },

        selectThenAdd: function () {
            Fabrik.addEvent('fabrik.block.added', function (block, blockid) {
                if (blockid === 'list_' + this.options.listid + this.options.listRef) {
                    block.form.addEvent('click:relay(.addbutton)', function (event, target) {
                        event.preventDefault();
                        var id = this.selectRecordWindowId();
                        Fabrik.Windows[id].close();
                        this.start(event, true);
                    }.bind(this));
                }
            }.bind(this));
        },

        destroy: function () {
            window.removeEvent('fabrik.dbjoin.unactivate', this.unactiveFn);
        },

        selectRecord: function (e) {
            window.fireEvent('fabrik.dbjoin.unactivate');
            this.activeSelect = true;
            e.stop();
            var id = this.selectRecordWindowId();
            var url = this.getContainer().getElement('a.toggle-selectoption').href;
            url += '&format=partial';
            url += '&triggerElement=' + this.element.id;
            url += '&resetfilters=1';
            url += '&c=' + this.options.listRef;

            var onContentLoaded = function () {
                this.fitToContent(false);
            };

            this.windowopts = {
                'id'             : id,
                modalId          : 'db_join_select',
                'title'          : Joomla.JText._('PLG_ELEMENT_DBJOIN_SELECT'),
                'contentType'    : 'xhr',
                'loadMethod'     : 'xhr',
                'evalScripts'    : true,
                'contentURL'     : url,
                'width'          : this.options.windowwidth,
                'height'         : 320,
                'minimizable'    : false,
                'collapsible'    : true,
                'onContentLoaded': onContentLoaded,
            };
            Fabrik.getWindow(this.windowopts);
        },

        selectRecordWindowId: function () {
            return this.element.id + '-popupwin-select';
        },

        numChecked: function () {
            if (this.options.displayType !== 'checkbox') {
                return null;
            }
            return this._getSubElements().filter(function (c) {
                return c.value !== '0' ? c.checked : false;
            }).length;
        },

        update: function (val) {
            this.getElement();
            if (typeOf(this.element) === 'null') {
                return;
            }
            if (!this.options.editable) {
                this.element.set('html', '');
                if (val === '') {
                    return;
                }
                if (typeOf(val) === 'string') {
                    val = JSON.parse(val);
                }
                var h = this.form.getFormData();
                if (typeOf(h) === 'object') {
                    h = $H(h);
                }
                val.each(function (v) {
                    if (typeOf(h.get(v)) !== 'null') {
                        this.element.innerHTML += h.get(v) + '<br />';
                    } else {
                        this.element.innerHTML += v + '<br />';
                    }
                }.bind(this));
                return;
            }
            this.setValue(val);
        },

        setValue: function (val) {
            if (jQuery('#' + this.element.id).data('readonly')) {
                jQuery('#' + this.element.id + ' option').attr('disabled', false);
            }
            var found = false;
            if (typeOf(this.element.options) !== 'null') { 
                for (var i = 0; i < this.element.options.length; i++) {
                    if ((typeof val === 'string' || typeof val === 'number') && this.element.options[i].value === val.toString()) {
                        this.element.options[i].selected = true;
                        found = true;
                        break;
                    }
                }
            }
            if (!found) {
                if (this.options.displayType === 'auto-complete') {
                    this.element.value = val;
                    this.updateFromServer(val);
                } else {
                    if (this.options.displayType === 'dropdown') {
                        if (this.options.show_please_select) {
                            this.element.options[0].selected = true;
                        }
                    }
                    if (this.options.displayType === 'multilist') {
                        if (typeOf(val) === 'string') {
                            val = val === '' ? [] : JSON.parse(val);
                        }
                        if (typeOf(val) !== 'array') {
                            val = [val];
                        }
                        for (var i = 0; i < this.element.options.length; i++) {
                            var sel = false;
                            val.each(function (v) {
                                if ((typeof v === 'string' || typeof v === 'number') && this.element.options[i].value === v.toString()) {
                                    sel = true;
                                }
                            }.bind(this));
                            this.element.options[i].selected = sel;
                        }
                    }
                    else {
                        if (typeOf(val) === 'string') {
                            val = val === '' ? [] : JSON.parse(val);
                        }
                        if (typeOf(val) !== 'array') {
                            val = [val];
                        }
                        this._getSubElements();
                        this.subElements.each(function (el) {
                            var chx = false;
                            val.each(function (v) {
                                if (v.toString() === el.value.toString()) {
                                    chx = true;
                                }
                            }.bind(this));
                            el.checked = chx;
                        }.bind(this));
                    }
                }
            }
            if (jQuery('#' + this.element.id).data('readonly')) {
                jQuery('#' + this.element.id + ' option').attr('disabled', true);
            }
            this.options.value = val;
            if (this.options.advanced) {
                jQuery('#' + this.element.id).trigger('chosen:updated');
            }
        },

        updateByLabel: function (label) {
            this.getElement();
            if (typeOf(this.element) === 'null') {
                return;
            }
            if (!this.options.editable || this.options.displayType !== 'dropdown') {
                this.update(label);
            }
            var options = this.element.getElements('option');
            options.some(function (option) {
                if (option.text === label) {
                    this.update(option.value);
                    return true;
                }
                else {
                    return false;
                }
            }.bind(this));
        },

        showDesc: function (e) {
            var v = e.target.selectedIndex;
            var c = this.getContainer().getElement('.dbjoin-description');
            var show = c.getElement('.description-' + v);
            c.getElements('.notice').each(function (d) {
                if (d === show) {
                    var myfx = new Fx.Tween(show, {
                        'property'  : 'opacity',
                        'duration'  : 400,
                        'transition': Fx.Transitions.linear
                    });
                    myfx.set(0);
                    d.setStyle('display', '');
                    myfx.start(0, 1);
                } else {
                    d.setStyle('display', 'none');
                }
            });
        },

        getValue: function () {
            var v = null;
            this.getElement();
            if (!this.options.editable) {
	            switch (this.options.displayType) {
		            case 'multilist':
		            case 'checkbox':
			            return this.options.value;
		            case 'dropdown':
		            case 'auto-complete':
		            case 'radio':
		            default:
		                if (!jQuery.isArray(this.options.value)) {
		                    return this.options.value;
                        }
		                else if (this.options.value.length !== 0) {
			                return this.options.value.getLast();
		                }
		                return '';
	            }
            }

            if (typeOf(this.element) === 'null') {
                return '';
            }

            switch (this.options.displayType) {
                case 'dropdown':
                default:
                    if (typeOf(this.element.get('value')) === 'null') {
                        return '';
                    }
                    return this.element.get('value');
                case 'multilist':
                    var r = [];
                    this.element.getElements('option').each(function (opt) {
                        if (opt.selected) {
                            r.push(opt.value);
                        }
                    });
                    return r;
                case 'auto-complete':
                    return this.element.value;
                case 'radio':
                    v = '';
                    this._getSubElements().each(function (sub) {
                        if (sub.checked) {
                            v = sub.get('value');
                            return v;
                        }
                        return null;
                    });
                    return v;
                case 'checkbox':
                    v = [];
                    this.getChxLabelSubElements().each(function (sub) {
                        if (sub.checked) {
                            v.push(sub.get('value'));
                        }
                    });
                    return v;
            }
        },

        getChxLabelSubElements: function () {
            var subs = this._getSubElements();
            return subs.filter(function (sub) {
                if (!sub.name.contains('___id')) {
                    return true;
                }
            });
        },

        getCloneName: function () {
            return this.options.element;
        },

        getValues: function () {
            var v = [];
            var search = (this.options.displayType !== 'dropdown') ? 'input' : 'option';
            document.id(this.element.id).getElements(search).each(function (f) {
                v.push(f.value);
            });
            return v;
        },

        cloned: function (c) {
            this.activePopUp = false;
            this.parent(c);
            this.init();
            this.watchSelect();
            if (this.options.displayType === 'auto-complete') {
                this.cloneAutoComplete();
            }
        },

        cloneAutoComplete: function () {
            var f = this.getAutoCompleteLabelField();
            f.id = this.element.id + '-auto-complete';
            f.name = this.element.name.replace('[]', '') + '-auto-complete';
            document.id(f.id).value = '';
            new AutoComplete(this.element.id, this.options.autoCompleteOpts);
        },

        watchObserve: function () {
            if (this.options.ajaxOnLoad) {
                this.updateFromServer();
            }
            var v2, o2;
            this.options.observe.each(function (o) {
                if (o === '') {
                    return;
                }
                if (this.form.formElements[o]) {
                    this.form.formElements[o].addNewEventAux(this.form.formElements[o].getChangeEvent(), function (e) {
                        this.updateFromServer();
                    }.bind(this));
                }
                else {
                    if (this.options.canRepeat) {
                        o2 = o + '_' + this.options.repeatCounter;
                        if (this.form.formElements[o2]) {
                            this.form.formElements[o2].addNewEventAux(this.form.formElements[o2].getChangeEvent(),
                                function (e) {
                                    this.updateFromServer();
                                }.bind(this));
                        }
                    }
                    else {
                        this.form.repeatGroupMarkers.each(function (v, k) {
                            o2 = '';
                            for (v2 = 0; v2 < v; v2++) {
                                o2 = 'join___' + this.form.options.group_join_ids[k] + '___' + o + '_' + v2;
                                if (this.form.formElements[o2]) {
                                    this.form.formElements[o2].addNewEvent(this.form.formElements[o2].getChangeEvent(),
                                        function (e) {
                                            this.updateFromServer();
                                        }.bind(this));
                                }
                            }
                        }.bind(this));
                    }
                }
            }.bind(this));
        },

        attachedToForm: function () {
            if (this.options.editable) {
                this.watchObserve();
            }
            this.parent();
        },

        init: function () {
            if (typeOf(this.element) === 'null') {
                return;
            }
            if (this.options.editable) {
                this.getCheckboxTmplNode();
            }

            if (this.options.allowadd === true && this.options.editable !== false) {
                this.watchAddEvent = this.start.bind(this);
                this.watchAdd();
                Fabrik.addEvent('fabrik.form.submitted', function (form, json) {
                    if (this.options.popupform === form.id) {
                        if (this.activePopUp) {
                            this.options.value = json.rowid;
                        }
                        if (this.options.displayType === 'auto-complete') {
                            if (this.activePopUp) {
                                new Request.JSON({
                                    'url'      : 'index.php?option=com_fabrik&view=form&format=raw',
                                    'data'     : {
                                        'formid': this.options.popupform,
                                        'rowid' : json.rowid
                                    },
                                    'onSuccess': function (json) {
                                        this.update(json.data[this.options.key]);
                                    }.bind(this)
                                }).send();
                            }
                        } else {
                            this.updateFromServer();
                        }
                    }
                    Fabrik.fireEvent('fabrik.dbjoin.add.end', [this]);
                }.bind(this));
            }

            if (this.options.editable) {
                this.watchSelect();
                if (this.options.showDesc === true) {
                    this.element.addEvent('change', function (e) {
                        this.showDesc(e);
                    }.bind(this));
                }
            }
        },

        getAutoCompleteLabelField: function () {
            var p = this.element.getParent('.fabrikElement');
            var f = p.getElement('input[name*=-auto-complete]');
            if (typeOf(f) === 'null') {
                f = p.getElement('input[id*=-auto-complete]');
            }
            return f;
        },

        addNewEventAux: function (action, js) {
            switch (this.options.displayType) {
                case 'dropdown':
                default:
                    if (this.element) {
                        this.element.addEvent(action, function (e) {
                            if (e) {
                                e.stop();
                            }
                            (typeOf(js) === 'function') ? js.delay(0, this, this) : eval(js);
                        }.bind(this));
                    }
                    break;
                case 'checkbox':
                case 'radio':
                    this._getSubElements();
                    this.subElements.each(function (el) {
                        el.addEvent(action, function () {
                            (typeOf(js) === 'function') ? js.delay(0, this, this) : eval(js);
                        }.bind(this));
                    }.bind(this));
                    break;
                case 'auto-complete':
                    var f = this.getAutoCompleteLabelField();
                    if (typeOf(f) !== 'null') {
                        f.addEvent(action, function (e) {
                            if (e) {
                                e.stop();
                            }
                            (typeOf(js) === 'function') ? js.delay(700, this, this) : eval(js);
                        }.bind(this));
                    }
                    else {
                        if (this.element) {
                            this.element.addEvent(action, function (e) {
                                if (e) {
                                    e.stop();
                                }
                                (typeOf(js) === 'function') ? js.delay(0, this, this) : eval(js);
                            }.bind(this));
                        }
                    }
                    break;
            }
        },

        decreaseName: function (delIndex) {
            if (this.options.displayType === 'auto-complete') {
                var f = this.getAutoCompleteLabelField();
                if (typeOf(f) !== 'null') {
                    f.name = this._decreaseName(f.name, delIndex, '-auto-complete');
                    f.id = this._decreaseId(f.id, delIndex, '-auto-complete');
                }
            }
            return this.parent(delIndex);
        },

        updateUsingRaw: function () {
            return true;
        },

        onsubmit: function (cb) {
            if (this.options.editable) {
                switch (this.options.displayType) {
                    case 'dropdown':
                    case 'multilist':
                        jQuery('#' + this.element.id + ' option:selected:disabled').prop('disabled',false);
                }
            }
            this.parent(cb);
        }

    });

    return window.FbDatabasejoinplus;
});