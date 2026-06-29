/**
 * Water Quality Color Picker Element
 * Production Ready - Clean UI with Native HEX/RGB/HSL support and Dynamic Labeling
 */
define(['jquery', 'fab/element'], function (jQuery, FbElement) {
	
	const ColorUtils = {
		rgbToHex: function(r, g, b) {
			return "#" + (1 << 24 | r << 16 | g << 8 | b).toString(16).slice(1).toUpperCase();
		},
		hexToRgb: function(hex) {
			var result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
			return result ? {
				r: parseInt(result[1], 16),
				g: parseInt(result[2], 16),
				b: parseInt(result[3], 16)
			} : null;
		},
		rgbToHsl: function(r, g, b) {
			r /= 255; g /= 255; b /= 255;
			var max = Math.max(r, g, b), min = Math.min(r, g, b);
			var h, s, l = (max + min) / 2;
			if(max == min) {
				h = s = 0; 
			} else {
				var d = max - min;
				s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
				switch(max) {
					case r: h = (g - b) / d + (g < b ? 6 : 0); break;
					case g: h = (b - r) / d + 2; break;
					case b: h = (r - g) / d + 4; break;
				}
				h /= 6;
			}
			return { h: Math.round(h * 360), s: Math.round(s * 100), l: Math.round(l * 100) };
		},
		hslToRgb: function(h, s, l) {
			h /= 360; s /= 100; l /= 100;
			var r, g, b;
			if(s == 0) {
				r = g = b = l; 
			} else {
				var hue2rgb = function(p, q, t){
					if(t < 0) t += 1;
					if(t > 1) t -= 1;
					if(t < 1/6) return p + (q - p) * 6 * t;
					if(t < 1/2) return q;
					if(t < 2/3) return p + (q - p) * (2/3 - t) * 6;
					return p;
				};
				var q = l < 0.5 ? l * (1 + s) : l + s - l * s;
				var p = 2 * l - q;
				r = hue2rgb(p, q, h + 1/3);
				g = hue2rgb(p, q, h);
				b = hue2rgb(p, q, h - 1/3);
			}
			return { r: Math.round(r * 255), g: Math.round(g * 255), b: Math.round(b * 255) };
		}
	};

	window.WaterQualityColor = new Class({
		Extends: FbElement,
		options: {
			value           : [0, 0, 0, 1],
			showPicker      : true,
			swatchSizeWidth : '32px',
			swatchSizeHeight: '32px',
			swatchWidth     : '100%'
		},

		initialize: function (element, options) {
			this.setPlugin('waterqualitycolor');
			if (typeOf(options.value) === 'null' || options.value[0] === 'undefined') {
				options.value = [0, 0, 0, 1];
			}
			this.parent(element, options);
			this.element = document.id(element);
			if (!this.element) return;
			this.ini();
		},

		ini: function () {
			var self = this;
			var elId = this.element.id;
			
			this.widget = document.getElementById(elId + '_modal');
			if (!this.widget) return;

			this.bgCircle = document.getElementById(elId + '_bgoutput');
			this.fgCircle = document.getElementById(elId + '_fgoutput');
			this.statusLabel = document.getElementById(elId + '_status_label');
			
			if (this.bgCircle) {
				this.bgCircle.addEventListener('click', function(e) {
					e.preventDefault();
					e.stopPropagation();
					self.toggleWidget();
				});
				
				this.bgCircle.addEventListener('mouseenter', function() { this.style.transform = 'scale(1.05)'; });
				this.bgCircle.addEventListener('mouseleave', function() { this.style.transform = 'scale(1)'; });
			}
			
			var closeBtn = document.getElementById(elId + '_closebtn');
			if (closeBtn) {
				closeBtn.addEventListener('click', function(e) {
					e.preventDefault();
					self.closeWidget();
				});
			}

			this.swatch = new WaterQualityColorSwatch(elId, this.options, this);
			var swatchContainer = document.getElementById(elId + '-swatch');
			if (swatchContainer) {
				swatchContainer.innerHTML = '';
				swatchContainer.appendChild(this.swatch.widget);
			}
			
			if (this.options.showPicker) {
				this.initPickerControls(elId);
			}
			
			var initialVal = this.options.value;
			if (typeof initialVal === 'string' || typeOf(initialVal) === 'string') {
				initialVal = initialVal.split(',');
			}
			// Let it auto-detect the label on init
			this.syncAll(parseInt(initialVal[0])||0, parseInt(initialVal[1])||0, parseInt(initialVal[2])||0);
		},

		initPickerControls: function(elId) {
			var self = this;
			this.inpNative = document.getElementById(elId + '_nativepicker');
			this.inpHex = document.getElementById(elId + '_hex');
			this.inpR = document.getElementById(elId + '_r');
			this.inpG = document.getElementById(elId + '_g');
			this.inpB = document.getElementById(elId + '_b');
			this.inpH = document.getElementById(elId + '_h');
			this.inpS = document.getElementById(elId + '_s');
			this.inpL = document.getElementById(elId + '_l');

			if(this.inpNative) {
				this.inpNative.addEventListener('input', function(e) {
					var rgb = ColorUtils.hexToRgb(e.target.value);
					if(rgb) self.syncAll(rgb.r, rgb.g, rgb.b);
				});
			}

			if(this.inpHex) {
				this.inpHex.addEventListener('change', function(e) {
					var rgb = ColorUtils.hexToRgb(e.target.value);
					if(rgb) self.syncAll(rgb.r, rgb.g, rgb.b);
				});
			}

			var rgbChange = function() {
				var r = parseInt(self.inpR.value)||0, g = parseInt(self.inpG.value)||0, b = parseInt(self.inpB.value)||0;
				self.syncAll(r, g, b);
			};
			if(this.inpR) this.inpR.addEventListener('change', rgbChange);
			if(this.inpG) this.inpG.addEventListener('change', rgbChange);
			if(this.inpB) this.inpB.addEventListener('change', rgbChange);

			var hslChange = function() {
				var h = parseInt(self.inpH.value)||0, s = parseInt(self.inpS.value)||0, l = parseInt(self.inpL.value)||0;
				var rgb = ColorUtils.hslToRgb(h, s, l);
				self.syncAll(rgb.r, rgb.g, rgb.b);
			};
			if(this.inpH) this.inpH.addEventListener('change', hslChange);
			if(this.inpS) this.inpS.addEventListener('change', hslChange);
			if(this.inpL) this.inpL.addEventListener('change', hslChange);
		},

		syncAll: function(r, g, b, explicitLabel) {
			r = Math.max(0, Math.min(255, r));
			g = Math.max(0, Math.min(255, g));
			b = Math.max(0, Math.min(255, b));

			var hex = ColorUtils.rgbToHex(r, g, b);
			var hsl = ColorUtils.rgbToHsl(r, g, b);
			var rgbStringRaw = r + ',' + g + ',' + b;
			var rgbStringCSS = 'rgb(' + rgbStringRaw + ')';

			// Dynamic Label Lookup
			var finalLabel = explicitLabel;
			if (!finalLabel) {
				var swatches = this.options.swatch;
				if (swatches && swatches.length) {
					for (var i = 0; i < swatches.length; i++) {
						if (swatches[i][rgbStringRaw]) {
							finalLabel = swatches[i][rgbStringRaw];
							break;
						}
					}
				}
				if (!finalLabel) {
					if (rgbStringRaw === '0,0,0') finalLabel = 'Unspecified';
					else finalLabel = 'Custom: ' + hex;
				}
			}

			if (this.statusLabel) {
				this.statusLabel.innerText = finalLabel;
			}

			if (this.bgCircle) this.bgCircle.style.backgroundColor = rgbStringCSS;
			if (this.fgCircle) this.fgCircle.style.backgroundColor = rgbStringCSS;
			
			if (this.options.showPicker) {
				if (this.inpNative && this.inpNative.value.toUpperCase() !== hex) this.inpNative.value = hex;
				if (this.inpHex && this.inpHex.value.toUpperCase() !== hex) this.inpHex.value = hex;
				
				if (this.inpR && parseInt(this.inpR.value, 10) !== r) this.inpR.value = r;
				if (this.inpG && parseInt(this.inpG.value, 10) !== g) this.inpG.value = g;
				if (this.inpB && parseInt(this.inpB.value, 10) !== b) this.inpB.value = b;
				
				if (this.inpH && parseInt(this.inpH.value, 10) !== hsl.h) this.inpH.value = hsl.h;
				if (this.inpS && parseInt(this.inpS.value, 10) !== hsl.s) this.inpS.value = hsl.s;
				if (this.inpL && parseInt(this.inpL.value, 10) !== hsl.l) this.inpL.value = hsl.l;
			}

			if (this.element) {
				this.element.value = rgbStringRaw;
			}
		},

		cloned: function (c) {
			this.parent(c);
			var widget = document.getElementById(this.element.id + '_modal');
			if (widget) {
				var tabs = widget.querySelectorAll('button[data-bs-toggle="tab"]');
				var panes = widget.querySelectorAll('.tab-pane');
				
				tabs.forEach(function (tab) {
					var target = tab.getAttribute('data-bs-target').split('-');
					var name = target[0].split('_');
					name[name.length - 1] = c;
					name = name.join('_');
					name += '-' + target[1];
					tab.setAttribute('data-bs-target', name);
					
					tab.addEventListener('click', function (e) {
						e.preventDefault();
						jQuery(tab).tab('show');
					});
				});

				panes.forEach(function (pane) {
					var href = pane.id.split('-');
					var name = href[0].split('_');
					name[name.length - 1] = c;
					name = name.join('_');
					name += '-' + href[1];
					pane.id = name;
				});
			}
			this.ini();
		},

		update: function (val) {
			if (this.options.editable === false) {
				if (this.element) this.element.innerHTML = val;
				return;
			}
			if (val === null || val === undefined) {
				val = [0, 0, 0];
			} else if (typeof val === 'string' || typeOf(val) === 'string') {
				val = val.split(',');
			}
			this.syncAll(parseInt(val[0])||0, parseInt(val[1])||0, parseInt(val[2])||0);
			return val;
		},

		toggleWidget: function () {
			if (this.widget && typeof bootstrap !== 'undefined') {
				var modal = bootstrap.Modal.getOrCreateInstance(this.widget);
				modal.toggle();
			}
		},
		
		closeWidget: function() {
			if (this.widget && typeof bootstrap !== 'undefined') {
				var modal = bootstrap.Modal.getInstance(this.widget);
				if (modal) {
				    modal.hide();
				}
			}
		}
	});

	var WaterQualityColorSwatch = new Class({
		Extends: Options,
		initialize: function (elId, options, mainClass) {
			this.setOptions(options);
			this.mainClass = mainClass;
			this.widget = document.createElement('div');
			
			this.colourNameOutput = document.createElement('div');
			this.colourNameOutput.style.padding = '8px';
			this.colourNameOutput.style.fontWeight = '600';
			this.colourNameOutput.style.textAlign = 'center';
			this.colourNameOutput.style.minHeight = '38px';
			this.colourNameOutput.style.backgroundColor = '#f8f9fa';
			this.colourNameOutput.style.border = '1px solid #e9ecef';
			this.colourNameOutput.style.borderRadius = '5px';
			this.colourNameOutput.style.marginBottom = '12px';
			this.colourNameOutput.innerText = 'Select a condition';
			this.widget.appendChild(this.colourNameOutput);
			
			this.createColourSwatch(elId);
		},

		createColourSwatch: function (elId) {
			var swatchDiv = document.createElement('div');
			swatchDiv.style.display = 'flex';
			swatchDiv.style.flexDirection = 'column';
			swatchDiv.style.gap = '10px';

			var swatches = this.options.swatch;
			if (!swatches || !swatches.length) {
				swatches = [
				  {"79,195,247": "Clear Light Blue", "41,182,246": "Clear Blue", "2,136,209": "Deep Water Blue", "1,87,155": "Ocean Blue"},
				  {"129,199,132": "Light Algal Bloom", "76,175,80": "Algae Green", "56,142,60": "Deep Eutrophic Green", "27,94,32": "Stagnant Green"},
				  {"215,204,200": "Light Mud / Silty", "161,136,127": "Muddy Brown", "141,110,99": "Turbid Brown", "93,64,55": "Dark Silt"},
				  {"255,235,59": "Toxic Yellow", "244,67,54": "Red Tide", "156,39,176": "Chemical Purple", "33,33,33": "Oil / Sewage"}
				];
			}

			var self = this;
			for (var i = 0; i < swatches.length; i++) {
				var swatchLine = document.createElement('div');
				swatchLine.style.display = 'flex';
				swatchLine.style.justifyContent = 'space-between';
				swatchLine.style.width = '100%';
				
				var line = swatches[i];
				
				for (var rgbKey in line) {
					if (line.hasOwnProperty(rgbKey)) {
						var colNameValue = line[rgbKey];
						
						var swatchItem = document.createElement('div');
						swatchItem.title = colNameValue;
						swatchItem.className = 'wq-swatch-item shadow-sm';
						swatchItem.style.width = this.options.swatchSizeWidth;
						swatchItem.style.height = this.options.swatchSizeHeight;
						swatchItem.style.cursor = 'pointer';
						swatchItem.style.borderRadius = '50%';
						swatchItem.style.border = '2px solid #fff';
						swatchItem.style.backgroundColor = 'rgb(' + rgbKey + ')';
						swatchItem.style.transition = 'transform 0.15s ease-in-out';
						
						(function(rgb, name) {
							swatchItem.addEventListener('click', function(e) {
								e.preventDefault();
								var arr = rgb.split(',');
								// Pass the explicit name so it updates the status label instantly
								self.mainClass.syncAll(parseInt(arr[0]), parseInt(arr[1]), parseInt(arr[2]), name);
								self.showColourName(name);
								self.mainClass.closeWidget();
							});
							swatchItem.addEventListener('mouseenter', function() {
								this.style.transform = 'scale(1.2)';
								self.showColourName(name);
							});
							swatchItem.addEventListener('mouseleave', function() {
								this.style.transform = 'scale(1)';
							});
						})(rgbKey, colNameValue);
						
						swatchLine.appendChild(swatchItem);
					}
				}
				swatchDiv.appendChild(swatchLine);
			}
			this.widget.appendChild(swatchDiv);
		},

		showColourName: function (name) {
			this.colourNameOutput.innerText = name;
		}
	});

	return window.WaterQualityColor;
});