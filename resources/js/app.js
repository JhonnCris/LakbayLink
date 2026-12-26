import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('submit', event => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
});

/**
 * Progressive, one-decision-at-a-time Discovery Composer (max 3 decisions).
 * Adapts budget options and units to the selected experience category.
 */
Alpine.data('discoveryComposer', (initialRegion = '') => ({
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
        { value: 'davao', label: 'Davao City', hint: 'City cafés, dining, highlands' },
        { value: 'samal', label: 'Samal Island', hint: 'Beaches, coves, coastal stays' },
    ],

    openPanel() {
        this.open = true;
    },

    closePanel() {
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
        this.selectedLocation = value;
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

/**
 * Unified bookmark/save helper (localStorage for guests, PostgreSQL API for signed-in users).
 */
Alpine.data('savePlace', (slug, isAuth = false, initialSaved = false) => ({
    saved: initialSaved,
    busy: false,

    init() {
        if (!isAuth) {
            const list = JSON.parse(localStorage.getItem('lakbay_saved_slugs') || '[]');
            this.saved = list.includes(slug);
        }
    },

    async toggle() {
        if (this.busy) return;
        if (!isAuth) {
            const list = JSON.parse(localStorage.getItem('lakbay_saved_slugs') || '[]');
            const idx = list.indexOf(slug);
            if (idx >= 0) {
                list.splice(idx, 1);
                this.saved = false;
            } else {
                list.push(slug);
                this.saved = true;
            }
            localStorage.setItem('lakbay_saved_slugs', JSON.stringify(list));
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
