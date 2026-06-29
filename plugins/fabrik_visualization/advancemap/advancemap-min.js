/**
 * AdvanceMap Visualization
 *
 * @copyright: Copyright (C) 2005-2026, fabrikar.com - All rights reserved.
 * @license:   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

var FbAdvanceMapViz;
FbAdvanceMapViz = new Class({
	Implements: Options,
	options   : {
		'lat'               : 0,
		'lon'               : 0,
		'clustering'        : false,
		'maptypecontrol'    : false,
		'scrollwheel'       : false,
		'overviewcontrol'   : false,
		'scalecontrol'      : false,
		'center'            : 'middle',
		'ajax_refresh'      : false,
		'ajaxDefer'         : false,
		'use_polygon'       : false,
		'polyline'          : [],
		'polylinewidth'     : [],
		'polylinecolour'    : [],
		'polygonopacity'    : [],
		'polygonfillcolour' : [],
		'refresh_rate'      : 10000,
		'use_cookies'       : true,
		'use_groups'        : false,
		'overlays'          : [],
		'overlay_urls'      : [],
		'overlay_labels'    : [],
		'overlay_events'    : [],
		'zoom'              : 1,
		'zoomStyle'         : 0,
		'radius_fill_colors': [],
		'streetView'        : false,
		'traffic'           : false,
		'key'               : false,
		'language'           : '',
		'showLocation'      : false,
		'styles'            : [],
		'heatmap'           : false
	},

	initialize: function (element, options) {
			this.element_map = element;
			this.element = document.id(element);

			this.plugins = [];
			this.clusterMarkerCursor = 0;
			this.clusterMarkers = [];
			this.markers = [];
            this.vectors = [];
			this.points = [];
			this.heatmap = false;
			this.weightedLocations = [];
			this.distanceWidgets = [];
			this.icons = [];
            this.geoJsonListenerAdded = false;
			this.setOptions(options);
			this.container = document.id(this.options.container);
			this.subContainer = document.id(this.options.container + '_sub');

			this.updater = new Request.JSON({
				url      : '',
				data     : {
					'option'         : 'com_fabrik',
					'format'         : 'raw',
					'task'           : 'ajax_getMarkers',
					'view'           : 'visualization',
					'controller'     : 'visualization.advancemap',
					'visualizationid': this.options.id
				},
				onSuccess: function (json) {
					this.clearIcons();
					this.clearPolyLines();
					this.options.icons = json;
					this.addIcons();
                    if (this.options.heatmap)
                    {
                        this.heatmap = new google.maps.visualization.HeatmapLayer({
                            data: this.weightedLocations
                        });
                        this.heatmap.setMap(this.map);
                    }
					this.setPolyLines();
					if (this.options.ajax_refresh_center) {
						this.center();
					}
					Fabrik.fireEvent('fabrik.viz.advancemap.ajax.refresh', [this]);
					Fabrik.loader.stop(this.subContainer);
				}.bind(this)
			});

			if (this.options.ajax_refresh) {
				this.timer = this.update.periodical(this.options.refresh_rate, this);
			}

			if (typeof(Slimbox) !== 'undefined') {
				Slimbox.scanPage();
			} else if (typeof(Mediabox) !== 'undefined') {
				Mediabox.scanPage();
			}

			if (typeOf(this.container) !== 'null') {
				var form = this.container.getElement('form[name=filter]');
				var c = this.container.getElement('.clearFilters');
				if (c) {
					c.addEvent('click', function (e) {
						this.container.getElements('.fabrik_filter').each(function (f) {
							f.value = '';
						});
						e.stop();
						form.submit();
					}.bind(this));
				}

				var submit = this.container.getElements('.fabrik_filter_submit');
				if (typeOf(submit) !== 'null') {
					submit.addEvent('click', function (e) {
						var res = Fabrik.fireEvent('list.filter', [this]).eventResults;
						if (typeOf(res) === 'null' || res.length === 0 || !res.contains(false)) {
							form.submit();
						} else {
							e.stop();
						}
					});
				}

			}

			Fabrik.loadGoogleMap(
				this.options.key,
				function () {
					this.iniGMap();
				}.bind(this),
				this.options.language
			);

		},

	iniGMap: function () {
			switch (this.options.maptype) {
				case 'G_NORMAL_MAP':
				default:
					this.options.maptype = google.maps.MapTypeId.ROADMAP;
					break;
				case 'G_SATELLITE_MAP':
					this.options.maptype = google.maps.MapTypeId.SATELLITE;
					break;
				case 'G_HYBRID_MAP':
					this.options.maptype = google.maps.MapTypeId.HYBRID;
					break;
				case 'G_TERRAIN_MAP':
					this.options.maptype = google.maps.MapTypeId.TERRAIN;
					break;
			}

			if (typeOf(this.element_map) === 'null') {
				return;
			}

			this.mapTypeIds = [];

			if (typeOf(this.options.maptypeids) !== 'array') {
				for (var type in google.maps.MapTypeId) {
					this.mapTypeIds.push(google.maps.MapTypeId[type]);
				}
			}
			else
			{
				for (var type in this.options.maptypeids) {
					this.mapTypeIds.push(this.options.maptypeids[type]);
				}
			}

			var mapOpts = {
				center            : new google.maps.LatLng(this.options.lat, this.options.lon),
				zoom              : this.options.zoomlevel.toInt(),
				mapTypeId         : this.options.maptype,
				scaleControl      : this.options.scalecontrol,
				mapTypeControl    : this.options.maptypecontrol,
				overviewMapControl: this.options.overviewcontrol,
				scrollwheel       : this.options.scrollwheel,
				zoomControl       : this.options.zoom,
				streetViewControl : this.options.streetView,
				zoomControlOptions: {style: this.options.zoomStyle},
				mapTypeControlOptions: {
					mapTypeIds: this.mapTypeIds
				}
			};

            // Fix for Advanced Markers vs Custom Map Styles collision
            if (this.options.styles && this.options.styles.length > 0) {
                mapOpts.styles = this.options.styles;
            } else {
                mapOpts.mapId = 'FABRIK_ADVANCEMAP_ID';
            }

			this.map = new google.maps.Map(document.id(this.element_map), mapOpts);

            var filterForm = this.container.getElement('form[name=filter]');
            if (filterForm) {
                var filterBox = filterForm.getElement('.fabrikAdvancedMapFilterBox');
                if (filterBox) {
                    var controlWrapper = document.createElement('div');
                    controlWrapper.style.margin = '10px 10px 10px 0px'; 
                    controlWrapper.style.position = 'relative';

                    var burgerDiv = document.createElement('div');
                    burgerDiv.className = 'fabrik-map-burger-btn';
                    burgerDiv.innerHTML = '<i class="fas fa-search" style="font-size: 16px; color: #565656;"></i>';
                    burgerDiv.title = 'Toggle Search Filters';

                    controlWrapper.appendChild(burgerDiv);

                    this.map.controls[google.maps.ControlPosition.TOP_LEFT].push(controlWrapper);

                    filterForm.style.position = 'absolute';
                    filterForm.style.top = '50%';
                    filterForm.style.left = '50%';
                    filterForm.style.transform = 'translate(-50%, -50%)';
                    filterForm.style.zIndex = '1000';
                    
                    filterBox.style.display = 'none';
                    
                    document.id(this.element_map).appendChild(filterForm);

                    burgerDiv.addEventListener('click', function(e) {
                        e.stopPropagation();
                        filterBox.style.display = filterBox.style.display === 'none' ? 'block' : 'none';
                    });
                    
                    filterForm.addEventListener('click', function(e) {
                        e.stopPropagation();
                    });
                }
            }

			this.infoWindow = new google.maps.InfoWindow({
				content: ''
			});
            
            // Allow native scrolling inside the content while hiding default GMaps Bubble scrollbars
            this.infoWindow.addListener('domready', function() {
                var iwOuter = document.querySelector('.gm-style-iw');
                if (iwOuter) {
                    iwOuter.style.setProperty('width', '650px', 'important');
                    iwOuter.style.setProperty('max-width', '95vw', 'important'); 
                    iwOuter.style.setProperty('padding', '0', 'important'); 
                    iwOuter.style.setProperty('border-radius', '12px', 'important'); 
                    
                    var iwContent = iwOuter.querySelector('.gm-style-iw-c') || iwOuter;
                    if (iwContent) {
                        iwContent.style.setProperty('padding', '0', 'important');
                        iwContent.style.setProperty('max-width', '100%', 'important');
                    }
                    
                    var iwScroll = iwOuter.querySelector('.gm-style-iw-d');
                    if (iwScroll) {
                        // REMOVE Default Bubble Scrollbar - Handled internally now
                        iwScroll.style.setProperty('overflow', 'hidden', 'important');
                        iwScroll.style.setProperty('padding', '0', 'important');
                        iwScroll.style.setProperty('max-height', 'none', 'important');
                    }
                    
                    // Style and position Close Button 'North'
                    var closeBtn = iwOuter.parentElement ? iwOuter.parentElement.querySelector('button.gm-ui-hover-effect') : null;
                    if (closeBtn) {
                        closeBtn.classList.add('custom-close-btn');
                    }
                }
            });

			if (this.options.traffic) {
				var trafficLayer = new google.maps.TrafficLayer();
				trafficLayer.setMap(this.map);
			}

			this.bounds = new google.maps.LatLngBounds();

			this.addIcons();
			this.addOverlays();

			if (this.options.heatmap)
			{
                this.heatmap = new google.maps.visualization.HeatmapLayer({
                    data: this.weightedLocations
                });
                this.heatmap.setMap(this.map);
			}

			this.map.addListener("click", function (e) {
				this.setCookies(e);
			}.bind(this));

			this.map.addListener("idle", function (e) {
				this.setCookies(e);
			}.bind(this));

			this.map.addListener("zoom_changed", function (e) {
				this.setCookies(e);
			}.bind(this));

			if (this.options.use_cookies) {
				var mymapzoom = Cookie.read("mymapzoom_" + this.options.id);
				var mymaplat = Cookie.read("mymaplat_" + this.options.id);
				var mymaplng = Cookie.read("mymaplng_" + this.options.id);

				if (mymaplat && mymaplat !== '0' && mymapzoom !== '0') {
					this.map.setCenter(new google.maps.LatLng(mymaplat.toFloat(), mymaplng.toFloat()));
					this.map.setZoom(mymapzoom.toInt());
				} else {
					this.center();
				}
			} else {
				this.center();
			}
			this.setPolyLines();

			if (this.options.showLocation) {
				var self = this;
				requirejs(['lib/geolocation-marker/geolocation-marker-min'], function (GeolocationMarker) {
					self.geoMarker = new GeolocationMarker(
						self.map,
						{
							'icon': {
								'url': Fabrik.liveSite + 'media/com_fabrik/images/gpsloc.png',
								'size': new google.maps.Size(34, 34),
								'scaledSize': new google.maps.Size(17, 17),
								'origin': new google.maps.Point(0, 0),
								'anchor': new google.maps.Point(8, 8)
							}
						}
					);
				});
			}

			if (this.options.ajaxDefer)
			{
				this.update();
			}

			Fabrik.fireEvent('fabrik.viz.advancemap.init.end', this);
		},

	setPolyLines: function () {
		this.polylines = [];
		this.polygons = [];
		this.options.polyline.each(function (points, c) {
			var glatlng = [];
			points.each(function (p) {
				glatlng.push(new google.maps.LatLng(p[0], p[1]));
			});
			var width = this.options.polylinewidth[c];
			var colour = this.options.polylinecolour[c];
			var opacity = this.options.polygonopacity[c];
			var fillColor = this.options.polygonfillcolour[c];
			if (!this.options.use_polygon) {
				var polyline = new google.maps.Polyline({path: glatlng, 'strokeColor': colour, 'strokeWeight': width});
				polyline.setMap(this.map);
				this.polylines.push(polyline);
			}
			else {
				var polygon = new google.maps.Polygon({
					paths         : glatlng,
					'strokeColor' : colour,
					'strokeWeight': width,
					strokeOpacity : opacity,
					fillColor     : fillColor
				});
				polygon.setMap(this.map);
				this.polygons.push(polygon);
			}
		}.bind(this));
	},

	clearPolyLines: function () {
		this.polylines.each(function (polyline) {
			polyline.setMap(null);
		});
		this.polygons.each(function (polygon) {
			polygon.setMap(null);
		});
	},

	setCookies: function () {
		if (this.options.use_cookies) {
			Cookie.write("mymapzoom_" + this.options.id, this.map.getZoom(), {duration: 7});
			Cookie.write("mymaplat_" + this.options.id, this.map.getCenter().lat(), {duration: 7});
			Cookie.write("mymaplng_" + this.options.id, this.map.getCenter().lng(), {duration: 7});
		}
	},

	update: function () {
		Fabrik.loader.start(this.subContainer);
		this.updater.send();
	},

	clearIcons: function () {
		this.markers.each(function (marker) {
			marker.setMap(null);
		});
        
        this.vectors.each(function(vector) {
            vector.setMap(null);
        });
        this.vectors = [];
        
		if (this.options.clustering) {
			this.cluster.clearMarkers();
		}
        if (this.options.heatmap)
        {
            this.weightedLocations = [];
        	if (this.heatmap !== false) {
                this.heatmap.setMap(null);
            }
        }
		this.bounds = new google.maps.LatLngBounds(null);
	},

	noData: function () {
		return this.options.icons.length === 0;
	},

    showRadiusFilterLocation: function() {
        if (typeOf(this.container) !== 'null') {
            var form = this.container.getElement('form[name=filter]');
            var self = this;
            jQuery(form).find('.radius_search').each(function (k, v) {
                var active = jQuery(v).find('input[name="radius_search_active' + k + '[]"]');
                if (active.length > 0 && active[0].value === '1')
                {
                    var lat = jQuery(v).find('input[name="radius_search_geocomplete_lat' + k + '"]');
                    var lon = jQuery(v).find('input[name="radius_search_geocomplete_lon' + k + '"]');
                    if (lat.length > 0 && lon.length > 0) {
                        if (lat[0].value !== '' && lon[0].value !== '') {
                            var point = new google.maps.LatLng(lat[0].value, lon[0].value);
                            var addr = jQuery(v).find('input[name="radius_search_geocomplete_field' + k + '"]');

                            var isAdvanced = (!self.options.clustering && google.maps.marker && google.maps.marker.AdvancedMarkerElement && typeof self.map.getMapId === 'function' && self.map.getMapId());
                            
                            var markerOptions = {
                                position: point,
                                map: self.map
                            };

                            if (addr.length > 0) {
                                markerOptions.title = addr[0].value;
                            }

                            var marker;
                            if (isAdvanced) {
                                markerOptions.gmpClickable = true;
                                marker = new google.maps.marker.AdvancedMarkerElement(markerOptions);
                            } else {
                                marker = new google.maps.Marker(markerOptions);
                            }
                            
                            self.bounds.extend(new google.maps.LatLng(lat[0].value, lon[0].value));
                        }
                    }
                }
            });
        }
    },

	addIcons: function () {
		if (this.options.heatmap) {
            this.options.icons.each(function (i) {
            	var point = new google.maps.LatLng(i[0], i[1]);
                this.bounds.extend(point);
                this.points.push(point);

                if (i.heatmapWeighting !== 1) {
                	this.weightedLocations.push({
                		location: point,
						weight: i.heatmapWeighting
					});
				}
				else {
                    this.weightedLocations.push(point);
				}
            }.bind(this));
		}
		else {
            this.markers = [];
            this.vectors = [];
            this.clusterMarkers = [];
            
            this.options.icons.each(function (i) {
                this.bounds.extend(new google.maps.LatLng(i[0], i[1]));
                
                var vdata = i.vector_data;
                if (typeOf(vdata) === 'string') {
                    try { vdata = JSON.parse(vdata); } catch(e) { vdata = null; }
                }

                var marker = this.addIcon(i[0], i[1], i[2], i[3], i[4], i[5], i.groupkey, i.title, i.radius, i.c);
                this.markers.push(marker);
                
                if (vdata) {
                    this.drawVectors(vdata, i[2], i.c, marker);
                }
            }.bind(this));
            
            this.showRadiusFilterLocation();
            this.renderGroupedSideBar();
            if (this.options.clustering) {
                var styles = [];
                var sizes = [53, 56, 66, 78, 90];
                var j = 0;
                for (j = 1; j <= 5; ++j) {
                    styles.push({
                        'url': 'https://cdnjs.cloudflare.com/ajax/libs/js-marker-clusterer/1.0.0/images/m' + j + '.png',
                        'height': sizes[j - 1],
                        'width': sizes[j - 1]
                    });
                }
                var zoom = null;
                if (this.options.icon_increment !== '') {
                    zoom = parseInt(this.options.icon_increment, 10);
                    if (zoom > 14) {
                        zoom = 14;
                    }
                }
                var size = 60;
                if (this.options.cluster_splits !== '') {
                    if (this.options.cluster_splits.test('/,/')) {
                        size = 60;
                    } else {
                        size = parseInt(this.options.cluster_splits, 10);
                    }
                }
                this.cluster = new MarkerClusterer(this.map, this.clusterMarkers, {
                    'splits': this.options.cluster_splits,
                    'icon_increment': this.options.icon_increment,
                    maxZoom: zoom,
                    gridSize: size,
                    styles: styles
                });
            }
        }
        if (this.options.fitbounds) {
            this.map.fitBounds(this.bounds);
        }
	},

    drawVectors: function(data, html, cIndex, marker) {
        if (!data) return;

        if (data.type === 'FeatureCollection' || data.type === 'Feature') {
            this.map.data.setStyle(function(feature) {
                var color = feature.getProperty('fillColor') || feature.getProperty('color') || data.color || '#3366cc';
                var stroke = feature.getProperty('strokeColor') || color;
                var geomType = feature.getGeometry().getType();
                var isPoint = (geomType === 'Point' || geomType === 'MultiPoint');
                
                return {
                    fillColor: color,
                    strokeColor: stroke,
                    strokeWeight: 2,
                    visible: !isPoint
                };
            });
            
            var features = this.map.data.addGeoJson(data);

            if (!this.geoJsonListenerAdded) {
                this.map.data.addListener('click', function(event) {
                    var fMarker = event.feature.getProperty('marker');
                    if (fMarker) {
                        google.maps.event.trigger(fMarker, 'click');
                    }
                }.bind(this));
                this.geoJsonListenerAdded = true;
            }

            features.forEach(function(f) {
                f.setProperty('marker', marker); 
                this.vectors.push({
                    setMap: function(m) { if (!m) this.map.data.remove(f); }.bind(this)
                });
            }.bind(this));
            return;
        }

        var shapes = [];
        
        var isRawArray = false;
        if (typeOf(data) === 'array' && data.length > 0) {
            var first = data[0];
            if (typeOf(first) === 'array' && typeOf(first[0]) === 'number') isRawArray = true;
            if (typeOf(first) === 'object' && (first.lat !== undefined || first.latitude !== undefined)) isRawArray = true;
        }
        if (isRawArray) {
            shapes = [{
                type: this.options.use_polygon ? 'polygon' : 'polyline',
                paths: data
            }];
        } else if (data.shapes) {
            shapes = typeOf(data.shapes) === 'array' ? data.shapes : Object.values(data.shapes);
        } else if (data.features) {
            shapes = typeOf(data.features) === 'array' ? data.features : Object.values(data.features);
        } else if (data.type || data.points || data.paths || data.path) {
            shapes = [data];
        } else if (typeOf(data) === 'array') {
            shapes = data;
        }

        shapes.forEach(function(shape) {
            if (!shape || typeof shape !== 'object') return;

            var type = (shape.type || shape.overlayType || 'polygon').toLowerCase();
            var paths = shape.paths || shape.points || shape.path || shape.coordinates || [];
            if (typeOf(paths) !== 'array' && typeof paths === 'object') {
                paths = Object.values(paths);
            }

            var fallbackStroke = (this.options.polylinecolour && this.options.polylinecolour[cIndex]) ? this.options.polylinecolour[cIndex] : '#3366cc';
            var fallbackFill = (this.options.polygonfillcolour && this.options.polygonfillcolour[cIndex]) ? this.options.polygonfillcolour[cIndex] : '#3366cc';

            var strokeColor = shape.strokeColor || shape.color || (shape.params && (shape.params.strokeColor || shape.params.polyline_color || shape.params.color)) || (shape.options && (shape.options.strokeColor || shape.options.color)) || data.strokeColor || data.color || fallbackStroke;
            var fillColor = shape.fillColor || shape.color || (shape.params && (shape.params.fillColor || shape.params.polygon_color || shape.params.color)) || (shape.options && (shape.options.fillColor || shape.options.color)) || data.fillColor || data.color || fallbackFill;

            var options = {
                map: this.map,
                strokeColor: strokeColor,
                strokeOpacity: parseFloat(shape.strokeOpacity !== undefined ? shape.strokeOpacity : 0.8),
                strokeWeight: parseInt(shape.strokeWeight !== undefined ? shape.strokeWeight : 2, 10),
                fillColor: fillColor,
                fillOpacity: parseFloat(shape.fillOpacity !== undefined ? shape.fillOpacity : 0.35)
            };

            var vectorObject = null;

            var processPoints = function(ring) {
                var pts = [];
                var ringArray = typeOf(ring) === 'array' ? ring : Object.values(ring);
                for (var j = 0; j < ringArray.length; j++) {
                    var pt = ringArray[j];
                    if (typeOf(pt) === 'array') {
                        pts.push(new google.maps.LatLng(pt[0], pt[1]));
                    } else if (typeof pt === 'object') {
                        var lat = pt.lat !== undefined ? pt.lat : (pt.latitude !== undefined ? pt.latitude : 0);
                        var lng = pt.lng !== undefined ? pt.lng : (pt.lon !== undefined ? pt.lon : (pt.longitude !== undefined ? pt.longitude : 0));
                        pts.push(new google.maps.LatLng(lat, lng));
                    }
                }
                return pts;
            };

            if ((type === 'polygon' || type === 'area' || type === 'multipolygon') && paths.length > 0) {
                var polyPaths = [];
                if (paths[0] && (typeOf(paths[0]) === 'array' || (typeof paths[0] === 'object' && paths[0][0]))) {
                    for (var i = 0; i < paths.length; i++) {
                        polyPaths.push(processPoints(paths[i]));
                    }
                } else {
                    polyPaths = processPoints(paths);
                }

                options.paths = polyPaths;
                vectorObject = new google.maps.Polygon(options);
            }
            else if ((type === 'polyline' || type === 'line' || type === 'linestring') && paths.length > 0) {
                options.path = processPoints(paths);
                vectorObject = new google.maps.Polyline(options);
            }
            else if (type === 'circle' && shape.center) {
                var cLat = shape.center.lat !== undefined ? shape.center.lat : shape.center[0];
                var cLng = shape.center.lng !== undefined ? shape.center.lng : (shape.center.lon !== undefined ? shape.center.lon : shape.center[1]);
                options.center = new google.maps.LatLng(cLat, cLng);
                options.radius = parseFloat(shape.radius || 100);
                vectorObject = new google.maps.Circle(options);
            }
            else if (type === 'rectangle' && shape.bounds) {
                var swLat, swLng, neLat, neLng;
                if (Array.isArray(shape.bounds) && shape.bounds.length === 2) {
                    swLat = shape.bounds[0][0] || shape.bounds[0].lat;
                    swLng = shape.bounds[0][1] || shape.bounds[0].lng || shape.bounds[0].lon;
                    neLat = shape.bounds[1][0] || shape.bounds[1].lat;
                    neLng = shape.bounds[1][1] || shape.bounds[1].lng || shape.bounds[1].lon;
                } else {
                    swLat = shape.bounds.sw ? shape.bounds.sw.lat : shape.bounds.south;
                    swLng = shape.bounds.sw ? shape.bounds.sw.lng : shape.bounds.west;
                    neLat = shape.bounds.ne ? shape.bounds.ne.lat : shape.bounds.north;
                    neLng = shape.bounds.ne ? shape.bounds.ne.lng : shape.bounds.east;
                }
                options.bounds = new google.maps.LatLngBounds(
                    new google.maps.LatLng(swLat, swLng),
                    new google.maps.LatLng(neLat, neLng)
                );
                vectorObject = new google.maps.Rectangle(options);
            }

            if (vectorObject) {
                this.vectors.push(vectorObject);
                vectorObject.addListener("click", function(e) {
                    if (marker) {
                        google.maps.event.trigger(marker, 'click');
                    }
                }.bind(this));
            }
        }.bind(this));
    },

	center: function () {
		var c;
		switch (this.options.center) {
			case 'middle':
				if (this.noData()) {
					c = new google.maps.LatLng(this.options.lat, this.options.lon);
				}
				else {
					c = this.bounds.getCenter();
				}
				break;
			case 'userslocation':
				if (geo_position_js.init()) {
					geo_position_js.getCurrentPosition(this.geoCenter.bind(this), this.geoCenterErr.bind(this), {enableHighAccuracy: true});
				} else {
					fconsole('Geo location functionality not available');
					c = this.bounds.getCenter();
				}
				break;
			case 'querystring':
				c = new google.maps.LatLng(this.options.lat, this.options.lon);
				break;
			default:
				if (this.noData()) {
					c = new google.maps.LatLng(this.options.lat, this.options.lon);
				}
				else {
					var lasticon = this.options.icons.getLast();
					if (lasticon) {
						c = new google.maps.LatLng(lasticon[0], lasticon[1]);
					} else {
						c = this.bounds.getCenter();
					}
				}
				break;
		}
		this.map.setCenter(c);
	},

	geoCenter: function (p) {
		this.map.setCenter(new google.maps.LatLng(p.coords.latitude.toFixed(2), p.coords.longitude.toFixed(2)));
	},

	geoCenterErr: function (p) {
		fconsole('geo location error=' + p.message);
		var c;
		if (this.noData()) {
			c = new google.maps.LatLng(this.options.lat, this.options.lon);
		}
		else {
			var lasticon = this.options.icons.getLast();
			if (lasticon) {
				c = new google.maps.LatLng(lasticon[0], lasticon[1]);
			} else {
				c = this.bounds.getCenter();
			}
		}
		this.map.setCenter(c);
	},

	addIcon: function (lat, lon, html, img, w, h, groupkey, title, radius, c) {
		var point = new google.maps.LatLng(lat, lon);
        var markerOptions = {position: point, 'map': this.map};
        
        var isAdvanced = (!this.options.clustering && google.maps.marker && google.maps.marker.AdvancedMarkerElement && typeof this.map.getMapId === 'function' && this.map.getMapId());
        
        if (isAdvanced) {
            markerOptions.gmpClickable = true;
        }
        
        if (img !== '') {
            var iconUrl = (img.substr(0, 7) !== 'http://' && img.substr(0, 8) !== 'https://') ? Fabrik.liveSite + img : img;
            
            if (isAdvanced) {
                var imgEl = document.createElement('img');
                imgEl.src = iconUrl;
                if (w && h && w > 0 && h > 0) {
                    imgEl.style.width = w + 'px';
                    imgEl.style.height = h + 'px';
                }
                markerOptions.content = imgEl;
            } else {
                markerOptions.flat = true;
                if (w && h && w > 0 && h > 0) {
                    markerOptions.icon = {
                        url: iconUrl,
                        scaledSize: new google.maps.Size(w, h)
                    };
                } else {
                    markerOptions.icon = iconUrl;
                }
            }
        } else {
            if (isAdvanced && google.maps.marker.PinElement) {
                var pin = new google.maps.marker.PinElement({ scale: 0.5 });
                markerOptions.content = pin.element;
            } else {
                markerOptions.icon = {
                    url: 'https://maps.gstatic.com/mapfiles/api-3/images/spotlight-poi2.png',
                    scaledSize: new google.maps.Size(14, 21),
                    anchor: new google.maps.Point(7, 21)
                };
            }
        }
        
        markerOptions.title = title;
        
        var marker;
        if (isAdvanced) {
            marker = new google.maps.marker.AdvancedMarkerElement(markerOptions);
        } else {
            marker = new google.maps.Marker(markerOptions);
        }

		marker.groupkey = groupkey;
		
        marker.addListener("click", function () {
			this.setCookies();

            var bubbleContent = '<div class="fabrik-map-bubble">';
            if (title && title !== '') {
                // Ensure Title exactly aligns horizontally with absolute close button via line-height and height
                bubbleContent += '<div class="fabrik-map-bubble-header pb-2 mb-3 border-bottom d-flex align-items-center" style="padding-right: 40px; min-height: 32px; height: 32px;">';
                bubbleContent += '<h5 class="text-primary m-0" style="font-size: 1.15rem; font-weight: 600; line-height: 32px;">' + title + '</h5>';
                bubbleContent += '</div>';
            }
            bubbleContent += '<div class="fabrik-map-bubble-content custom-scroll">' + html + '</div>';
            bubbleContent += '</div>';

			this.infoWindow.setContent(bubbleContent);

			this.infoWindow.open(this.map, marker); 

			this.periodCounter = 0;
			this.timer = this.slimboxFunc.periodical(1000, this); 

			Fabrik.tips.attach('.fabrikTip');
			Fabrik.fireEvent('fabrik.viz.advancemap.info.opened', [this, marker]);
		}.bind(this));

		if (this.options.clustering) {
			this.clusterMarkers.push(marker);
			this.clusterMarkerCursor++;
		}
		if (this.options.show_radius) {
			this.addRadius(marker, radius, c);
		}
		this.periodCounter++;
		return marker;
	},

	addRadius: function (marker, radius, c) {
		if (this.options.show_radius && radius > 0) {
            var center = marker.getPosition ? marker.getPosition() : marker.latlng;
			var circle = new google.maps.Circle({
				map      : this.map,
                center   : center,
				radius   : radius,
				fillColor: this.options.radius_fill_colors[c]
			});
            if (marker.getPosition) {
			    circle.bindTo('center', marker, 'position');
            }
		}
	},

	slimboxFunc: function () {
		var links = $$("a").filter(function (el) {
			return el.rel && el.rel.test(/^lightbox/i);
		});
		if (links.length > 0 || this.periodCounter > 15) {
			clearInterval(this.timer);
			if (typeof(Slimbox) !== 'undefined') {
				$$(links).slimbox({}, null, function (el) {
					return (this === el) || ((this.rel.length > 8) && (this.rel === el.rel));
				});
			}
			else if (typeof(Mediabox) !== 'undefined') {
				$$(links).mediabox({}, null, function (el) {
					return (this === el) || ((this.rel.length > 8) && (this.rel === el.rel));
				});
			}
		}
		this.periodCounter++;
	},

	toggleOverlay: function (e) {
		if (e.target.id.test(/overlay_chbox_(\d+)/)) {
			var olk = e.target.id.match(/overlay_chbox_(\d+)/)[1].toInt();
			if (e.target.checked) {
				this.options.overlays[olk].setMap(this.map);
			} else {
				this.options.overlays[olk].setMap(null);
			}
		}
	},

	addOverlays: function () {
		if (this.options.use_overlays) {
			this.options.overlay_urls.each(function (overlay_url, k) {
				var pv = this.options.overlay_preserveviewports[k] === '1';
				var so = this.options.overlay_suppressinfowindows[k] === '1';
				this.options.overlays[k] = new google.maps.KmlLayer({
					url                : overlay_url,
					preserveViewport   : pv,
					suppressInfoWindows: so
				});
				this.options.overlays[k].setMap(this.map);
				this.options.overlay_events[k] = function (e) {
					this.toggleOverlay(e);
				}.bind(this);
				if (typeOf(document.id('overlay_chbox_' + k)) !== 'null') {
					document.id('overlay_chbox_' + k).addEvent('click', this.options.overlay_events[k]);
				}
			}.bind(this));

			Fabrik.fireEvent('fabrik.viz.advancemap.overlays.added', [this]);
		}
	},

	watchSidebar: function () {
		if (this.options.use_overlays) {
			$$('.fabrik_calendar_overlay_chbox').each(function (el) {
			}.bind(this));
		}
	},

	renderGroupedSideBar: function () {
		var a, linkText, c, label = '';
		if (!this.options.use_groups) {
			return;
		}
		this.grouped = {};
		c = document.id(this.options.container).getElement('.grouped_sidebar');
		if (typeOf(c) === 'null') {
			return;
		}
		c.empty();
		this.options.icons.each(function (i) {
			if (typeOf(this.grouped[i.groupkey]) === 'null') {

				linkText = i.groupkey;

				var lookup = i.groupkey;

				if (typeOf(lookup) === 'string') {
					lookup = lookup.replace(/[^0-9a-zA-Z_]/g, '');
				}

				if (typeOf(this.options.groupTemplates[i.listid]) !== 'null') {
					label = this.options.groupTemplates[i.listid][lookup];
				}
				var d = new Element('div').set('html', label);
				if (d.getElement('a')) {
					d = d.getElement('a');
				}
				linkText = d.get('html');

				this.grouped[i.groupkey] = [];
				var k = i.listid + lookup;
				k += ' ' + i.groupClass;

				var a = new Element('a', {
					'events': {
						'click': function (e) {
							var cname = e.target.className.replace('groupedLink', 'groupedContent');
							cname = cname.split(' ')[0];
							document.getElements('.groupedContent').hide();
							document.getElements('.' + cname).show();
						}
					},
					'href'  : '#',
					'class' : 'groupedLink' + k
				}).set('html', linkText);

				a.store('data-groupkey', i.groupkey);
				var h = new Element('div', {'class': 'groupedContainer' + k}).adopt(a);
				h.inject(c);
			}
			this.grouped[i.groupkey].push(i);
		}.bind(this));

		if (!this.watchingSideBar) {
			c.addEvent('click:relay(a)', function (event, clicked) {

				event.preventDefault();
				this.toggleGrouped(clicked);
			}.bind(this));

			var clear = this.container.getElements('.clear-grouped');
			if (typeOf(clear) !== 'null') {
				clear.addEvent('click', function (e) {
					e.stop();
					this.toggleGrouped(false);
				}.bind(this));
			}
			this.watchingSideBar = true;
		}
	},

	toggleGrouped: function (clicked) {
		this.infoWindow.close();
		document.id(this.options.container).getElement('.grouped_sidebar').getElements('a').removeClass('active');
		if (clicked) {
			clicked.addClass('active');
			this.toggledGroup = clicked.retrieve('data-groupkey');
		}

		this.markers.each(function (marker) {
			marker.groupkey === this.toggledGroup || clicked === false ? marker.setVisible(true) : marker.setVisible(false);
			
            if (marker.setAnimation) {
                marker.setAnimation(google.maps.Animation.BOUNCE);
                var fn = function () {
                    marker.setAnimation(null);
                };
                fn.delay(1500);
            } else if (marker.content) {
                marker.content.classList.add('fabrik-marker-bounce');
                var fn = function () {
                    marker.content.classList.remove('fabrik-marker-bounce');
                };
                fn.delay(1500);
            }
		}.bind(this));
	},

	addPlugins: function (plugins) {
		this.plugins = plugins;
	}

});