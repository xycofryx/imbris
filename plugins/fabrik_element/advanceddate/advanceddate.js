/**
 * Advanced Date Element
 * Uses Flatpickr to generate a Bootstrap 5 compatible UI without framework conflicts.
 */
define(['jquery', 'fab/element'], function (jQuery, FbElement) {
	window.FbAdvancedDate = new Class({
		Extends: FbElement,

		options: {
			showtime: false,
			time_24hr: true,
			showSeconds: false,
			dateFormat: 'Y-m-d',
			minDate: '',
			maxDate: '',
			allowedDates: []
		},

		initialize: function (element, options) {
			this.setPlugin('advanceddate');
			this.parent(element, options);
			this.element = document.id(element);
			
			if (!this.element) return false;
			this.setUp();
		},

		setUp: function () {
			if (!this.options.editable) return;
			
			var self = this;
			var inputEl = document.getElementById(this.element.id + '_input');
			
			if (!inputEl) return;

			var fpConfig = {
				enableTime: this.options.showtime,
				time_24hr: this.options.time_24hr,
				enableSeconds: this.options.showSeconds,
				dateFormat: this.options.dateFormat,
				allowInput: this.options.allowTyping,
				disableMobile: true, // Forces flatpickr UI on mobile instead of ugly native scrollers
				onChange: function(selectedDates, dateStr, instance) {
					// Mirror value back to original hidden element if needed, though we use the input directly
					self.element.value = dateStr;
					Fabrik.fireEvent('fabrik.date.select', self);
					jQuery(self.element).trigger('change');
				}
			};

			if (this.options.minDate !== '') {
				fpConfig.minDate = this.options.minDate;
			}
			
			if (this.options.maxDate !== '') {
				fpConfig.maxDate = this.options.maxDate;
			}

			// Apply allowed dates filter if PHP returned an array of valid dates
			if (this.options.allowedDates && this.options.allowedDates.length > 0) {
				fpConfig.enable = this.options.allowedDates;
			}

			// Initialize Flatpickr
			if (typeof flatpickr !== 'undefined') {
				this.fp = flatpickr(inputEl, fpConfig);
			} else {
				console.error('AdvancedDate Error: Flatpickr library failed to load from CDN.');
			}
		},

		getValue: function () {
			if (!this.options.editable) {
				return this.options.value;
			}
			var inputEl = document.getElementById(this.element.id + '_input');
			return inputEl ? inputEl.value : '';
		},

		update: function (val) {
			var inputEl = document.getElementById(this.element.id + '_input');
			if (inputEl) {
				inputEl.value = val;
				if (this.fp) {
					this.fp.setDate(val);
				}
			}
		},

		cloned: function (c) {
			this.parent(c);
			
			// Re-initialize Flatpickr on the newly cloned element
			var newInput = this.element.getParent('.fabrikElementContainer').getElement('.advanceddate-input');
			if (newInput) {
				newInput.set('id', this.element.id + '_input');
				
				if (typeof flatpickr !== 'undefined') {
					this.fp = flatpickr(newInput[0], {
						enableTime: this.options.showtime,
						time_24hr: this.options.time_24hr,
						enableSeconds: this.options.showSeconds,
						dateFormat: this.options.dateFormat,
						disableMobile: true
					});
				}
			}
		}
	});

	return window.FbAdvancedDate;
});