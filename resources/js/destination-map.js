import roadAsset from '../roads.bin?url';

let leafletAssets;
function leaflet() {
    if (!leafletAssets) {
        leafletAssets = Promise.all(['css', 'js'].map(type => new Promise((resolve, reject) => {
            const css = type === 'css';
            if (css ? document.getElementById('leaflet-css')?.sheet : window.L) return resolve();
            const asset = document.createElement(css ? 'link' : 'script');
            const url = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.' + type;
            asset.crossOrigin = 'anonymous';
            if (css) {
                asset.id = 'leaflet-css';
                asset.rel = 'stylesheet';
                asset.integrity = 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=';
                asset.href = url;
            } else {
                asset.integrity = 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=';
                asset.src = url;
            }
            const timer = setTimeout(() => asset.onerror(), 12000);
            asset.onload = () => { clearTimeout(timer); resolve(); };
            asset.onerror = () => { clearTimeout(timer); asset.remove(); reject(); };
            document.head.appendChild(asset);
        }))).catch(error => { leafletAssets = null; throw error; });
    }
    return leafletAssets;
}

async function readJson(url, signal) {
    const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error('Request failed');
    return response.json();
}

const guestTripStorageName = 'lakbay_guest_trips_v1';

export default function destinationMap() {
    let dialog, map, layer, userDot, returnFocus, catalogRequest, detailRequest, session, scroll, previousOverflow;
    let tripSnapshot, drafts, worker, timer, line, observer, requestId = 0;
    const active = token => dialog.open && token === session;

    return {
        circleName:'', sessions:[], roster:[], viewer:null, sharing:null, fresh:true, layersOpen:false,
        memberColor(id) {
            if (id === this.viewer) return '#2563eb';
            const index = this.roster.filter(m => m.id !== this.viewer).findIndex(m => m.id === id);
            return ['#087953','#863dcc','#b44825','#176a83'][Math.max(index,0)%4];
        },
        get circleRows() {
            return this.roster.map(member => {
                const point = this.companions.find(p => p.id === member.id);
                const own = member.id === this.viewer;
                const age = Math.floor(point?.age || 0);
                const active = this.sessions.some(r => r.circle === this.circle && r.id === member.id);
                let status = this.fresh ? (active ? 'Location unavailable' : 'Not sharing') : 'Status unavailable';
                if (point) {
                    const when = age < 60 ? age + 's ago' : Math.floor(age/60) + ' min ago';
                    status = age > 120 ? 'Outdated · ' + when : (age > 30 ? 'Delayed · ' : 'Updated ') + when;
                    if (point.approximate) status += ' · Approx.';
                }
                const distance = point && this.mine && !own && map
                    ? this.distance(map.distance([point.lat,point.lng],[this.mine.lat,this.mine.lng])) + ' away' : '';
                return {...member,own,point,status,distance};
            }).sort((a,b)=>Number(b.own)-Number(a.own));
        },
        memberList() {
            this.resetRoute(true);
            this.selected = '';
            this.place = null;
            this.routing = false;
            this.draw();
        },
        openConsent() {
            const form = document.getElementById('share-' + this.circle);
            dialog.addEventListener('close', () => {
                if (form) { form.open = true; form.scrollIntoView({block:'center'}); }
            },{once:true});
            this.back();
        },
        circle:null, companions:[], routeTime:'', routeSample:null,
        get mine() { return this.companions.find(p => p.own); },
        get straightLine() {
            const point = this.place?.point;
            const origin = this.start || (this.mine && [this.mine.lat,this.mine.lng]);
            if (!map || !origin || !point || point.own) return '';
            return this.distance(map.distance(origin,[point.lat,point.lng])) + ' straight line';
        },
        updateMembers({points:rows, sessions, ready}) {
            if (!this.circle) return;
            this.fresh = ready;
            this.sessions = sessions;
            if (ready) this.sharing = sessions.find(r=>r.circle === this.circle && r.id === this.viewer);
            this.companions = rows.filter(r => r.circle === this.circle);
            this.points = [...this.points.filter(p => !p.member), ...this.companions];
            if (this.place?.member) {
                const match = this.companions.find(p => p.slug === this.selected);
                if (!match) {
                    this.resetRoute(true);
                    this.selected = '';
                    this.place = null;
                    this.routing = false;
                } else {
                    this.place.point = match;
                    this.place.location = match.location;
                }
            }
            if (map) this.draw();
        },
        fitMembers() {
            if (map && this.companions.length) map.fitBounds(this.companions.map(p => [p.lat,p.lng]),{padding:[30,30],maxZoom:16});
        },
        points: [], selected: '', category: '', place: null, photo: 0, imageFailed: false,
        loading: false, loadingMap: false, failed: false, failedMap: false, locating: false, locationError: false,
        tripDays: [], tripDay: 0, tripStatus: '', routing: false, origin: '', mode: 'driving', fallback: '',
        roadAsset, start: null, gps: false, routeStatus: '', plan: null, picking: false, collapsed: false,
        get areaUrl() {
            if (this.place?.member) return '';
            const point = this.place?.point;
            if (!point) return '';
            return 'https://www.google.com/maps/@?api=1&map_action=map&center=' + point.lat + ',' + point.lng + '&zoom=16';
        },
        get images() { return this.place?.photos || []; },
        get idx() { return this.photo; },
        get filtered() {
            if (this.category === '@destinations') return this.points.filter(p => !p.member);
            return this.points.filter(p => !this.category || p.category === this.category);
        },
        get categories() { return [...new Set(this.points.map(p => p.category).filter(Boolean))].sort(); },
        get target() {
            if (this.place?.member) return '';
            const href = this.place?.directions || this.fallback;
            if (!href) return '';
            const url = new URL(href);
            url.searchParams.set('dir_action', 'navigate');
            if (this.start && !this.circle) url.searchParams.set('origin', this.start.join(','));
            else if (this.origin.trim()) url.searchParams.set('origin', this.origin.trim());
            if (this.mode) url.searchParams.set('travelmode', this.mode);
            return url.href;
        },
        turns: {},
        init() { dialog = this.$el; this.turns = JSON.parse(dialog.dataset.turns); },
        fromClick(event) {
            const link = event.target.closest('[data-map-place]');
            if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const slug = link.dataset.mapPlace;
            if (!slug || !dialog.showModal) return;
            event.preventDefault();
            this.open({slug, fallback: link.href || '', trigger: link, explore: !!link.closest('#explore-results-region')});
        },
        async open({circle = null, circleName = '', viewer = null, roster = [], sharing = null, sessions = [], fresh = true, companions = [], slug = '', markers, fallback = '', explore = false, trigger = document.activeElement}, restore = false) {
            if (dialog.open) return;
            const token = session = {};
            returnFocus = trigger;
            previousOverflow = document.documentElement.style.overflow;
            scroll = window.scrollY;
            if (!restore) {
                history.pushState({ ...history.state, lakbayMap: {slug, explore: explore || !!markers} }, '');
            }
            this.category = circle ? 'Circle members' : '';
            Object.assign(this,{circle, circleName, viewer, roster, sharing, sessions, layersOpen:false, fresh});
            this.companions = companions.filter(row => row.circle === circle);
            this.points = markers || [];
            this.selected = '';
            this.place = null;
            this.failed = this.failedMap = this.locationError = this.locating = this.routing = false;
            this.fallback = fallback;
            this.origin = this.tripStatus = '';
            this.mode = 'driving';
            this.collapsed = false;
            this.loadingMap = true;
            this.loading = false;
            document.documentElement.style.overflow = 'hidden';
            dialog.showModal();
            this.$refs.back.focus({preventScroll: true});
            if (slug) this.select(slug);
            catalogRequest = new AbortController();
            try {
                if (!markers) {
                    const url = new URL(dialog.dataset.explore, location.origin);
                    if (explore) url.search = location.search;
                    url.searchParams.delete('preview');
                    url.searchParams.delete('page');
                    url.searchParams.set('map', '1');
                    const data = await readJson(url, catalogRequest.signal);
                    if (!active(token)) return;
                    this.points = [...data.markers,...this.companions];
                }
                if (!this.points.length) { this.loadingMap = false; return; }
                await leaflet();
                if (!active(token)) return;
                await this.$nextTick();
                if (!active(token)) return;
                map = window.L.map(this.$refs.canvas);
                this.loadingMap = false;
                await this.$nextTick();
                if (!active(token)) return;
                map.invalidateSize();
                layer = window.L.layerGroup().addTo(map);
                if (this.circle) map.setView([7.08,125.65],11);
                this.draw(true);
                if (this.circle) this.fitMembers();
                let loaded = false;
                window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 18,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>',
                }).on('loading', () => { loaded = false; })
                  .on('tileload', () => { loaded = true; })
                  .on('load', () => {
                      if (!active(token)) return;
                      this.failedMap = !loaded;
                      if (!loaded) this.collapsed = false;
                  }).addTo(map);
                map.on('zoomend', () => this.draw());
                map.on('click', ({latlng}) => {
                    if (this.picking) this.useStart([latlng.lat,latlng.lng]);
                });
                observer = new ResizeObserver(() => {
                    if (!active(token)) return;
                    map.invalidateSize({animate:false});
                    if (line) this.recenter();
                });
                observer.observe(this.$refs.canvas);
                this.loadingMap = false;
            } catch {
                if (active(token)) { this.failedMap = true; this.loadingMap = false; }
            }
        },
        back() {
            if (history.state?.lakbayMap) history.back();
            else this.close();
        },
        historyChanged(event) {
            if (dialog.open) this.close();
            else if (event.state?.lakbayMap) this.open(event.state.lakbayMap, true);
        },
        close() {
            this.circle = null;
            this.roster = [];
            this.sessions = [];
            this.sharing = null;
            this.companions = [];
            this.points = [];
            session = null;
            catalogRequest?.abort();
            detailRequest?.abort();
            this.resetRoute(true);
            observer?.disconnect();
            worker?.terminate();
            worker = observer = null;
            map?.remove();
            map = layer = userDot = null;
            this.origin = '';
            this.place = null;
            drafts = tripSnapshot = null;
            dialog.close();
            document.documentElement.style.overflow = previousOverflow;
            returnFocus?.focus({preventScroll:true});
            window.scrollTo({top:scroll,behavior:'instant'});
        },
        filter(value) {
            this.resetRoute(true);
            this.category = value;
            if (!this.filtered.some(p => p.slug === this.selected)) {
                detailRequest?.abort();
                this.selected = this.fallback = '';
                this.place = null;
                this.loading = this.failed = false;
            }
            this.draw(true);
        },
        async select(slug) {
            if (!slug || slug.includes('/') || slug.length > 255) return;
            if (this.selected && this.selected !== slug) this.fallback = '';
            this.resetRoute(true);
            this.collapsed = false;
            this.selected = slug;
            const member = this.companions.find(p => p.slug === slug);
            if (member) {
                detailRequest?.abort();
                this.loading = this.failed = this.routing = false;
                this.fallback = '';
                this.place = {member:true, name:member.name,category:member.category,location:member.location,point:member,photos:[],hours:[],sources:[]};
                this.$refs.panel.scrollTop = 0;
                this.draw(true);
                return;
            }
            if (history.state?.lakbayMap) {
                history.replaceState({ ...history.state, lakbayMap: { ...history.state.lakbayMap, slug } }, '');
            }
            this.photo = 0;
            this.routing = this.failed = this.imageFailed = false;
            this.tripStatus = '';
            this.place = null;
            this.loading = true;
            this.$refs.panel.scrollTop = 0;
            detailRequest?.abort();
            const request = detailRequest = new AbortController();
            this.draw(true);
            try {
                const url = dialog.dataset.preview.replace('__slug__', encodeURIComponent(slug));
                const place = await readJson(url, request.signal);
                if (!request.signal.aborted) this.place = place;
            } catch {
                if (!request.signal.aborted) this.failed = true;
            } finally {
                if (!request.signal.aborted) this.loading = false;
            }
        },
        draw(center = false) {
            if (!map) return;
            const points = line ? this.filtered.filter(p => p.slug === this.selected) : this.filtered;
            const focus = points.find(p => p.slug === this.selected);
            if (center) {
                if (focus) map.setView([focus.lat,focus.lng], 16, { animate:false });
                else if (points.length) map.fitBounds(points.map(p => [p.lat,p.lng]), { padding:[27,27], maxZoom:15, animate:false });
            }
            layer.clearLayers();
            const groups = [];
            for (const p of points) {
                const xy = map.latLngToLayerPoint([p.lat,p.lng]);
                const group = groups.find(g => g.xy.distanceTo(xy) < 35);
                if (group) group.places.push(p);
                else groups.push({xy, places:[p]});
            }
            for (const {places} of groups) {
                const chosen = places.find(p => p.slug === this.selected);
                const p = chosen || places[0];
                const cluster = places.length > 1;
                const initials = p.member ? (p.name.match(/[\p{L}\p{N}]/u)?.[0] || '•').toUpperCase() : '';
                const icon = window.L.divIcon({
                    className: 'lakbay-pin' + (p.member ? ' companion' : '') + (chosen ? ' selected' : ''),
                    html: cluster ? String(places.length) : initials || '<span aria-hidden="true">●</span>',
                    iconSize:[34,34], iconAnchor:[17,17],
                });
                const marker = window.L.marker([p.lat,p.lng], {icon, title:places.map(i=>i.name).join(', ')}).addTo(layer);
                if (p.member && !cluster) {
                    marker.getElement().style.backgroundColor = this.memberColor(p.id);
                    const label = document.createElement('span');
                    label.textContent = p.own ? 'You' : p.name;
                    marker.bindTooltip(label, {permanent:true,direction:'bottom',offset:[0,12],className:'circle-label'});
                }
                marker.getElement().setAttribute('aria-label', marker.options.title);
                const choose = () => {
                    if (this.picking && p.member) return;
                    if (this.picking) return this.useStart([Number(p.lat), Number(p.lng)]);
                    if (cluster && map.getZoom() < 18) map.setView([p.lat,p.lng], Math.min(18,map.getZoom()+3), {animate:false});
                    else this.select(places[(places.indexOf(chosen)+1) % places.length].slug);
                };
                marker.on('click', choose);
                marker.getElement().addEventListener('keydown', event => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        choose();
                        this.$refs.selector.focus();
                    }
                });
            }
        },
        resetRoute(clearStart = false) {
            requestId++;
            clearTimeout(timer);
            if (line) {
                line.remove();
                line = null;
                if (session) this.draw();
            }
            this.plan = null;
            this.routeStatus = '';
            this.picking = this.locating = this.locationError = false;
            if (clearStart) {
                userDot?.remove();
                userDot = null;
                this.start = null;
                this.origin = '';
            }
        },
        locate() {
            this.resetRoute(true);
            this.collapsed = false;
            this.routing = true;
            if (!navigator.geolocation || !map) { this.locationError = true; return; }
            const ticket = requestId;
            this.locating = true;
            navigator.geolocation.getCurrentPosition(({coords}) => {
                if (ticket !== requestId) return;
                if (coords.accuracy > 140 || !Number.isFinite(coords.latitude) || !Number.isFinite(coords.longitude)) {
                    this.locating = false;
                    this.locationError = true;
                    return;
                }
                this.useStart([coords.latitude, coords.longitude], true);
            }, () => {
                if (ticket === requestId) { this.locationError = true; this.locating = false; }
            }, {timeout:10000, enableHighAccuracy:true, maximumAge:this.circle ? 30000 : 0});
        },
        pick() {
            this.resetRoute(true);
            this.picking = true;
            this.routing = true;
        },
        pickCenter() {
            if (map) this.useStart([map.getCenter().lat, map.getCenter().lng]);
        },
        useStart(position, gps = false) {
            this.resetRoute(true);
            this.collapsed = false;
            this.routing = true;
            this.start = position;
            this.gps = gps;
            this.origin = '';
            this.calculate();
        },
        recenter() {
            if (!map) return;
            if (!line || !this.place?.point) return this.draw(true);
            const {lat,lng} = this.place.point;
            map.fitBounds(line.getBounds().extend([lat,lng]).extend([...this.start]),
                {padding:[32,32], maxZoom:17, animate:false});
        },
        distance(m) {
            return m >= 1000 ? (m/1000).toFixed(1) + ' km' : Math.round(m) + ' m';
        },
        calculate() {
            this.resetRoute();
            if (!this.start || !this.place?.point || !map) return;
            const id = requestId;
            this.routeSample = this.place.point.sample;
            const {lat,lng} = this.place.point;
            const origin = [...this.start];
            userDot?.remove();
            userDot = null;
            if (origin[0] < 6.89 || origin[0] > 7.24 || origin[1] < 125.345 || origin[1] > 125.84) {
                this.routeStatus = 'missing';
                return;
            }
            userDot = window.L.circleMarker(origin, {radius:8,color:'#fff',fillColor:'#2563eb',fillOpacity:1}).addTo(map);
            this.routeStatus = 'loading';
            const fail = () => {
                if (id !== requestId) return;
                clearTimeout(timer);
                worker?.terminate();
                worker = null;
                this.routeStatus = 'failed';
            };
            try {
                worker ??= new Worker(new URL('./route-worker.js', import.meta.url), {type:'module'});
                worker.onerror = fail;
                worker.onmessage = ({data}) => {
                    if (data.id !== requestId || id !== requestId) return;
                    clearTimeout(timer);
                    if (data.error) return fail();
                    if (!data.result) { this.routeStatus = 'missing'; return; }
                    const {path, ...plan} = data.result;
                    line = window.L.polyline(path, {color:'#1d4ed8', weight:5, opacity:0.88,
                        interactive:false, dashArray:this.mode === 'walking' ? '4 9' : null}).addTo(map);
                    userDot.bringToFront();
                    this.routeTime = new Date().toLocaleTimeString();
                    this.plan = plan;
                    this.routeStatus = 'ready';
                    this.draw();
                    this.recenter();
                };
                timer = setTimeout(fail, 20000);
                worker.postMessage({id, origin, destination:[Number(lat),Number(lng)], mode:this.mode,
                    asset:new URL(roadAsset, location.href).href});
            } catch { fail(); }
        },
        step(delta) {
            const count = this.place.photos.length;
            this.photo = (this.photo + delta + count) % count;
            this.imageFailed = false;
        },
        chooseDay() {
            try {
                tripSnapshot = localStorage.getItem(guestTripStorageName);
                drafts = JSON.parse(tripSnapshot ?? '[]');
                if (!Array.isArray(drafts)) throw new Error();
                if (!drafts.length) drafts.push({
                    id: 'draft_' + Date.now(), title: dialog.dataset.trip, travelers_count:2,
                    start_date:'',end_date:'',days:[{day_number:1,title:dialog.dataset.day + ' 1',items:[]}],
                });
                this.tripDays = drafts.flatMap((trip, index) => trip.days.map((day, dayIndex) => ({
                    label: (trip.title || dialog.dataset.trip) + ' · ' + (day.title || dialog.dataset.day + ' ' + (dayIndex+1)),
                    index, dayIndex,
                })));
                if (!this.tripDays.length) throw new Error();
                this.tripDay = 0;
                this.tripStatus = 'choosing';
            } catch { this.tripStatus = 'error'; }
        },
        add() {
            try {
                const {index,dayIndex} = this.tripDays[this.tripDay];
                const items = drafts[index].days[dayIndex].items;
                if (localStorage.getItem(guestTripStorageName) !== tripSnapshot) throw new Error();
                if (items.some(item => item.slug === this.place.slug)) { this.tripStatus = 'duplicate'; return; }
                items.push({slug:this.place.slug,title:this.place.name,city:this.place.location,estimated_cost_php:this.place.cost});
                localStorage.setItem(guestTripStorageName, JSON.stringify(drafts));
                window.dispatchEvent(new CustomEvent('trip-stop-added', {detail:{index,dayIndex,item:items.at(-1)}}));
                this.tripStatus = 'added';
            } catch { this.tripStatus = 'error'; }
        },
    };
}
