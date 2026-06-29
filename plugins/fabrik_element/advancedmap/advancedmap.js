// =========================================================
// FABRIK CONSTRUCTOR FIX
// =========================================================
if (typeof window.FbElement !== 'undefined') {
    window.FbAdvancedmap = new Class({
        Extends: window.FbElement,
        initialize: function(element, options) {
            this.setPlugin('advancedmap');
            this.parent(element, options);
        },
        getValue: function() {
            if (this.element) {
                return this.element.value || '';
            } else if (this.options && this.options.element) {
                var el = document.getElementById(this.options.element);
                if (el) return el.value || '';
            }
            return '';
        },
        getSubmitValue: function() {
            return this.getValue();
        },
        update: function(val) {
            if (this.element) {
                this.element.value = val;
            } else if (this.options && this.options.element) {
                var el = document.getElementById(this.options.element);
                if (el) el.value = val;
            }
        },
        // FIXED: Inform map engine that form is submitting so it blocks interfering background updates
        onSubmit: function() {
            window.isFabrikSubmittingMap = true;
            return true;
        }
    });
} else {
    window.FbAdvancedmap = function(id, options) {
        this.id = id;
        this.options = options;
        this.getFormElementsKey = function() { return this.id; };
    };
}
// =========================================================

// GLOBAL TOGGLE TO BYPASS ANY SCOPE ISSUES ON MOBILE
window.toggleFabrikMapSidebar = function(id, e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    let ui = document.getElementById(id + '_custom_ui');
    let btn = document.getElementById(id + '_burger_btn');
    
    if (ui) {
        ui.classList.toggle('sidebar-open');
        
        if (btn) {
            let icon = btn.querySelector('i');
            if (icon) {
                if (ui.classList.contains('sidebar-open')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-xmark');
                    ui.style.setProperty('display', 'flex', 'important');
                    ui.style.setProperty('opacity', '1', 'important');
                    ui.style.setProperty('pointer-events', 'auto', 'important');
                    ui.style.setProperty('transform', 'translateX(0)', 'important');
                } else {
                    icon.classList.remove('fa-xmark');
                    icon.classList.add('fa-bars');
                    ui.style.setProperty('display', 'none', 'important');
                    ui.style.setProperty('opacity', '0', 'important');
                    ui.style.setProperty('pointer-events', 'none', 'important');
                    ui.style.setProperty('transform', 'translateX(-150%)', 'important');
                }
            }
        }
    }
};

