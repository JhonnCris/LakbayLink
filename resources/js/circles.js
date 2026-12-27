function label(row) {
    if (!row) return 'Not sharing';
    const state = row.age > 300 ? 'Unavailable' : row.age > 120 ? 'Location outdated' : row.age > 30 ? 'Delayed' : 'Recently updated';
    return state + ' · ' + new Date(row.sample).toLocaleTimeString() + ' · ' +
        (row.approximate ? 'Approximate' : row.accuracy == null ? 'Precise' : 'GPS ±' + Math.ceil(row.accuracy) + ' m');
}

export default function circles() {
    const watches = new Map();
    const confirmations = {
        create:'Circle created.', edit:'Changes saved.', accept:'You joined the circle.',
        decline:'Invitation declined.', revoke:'Invitation revoked.', leave:'You left the circle.',
        close:'Circle closed.', block:'Member blocked.', unblock:'Member unblocked.',
        remove:'Member removed.', transfer:'Ownership transferred.',
    };
    let noticeTimer;
    let consentVersion = 0;
    let timer, retry = 12000, generation = 0;
    const halt = id => {
        const watch = watches.get(id);
        if (watch) {
            navigator.geolocation.clearWatch(watch.handle);
            clearInterval(watch.heartbeat);
        }
        watches.delete(id);
    };
    return {
        rows: [], error: '', linkCircle:null, link: '', code: '', preview: null, working: false, stopping: false, ready: false,
        get busy() { return this.working || this.stopping; },
        feedback:'', pending:'',
        notice(message) {
            clearTimeout(noticeTimer);
            this.feedback = message;
            noticeTimer = setTimeout(() => { this.feedback = ''; },3500);
        },
        init() {
            try {
                const action = sessionStorage.getItem('circle-confirmation');
                sessionStorage.removeItem('circle-confirmation');
                if (Object.hasOwn(confirmations,action)) this.notice(confirmations[action]);
            } catch { /* Browser storage may be disabled. */ }
            this.me = Number(this.$el.dataset.user);
            this.base = this.$el.dataset.url;
            this.refresh();
            const clear = () => {
                consentVersion++;
                generation++;
                clearTimeout(timer);
                this.rows = [];
                this.ready = false;
                this.publish();
                for (const id of watches.keys()) halt(id);
            };
            window.addEventListener('pagehide', clear);
            window.addEventListener('pageshow', event => { if (event.persisted) this.refresh(); });
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    consentVersion++;
                    generation++;
                    clearTimeout(timer);
                    this.rows = [];
                    this.ready = false;
                    this.publish();
                } else this.refresh();
            });
            window.addEventListener('offline', () => {
                generation++;
                clearTimeout(timer);
                this.rows = [];
                this.ready = false;
                this.publish();
            });
            window.addEventListener('online', () => this.refresh());
            if (/^#invite=[a-f0-9]{64}$/.test(location.hash)) {
                this.code = location.hash.slice(8);
                history.replaceState(history.state, '', location.pathname);
                this.act('review', {code:this.code});
            }
        },
        async request(path, data) {
            const response = await fetch(this.base + '/' + path, {
                method: data ? 'POST' : 'GET', cache:'no-store', redirect:'error',
                signal:AbortSignal.timeout(10000),
                headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
                body:JSON.stringify(data),
            });
            if (!response.ok) {
                const body = await response.json().catch(() => ({}));
                const error = new Error(response.status >= 500 ? 'Service unavailable.' : body.message || 'Please sign in again.');
                error.status = response.status;
                throw error;
            }
            return response.json();
        },
        row(circle, id = this.me) { return this.rows.find(r => r.circle === circle && r.id === id); },
        status(circle,id) { return this.ready ? label(this.row(circle,id)) : 'Status unavailable'; },
        remaining(circle) {
            const row = this.row(circle);
            return row ? Math.ceil(row.remaining / 60) + ' min left · ' + (watches.has(circle) ? 'Updating on this page' : 'Updates paused. Confirm again to resume.') : '';
        },
        publish() {
            window.dispatchEvent(new CustomEvent('circle-points',{detail:{points:this.points(),sessions:this.rows,ready:this.ready}}));
        },
        points() {
            return this.rows.filter(row => row.lat != null).map(row => ({
                ...row, slug:'@member-' + row.id, category:'Circle members', member:true,
                location:label(row), own:row.id === this.me,
            }));
        },
        async refresh() {
            const token = ++generation;
            clearTimeout(timer);
            if (document.hidden || !navigator.onLine) return;
            const started = Date.now();
            try {
                const {locations} = await this.request('locations');
                if (token !== generation) return;
                this.rows = locations.filter(r => r.remaining * 1000 > Date.now()-started);
                this.ready = true;
                retry = 12000;
                for (const id of watches.keys()) if (!this.row(id)) halt(id);
            } catch (err) {
                if (token !== generation) return;
                if ([401,403,419].includes(err.status)) for (const id of watches.keys()) halt(id);
                this.ready = false;
                this.rows = [];
                retry = Math.min(retry * 2, 60000);
            }
            this.publish();
            const delay = Math.min(retry,...this.rows.flatMap(r => [r.remaining*1000, r.age < 300 ? (300-r.age)*1000 : Infinity]));
            timer = setTimeout(() => {
                if (delay <= retry) {
                    this.rows = this.rows.filter(r => r.remaining*1000 > delay && (r.age >= 300 || (300-r.age)*1000 > delay));
                    this.publish();
                }
                this.refresh();
            }, Math.max(100,delay - (Date.now()-started)));
        },
        async act(action,data,warning = '') {
            const stop = action.startsWith('locations/stop');
            if ((stop ? this.stopping : this.busy) || (warning && !confirm(warning))) return;
            if (stop) this.stopping = true;
            else this.working = true;
            this.error = '';
            this.feedback = '';
            if (!stop) this.pending = ({
                invite:'Creating invitation…', review:'Checking invitation…', remove:'Removing member…',
                block:'Blocking member…', transfer:'Transferring ownership…', close:'Closing circle…',
                'locations/extend':'Extending sharing…',
            })[action] ?? 'Saving changes…';
            try {
                if (action.startsWith('locations/stop')) consentVersion++;
                if (action === 'locations/stop-all') for (const id of watches.keys()) halt(id);
                if (action === 'locations/stop') halt(data.circle);
                const result = await this.request(action,data);
                if (action === 'invite') {
                    this.notice('Invitation ready to share.');
                    this.linkCircle = data.circle;
                    this.link = location.origin + location.pathname + '#invite=' + result.code;
                } else if (action === 'review') {
                    this.preview = {...result,code:data.code};
                    this.notice('Invitation ready to review.');
                } else if (action.startsWith('locations/')) {
                    this.notice(action === 'locations/extend' ? 'Sharing extended.' :
                        action === 'locations/stop-all' ? 'Sharing stopped in all circles.' : 'Location sharing stopped.');
                    await this.refresh();
                } else {
                    try { sessionStorage.setItem('circle-confirmation',action); } catch { this.notice(confirmations[action]); }
                    location.reload();
                }
            } catch (err) {
                this.error = action.startsWith('locations/stop') ? 'GPS updates paused here. Stop was not confirmed. Reconnect and retry immediately.' : err.message;
                this.preview = null;
            } finally {
                if (stop) this.stopping = false;
                else this.working = false;
            }
        },
        async shareLink(copy = false) {
            if (this.busy) return;
            this.working = true;
            this.error = this.feedback = '';
            this.pending = copy || !navigator.share ? 'Copying invitation…' : 'Opening share options…';
            try {
                if (!copy && navigator.share) await navigator.share({title:'Travel Circle',url:this.link});
                else {
                    await navigator.clipboard.writeText(this.link);
                    this.notice('Invitation link copied.');
                }
            } catch (err) {
                if (err.name !== 'AbortError') this.error = 'Select and copy the invitation link manually.';
            } finally { this.working = false; }
        },
        async start(circle,form,audience) {
            if (this.busy) return;
            this.working = true;
            this.error = '';
            this.pending = 'Getting your location…';
            this.feedback = '';
            const version = ++consentVersion;
            if (!form.adult.checked) { this.working = false; return; }
            const consent = {audience,adult:true, minutes:Number(form.minutes.value), consent:true};
            const approximate = form.precision.value === 'approximate';
            const fix = position => {
                const {latitude,longitude,accuracy} = position.coords;
                return {circle, approximate, sample:Math.floor(position.timestamp),
                    latitude:approximate ? Number(latitude.toFixed(2)) : latitude,
                    longitude:approximate ? Number(longitude.toFixed(2)) : longitude,
                    accuracy:approximate ? Math.max(800,accuracy) : accuracy};
            };
            const options = {enableHighAccuracy:!approximate,timeout:15000,maximumAge:0};
            try {
                if (!navigator.geolocation) throw new Error('Location is unavailable on this device.');
                const position = await new Promise((resolve,reject) => navigator.geolocation.getCurrentPosition(resolve,reject,options));
                if (document.hidden || version !== consentVersion) return;
                const first = fix(position);
                this.pending = 'Starting sharing…';
                const {key} = await this.request('locations/start',{...first,...consent});
                if (version !== consentVersion) {
                    await this.request('locations/stop',{circle});
                    await this.refresh();
                    return;
                }
                halt(circle);
                let previous = first, sending = false, failures = 0, next = 0;
                const watch = {};
                const send = async position => {
                    if (document.hidden || !navigator.onLine || sending || watches.get(circle) !== watch || Date.now() < next) return;
                    const value = fix(position);
                    const moved = Math.hypot(value.latitude-previous.latitude,value.longitude-previous.longitude)*111000;
                    if (value.sample-previous.sample < (moved > 100 ? 5000 : moved > 10 ? 12000 : 40000)) return;
                    sending = true;
                    try {
                        await this.request('locations/update',{...value,key});
                        previous = value;
                        failures = 0;
                    } catch (err) {
                        if (watches.get(circle) !== watch) return;
                        if ([401,403,409,419].includes(err.status) || ++failures >= 5) {
                            halt(circle);
                            this.error = 'Location updates paused. Check your connection and confirm sharing again.';
                            this.refresh();
                        } else next = Date.now() + Math.min(60000,5000 * 2 ** failures);
                    } finally { sending = false; }
                };
                const lost = err => {
                    if (watches.get(circle) !== watch) return;
                    this.error = 'No new GPS fix. Your previous position may still be visible.';
                    if (err.code === 1) { halt(circle); this.act('locations/stop',{circle}); }
                };
                watch.handle = navigator.geolocation.watchPosition(send,lost,options);
                watch.heartbeat = setInterval(() => {
                    if (!document.hidden && navigator.onLine && !sending && Date.now() >= next && Date.now()-previous.sample >= 40000) {
                        navigator.geolocation.getCurrentPosition(send,lost,{...options,maximumAge:5000});
                    }
                },45000);
                watches.set(circle,watch);
                this.notice('Location sharing started.');
                form.reset();
                await this.refresh();
            } catch (err) {
                this.error = err.code === 1
                    ? 'Location permission denied. To share, allow location for this site and confirm again.'
                    : err.message || 'Could not get your location. Please retry.';
            }
            finally { this.working = false; }
        },
    };
}
