import './notifications';
import './account-panels';
import circles from './circles';
import Alpine from 'alpinejs';
import destinationMap from './destination-map';

Alpine.data('circles', circles);
Alpine.data('destinationMap', destinationMap);

window.Alpine = Alpine;

const analytics = document.getElementById('analytics-choice');
analytics?.addEventListener('submit', async event => {
    event.preventDefault();
    const body = new FormData(analytics);
    body.set('choice', event.submitter.value);
    const status = analytics.querySelector('[role=status]');
    const buttons = analytics.querySelectorAll('button');
    buttons.forEach(button => button.disabled = true);
    try {
        const response = await fetch(analytics.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();
        const { choice } = await response.json();
        status.textContent = choice === 'accept' ? analytics.dataset.on : analytics.dataset.off;
    } catch {
        status.textContent = analytics.dataset.error;
    } finally {
        buttons.forEach(button => button.disabled = false);
    }
});

const guestKey = 'lakbay_guest_trips_v1';
const expiryKey = guestKey + '_expires';
const lifetime = 30 * 86400000;
window.guestTrips = {
    read() {
        const raw = localStorage.getItem(guestKey);
        if (raw === null) return null;
        const expiry = localStorage.getItem(expiryKey);
        if (expiry === null) {
            localStorage.setItem(expiryKey, String(Date.now() + lifetime));
        } else if (!Number.isFinite(Number(expiry)) || Number(expiry) <= Date.now()) {
            this.save([]);
            return null;
        }
        return raw;
    },
    save(drafts) {
        if (!drafts.length) {
            localStorage.removeItem(guestKey);
            localStorage.removeItem(expiryKey);
            return;
        }
        localStorage.setItem(expiryKey, String(Date.now() + lifetime));
        localStorage.setItem(guestKey, JSON.stringify(drafts));
    },
};
try { window.guestTrips.read(); } catch { /* Storage may be disabled. */ }

document.addEventListener('submit', event => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
});