function initAdvancedMapEngine() {
    
    // =========================================================
    // NATIVE CUSTOM DRAWING ENGINE
    // =========================================================
    if (typeof window.FabrikCustomDrawingManager === 'undefined') {
        window.FabrikCustomDrawingManager = class {
            constructor(map, options) {
                this.map = map;
                this.options = options || {};
                this.mode = null;
                this.activeOverlay = null;
                this.previewOverlay = null;
                this.listeners = [];
                this.isDrawing = false;
                this.startPoint = null;
                this.polyPath = [];
                this.polyMarkers = []; 
                this.onOverlayComplete = null;
                this.onMoveMetrics = null;
                this.closeMarker = null;
            }

            stopDrawing() {
                if (this.isDrawing) {
                    if (this.mode === 'polyline' || this.mode === 'polygon') {
                        if (this.polyPath.length > 1) {
                            let finalOverlay = this.activeOverlay;
                            if (this.mode === 'polyline') finalOverlay.setPath(this.polyPath);
                            else finalOverlay.setPaths([this.polyPath]);
                            this.activeOverlay = null; 
                            this.completeOverlay(finalOverlay, this.mode);
                        } else {
                            this.cleanup();
                        }
                    } else {
                        if (this.activeOverlay) {
                            let finalOverlay = this.activeOverlay;
                            let type = this.mode;
                            this.activeOverlay = null;
                            if (['triangle', 'pentagon', 'hexagon', 'octagon', 'star'].includes(this.mode)) {
                                this.cleanup(); 
                                return;
                            }
                            this.completeOverlay(finalOverlay, type);
                        } else {
                            this.cleanup();
                        }
                    }
                }
            }

            setDrawingMode(mode) {
                this.mode = mode;
                this.cleanup();
                if (mode && mode !== 'select' && mode !== 'pan' && mode !== 'water') {
                    this.map.setOptions({ draggableCursor: 'crosshair', disableDoubleClickZoom: true });
                    this.bindEvents();
                } else {
                    this.map.setOptions({ draggableCursor: null, disableDoubleClickZoom: false });
                    this.unbindEvents();
                }
            }

            setOptions(opts) {
                this.options = { ...this.options, ...opts };
            }

            bindEvents() {
                this.unbindEvents();
                this.listeners.push(this.map.addListener('click', (e) => this.handleClick(e)));
                this.listeners.push(this.map.addListener('mousemove', (e) => this.handleMove(e)));
                this.listeners.push(this.map.addListener('rightclick', (e) => this.cleanup()));
                this.listeners.push(this.map.addListener('dblclick', (e) => {
                    if ((this.mode === 'polyline' || this.mode === 'polygon') && this.isDrawing) {
                        this.stopDrawing();
                    }
                }));
            }

            unbindEvents() {
                this.listeners.forEach(l => google.maps.event.removeListener(l));
                this.listeners = [];
            }

            cleanup() {
                this.isDrawing = false;
                this.startPoint = null;
                this.polyPath = [];
                if (this.polyMarkers) { this.polyMarkers.forEach(m => m.setMap(null)); this.polyMarkers = []; }
                if (this.activeOverlay) { this.activeOverlay.setMap(null); this.activeOverlay = null; }
                if (this.previewOverlay) { this.previewOverlay.setMap(null); this.previewOverlay = null; }
                if (this.closeMarker) { this.closeMarker.setMap(null); this.closeMarker = null; }
            }

            completeOverlay(overlay, type) {
                this.isDrawing = false; 
                if (this.previewOverlay) { this.previewOverlay.setMap(null); this.previewOverlay = null; }
                
                try {
                    if (this.onOverlayComplete) {
                        this.onOverlayComplete({ overlay: overlay, type: type });
                    }
                } catch(e) {
                    console.error("AdvancedMap Save Error:", e);
                } finally {
                    this.cleanup();
                }
            }

            handleClick(e) {
                if (!this.mode) return;
                const latLng = e.latLng;

                if (this.mode === 'marker') {
                    let pinDiv = document.createElement('div');
                    pinDiv.innerHTML = `<i class="${this.options.iconClass || 'fa-solid fa-location-dot'}" style="color: ${this.options.polygonOptions.strokeColor || '#0d6efd'}; font-size: 16px; text-shadow: 0px 0px 1px white;"></i>`;
                    let marker = new google.maps.marker.AdvancedMarkerElement({ 
                        position: latLng, 
                        map: this.map, 
                        content: pinDiv,
                        gmpClickable: true
                    });
                    this.completeOverlay(marker, 'marker');
                    return;
                }

                if (['circle', 'rectangle', 'triangle', 'pentagon', 'hexagon', 'octagon', 'star'].includes(this.mode)) {
                    if (!this.isDrawing) {
                        this.isDrawing = true;
                        this.startPoint = latLng;
                        let opts = this.options.polygonOptions || {};
                        if (this.mode === 'circle') opts = this.options.circleOptions || {};
                        if (this.mode === 'rectangle') opts = this.options.rectangleOptions || {};

                        if (this.mode === 'circle') {
                            this.activeOverlay = new google.maps.Circle({ ...opts, center: latLng, radius: 0, map: this.map, clickable: false });
                        } else if (this.mode === 'rectangle') {
                            this.activeOverlay = new google.maps.Rectangle({ ...opts, bounds: new google.maps.LatLngBounds(latLng, latLng), map: this.map, clickable: false });
                        } else {
                            this.activeOverlay = new google.maps.Polygon({ ...opts, paths: [], map: this.map, clickable: false });
                        }
                    } else {
                        let finalOverlay = this.activeOverlay;
                        let type = this.mode;
                        this.activeOverlay = null; 

                        if (['triangle', 'pentagon', 'hexagon', 'octagon', 'star'].includes(this.mode)) {
                            let radius = google.maps.geometry.spherical.computeDistanceBetween(this.startPoint, latLng);
                            finalOverlay.setMap(null);
                            finalOverlay = new google.maps.Circle({ center: this.startPoint, radius: radius, ...this.options.circleOptions, clickable: true });
                            type = 'circle'; 
                        }
                        this.completeOverlay(finalOverlay, type);
                    }
                    return;
                }

                if (this.mode === 'polyline' || this.mode === 'polygon') {
                    let sColor = this.mode === 'polyline' ? (this.options.polylineOptions.strokeColor || '#0d6efd') : (this.options.polygonOptions.strokeColor || '#0d6efd');
                    let vMarker = new google.maps.Marker({
                        position: latLng, map: this.map, clickable: false,
                        icon: { path: google.maps.SymbolPath.CIRCLE, scale: 4, fillColor: '#ffffff', fillOpacity: 1, strokeColor: sColor, strokeWeight: 2 }
                    });
                    this.polyMarkers.push(vMarker);

                    if (!this.isDrawing) {
                        this.isDrawing = true;
                        this.polyPath = [latLng];
                        let opts = this.mode === 'polyline' ? (this.options.polylineOptions || {}) : (this.options.polygonOptions || {});
                        
                        if (this.mode === 'polyline') {
                            this.activeOverlay = new google.maps.Polyline({ ...opts, path: this.polyPath, map: this.map, clickable: false });
                            this.previewOverlay = new google.maps.Polyline({ ...opts, path: this.polyPath, map: this.map, clickable: false, strokeOpacity: 0.5 });
                        } else {
                            this.activeOverlay = new google.maps.Polygon({ ...opts, paths: [this.polyPath], map: this.map, clickable: false });
                            this.previewOverlay = new google.maps.Polygon({ ...opts, paths: [this.polyPath], map: this.map, clickable: false, fillOpacity: 0.15, strokeOpacity: 0.5 });
                        }
                        
                        let closeDiv = document.createElement('div');
                        closeDiv.innerHTML = `<div style="width:14px; height:14px; background:white; border:3px solid ${sColor}; border-radius:50%; cursor:pointer;"></div>`;
                        this.closeMarker = new google.maps.marker.AdvancedMarkerElement({
                            position: latLng, map: this.map, zIndex: 9999, content: closeDiv
                        });
                        this.closeMarker.addListener('click', () => {
                            if (!this.isDrawing) return; 
                            
                            if (this.mode === 'polyline' && this.polyPath.length >= 2) {
                                this.polyPath.push(this.polyPath[0]); 
                                let finalOverlay = this.activeOverlay;
                                finalOverlay.setPath(this.polyPath);
                                this.activeOverlay = null;
                                this.completeOverlay(finalOverlay, 'polyline');
                            } else if (this.mode === 'polygon' && this.polyPath.length >= 3) {
                                let finalOverlay = this.activeOverlay;
                                finalOverlay.setPaths([this.polyPath]); 
                                this.activeOverlay = null;
                                this.completeOverlay(finalOverlay, 'polygon');
                            }
                        });
                        
                    } else {
                        this.polyPath.push(latLng);
                        if (this.mode === 'polyline') this.activeOverlay.setPath(this.polyPath);
                        else this.activeOverlay.setPaths([this.polyPath]); 
                    }
                }
            }

            handleMove(e) {
                if (!this.isDrawing || !this.startPoint) return;
                const latLng = e.latLng;

                if (this.mode === 'circle') {
                    let radius = google.maps.geometry.spherical.computeDistanceBetween(this.startPoint, latLng);
                    this.activeOverlay.setRadius(radius);
                } else if (this.mode === 'rectangle') {
                    let bounds = new google.maps.LatLngBounds();
                    bounds.extend(this.startPoint);
                    bounds.extend(latLng);
                    this.activeOverlay.setBounds(bounds);
                } else if (['triangle', 'pentagon', 'hexagon', 'octagon', 'star'].includes(this.mode)) {
                    let radius = google.maps.geometry.spherical.computeDistanceBetween(this.startPoint, latLng);
                    let pathArray = [];
                    let center = this.startPoint;
                    if (this.mode === 'triangle') { for(let i=0; i<3; i++) pathArray.push(google.maps.geometry.spherical.computeOffset(center, radius, i * 120)); } 
                    else if (this.mode === 'pentagon') { for(let i=0; i<5; i++) pathArray.push(google.maps.geometry.spherical.computeOffset(center, radius, i * 72)); } 
                    else if (this.mode === 'hexagon') { for(let i=0; i<6; i++) pathArray.push(google.maps.geometry.spherical.computeOffset(center, radius, (i * 60) + 30)); } 
                    else if (this.mode === 'octagon') { for(let i=0; i<8; i++) pathArray.push(google.maps.geometry.spherical.computeOffset(center, radius, (i * 45) + 22.5)); } 
                    else if (this.mode === 'star') {
                        for(let i=0; i<10; i++) {
                            let r = (i % 2 === 0) ? radius : radius * 0.4;
                            pathArray.push(google.maps.geometry.spherical.computeOffset(center, r, i * 36));
                        }
                    }
                    this.activeOverlay.setPaths(pathArray);
                } else if (this.mode === 'polyline' || this.mode === 'polygon') {
                    let previewPath = [...this.polyPath, latLng];
                    if (this.mode === 'polyline') this.previewOverlay.setPath(previewPath);
                    else this.previewOverlay.setPaths([previewPath]); 
                    
                    if (this.onMoveMetrics) this.onMoveMetrics(this.previewOverlay);
                }
            }
        };
    }

    if (!document.getElementById('advancedmap-responsive-css')) {
        let style = document.createElement('style');
        style.id = 'advancedmap-responsive-css';
        style.innerHTML = `
            .fabrikElementContainer:has(.advancedmap-container) .col-md-10,
            .fabrikElementContainer:has(.advancedmap-container) .col-sm-9,
            div:has(> .advancedmap-container) { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; }
            .fabrikElementContainer:has(.advancedmap-container) .control-label { display: none !important; }
            .map-burger-btn { display: none !important; align-items: center; justify-content: center; width: 44px !important; height: 44px !important; touch-action: manipulation !important; pointer-events: auto !important; }
            .map-burger-btn.show-mobile { display: flex !important; }
            .map-burger-btn:active { background-color: #f8f9fa !important; }
            .advancedmap-container:fullscreen { width: 100vw !important; height: 100vh !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; z-index: 99999 !important; background: white; border: none !important; border-radius: 0 !important; }
            .advancedmap-container:-webkit-full-screen { width: 100vw !important; height: 100vh !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; z-index: 99999 !important; background: white; border: none !important; border-radius: 0 !important; }
            .advancedmap-container:fullscreen [id$="_map"] { height: 100vh !important; min-height: 100vh !important; }
            .advancedmap-container:-webkit-full-screen [id$="_map"] { height: 100vh !important; min-height: 100vh !important; }
            .advancedmap-container:fullscreen .map-tools-container, .advancedmap-container:-webkit-full-screen .map-tools-container { z-index: 2147483646 !important; }
            .advancedmap-container:fullscreen .map-burger-btn, .advancedmap-container:-webkit-full-screen .map-burger-btn { z-index: 2147483647 !important; }
            .advancedmap-container:fullscreen [id$="_bottom_tabs_wrapper"], .advancedmap-container:-webkit-full-screen [id$="_bottom_tabs_wrapper"] { z-index: 2147483646 !important; }
            .custom-fs-btn { background: #fff; border: 0; margin: 10px; padding: 0; width: 40px; height: 40px; cursor: pointer; border-radius: 2px; box-shadow: 0 1px 4px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; }
            .custom-fs-btn:hover { background: #ebebeb; }
            .custom-fs-btn img { width: 18px; height: 18px; opacity: 0.8; }
            @media (max-width: 768px) {
                .map-tools-container.mobile-sidebar { 
                    position: absolute !important; top: 60px !important; left: 10px !important; width: 320px !important; max-width: calc(100vw - 20px) !important; flex-direction: column; max-height: 80vh; overflow-y: auto; z-index: 9999998 !important; 
                    transform: translateX(-150%) !important; opacity: 0 !important; pointer-events: none !important; transition: transform 0.3s ease-in-out, opacity 0.3s ease-in-out !important; display: flex !important;
                }
                .map-tools-container.mobile-sidebar.sidebar-open { transform: translateX(0) !important; opacity: 1 !important; pointer-events: auto !important; }
                .map-tools-container .btn-group { display: flex; flex-direction: column; width: 100%; }
                .map-tools-container .btn-group > .btn, .map-tools-container .btn-group > .btn-check + .btn { border-radius: 0 !important; width: 100%; border: 1px solid #dee2e6; margin-top: -1px; text-align: left; }
                .map-tools-container .btn-group > .btn:first-of-type { border-top-left-radius: 6px !important; border-top-right-radius: 6px !important; margin-top: 0; }
                .map-tools-container .btn-group > .btn:last-of-type { border-bottom-left-radius: 6px !important; border-bottom-right-radius: 6px !important; }
                .map-tools-container .dropdown-menu { position: static !important; float: none; width: 100% !important; box-shadow: none; border: 1px solid #eee; margin-top: 2px; transform: none !important; }
                .action-buttons { flex-direction: column; }
                .action-buttons .btn-group { flex-direction: row; height: 36px !important; }
                .action-buttons .btn-group > .btn, .action-buttons .btn-group > .btn-check + .btn { text-align: center; border-radius: 6px !important; margin-top: 0; height: 36px !important; display: flex !important; align-items: center; justify-content: center; padding: 0 5px; }
                .action-buttons .btn-group > .btn:not(:last-child), .action-buttons .btn-group > .btn-check + .btn:not(:last-child) { border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important; border-right: none; }
                .action-buttons .btn-group > .btn:not(:first-child), .action-buttons .btn-group > .btn-check + .btn:not(:first-child) { border-top-left-radius: 0 !important; border-bottom-left-radius: 0 !important; }
                .map-tools-container .color-swatches-btn-group { display: flex !important; flex-direction: row !important; flex-wrap: wrap !important; gap: 4px !important; margin-top: 5px !important; }
                .map-tools-container .color-swatches-btn-group .btn { flex: 1 1 calc(20% - 4px) !important; border-radius: 4px !important; border: 1px solid #dee2e6; margin: 0 !important; height: 30px !important; min-width: 30px !important; }
                .metrics-container { flex-direction: column; }
                .metrics-container .input-group { width: 100% !important; }
            }
        `;
        document.head.appendChild(style);
    }

    function b64DecodeUnicode(str) {
        try { return decodeURIComponent(atob(str).split('').map(function(c) { return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2); }).join('')); } 
        catch (e) { return atob(str); }
    }

    // FIXED: Bulletproof Base64 Encoding. Completely bypasses "Call Stack Size Exceeded" crashes.
    function safeBase64Encode(str) {
        try {
            return btoa(str.replace(/[^\x00-\x7F]/g, ""));
        } catch (e) {
            console.error("AdvancedMap Encoder Error:", e);
            return str;
        }
    }

    function simplifyCoords(coords, maxPoints) {
        if (coords.length <= maxPoints) return coords;
        let step = coords.length / maxPoints;
        let simplified = [];
        for (let i = 0; i < maxPoints; i++) {
            simplified.push(coords[Math.floor(i * step)]);
        }
        if (coords[0][0] === coords[coords.length-1][0] && coords[0][1] === coords[coords.length-1][1]) {
            simplified[simplified.length - 1] = coords[coords.length - 1]; 
        }
        return simplified;
    }

    const mapContainers = document.querySelectorAll('[id$="_map"]');

    mapContainers.forEach(function(container) {
        const baseId = container.id.replace('_map', '');
        const advContainer = container.closest('.advancedmap-container');
        const isEditable = advContainer ? advContainer.getAttribute('data-editable') === '1' : true;
        
        // FIXED: Track Fabrik's submit state natively to block collision events.
        window.isFabrikSubmittingMap = false;
        let pForm = container.closest('form');
        if (pForm) {
            pForm.addEventListener('submit', function() {
                window.isFabrikSubmittingMap = true;
            });
        }

        const storeAreaId = advContainer ? advContainer.getAttribute('data-store-area') : '';
        const storeLengthId = advContainer ? advContainer.getAttribute('data-store-length') : '';
        const storeLogsId = advContainer ? advContainer.getAttribute('data-store-logs') : '';
        const gpsAccuracyLimit = advContainer ? parseInt(advContainer.getAttribute('data-gps-accuracy')) || 25 : 25;
        
        const hiddenInput = document.getElementById(baseId); 
        const areaInput = document.getElementById(baseId + '_area'); 
        const lengthInput = document.getElementById(baseId + '_length'); 
        
        const customUI = document.getElementById(baseId + '_custom_ui');
        const burgerBtnOrig = document.getElementById(baseId + '_burger_btn');
        const bottomTabsWrapper = document.getElementById(baseId + '_bottom_tabs_wrapper'); 
        const tabAdmin = document.getElementById(baseId + '_tab_admin'); 
        const tabLayer = document.getElementById(baseId + '_tab_layer'); 
        const tabGps = document.getElementById(baseId + '_tab_gps'); 
        const adminUI = document.getElementById(baseId + '_admin_ui'); 
        const layerUI = document.getElementById(baseId + '_layer_ui'); 
        const gpsLogUI = document.getElementById(baseId + '_gps_log'); 

        function stopMapClicks(el) {
            if (!el) return;
            const stopIt = e => e.stopPropagation();
            ['mousedown', 'touchstart', 'pointerdown', 'dblclick', 'wheel', 'click'].forEach(evt => {
                el.addEventListener(evt, stopIt, {passive: true});
            });
        }
        stopMapClicks(customUI);
        stopMapClicks(bottomTabsWrapper);
        
        let map, drawingManager, geocoder;
        let activeOverlays = [], boundaryOverlays = [], history = [];
        let historyIndex = -1;
        let selectedFeatureIndex = -1;
        let adminScanTimeout = null, editDebounceTimer = null; 

        let watchId = null, trackingInterval = null, latestPosition = null;
        let trackPolyline = null, trackCoordinates = [];
        let isTrackingActive = false;
        let isDataRendered = false;

        function processShape(overlay, type) {
            let features = [];
            
            let color = '#0d6efd';
            let icon = 'fa-solid fa-location-dot';
            try {
                color = overlay.featureColor || overlay.strokeColor || overlay.fillColor || (drawingManager && drawingManager.options && drawingManager.options.polygonOptions ? drawingManager.options.polygonOptions.strokeColor : '#0d6efd');
                icon = overlay.featureIcon || (drawingManager && drawingManager.options ? drawingManager.options.iconClass : 'fa-solid fa-location-dot');
            } catch(e) {}
            
            let properties = { color: color, icon: icon };

            if (type === 'marker') {
                let pos = overlay.position;
                features.push({
                    type: "Feature", properties: properties,
                    geometry: { type: "Point", coordinates: [pos.lng, pos.lat] }
                });
            } else if (type === 'polyline') {
                let path = overlay.getPath();
                let coords = [];
                path.forEach(pt => coords.push([pt.lng(), pt.lat()]));
                features.push({
                    type: "Feature", properties: properties,
                    geometry: { type: "LineString", coordinates: coords }
                });
            } else if (type === 'polygon' || type === 'rectangle' || type === 'circle' || ['triangle', 'pentagon', 'hexagon', 'octagon', 'star'].includes(type)) {
                let paths = overlay.getPaths ? overlay.getPaths() : (overlay.getPath ? new google.maps.MVCArray([overlay.getPath()]) : null);
                let polyCoords = [];
                
                if (paths) {
                    paths.forEach(path => {
                        let coords = [];
                        path.forEach(pt => coords.push([pt.lng(), pt.lat()]));
                        if (coords.length > 0 && (coords[0][0] !== coords[coords.length-1][0] || coords[0][1] !== coords[coords.length-1][1])) {
                            coords.push(coords[0]);
                        }
                        polyCoords.push(coords);
                    });
                } else if (type === 'circle') {
                    let center = overlay.getCenter();
                    let radius = overlay.getRadius();
                    let points = 36;
                    let coords = [];
                    for (let i = 0; i <= points; i++) {
                        let offset = google.maps.geometry.spherical.computeOffset(center, radius, (i * 360) / points);
                        coords.push([offset.lng(), offset.lat()]);
                    }
                    polyCoords.push(coords);
                } else if (type === 'rectangle') {
                    let bounds = overlay.getBounds();
                    let ne = bounds.getNorthEast();
                    let sw = bounds.getSouthWest();
                    polyCoords.push([
                        [sw.lng(), sw.lat()], [sw.lng(), ne.lat()], [ne.lng(), ne.lat()], [ne.lng(), sw.lat()], [sw.lng(), sw.lat()]
                    ]);
                }

                features.push({
                    type: "Feature", properties: properties,
                    geometry: { type: "Polygon", coordinates: polyCoords }
                });

                if (polyCoords.length > 0 && polyCoords[0].length > 0) {
                    let bounds = new google.maps.LatLngBounds();
                    polyCoords[0].forEach(coord => bounds.extend(new google.maps.LatLng(coord[1], coord[0])));
                    let center = bounds.getCenter();
                    features.push({
                        type: "Feature", properties: { ...properties, isCentroid: true },
                        geometry: { type: "Point", coordinates: [center.lng(), center.lat()] }
                    });
                }
            }
            return { type: "FeatureCollection", features: features };
        }

        function setFabrikElementValue(fullElementName, value, isLog = false) {
            if (!fullElementName || !isEditable) return;
            let cleanName = fullElementName.replace(/[\[\]"'\\]/g, '').trim();
            if (!cleanName) return;

            let el = document.getElementById(cleanName);
            if (!el) el = document.querySelector('[name="' + cleanName + '"]');
            if (!el) el = document.querySelector('[name="' + cleanName + '[]"]');
            if (!el) {
                let inputs = document.querySelectorAll('input[id$="' + cleanName + '"], textarea[id$="' + cleanName + '"]');
                if (inputs.length > 0) el = inputs[0];
            }

            if (el) {
                if (isLog) {
                    if (typeof window.tinymce !== 'undefined' && window.tinymce.get(el.id)) {
                        let editor = window.tinymce.get(el.id);
                        editor.setContent(editor.getContent() + "<br>" + value);
                    } else {
                        el.value = (el.value ? el.value + "\n" : "") + value;
                        el.scrollTop = el.scrollHeight; 
                    }
                } else {
                    el.value = value;
                }
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
                if (typeof jQuery !== 'undefined') jQuery(el).trigger('change');
                if (typeof window.Fabrik !== 'undefined' && window.Fabrik.fireEvent) {
                    window.Fabrik.fireEvent('fabrik.element.update', [el, value]);
                }
            }
        }

        function appendToFabrikLog(msg) {
            let time = new Date().toLocaleTimeString();
            let formattedLog = `[${time}] ${msg}`;
            setFabrikElementValue(storeLogsId, formattedLog, true);
        }

        function triggerFabrikChange(el) {
            // FIXED: Prevent asynchronous tasks from triggering AJAX Validations while the form is submitting.
            if (!el || window.isFabrikSubmittingMap) return;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
            if (typeof jQuery !== 'undefined') { jQuery(el).trigger('change'); }
        }

        window['selectFeature_' + baseId] = function(index, zoomTo = false) {
            selectedFeatureIndex = index;
            
            let selectRadio = document.getElementById(baseId + '_btn_select');
            if (selectRadio && !selectRadio.checked) selectRadio.checked = true; 
            
            let shapeBtn = document.getElementById(baseId + '_shape_btn');
            if (shapeBtn) shapeBtn.classList.remove('active');

            activeOverlays.forEach(overlay => {
                let isSelected = (overlay.featureIndex === index);
                if (overlay.setEditable) overlay.setEditable(isSelected && isEditable && !isTrackingActive);
                if (overlay.setDraggable) overlay.setDraggable(isSelected && isEditable && !isTrackingActive);
                
                if (overlay.content) { 
                    overlay.gmpDraggable = isSelected && isEditable && !isTrackingActive;
                }
            });

            if (index > -1 && history[historyIndex] && history[historyIndex].features[index]) {
                let feat = history[historyIndex].features[index];
                let c = feat.properties.color || '#0d6efd';
                let i = feat.properties.icon || 'fa-solid fa-location-dot';
                
                let colorPicker = document.getElementById(baseId + '_color');
                let iconPicker = document.getElementById(baseId + '_icon');
                let iconBtn = document.getElementById(baseId + '_icon_btn');
                
                if (colorPicker) colorPicker.value = c;
                if (iconPicker) iconPicker.value = i;
                if (iconBtn) iconBtn.innerHTML = `<i class="${i}"></i>`;
                
                if (drawingManager) {
                    drawingManager.setOptions({
                        polygonOptions: { strokeColor: c, fillColor: c },
                        polylineOptions: { strokeColor: c },
                        circleOptions: { strokeColor: c, fillColor: c },
                        rectangleOptions: { strokeColor: c, fillColor: c },
                        iconClass: i
                    });
                }
                
                if (zoomTo) {
                    let targetOverlay = activeOverlays.find(o => o.featureIndex === index);
                    if (targetOverlay) {
                        let bounds = new google.maps.LatLngBounds();
                        if (targetOverlay.position) {
                            let pos = typeof targetOverlay.position.lat === 'function' ? targetOverlay.position : new google.maps.LatLng(targetOverlay.position.lat, targetOverlay.position.lng);
                            bounds.extend(pos);
                        } else if (targetOverlay.getPath) {
                            targetOverlay.getPath().forEach(p => bounds.extend(p));
                        }
                        if (!bounds.isEmpty()) map.fitBounds(bounds);
                    }
                }
            }
            
            buildLayerUI();
        };

        function initMap() {
            map = new google.maps.Map(container, {
                center: { lat: 14.6333, lng: 121.0333 }, 
                zoom: 13,
                mapTypeId: 'hybrid',
                mapId: 'DEMO_MAP_ID', 
                gestureHandling: 'greedy',
                mapTypeControl: true,
                mapTypeControlOptions: { position: google.maps.ControlPosition.RIGHT_TOP },
                zoomControl: true,
                zoomControlOptions: { position: google.maps.ControlPosition.RIGHT_CENTER },
                streetViewControl: true,
                streetViewControlOptions: { position: google.maps.ControlPosition.RIGHT_BOTTOM },
                fullscreenControl: false 
            });

            let fsBtn = document.createElement('button');
            fsBtn.className = 'custom-fs-btn';
            fsBtn.title = 'Toggle Fullscreen';
            fsBtn.innerHTML = '<img src="data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%20viewBox%3D%220%200%2018%2018%22%3E%3Cpath%20d%3D%22M4.5%2011H3v4h4v-1.5H4.5V11zM3%207h1.5V4.5H7V3H3v4zm10.5%206.5H11V15h4v-4h-1.5v2.5zM11%203v1.5h2.5V7H15V3h-4z%22/%3E%3C/svg%3E" />';
            map.controls[google.maps.ControlPosition.RIGHT_TOP].push(fsBtn);

            fsBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                let p = advContainer || container;
                if (!document.fullscreenElement && !document.webkitFullscreenElement) {
                    if (p.requestFullscreen) p.requestFullscreen();
                    else if (p.webkitRequestFullscreen) p.webkitRequestFullscreen();
                    else if (p.msRequestFullscreen) p.msRequestFullscreen();
                } else {
                    if (document.exitFullscreen) document.exitFullscreen();
                    else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
                    else if (document.msExitFullscreen) document.msExitFullscreen();
                }
            });

            document.addEventListener('fullscreenchange', () => setTimeout(() => google.maps.event.trigger(map, 'resize'), 200));
            document.addEventListener('webkitfullscreenchange', () => setTimeout(() => google.maps.event.trigger(map, 'resize'), 200));

            if (typeof ResizeObserver !== 'undefined') {
                const resizeObserver = new ResizeObserver(() => {
                    if (container.clientWidth > 0 && container.clientHeight > 0) {
                        if (typeof google !== 'undefined' && map) {
                            google.maps.event.trigger(map, 'resize');
                            if (!isDataRendered && history.length > 0) {
                                updateMapFromState();
                                fitMapToBounds();
                                isDataRendered = true;
                            } else if (activeOverlays.length > 0) {
                                fitMapToBounds();
                            }
                        }
                    }
                });
                resizeObserver.observe(container);
            }
            
            geocoder = new google.maps.Geocoder();

            if (tabAdmin && tabGps && tabLayer) {
                tabLayer.addEventListener('click', () => {
                    tabLayer.style.borderBottomColor = '#198754'; tabLayer.style.color = '#198754';
                    tabAdmin.style.borderBottomColor = 'transparent'; tabAdmin.style.color = '#dc3545';
                    tabGps.style.borderBottomColor = 'transparent'; tabGps.style.color = '#6c757d';
                    layerUI.style.display = 'block'; adminUI.style.display = 'none'; gpsLogUI.style.display = 'none';
                    buildLayerUI();
                });
                tabAdmin.addEventListener('click', () => {
                    tabAdmin.style.borderBottomColor = '#dc3545'; tabAdmin.style.color = '#dc3545';
                    tabLayer.style.borderBottomColor = 'transparent'; tabLayer.style.color = '#198754';
                    tabGps.style.borderBottomColor = 'transparent'; tabGps.style.color = '#6c757d';
                    adminUI.style.display = 'block'; layerUI.style.display = 'none'; gpsLogUI.style.display = 'none';
                });
                tabGps.addEventListener('click', () => {
                    tabGps.style.borderBottomColor = '#0dcaf0'; tabGps.style.color = '#0dcaf0';
                    tabAdmin.style.borderBottomColor = 'transparent'; tabAdmin.style.color = '#dc3545';
                    tabLayer.style.borderBottomColor = 'transparent'; tabLayer.style.color = '#198754';
                    adminUI.style.display = 'none'; layerUI.style.display = 'none'; gpsLogUI.style.display = 'block';
                });
            }

            function handleResponsiveLayout() {
                const isMobile = window.innerWidth <= 768;
                if (isMobile) {
                    if (burgerBtnOrig && isEditable) burgerBtnOrig.classList.add('show-mobile');
                    if (customUI) {
                        customUI.classList.add('mobile-sidebar');
                        if (!isEditable) {
                            customUI.classList.add('sidebar-open');
                            customUI.style.setProperty('display', 'flex', 'important');
                            customUI.style.setProperty('opacity', '1', 'important');
                            customUI.style.setProperty('pointer-events', 'auto', 'important');
                            customUI.style.setProperty('transform', 'translateX(0)', 'important');
                        } else if (!customUI.classList.contains('sidebar-open')) {
                            customUI.style.setProperty('display', 'none', 'important');
                            customUI.style.setProperty('opacity', '0', 'important');
                            customUI.style.setProperty('pointer-events', 'none', 'important');
                            customUI.style.setProperty('transform', 'translateX(-150%)', 'important');
                        }
                    }
                } else {
                    if (burgerBtnOrig) burgerBtnOrig.classList.remove('show-mobile');
                    if (customUI) {
                        customUI.classList.remove('mobile-sidebar'); 
                        customUI.classList.remove('sidebar-open'); 
                        customUI.style.removeProperty('display');
                        customUI.style.removeProperty('opacity');
                        customUI.style.removeProperty('pointer-events');
                        customUI.style.removeProperty('transform');
                    }
                }
            }

            handleResponsiveLayout();
            window.addEventListener('resize', handleResponsiveLayout);

            drawingManager = new window.FabrikCustomDrawingManager(map, {
                polygonOptions: { strokeColor: '#0d6efd', fillColor: '#0d6efd' },
                polylineOptions: { strokeColor: '#0d6efd' },
                circleOptions: { strokeColor: '#0d6efd', fillColor: '#0d6efd' }, 
                rectangleOptions: { strokeColor: '#0d6efd', fillColor: '#0d6efd' } 
            });

            drawingManager.onMoveMetrics = function(previewOverlay) {
                let currentArea = 0, currentLen = 0;
                if (typeof previewOverlay.getPaths === 'function') {
                    let paths = previewOverlay.getPaths();
                    paths.forEach(path => {
                        if (path && path.getLength() > 1) currentLen += google.maps.geometry.spherical.computeLength(path);
                        if (path && path.getLength() > 2) currentArea += google.maps.geometry.spherical.computeArea(path);
                    });
                } else if (typeof previewOverlay.getPath === 'function') {
                    let path = previewOverlay.getPath();
                    if (path && path.getLength() > 1) {
                        currentLen += google.maps.geometry.spherical.computeLength(path);
                        if (path.getLength() > 2 && path.getAt(0).equals(path.getAt(path.getLength() - 1))) {
                            currentArea += google.maps.geometry.spherical.computeArea(path);
                        }
                    }
                }
                if (areaInput && !areaInput.disabled) {
                    areaInput.value = currentArea.toFixed(2);
                }
                if (lengthInput) {
                    lengthInput.value = currentLen.toFixed(2);
                }
            };

            let rawJsonPayload = '';
            let base64Data = hiddenInput ? hiddenInput.getAttribute('data-map-base64') : null;
            if (!base64Data && advContainer) base64Data = advContainer.getAttribute('data-map-base64');
            
            if (base64Data && base64Data.trim() !== '') {
                try { rawJsonPayload = b64DecodeUnicode(base64Data); } catch(e) {}
            }
            
            if (!rawJsonPayload) {
                if (advContainer && advContainer.getAttribute('data-map-data')) {
                    rawJsonPayload = advContainer.getAttribute('data-map-data').trim();
                } else if (hiddenInput && hiddenInput.value) {
                    let tempVal = hiddenInput.value.trim();
                    if (tempVal.startsWith('{')) {
                        rawJsonPayload = tempVal;
                    } else {
                        try { rawJsonPayload = b64DecodeUnicode(tempVal); } catch(e) { rawJsonPayload = tempVal; }
                    }
                }
            }

            if (rawJsonPayload && rawJsonPayload.length > 5 && rawJsonPayload !== '{}' && rawJsonPayload !== 'null') {
                try {
                    let parsed = JSON.parse(rawJsonPayload);
                    while (typeof parsed === 'string') parsed = JSON.parse(parsed);

                    if (parsed && parsed.type === "FeatureCollection") {
                        history = [parsed];
                        historyIndex = 0;
                        updateMapFromState();
                        isDataRendered = true;
                        
                        if (isEditable && hiddenInput) {
                            hiddenInput.value = safeBase64Encode(JSON.stringify(parsed));
                        }

                        if (container.clientWidth > 0 && container.clientHeight > 0) {
                            setTimeout(() => { fitMapToBounds(); }, 100);
                        }
                    } else {
                        if (isEditable) saveState(null); 
                    }
                } catch (e) { 
                    if (isEditable) saveState(null);
                }
            } else {
                if (isEditable) saveState(null); 
            }

            if (isEditable) {
                let colorPicker = document.getElementById(baseId + '_color');
                let iconPicker = document.getElementById(baseId + '_icon');
                let iconBtn = document.getElementById(baseId + '_icon_btn');
                let swatches = advContainer ? advContainer.querySelectorAll('.color-swatch') : [];
                let iconSelectors = advContainer ? advContainer.querySelectorAll('.fa-selector-item') : [];
                let btnUndo = document.getElementById(baseId + '_undo');
                let btnRedo = document.getElementById(baseId + '_redo');
                let btnClear = document.getElementById(baseId + '_clear');
                let radioButtons = customUI ? customUI.querySelectorAll('input[type="radio"]') : [];

                updateDrawingStyles();

                map.addListener('click', function(e) {
                    let checkedEl = customUI ? customUI.querySelector('input[type="radio"]:checked') : null;
                    if (checkedEl && checkedEl.value === 'water') {
                        scanWaterBodyOverpass(e.latLng);
                        let selectBtn = document.getElementById(baseId + '_btn_select');
                        if (selectBtn) selectBtn.click();
                    } else if (checkedEl && checkedEl.value === 'select') {
                        window['selectFeature_' + baseId](-1); 
                    }
                });

                drawingManager.onOverlayComplete = function(event) {
                    let newGeoJson = processShape(event.overlay, event.type);
                    if (event.overlay.setMap) event.overlay.setMap(null); 
                    drawingManager.setDrawingMode(null); 
                    
                    let selectRadio = document.getElementById(baseId + '_btn_select');
                    if (selectRadio && !selectRadio.checked) selectRadio.checked = true; 
                    
                    let shapeBtn = document.getElementById(baseId + '_shape_btn');
                    if (shapeBtn) shapeBtn.classList.remove('active');
                    
                    let instructionUI = document.getElementById(baseId + '_instruction');
                    if (instructionUI) instructionUI.style.display = 'none';

                    let currentState = historyIndex >= 0 && history[historyIndex] 
                        ? JSON.parse(JSON.stringify(history[historyIndex])) 
                        : { type: "FeatureCollection", features: [] };
                        
                    let newIndex = currentState.features.length; 
                    
                    currentState.features = currentState.features.concat(newGeoJson.features);
                    
                    saveState(currentState); 
                    appendToFabrikLog(`SYSTEM: New ${event.type} drawn.`);
                    
                    window['selectFeature_' + baseId](newIndex);
                };

                if (btnUndo) btnUndo.addEventListener('click', undo);
                if (btnRedo) btnRedo.addEventListener('click', redo);
                
                if (btnClear) btnClear.addEventListener('click', function(e) {
                    e.preventDefault();
                    clearMap();
                });
                
                if (colorPicker) colorPicker.addEventListener('input', updateDrawingStyles);
                
                if (swatches) {
                    swatches.forEach(swatch => {
                        swatch.addEventListener('click', function() {
                            if (colorPicker) colorPicker.value = this.getAttribute('data-color');
                            updateDrawingStyles();
                        });
                    });
                }

                if (iconSelectors) {
                    iconSelectors.forEach(item => {
                        item.addEventListener('click', function() {
                            let iconClass = this.getAttribute('data-icon');
                            if (iconPicker) iconPicker.value = iconClass;
                            if (iconBtn) iconBtn.innerHTML = `<i class="${iconClass}"></i>`;
                            drawingManager.options.iconClass = iconClass;
                            updateDrawingStyles();
                        });
                    });
                }

                radioButtons.forEach(radio => {
                    radio.addEventListener('change', function() {
                        let mode = this.value;
                        
                        if (drawingManager.isDrawing) {
                            drawingManager.stopDrawing();
                        }
                        
                        stopTracking(); 
                        
                        let nonNativeShapes = ['triangle', 'pentagon', 'hexagon', 'octagon', 'star'];
                        let needsDoubleClick = ['polyline', 'polygon', 'circle', 'rectangle', ...nonNativeShapes];
                        
                        let instructionUI = document.getElementById(baseId + '_instruction');
                        if (instructionUI) {
                            if (mode === 'water') instructionUI.innerHTML = '<i class="fa-solid fa-water"></i> Click on a lake or river to scan!';
                            else if (needsDoubleClick.includes(mode)) instructionUI.innerHTML = '<i class="fa-solid fa-circle-info"></i> Double-click map to finish shape!';
                            else instructionUI.innerHTML = '';
                            instructionUI.style.display = (mode === 'water' || needsDoubleClick.includes(mode)) ? 'block' : 'none';
                        }

                        if (mode === 'select' || mode === 'pan' || mode === 'water') {
                            drawingManager.setDrawingMode(null);
                            if (mode === 'water') map.setOptions({ draggableCursor: 'crosshair' });
                        }
                        else if (mode === 'marker' || mode === 'polyline' || mode === 'polygon' || mode === 'rectangle' || mode === 'circle' || nonNativeShapes.includes(mode)) {
                            drawingManager.setDrawingMode(mode);
                        }
                        else if (mode === 'track') startTracking();
                        
                        let shapeBtn = document.getElementById(baseId + '_shape_btn');
                        if (shapeBtn) {
                            if (['circle', 'rectangle', ...nonNativeShapes].includes(mode)) shapeBtn.classList.add('active');
                            else shapeBtn.classList.remove('active');
                        }

                        if (mode !== 'select') {
                            selectedFeatureIndex = -1;
                            updateMapFromState();
                        }

                        if (['marker', 'polyline', 'polygon', 'circle', 'rectangle', ...nonNativeShapes].includes(mode)) {
                            if (tabLayer) tabLayer.click(); 
                            let localLayerUI = document.getElementById(baseId + '_layer_ui');
                            if (localLayerUI) {
                                buildLayerUI(); 
                                let ul = localLayerUI.querySelector('ul');
                                if (!ul) {
                                    localLayerUI.innerHTML = '<ul class="list-group list-group-flush"></ul>';
                                    ul = localLayerUI.querySelector('ul');
                                }
                                let cPicker = document.getElementById(baseId + '_color');
                                let cColor = cPicker ? cPicker.value : '#0d6efd';
                                let cIcon = mode === 'marker' ? '<i class="fa-solid fa-location-dot"></i>' : (['polygon','rectangle','circle',...nonNativeShapes].includes(mode) ? '<i class="fa-solid fa-draw-polygon"></i>' : '<i class="fa-solid fa-route"></i>');
                                let li = document.createElement('li');
                                li.className = 'list-group-item d-flex justify-content-between align-items-center py-1 px-2 text-muted';
                                li.style.cssText = 'font-size:12px; border-bottom: 1px solid #eee; background: #fdfdfd; font-style: italic; opacity: 0.8;';
                                li.innerHTML = `<div><span style="color:${cColor}; margin-right:8px; font-size:14px;">${cIcon}</span> <strong>Drawing ${mode}...</strong></div>`;
                                ul.appendChild(li);
                            }
                        } else {
                            buildLayerUI();
                        }

                        if (window.innerWidth <= 768 && customUI && customUI.classList.contains('sidebar-open')) {
                            let bBtn = document.getElementById(baseId + '_burger_btn');
                            if (bBtn) {
                                customUI.classList.remove('sidebar-open');
                                customUI.style.setProperty('display', 'none', 'important');
                                customUI.style.setProperty('opacity', '0', 'important');
                                customUI.style.setProperty('pointer-events', 'none', 'important');
                                customUI.style.setProperty('transform', 'translateX(-150%)', 'important');
                                let icon = bBtn.querySelector('i');
                                if(icon) { icon.classList.remove('fa-xmark'); icon.classList.add('fa-bars'); }
                            }
                        }
                    });
                });
            }
        }

        window.deleteFabrikMapLayer = function(idx) {
            let data = history[historyIndex];
            if (!data) return;
            
            let newFeatures = [];
            data.features.forEach((f, i) => {
                if (i !== idx) {
                    if (f.properties && f.properties.isCentroid && (i - 1) === idx) return;
                    newFeatures.push(f);
                }
            });
            
            data.features = newFeatures;
            if (selectedFeatureIndex === idx) selectedFeatureIndex = -1;
            saveState(data);
        };

        function buildLayerUI() {
            if (!layerUI || !history[historyIndex]) return;
            let data = history[historyIndex];
            let html = '<ul class="list-group list-group-flush">';
            data.features.forEach((feature, idx) => {
                let c = feature.properties.color || '#0d6efd';
                let t = feature.geometry.type;
                let displayType = t === 'Point' ? 'Point (Marker)' : t;
                if (feature.properties && feature.properties.isCentroid) {
                    displayType = 'Centroid (Point)';
                }
                
                let icon = t === 'Point' ? '<i class="fa-solid fa-location-dot"></i>' : (t==='Polygon' ? '<i class="fa-solid fa-draw-polygon"></i>' : '<i class="fa-solid fa-route"></i>');
                
                let isActive = (idx === selectedFeatureIndex) ? 'background-color: #e9ecef; border-left: 4px solid #0d6efd;' : '';
                
                html += `<li class="list-group-item d-flex justify-content-between align-items-center py-1 px-2" style="font-size:12px; border-bottom: 1px solid #eee; cursor:pointer; ${isActive}" onclick="window['selectFeature_${baseId}'](${idx}, true);">
                    <div><span style="color:${c}; margin-right:8px; font-size:14px;">${icon}</span> <strong>${displayType}</strong></div>
                    ${isEditable ? `<button class="btn btn-sm btn-outline-danger py-0 px-1" onclick="event.stopPropagation(); window.deleteFabrikMapLayer(${idx});"><i class="fa-solid fa-trash"></i></button>` : ''}
                </li>`;
            });
            html += '</ul>';
            if (data.features.length === 0) html = '<div class="text-center text-muted" style="font-size:11px;">Vector Layers will appear here.</div>';
            layerUI.innerHTML = html;
        }

        function bindShapeEvents(overlay, type, featureIndex) {
            if (!isEditable) return;
            let path = (overlay.getPath && typeof overlay.getPath === 'function') ? overlay.getPath() : null;

            const handleMutationLive = function() {
                let updatedFeatures = processShape(overlay, type).features;
                let currentState = JSON.parse(JSON.stringify(history[historyIndex]));
                
                currentState.features[featureIndex] = updatedFeatures[0];
                if (updatedFeatures.length > 1) {
                    if (featureIndex + 1 < currentState.features.length && currentState.features[featureIndex + 1].properties && currentState.features[featureIndex + 1].properties.isCentroid) {
                        currentState.features[featureIndex + 1] = updatedFeatures[1];
                    }
                } else {
                    if (featureIndex + 1 < currentState.features.length && currentState.features[featureIndex + 1].properties && currentState.features[featureIndex + 1].properties.isCentroid) {
                        currentState.features.splice(featureIndex + 1, 1);
                    }
                }
                
                if (hiddenInput && isEditable) {
                    hiddenInput.value = safeBase64Encode(JSON.stringify(currentState));
                    triggerFabrikChange(hiddenInput);
                }
                recalculateMetricsLive();
                clearTimeout(editDebounceTimer);
                editDebounceTimer = setTimeout(() => {
                    saveState(currentState, true);
                    appendToFabrikLog(`MANUAL EDIT: Vector modified.`);
                }, 500); 
            };

            if (type === 'marker') {
                if (overlay.addListener) {
                    overlay.addListener('dragend', handleMutationLive);
                } else {
                    google.maps.event.addListener(overlay, 'dragend', handleMutationLive);
                }
            } else {
                if (path) {
                    google.maps.event.addListener(path, 'set_at', handleMutationLive);
                    google.maps.event.addListener(path, 'insert_at', handleMutationLive);
                    google.maps.event.addListener(path, 'remove_at', handleMutationLive);
                }
                google.maps.event.addListener(overlay, 'dragend', handleMutationLive);
            }
        }

        function recalculateMetricsLive() {
            let currentArea = 0;
            let currentLen = 0;

            if (typeof google === 'undefined' || !google.maps.geometry) return;

            const calcMetrics = (overlay) => {
                if (typeof overlay.getPaths === 'function') { // Polygon
                    let paths = overlay.getPaths();
                    paths.forEach(path => {
                        if (path && path.getLength() > 1) {
                            currentLen += google.maps.geometry.spherical.computeLength(path);
                        }
                        if (path && path.getLength() > 2) {
                            currentArea += google.maps.geometry.spherical.computeArea(path);
                        }
                    });
                } else if (typeof overlay.getPath === 'function') { // Polyline
                    let path = overlay.getPath();
                    if (path && path.getLength() > 1) {
                        currentLen += google.maps.geometry.spherical.computeLength(path);
                        if (path.getLength() > 2 && path.getAt(0).equals(path.getAt(path.getLength() - 1))) {
                            currentArea += google.maps.geometry.spherical.computeArea(path);
                        }
                    }
                }
            };

            activeOverlays.forEach(calcMetrics);
            boundaryOverlays.forEach(calcMetrics);

            let valArea = currentArea > 0 ? currentArea.toFixed(2) : "0.00";
            let valLen = currentLen > 0 ? currentLen.toFixed(2) : "0.00";

            if (areaInput) {
                areaInput.value = valArea;
                areaInput.dispatchEvent(new Event('input', { bubbles: true }));
                areaInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (lengthInput) {
                lengthInput.value = valLen;
                lengthInput.dispatchEvent(new Event('input', { bubbles: true }));
                lengthInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            
            if (isEditable) {
                setFabrikElementValue(storeAreaId, valArea, false);
                setFabrikElementValue(storeLengthId, valLen, false);
            }
        }

        async function scanWaterBodyOverpass(latLng) {
            if (!isEditable) return;
            if (bottomTabsWrapper) bottomTabsWrapper.style.display = 'block';
            if (tabAdmin) tabAdmin.click();
            adminUI.innerHTML = `<div class="text-center text-info mt-2"><i class="fa-solid fa-water fa-fade"></i> Sonar Ping... Identifying waterbody...</div>`;
            appendToFabrikLog("SONAR: Initiated scan at " + latLng.lat().toFixed(5) + ", " + latLng.lng().toFixed(5));

            let lat = latLng.lat();
            let lng = latLng.lng();
            
            let idQuery = `[out:json];(way["natural"="water"](around:50,${lat},${lng});relation["natural"="water"](around:50,${lat},${lng});way["waterway"](around:50,${lat},${lng});relation["waterway"](around:50,${lat},${lng}););out tags;`;
            let idUrl = `https://overpass-api.de/api/interpreter?data=${encodeURIComponent(idQuery)}`;

            try {
                let res1 = await fetch(idUrl);
                let data1 = await res1.json();

                if (!data1.elements || data1.elements.length === 0) {
                    adminUI.innerHTML = `<div class="text-danger text-center mt-2"><i class="fa-solid fa-circle-exclamation"></i> No water body found at this location.</div>`;
                    appendToFabrikLog("SONAR: Failed. No water body found within 50m.");
                    return;
                }

                let feature = data1.elements[0];
                let name = feature.tags.name;
                let typeId = feature.type;
                let elemId = feature.id;
                let isWaterway = !!feature.tags.waterway;
                let typeTag = feature.tags.water || feature.tags.waterway || feature.tags.natural || "water";

                adminUI.innerHTML = `<div class="text-center text-info mt-2"><i class="fa-solid fa-water fa-fade"></i> Extracting full extent of ${name ? name : 'unnamed segment'}...</div>`;

                let bounds = map.getBounds();
                let sw = bounds.getSouthWest();
                let ne = bounds.getNorthEast();
                let bboxStr = `${sw.lat()},${sw.lng()},${ne.lat()},${ne.lng()}`;

                let fullQuery = "";
                if (name) {
                    let safeName = name.replace(/"/g, '\\"');
                    fullQuery = `[out:json];(way["waterway"]["name"="${safeName}"](around:100000,${lat},${lng});way["natural"="water"]["name"="${safeName}"](around:100000,${lat},${lng});relation["waterway"]["name"="${safeName}"](around:100000,${lat},${lng});relation["natural"="water"]["name"="${safeName}"](around:100000,${lat},${lng}););out geom;`;
                } else {
                    fullQuery = `[out:json];(${typeId}(${elemId}););out geom;`;
                }

                let fullUrl = `https://overpass-api.de/api/interpreter?data=${encodeURIComponent(fullQuery)}`;
                let res2 = await fetch(fullUrl);
                let data2 = await res2.json();

                let paths = [];
                let geoJsonCoords = [];

                data2.elements.forEach(elem => {
                    if (elem.type === 'way' && elem.geometry) {
                        let path = elem.geometry.map(pt => new google.maps.LatLng(pt.lat, pt.lon));
                        paths.push(path);
                        geoJsonCoords.push(elem.geometry.map(pt => [pt.lon, pt.lat]));
                    } else if (elem.type === 'relation' && elem.members) {
                        elem.members.forEach(member => {
                            if (member.type === 'way' && member.geometry) {
                                let path = member.geometry.map(pt => new google.maps.LatLng(pt.lat, pt.lon));
                                paths.push(path);
                                geoJsonCoords.push(member.geometry.map(pt => [pt.lon, pt.lat]));
                            }
                        });
                    }
                });

                boundaryOverlays.forEach(p => p.setMap(null));
                boundaryOverlays = [];

                let featuresToScan = [];
                let finalName = name || "Unnamed Waterbody";

                let newFeatures = [];
                let maxPointsPerPath = Math.max(10, Math.floor(500 / paths.length));
                
                paths.forEach((path, idx) => {
                    let coords = simplifyCoords(geoJsonCoords[idx], maxPointsPerPath); 
                    let isClosed = (coords[0][0] === coords[coords.length-1][0] && coords[0][1] === coords[coords.length-1][1]);
                    
                    if (!isClosed && (isWaterway || typeTag.includes('waterway') || typeTag === 'river' || typeTag === 'stream')) {
                        newFeatures.push({ type: "Feature", properties: { color: '#00ffff', icon: 'fa-solid fa-water' }, geometry: { type: "LineString", coordinates: coords } });
                        featuresToScan.push({ geometry: { type: "LineString", coordinates: coords } });
                        
                        let b = new google.maps.LatLngBounds();
                        coords.forEach(coord => b.extend(new google.maps.LatLng(coord[1], coord[0])));
                        let center = b.getCenter();
                        newFeatures.push({
                            type: "Feature", properties: { color: '#00ffff', icon: 'fa-solid fa-water', isCentroid: true },
                            geometry: { type: "Point", coordinates: [center.lng(), center.lat()] }
                        });
                        
                    } else {
                        if (!isClosed) coords.push(coords[0]);
                        newFeatures.push({ type: "Feature", properties: { color: '#00ffff', icon: 'fa-solid fa-water' }, geometry: { type: "Polygon", coordinates: [coords] } });
                        featuresToScan.push({ geometry: { type: "Polygon", coordinates: [coords] } });
                        
                        let b = new google.maps.LatLngBounds();
                        coords.forEach(coord => b.extend(new google.maps.LatLng(coord[1], coord[0])));
                        let center = b.getCenter();
                        newFeatures.push({
                            type: "Feature", properties: { color: '#00ffff', icon: 'fa-solid fa-water', isCentroid: true },
                            geometry: { type: "Point", coordinates: [center.lng(), center.lat()] }
                        });
                    }
                });

                let currentState = historyIndex >= 0 && history[historyIndex] 
                    ? JSON.parse(JSON.stringify(history[historyIndex])) 
                    : { type: "FeatureCollection", features: [] };
                    
                let newIndex = currentState.features.length; 
                currentState.features = currentState.features.concat(newFeatures);
                
                saveState(currentState);
                window['selectFeature_' + baseId](newIndex);

                adminUI.innerHTML = `<div class="text-center text-info mt-2 mb-2"><strong>${finalName}</strong> (${typeTag}) found! Tracing intersections...</div>`;
                appendToFabrikLog("SONAR: Locked onto " + finalName + " (" + typeTag + "). Tracing bounds...");

                featuresToScan.push({ geometry: { type: "Point", coordinates: [latLng.lng(), latLng.lat()] } });
                let fakeGeoJson = { type: "FeatureCollection", features: featuresToScan };

                setTimeout(() => {
                    analyzeAdministrativeBoundaries(fakeGeoJson, true); 
                }, 1000);

            } catch (e) {
                console.error(e);
                adminUI.innerHTML = `<div class="text-danger text-center mt-2"><i class="fa-solid fa-circle-exclamation"></i> Water scan API failed.</div>`;
                appendToFabrikLog("SONAR ERROR: Overpass API request failed.");
            }
        }

        const geocodePoint = (latLng) => {
            return new Promise((resolve) => {
                geocoder.geocode({ location: latLng }, (results, status) => {
                    if (status === "OK" && results[0]) {
                        let region = "", district = "", city = "", barangay = "";
                        results[0].address_components.forEach(comp => {
                            let types = comp.types;
                            if (types.includes("administrative_area_level_1")) region = comp.long_name;
                            if (types.includes("administrative_area_level_2")) district = comp.long_name;
                            if (types.includes("locality") || types.includes("administrative_area_level_3")) city = comp.long_name;
                            if (types.includes("neighborhood") || types.includes("sublocality") || types.includes("administrative_area_level_5")) barangay = comp.long_name;
                        });
                        resolve({ region, district, city, barangay });
                    } else resolve(null);
                });
            });
        };

        async function analyzeAdministrativeBoundaries(geoJson, preserveHighlights = false) {
            if (!geoJson || !adminUI || geoJson.features.length === 0 || !isEditable) return;
            
            if (!preserveHighlights) {
                boundaryOverlays.forEach(p => p.setMap(null));
                boundaryOverlays = [];
            }
            
            if (bottomTabsWrapper) bottomTabsWrapper.style.display = 'block';
            if (tabAdmin) tabAdmin.click();
            
            if (!preserveHighlights) adminUI.innerHTML = `<div class="text-center text-primary mt-2"><i class="fa-solid fa-spinner fa-spin"></i> Scanning Dense Area...</div>`;

            let pointsToSample = [];
            
            geoJson.features.forEach(feature => {
                let geom = feature.geometry;
                if (geom.type === 'Point') {
                    if (!preserveHighlights) pointsToSample.push(new google.maps.LatLng(geom.coordinates[1], geom.coordinates[0]));
                    return;
                }
                
                if (geom.type === 'LineString') {
                    let rawCoords = geom.coordinates;
                    for (let i = 0; i < rawCoords.length - 1; i++) {
                        let p1 = new google.maps.LatLng(rawCoords[i][1], rawCoords[i][0]);
                        let p2 = new google.maps.LatLng(rawCoords[i+1][1], rawCoords[i+1][0]);
                        pointsToSample.push(p1);
                        let dist = google.maps.geometry.spherical.computeDistanceBetween(p1, p2);
                        let steps = Math.floor(dist / 500); 
                        if (steps > 0 && steps < 50) {
                            for (let j = 1; j <= steps; j++) pointsToSample.push(google.maps.geometry.spherical.interpolate(p1, p2, j / (steps + 1)));
                        }
                    }
                    pointsToSample.push(new google.maps.LatLng(rawCoords[rawCoords.length-1][1], rawCoords[rawCoords.length-1][0]));
                } 
                else if (geom.type === 'Polygon') {
                    let rawCoords = geom.coordinates[0];
                    let polygonPath = rawCoords.map(c => new google.maps.LatLng(c[1], c[0]));
                    let tempPoly = new google.maps.Polygon({paths: polygonPath});
                    let bounds = new google.maps.LatLngBounds();
                    polygonPath.forEach(p => bounds.extend(p));
                    
                    let ne = bounds.getNorthEast();
                    let sw = bounds.getSouthWest();
                    let gridSize = 5; 
                    let latStep = (ne.lat() - sw.lat()) / gridSize;
                    let lngStep = (ne.lng() - sw.lng()) / gridSize;
                    
                    for (let i = 1; i < gridSize; i++) {
                        for (let j = 1; j < gridSize; j++) {
                            let pt = new google.maps.LatLng(sw.lat() + (i * latStep), sw.lng() + (j * lngStep));
                            if (google.maps.geometry.poly.containsLocation(pt, tempPoly)) pointsToSample.push(pt);
                        }
                    }
                }
            });

            let filteredPoints = [];
            pointsToSample.forEach(pt => {
                let tooClose = filteredPoints.some(fpt => google.maps.geometry.spherical.computeDistanceBetween(pt, fpt) < 150); 
                if (!tooClose) filteredPoints.push(pt);
            });
            
            if (filteredPoints.length > 8) {
                let downsampled = [];
                let step = filteredPoints.length / 8;
                for (let i = 0; i < 8; i++) downsampled.push(filteredPoints[Math.floor(i * step)]);
                filteredPoints = downsampled;
            }

            let uniqueAdmins = [];
            let uniqueBarangays = new Set();
            
            let geocodePromises = filteredPoints.map((pt, i) => {
                return new Promise(resolve => {
                    setTimeout(async () => {
                        let res = await geocodePoint(pt);
                        resolve(res);
                    }, i * 30); 
                });
            });

            let results = await Promise.all(geocodePromises);

            results.forEach(res => {
                if (res && res.barangay) {
                    let key = `${res.region}|${res.city}|${res.barangay}`;
                    if (!uniqueBarangays.has(key)) {
                        uniqueBarangays.add(key);
                        uniqueAdmins.push(res);
                        let scanStatus = document.createElement('div');
                        scanStatus.innerHTML = `<div class="text-center text-primary mt-2"><i class="fa-solid fa-spinner fa-spin"></i> Found ${uniqueAdmins.length} territories...</div>`;
                        if (!preserveHighlights) adminUI.innerHTML = '';
                        adminUI.appendChild(scanStatus);
                    }
                }
            });

            if (uniqueAdmins.length === 0) {
                if (!preserveHighlights) adminUI.innerHTML = '';
                adminUI.innerHTML += `<div class="text-danger text-center mt-2"><i class="fa-solid fa-circle-exclamation"></i> No boundary data found.</div>`;
                appendToFabrikLog("INTERSECTION: Scan complete. No administrative boundaries detected.");
                return;
            }

            let html = ``;
            let logArr = [];
            uniqueAdmins.forEach((admin, idx) => {
                html += `
                    <div style="margin-bottom: 8px; font-size:11px; ${idx > 0 ? 'border-top: 1px dashed #ccc; padding-top: 5px;' : ''}">
                        ${admin.region ? `<div style="color:#666;"><strong>Region:</strong> ${admin.region}</div>` : ''}
                        ${admin.district ? `<div style="color:#666;"><strong>District:</strong> ${admin.district}</div>` : ''}
                        ${admin.city ? `<div style="color:#666;"><strong>City/Muni:</strong> ${admin.city}</div>` : ''}
                        <div class="text-dark" style="font-size:12px;"><strong>Barangay:</strong> <span class="badge bg-danger">${admin.barangay}</span></div>
                    </div>
                `;
                logArr.push(`[${admin.barangay}, ${admin.city}]`);
            });
            
            if (!preserveHighlights) adminUI.innerHTML = html;
            else adminUI.innerHTML += html; 

            appendToFabrikLog("INTERSECTION: Found Territories - " + logArr.join(", "));

            uniqueAdmins.forEach((admin, idx) => {
                setTimeout(() => {
                    let searchQuery = `${admin.barangay}, ${admin.city}, ${admin.region}, Philippines`;
                    let nominatimUrl = `https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(searchQuery)}&format=json&polygon_geojson=1&limit=1`;
                    
                    fetch(nominatimUrl).then(res => res.json()).then(data => {
                        if (data && data.length > 0 && data[0].geojson) {
                            let geojson = data[0].geojson;
                            let highlightColor = '#ff00ff'; 
                            
                            if (geojson.type === 'Polygon') {
                                let paths = geojson.coordinates[0].map(c => ({lat: c[1], lng: c[0]}));
                                boundaryOverlays.push(new google.maps.Polygon({ paths: paths, strokeColor: highlightColor, strokeOpacity: 0.15, strokeWeight: 1, fillColor: highlightColor, fillOpacity: 0.035, map: map, clickable: false }));
                            } else if (geojson.type === 'MultiPolygon') {
                                geojson.coordinates.forEach(polygon => {
                                    let p = polygon[0].map(c => ({lat: c[1], lng: c[0]}));
                                    boundaryOverlays.push(new google.maps.Polygon({ paths: p, strokeColor: highlightColor, strokeOpacity: 0.15, strokeWeight: 1, fillColor: highlightColor, fillOpacity: 0.035, map: map, clickable: false }));
                                });
                            }
                        }
                    }).catch(e => console.log("Boundary Fetch Error:", e));
                }, idx * 1100); 
            });
        }

        function updateDrawingStyles() {
            if (!isEditable) return;
            let colorPicker = document.getElementById(baseId + '_color');
            let iconPicker = document.getElementById(baseId + '_icon');
            let color = colorPicker ? colorPicker.value : '#0d6efd';
            let iconClass = iconPicker ? iconPicker.value : 'fa-solid fa-location-dot';
            
            if (drawingManager && drawingManager.setOptions) {
                drawingManager.setOptions({
                    polygonOptions: { strokeColor: color, fillColor: color },
                    polylineOptions: { strokeColor: color },
                    circleOptions: { strokeColor: color, fillColor: color },
                    rectangleOptions: { strokeColor: color, fillColor: color },
                    iconClass: iconClass
                });
            }

            if (selectedFeatureIndex >= 0 && history[historyIndex]) {
                let currentState = JSON.parse(JSON.stringify(history[historyIndex]));
                let f = currentState.features[selectedFeatureIndex];
                if (f) {
                    let isModified = false;
                    if (!f.properties) f.properties = {};
                    if (f.properties.color !== color || f.properties.icon !== iconClass) {
                        f.properties.color = color; f.properties.icon = iconClass; isModified = true;
                    }
                    
                    if (selectedFeatureIndex + 1 < currentState.features.length) {
                        let centroidFeat = currentState.features[selectedFeatureIndex + 1];
                        if (centroidFeat.properties && centroidFeat.properties.isCentroid) {
                            centroidFeat.properties.color = color;
                            centroidFeat.properties.icon = iconClass;
                        }
                    }
                    
                    if (isModified) {
                        history.push(currentState);
                        historyIndex++;
                        if (hiddenInput) {
                            hiddenInput.value = safeBase64Encode(JSON.stringify(currentState));
                            triggerFabrikChange(hiddenInput);
                        }
                        updateMapFromState();
                    }
                }
            }
        }

        function toggleUIControls(disable) {
            if (!isEditable) return;
            let colorPicker = document.getElementById(baseId + '_color');
            let iconBtn = document.getElementById(baseId + '_icon_btn');
            let btnUndo = document.getElementById(baseId + '_undo');
            let btnRedo = document.getElementById(baseId + '_redo');
            let btnClear = document.getElementById(baseId + '_clear');
            let swatches = advContainer.querySelectorAll('.color-swatch');
            let iconSelectors = advContainer.querySelectorAll('.fa-selector-item');

            if (colorPicker) colorPicker.disabled = disable; 
            if (iconBtn) iconBtn.disabled = disable; 
            if (btnUndo) btnUndo.disabled = disable; 
            if (btnRedo) btnRedo.disabled = disable; 
            if (btnClear) btnClear.disabled = disable;
            if (swatches) swatches.forEach(btn => btn.disabled = disable); 
            if (iconSelectors) iconSelectors.forEach(btn => btn.disabled = disable);
        }

        function startTracking() {
            if (!navigator.geolocation) return alert('Geolocation is not supported by your browser.');
            isTrackingActive = true;
            toggleUIControls(true); 
            drawingManager.setDrawingMode(null);
            
            appendToFabrikLog("GPS: Tracking Sequence Initiated.");

            activeOverlays.forEach(overlay => { if (overlay.setEditable) overlay.setEditable(false); if (overlay.setDraggable) overlay.setDraggable(false); });
            let areaInput = document.getElementById(baseId + '_area');
            if (areaInput) { areaInput.disabled = true; } 
            if (bottomTabsWrapper) bottomTabsWrapper.style.display = 'block';
            if (tabGps) tabGps.click();
            if (gpsLogUI) gpsLogUI.innerHTML = `<div id="${baseId}_log_init" class="text-center mt-2"><i class="fa-solid fa-spinner fa-spin"></i> Acquiring Satellite Lock...</div>`;
            
            trackCoordinates = [];
            let colorPicker = document.getElementById(baseId + '_color');
            trackPolyline = new google.maps.Polyline({ map: map, path: [], strokeColor: colorPicker ? colorPicker.value : '#0d6efd', editable: false, draggable: false });
            activeOverlays.push(trackPolyline);

            let isFirstLock = true; 
            const geoOptions = { enableHighAccuracy: true, maximumAge: 0, timeout: 10000 };

            watchId = navigator.geolocation.watchPosition(function(position) {
                if (position.coords.accuracy > gpsAccuracyLimit) {
                    if (gpsLogUI) {
                        gpsLogUI.innerHTML += `<div style="color:#ffaa00; border-bottom: 1px dashed rgba(255,170,0,0.3); padding-bottom: 4px; margin-bottom: 4px;"><i class="fa-solid fa-satellite"></i> Weak Signal (Accuracy: ${position.coords.accuracy.toFixed(0)}m > ${gpsAccuracyLimit}m) - Ignoring</div>`;
                        gpsLogUI.scrollTop = gpsLogUI.scrollHeight;
                    }
                    return; 
                }
                latestPosition = position;
            }, (err) => {
                if(gpsLogUI) {
                    gpsLogUI.innerHTML += `<div style="color:#ff4444; border-bottom: 1px solid rgba(255,0,0,0.3); padding-bottom: 4px; margin-bottom: 4px;"><i class="fa-solid fa-triangle-exclamation"></i> GPS Error: ${err.message}</div>`;
                    gpsLogUI.scrollTop = gpsLogUI.scrollHeight;
                    appendToFabrikLog("GPS ERROR: " + err.message);
                }
            }, geoOptions);

            trackingInterval = setInterval(function() {
                if (latestPosition) {
                    let lat = latestPosition.coords.latitude;
                    let lng = latestPosition.coords.longitude;
                    let latLng = new google.maps.LatLng(lat, lng);

                    if (trackCoordinates.length > 0) {
                        let lastPt = trackCoordinates[trackCoordinates.length - 1];
                        if (lastPt.lat() === lat && lastPt.lng() === lng) return;
                    }
                    
                    trackCoordinates.push(latLng);
                    trackPolyline.setPath(trackCoordinates);
                    map.panTo(latLng); 

                    if (isFirstLock) { map.setZoom(19); isFirstLock = false; appendToFabrikLog("GPS: Target Locked."); }
                    
                    let geoJson = processShape(trackPolyline, 'polyline');
                    if (hiddenInput) {
                        hiddenInput.value = safeBase64Encode(JSON.stringify(geoJson));
                        triggerFabrikChange(hiddenInput);
                    }
                    recalculateMetricsLive();

                    if (gpsLogUI) {
                        let initMsg = document.getElementById(`${baseId}_log_init`);
                        if (initMsg) initMsg.remove();
                        let time = new Date().toLocaleTimeString();
                        let speed = latestPosition.coords.speed ? (latestPosition.coords.speed * 3.6).toFixed(1) : "0.0";
                        let accuracy = latestPosition.coords.accuracy.toFixed(1);
                        let logEntry = document.createElement('div');
                        logEntry.style.borderBottom = "1px solid rgba(0,255,204,0.3)";
                        logEntry.style.paddingBottom = "5px";
                        logEntry.style.marginBottom = "5px";
                        logEntry.innerHTML = `<strong class="text-white">[${time}]</strong> Spd: ${speed} km/h | Acc: ±${accuracy}m<br><span style="color:#aaa;">Lat: ${lat.toFixed(5)}, Lng: ${lng.toFixed(5)}</span>`;
                        gpsLogUI.appendChild(logEntry);
                        gpsLogUI.scrollTop = gpsLogUI.scrollHeight;
                        
                        appendToFabrikLog(`GPS Ping: Spd ${speed} km/h, Acc ${accuracy}m [Lat: ${lat.toFixed(5)}, Lng: ${lng.toFixed(5)}]`);
                    }
                }
            }, 3000); 
        }

        function stopTracking() {
            if (!isTrackingActive) return; 
            
            isTrackingActive = false; toggleUIControls(false); 
            appendToFabrikLog("GPS: Tracking Sequence Terminated.");

            let areaInput = document.getElementById(baseId + '_area');
            if (areaInput) { areaInput.disabled = false; }
            if (watchId) navigator.geolocation.clearWatch(watchId);
            if (trackingInterval) clearInterval(trackingInterval);
            latestPosition = null;
            if (trackPolyline && trackCoordinates.length > 0) {
                saveState(processShape(trackPolyline, 'polyline'));
            }
            activeOverlays.forEach(overlay => { if (overlay.setEditable) overlay.setEditable(true); if (overlay.setDraggable) overlay.setDraggable(true); });
        }

        function saveState(geoJsonObj, skipRedraw = false) {
            if (!isEditable && !skipRedraw) return; 
            if (historyIndex < history.length - 1) history = history.slice(0, historyIndex + 1);
            
            let jsonString = geoJsonObj ? JSON.stringify(geoJsonObj) : "";
            let lastHistoryString = history[historyIndex] ? JSON.stringify(history[historyIndex]) : "";
            
            if (jsonString !== lastHistoryString) {
                history.push(geoJsonObj);
                historyIndex++;
            }
            
            if (hiddenInput && isEditable) {
                let safePayload = jsonString;
                if (jsonString.length > 0) {
                    safePayload = safeBase64Encode(jsonString);
                }
                hiddenInput.value = safePayload;
                triggerFabrikChange(hiddenInput);
            }
            
            if (!skipRedraw) {
                updateMapFromState();
            } else {
                recalculateMetricsLive();
            }
            
            buildLayerUI();
            
            if (geoJsonObj && geoJsonObj.features && geoJsonObj.features.length > 0) {
                clearTimeout(adminScanTimeout);
                adminScanTimeout = setTimeout(() => {
                    analyzeAdministrativeBoundaries(geoJsonObj);
                }, 1500);
            }
        }

        function undo() { if (historyIndex > 0) { historyIndex--; selectedFeatureIndex = -1; updateMapFromState(); } }
        function redo() { if (historyIndex < history.length - 1) { historyIndex++; selectedFeatureIndex = -1; updateMapFromState(); } }
        
        function clearMap() {
            if (!isEditable) return;
            
            activeOverlays.forEach(overlay => {
                if (overlay) overlay.setMap(null);
            });
            activeOverlays = [];
            
            boundaryOverlays.forEach(p => p.setMap(null));
            boundaryOverlays = [];
            
            history = [{ type: "FeatureCollection", features: [] }];
            historyIndex = 0;
            selectedFeatureIndex = -1;
            
            if (hiddenInput) {
                hiddenInput.value = "";
                triggerFabrikChange(hiddenInput);
            }
            
            if (adminUI) adminUI.innerHTML = '<div class="text-center text-muted" style="font-size:11px;">Draw a shape to scan territories.</div>';
            
            if (areaInput) areaInput.value = "0.00";
            if (lengthInput) lengthInput.value = "0.00";
            
            setFabrikElementValue(storeAreaId, "0.00", false);
            setFabrikElementValue(storeLengthId, "0.00", false);
            setFabrikElementValue(storeLogsId, "SYSTEM: Map Cleared", false);
            
            buildLayerUI();
        }

        function updateMapFromState() {
            activeOverlays.forEach(overlay => {
                google.maps.event.clearInstanceListeners(overlay);
                if (overlay.getPath && typeof overlay.getPath === 'function') {
                    google.maps.event.clearInstanceListeners(overlay.getPath());
                }
                overlay.setMap(null);
            });
            activeOverlays = [];

            let data = history[historyIndex];
            
            if (!data) { recalculateMetricsLive(); return; }

            data.features.forEach((feature, index) => {
                try {
                    let geom = feature.geometry;
                    let props = feature.properties || {};
                    let color = props.color || '#0d6efd';
                    let iconClass = props.icon || 'fa-solid fa-location-dot';

                    let isSelected = (index === selectedFeatureIndex);

                    if (geom.type === 'Point') {
                        let markerOpts = {
                            position: { lat: parseFloat(geom.coordinates[1]), lng: parseFloat(geom.coordinates[0]) },
                            map: map,
                            draggable: isEditable && isSelected && !props.isCentroid
                        };
                        
                        if (props.isCentroid) {
                            let pinDiv = document.createElement('div');
                            pinDiv.innerHTML = `<i class="${iconClass}" style="color: ${color}; font-size: 16px; opacity: 0.8; text-shadow: 0px 0px 1px white;"></i>`;
                            markerOpts.content = pinDiv;
                            let marker = new google.maps.marker.AdvancedMarkerElement(markerOpts);
                            marker.featureIndex = index;
                            activeOverlays.push(marker);
                        } else {
                            let pinDiv = document.createElement('div');
                            pinDiv.innerHTML = `<i class="${iconClass}" style="color: ${color}; font-size: 16px; text-shadow: 0px 0px 1px white;"></i>`;
                            markerOpts.content = pinDiv;
                            markerOpts.gmpDraggable = isEditable && isSelected;
                            let marker = new google.maps.marker.AdvancedMarkerElement(markerOpts);
                            marker.featureIndex = index;
                            
                            if (isEditable) {
                                marker.addListener('click', function() { if (drawingManager && !drawingManager.isDrawing) window['selectFeature_' + baseId](index); });
                                bindShapeEvents(marker, 'marker', index);
                            }
                            activeOverlays.push(marker);
                        }
                    } else if (geom.type === 'LineString') {
                        let path = geom.coordinates.map(c => new google.maps.LatLng(parseFloat(c[1]), parseFloat(c[0])));
                        let polyline = new google.maps.Polyline({ 
                            map: map, path: path, strokeColor: color, 
                            editable: isEditable && isSelected && !isTrackingActive, 
                            draggable: isEditable && isSelected && !isTrackingActive 
                        });
                        polyline.featureIndex = index;
                        
                        if (isEditable) {
                            google.maps.event.addListener(polyline, 'click', function(e) {
                                if (drawingManager && !drawingManager.isDrawing) {
                                    window['selectFeature_' + baseId](index);
                                    if (e.domEvent) e.domEvent.stopPropagation();
                                }
                            });
                            bindShapeEvents(polyline, 'polyline', index);
                        }
                        activeOverlays.push(polyline);
                        
                    } else if (geom.type === 'Polygon') {
                        let path = geom.coordinates[0].map(c => new google.maps.LatLng(parseFloat(c[1]), parseFloat(c[0])));
                        let polygon = new google.maps.Polygon({ 
                            map: map, paths: path, strokeColor: color, fillColor: color, 
                            editable: isEditable && isSelected && !isTrackingActive, 
                            draggable: isEditable && isSelected && !isTrackingActive 
                        });
                        polygon.featureIndex = index;
                        
                        if (isEditable) {
                            google.maps.event.addListener(polygon, 'click', function(e) {
                                if (drawingManager && !drawingManager.isDrawing) {
                                    window['selectFeature_' + baseId](index);
                                    if (e.domEvent) e.domEvent.stopPropagation();
                                }
                            });
                            bindShapeEvents(polygon, 'polygon', index);
                        }
                        activeOverlays.push(polygon);
                    }
                } catch(err) {
                    console.error("AdvancedMap Draw Error:", err);
                }
            });

            buildLayerUI();
            recalculateMetricsLive();
        }

        function fitMapToBounds() {
            let bounds = new google.maps.LatLngBounds();
            activeOverlays.forEach(overlay => {
                if (overlay.position) {
                    let pos = typeof overlay.position.lat === 'function' ? overlay.position : new google.maps.LatLng(overlay.position.lat, overlay.position.lng);
                    bounds.extend(pos);
                }
                else if (overlay.getPath && typeof overlay.getPath === 'function') overlay.getPath().forEach(p => bounds.extend(p));
            });
            if (!bounds.isEmpty()) map.fitBounds(bounds);
        }

        let retryCount = 0;
        function checkGoogleApi() {
            if (typeof google !== 'undefined' && google.maps && google.maps.Map && window.isGoogleMapsReady) {
                initMap();
            } else {
                retryCount++;
                if (retryCount < 40) {
                    setTimeout(checkGoogleApi, 250); 
                } else {
                    console.error("AdvancedMap Engine Error: Google Maps API failed to load.");
                    container.innerHTML = '<div class="alert alert-danger m-3"><i class="fa-solid fa-triangle-exclamation"></i> Map Engine failed to load.</div>';
                }
            }
        }
        checkGoogleApi();
    });
}

if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', initAdvancedMapEngine); } 
else { initAdvancedMapEngine(); }