function searchPreview(live = false) {
    return {
        previewOpen: false,
        previewIndex: -1,
        places: [],
        maps: [],
        searchFailed: false,
        isSearching: false,
        debounceTimer: null,
        abortCtrl: null,

        closePreview() {
            this.previewOpen = false;
            this.previewIndex = -1;
        },

        movePreview(step) {
            const count = this.places.length || this.maps.length;
            if (!count) return;
            this.previewOpen = true;
            this.previewIndex = this.previewIndex < 0
                ? (step > 0 ? 0 : count - 1)
                : (this.previewIndex + step + count) % count;
            this.$nextTick(() => document.getElementById('place-option-' + this.previewIndex)?.scrollIntoView({block: 'nearest'}));
        },

        choosePreview(event) {
            if (event.isComposing) return;
            const selected = this.places[this.previewIndex];
            const map = this.maps[this.previewIndex];
            this.closePreview();
            if (selected) {
                event.preventDefault();
                window.location.assign(selected.url);
            } else if (map) {
                event.preventDefault();
                window.open(map[1], '_blank', 'noopener,noreferrer');
            }
        },

        scheduleSearch(value) {
            this.query = value;
            clearTimeout(this.debounceTimer);
            this.abortCtrl?.abort();
            this.places = [];
            this.maps = [];
            this.closePreview();
            this.searchFailed = false;
            this.previewOpen = value.trim().length >= 2;
            this.isSearching = live || this.previewOpen;
            if (this.isSearching) {
                this.debounceTimer = setTimeout(() => this.runSearch(), 300);
            }
        },

        async runSearch() {
            clearTimeout(this.debounceTimer);
            this.abortCtrl?.abort();
            const controller = new AbortController();
            this.abortCtrl = controller;
            const url = new URL('/explore', window.location.origin);
            if (live) url.search = window.location.search;
            if (!live && this.region) url.searchParams.set('area', this.region);
            url.searchParams.delete('partial');
            url.searchParams.delete('preview');
            url.searchParams.delete('page');
            url.searchParams.delete('q');
            if (this.query.trim()) url.searchParams.set('q', this.query.trim());
            this.isSearching = true;
            this.searchFailed = false;
            try {
                const request = new URL(url);
                request.searchParams.set(live ? 'partial' : 'preview', '1');
                const response = await fetch(request, {
                    signal: controller.signal,
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error('Search unavailable');
                const data = await response.json();
                if (controller.signal.aborted) return;
                this.places = data.places;
                this.maps = Object.entries(data.maps);
                if (live) {
                    window.history.replaceState({}, '', url);
                    this.applyResults(data);
                }
            } catch {
                if (!controller.signal.aborted) this.searchFailed = true;
            } finally {
                if (!controller.signal.aborted) this.isSearching = false;
            }
        },
    };
}

Alpine.data('searchPreview', searchPreview);

/**
 * Progressive, one-decision-at-a-time Discovery Composer (max 3 decisions).
 * Adapts budget options and units to the selected experience category.
 */
Alpine.data('discoveryComposer', (initialRegion = '') => ({
    ...searchPreview(),
    open: false,
    mode: 'search', // 'search' | 'guide'
    query: '',
    step: 1, // 1: experience, 2: category-specific budget, 3: location
    region: initialRegion,
    selectedCategory: '',
    selectedBudget: '',
    selectedLocation: initialRegion,

    categoryOptions: [
        { value: 'cafes', label: 'Cafés & quiet corners', hint: 'Study, work, or slow mornings', icon: 'ph-coffee' },
        { value: 'dining', label: 'Food & dining', hint: 'Local flavors and date spots', icon: 'ph-fork-knife' },
        { value: 'beaches', label: 'Beaches & resorts', hint: 'Day trips and Samal coves', icon: 'ph-waves' },
        { value: 'stays', label: 'Overnight stays', hint: 'Private villas and retreats', icon: 'ph-bed' },
        { value: 'nature', label: 'Nature & highlands', hint: 'Trails, parks, and cool air', icon: 'ph-tree' },
    ],

    get budgetOptions() {
        const map = {
            cafes: [
                { value: '250', label: 'Under ₱250', unit: 'per person' },
                { value: '500', label: 'Under ₱500', unit: 'per person' },
                { value: '', label: 'Flexible budget', unit: 'any price' },
            ],
            dining: [
                { value: '400', label: 'Under ₱400', unit: 'per person' },
                { value: '1000', label: 'Under ₱1,000', unit: 'per person' },
                { value: '', label: 'Flexible budget', unit: 'any price' },
            ],
            beaches: [
                { value: '500', label: 'Under ₱500', unit: 'entrance fee' },
                { value: '1500', label: 'Under ₱1,500', unit: 'day tour' },
                { value: '', label: 'Flexible budget', unit: 'any price' },
            ],
            stays: [
                { value: '2500', label: 'Under ₱2,500', unit: 'per night' },
                { value: '5000', label: 'Under ₱5,000', unit: 'per night' },
                { value: '', label: 'Flexible budget', unit: 'any price' },
            ],
            nature: [
                { value: '500', label: 'Under ₱500', unit: 'entrance fee' },
                { value: '1200', label: 'Under ₱1,200', unit: 'day pass' },
                { value: '', label: 'Flexible budget', unit: 'any price' },
            ],
        };
        return map[this.selectedCategory] || [
            { value: '500', label: 'Under ₱500', unit: 'estimated' },
            { value: '1000', label: 'Under ₱1,000', unit: 'estimated' },
            { value: '', label: 'Flexible budget', unit: 'any price' },
        ];
    },

    locationOptions: [
        { value: '', label: 'Davao & Samal', hint: 'Anywhere in the region' },
        { value: 'davao-city', label: 'Davao City', hint: 'City cafés, dining, highlands' },
        { value: 'samal-island', label: 'Samal Island', hint: 'Beaches, coves, coastal stays' },
    ],

    openPanel() {
        this.open = this.query.trim().length < 2;
        this.previewOpen = !this.open;
    },

    closePanel() {
        this.closePreview();
        this.open = false;
    },

    startGuide() {
        this.mode = 'guide';
        this.step = 1;
        this.open = true;
    },

    pickCategory(value) {
        this.selectedCategory = value;
        this.step = 2;
    },

    pickBudget(value) {
        this.selectedBudget = value;
        this.step = 3;
    },

    pickLocation(value) {
        this.selectedLocation = this.region = value;
        this.submitGuide();
    },

    skipStep() {
        if (this.step < 3) {
            this.step += 1;
        } else {
            this.submitGuide();
        }
    },

    goBack() {
        if (this.step > 1) {
            this.step -= 1;
        } else {
            this.mode = 'search';
        }
    },

    submitGuide() {
        const params = new URLSearchParams();
        if (this.selectedCategory) params.set('cat', this.selectedCategory);
        if (this.selectedBudget) params.set('budget', this.selectedBudget);
        const area = this.selectedLocation || this.region;
        if (area) params.set('area', area);
        window.location.href = `/explore?${params.toString()}`;
    },

    useSuggestion(text) {
        this.query = text;
        const params = new URLSearchParams({ q: text });
        if (this.region) params.set('area', this.region);
        window.location.href = `/explore?${params.toString()}`;
    },
}));

Alpine.data('photoGallery', (images) => ({
    images,
    idx: 0,
    failed: {},
    start: null,

    step(delta) {
        this.idx = (this.idx + delta + images.length) % images.length;
    },

    beginSwipe(event) {
        this.start = images.length > 1 && event.touches.length === 1
            && !event.target.closest('button, input, form, [data-map-place]') ? event.touches[0] : null;
    },

    endSwipe(event) {
        if (!this.start) return;
        const end = event.changedTouches[0];
        const dx = end.clientX - this.start.clientX;
        const dy = end.clientY - this.start.clientY;
        this.start = null;
        if (Math.abs(dx) > 36 && Math.abs(dx) > Math.abs(dy)) {
            this.step(dx < 0 ? 1 : -1);
        }
    },
}));

/**
 * Unified bookmark/save helper (Tab-only shortlist for guests, PostgreSQL API for signed-in users).
 */
Alpine.data('savePlace', (slug, isAuth = false, initialSaved = false) => ({
    saved: initialSaved,
    busy: false,

    tabPlaces() {
        try {
            const list = JSON.parse(sessionStorage.getItem('lakbay_saved_slugs') || '[]');
            return Array.isArray(list) ? list : [];
        } catch {
            return [];
        }
    },

    init() {
        if (!isAuth) this.saved = this.tabPlaces().includes(slug);
    },

    async toggle() {
        if (this.busy) return;
        if (!isAuth) {
            const list = new Set(this.tabPlaces());
            if (this.saved) list.delete(slug);
            else list.add(slug);
            try {
                sessionStorage.setItem('lakbay_saved_slugs', JSON.stringify([...list]));
                this.saved = list.has(slug);
            } catch {
                window.alert('Allow site storage to save places in this tab.');
            }
            return;
        }

        this.busy = true;
        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const res = await fetch(`/api/saved/${encodeURIComponent(slug)}/toggle`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
            });
            if (res.status === 403) {
                window.location.assign('/account');
                return;
            }
            if (res.ok) {
                const data = await res.json();
                this.saved = Boolean(data.saved);
            }
        } finally {
            this.busy = false;
        }
    },
}));

Alpine.start();
