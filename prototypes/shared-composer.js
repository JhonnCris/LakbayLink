/**
 * LakbayLink Batch 0 Prototype — Deterministic NL Preference Interpreter & Sample Data
 * NOTE: All records below are SAMPLE PROTOTYPE DATA for visual/interaction evaluation only.
 */
window.LAKBAY_SAMPLE_DATA = [
  {
    id: 1,
    name: "Kapeweños Roastery Davao",
    category: "cafes",
    categoryLabel: "Café",
    location: "Obrero, Davao City",
    area: "davao",
    priceMin: 180,
    priceMax: 380,
    priceUnit: "per person",
    atmospheres: ["quiet", "cozy", "study"],
    amenities: ["wifi", "outlets", "aircon"],
    verification: "verified",
    verifiedDate: "Dec 2026",
    hours: "7:00 AM – 10:00 PM",
    distance: "1.4 km from Poblacion",
    summary: "Single-origin Mindanao pour-overs with dedicated quiet study tables and reliable fiber Wi-Fi.",
    image: "./assets/cafe.svg",
    featured: true
  },
  {
    id: 2,
    name: "Huckleberry Southern Kitchen",
    category: "dining",
    categoryLabel: "Dining",
    location: "J. Camus St, Davao City",
    area: "davao",
    priceMin: 450,
    priceMax: 950,
    priceUnit: "per person",
    atmospheres: ["romantic", "intimate", "heritage"],
    amenities: ["aircon", "reservations"],
    verification: "verified",
    verifiedDate: "Dec 2026",
    hours: "11:00 AM – 11:00 PM",
    distance: "0.8 km from Poblacion",
    summary: "Restored 1930s ancestral home serving Southern-inspired plates and craft cocktails.",
    image: "./assets/dining.svg",
    featured: true
  },
  {
    id: 3,
    name: "Pearl Farm Beach Resort",
    category: "beaches",
    categoryLabel: "Beach & Resort",
    location: "Kaputian, Samal Island",
    area: "samal",
    priceMin: 2500,
    priceMax: 12000,
    priceUnit: "day tour / night",
    atmospheres: ["peaceful", "scenic", "family"],
    amenities: ["pool", "beachfront", "boat_transfer"],
    verification: "verified",
    verifiedDate: "Nov 2026",
    hours: "24 hours (Boat 8:00 AM – 5:00 PM)",
    distance: "45 min boat from Davao",
    summary: "Iconic Samal cove resort with white-sand shoreline, stilt villas, and guided marine sanctuary access.",
    image: "./assets/beach.svg",
    featured: true
  },
  {
    id: 4,
    name: "Eden Nature Park & Resort",
    category: "nature",
    categoryLabel: "Nature & Adventure",
    location: "Toril, Davao City",
    area: "davao",
    priceMin: 350,
    priceMax: 1200,
    priceUnit: "entrance / day",
    atmospheres: ["peaceful", "family", "cool_climate"],
    amenities: ["parking", "guided_tours", "dining"],
    verification: "verified",
    verifiedDate: "Dec 2026",
    hours: "8:00 AM – 5:00 PM",
    distance: "28 km from Downtown",
    summary: "80-hectare mountain sanctuary at 3,000 ft elevation with pine trails, organic gardens, and family activities.",
    image: "./assets/nature.svg",
    featured: false
  },
  {
    id: 5,
    name: "Bluejaz Beach Resort",
    category: "beaches",
    categoryLabel: "Beach & Resort",
    location: "Babak, Samal Island",
    area: "samal",
    priceMin: 200,
    priceMax: 450,
    priceUnit: "entrance fee",
    atmospheres: ["family", "barkada", "lively"],
    amenities: ["pool", "cottages", "beachfront"],
    verification: "estimated",
    verifiedDate: "Oct 2026",
    hours: "7:00 AM – 6:00 PM",
    distance: "15 min ferry + 10 min ride",
    summary: "Accessible Samal day-trip resort with waterslides, open cottages, and family-friendly shallow waters.",
    image: "./assets/beach.svg",
    featured: false
  },
  {
    id: 6,
    name: "Tola's Backyard Café",
    category: "cafes",
    categoryLabel: "Café",
    location: "Matina, Davao City",
    area: "davao",
    priceMin: 140,
    priceMax: 320,
    priceUnit: "per person",
    atmospheres: ["quiet", "study", "peaceful"],
    amenities: ["wifi", "outlets"],
    verification: "verified",
    verifiedDate: "Dec 2026",
    hours: "8:00 AM – 9:00 PM",
    distance: "3.2 km from Poblacion",
    summary: "Garden-courtyard café favored by students and remote workers for calm mornings and affordable brews.",
    image: "./assets/cafe.svg",
    featured: false
  },
  {
    id: 7,
    name: "Jack's Ridge Resort & Restaurant",
    category: "dining",
    categoryLabel: "Dining",
    location: "Shrine Hills, Davao City",
    area: "davao",
    priceMin: 300,
    priceMax: 750,
    priceUnit: "per person",
    atmospheres: ["scenic", "barkada", "family"],
    amenities: ["parking", "outdoor_seating"],
    verification: "verified",
    verifiedDate: "Nov 2026",
    hours: "10:00 AM – 10:00 PM",
    distance: "4.5 km from Poblacion",
    summary: "Hilltop dining terrace overlooking Davao Gulf with Mindanao grilled classics and sunset views.",
    image: "./assets/dining.svg",
    featured: false
  },
  {
    id: 8,
    name: "Villa Amparo Garden Beach",
    category: "stays",
    categoryLabel: "Staycation",
    location: "Peñaplata, Samal Island",
    area: "samal",
    priceMin: 1800,
    priceMax: 4200,
    priceUnit: "per night",
    atmospheres: ["peaceful", "quiet", "family"],
    amenities: ["pool", "beachfront", "kitchen"],
    verification: "verified",
    verifiedDate: "Dec 2026",
    hours: "Check-in 2:00 PM",
    distance: "25 min from Babak Wharf",
    summary: "Intimate coastal cottages with private garden paths, pool access, and calm beachfront mornings.",
    image: "./assets/stay.svg",
    featured: false
  }
];

/**
 * Deterministic EN / Filipino / Bisaya NL preference parser (zero AI API)
 */
window.interpretLakbayQuery = function (rawQuery) {
  const q = (rawQuery || "").toLowerCase();
  const chips = [];

  // Category detection
  if (/(caf[eé]|coffee|kape|study|mag-study|work)/i.test(q)) {
    chips.push({ key: "category", value: "cafes", label: "Category: Cafés" });
  } else if (/(beach|resort|dagat|samal|swim|cottage)/i.test(q)) {
    chips.push({ key: "category", value: "beaches", label: "Category: Beaches & Resorts" });
  } else if (/(stay|staycation|hotel|villa|overnight|pool)/i.test(q)) {
    chips.push({ key: "category", value: "stays", label: "Category: Staycations" });
  } else if (/(nature|mountain|hike|park|eden|adventure|bukid)/i.test(q)) {
    chips.push({ key: "category", value: "nature", label: "Category: Nature & Adventure" });
  } else if (/(restaurant|food|eat|dining|kaon|dinner|lunch|date)/i.test(q)) {
    chips.push({ key: "category", value: "dining", label: "Category: Dining" });
  }

  // Location detection
  if (/(samal|igacos|babak|kaputian)/i.test(q)) {
    chips.push({ key: "area", value: "samal", label: "Location: Samal Island" });
  } else if (/(davao|downtown|poblacion|obrero|matina|toril)/i.test(q)) {
    chips.push({ key: "area", value: "davao", label: "Location: Davao City" });
  }

  // Budget extraction (PHP numbers or Bisaya/EN/FIL budget words)
  const budgetMatch = q.match(/(?:under|below|max|<=|₱|php|budget)\s*₱?\s*(\d{2,5})/i);
  if (budgetMatch) {
    const amount = parseInt(budgetMatch[1], 10);
    chips.push({ key: "budget", value: amount, label: `Budget: ≤ ₱${amount.toLocaleString()}` });
  } else if (/(barato|affordable|cheap|budget|tipid|mura)/i.test(q)) {
    chips.push({ key: "budget", value: 500, label: "Budget: Affordable (≤ ₱500)" });
  }

  // Atmosphere detection (including EN/FIL/BIS)
  if (/(quiet|peaceful|calm|chill|dili crowded|not crowded|hilom|relax|study)/i.test(q)) {
    chips.push({ key: "atmosphere", value: "quiet", label: "Vibe: Quiet & Peaceful" });
  } else if (/(romantic|pang-date|date|intimate)/i.test(q)) {
    chips.push({ key: "atmosphere", value: "romantic", label: "Vibe: Romantic" });
  } else if (/(family|children|kids|pamilya)/i.test(q)) {
    chips.push({ key: "atmosphere", value: "family", label: "Vibe: Family-friendly" });
  } else if (/(barkada|friends|group)/i.test(q)) {
    chips.push({ key: "atmosphere", value: "barkada", label: "Vibe: Group / Barkada" });
  }

  // Amenity detection
  if (/(wi-?fi|internet)/i.test(q)) {
    chips.push({ key: "amenity", value: "wifi", label: "Amenity: Wi-Fi (Mandatory)" });
  }
  if (/(outlet|socket|plug)/i.test(q)) {
    chips.push({ key: "amenity", value: "outlets", label: "Amenity: Power Outlets" });
  }
  if (/(pool|swimming pool)/i.test(q)) {
    chips.push({ key: "amenity", value: "pool", label: "Amenity: Swimming Pool" });
  }

  return chips;
};

/**
 * Deterministic weighted ranker + hard constraint filter
 */
window.rankLakbayDestinations = function (chips) {
  const data = window.LAKBAY_SAMPLE_DATA;
  const categoryChip = chips.find(c => c.key === "category");
  const areaChip = chips.find(c => c.key === "area");
  const budgetChip = chips.find(c => c.key === "budget");
  const vibeChip = chips.find(c => c.key === "atmosphere");
  const amenityChips = chips.filter(c => c.key === "amenity");

  const filtered = data.filter(item => {
    if (categoryChip && item.category !== categoryChip.value) return false;
    if (areaChip && item.area !== areaChip.value) return false;
    if (budgetChip && item.priceMin > budgetChip.value) return false;
    for (const am of amenityChips) {
      if (!item.amenities.includes(am.value)) return false;
    }
    return true;
  });

  return filtered.map(item => {
    const reasons = [];
    let score = 0;

    if (budgetChip) {
      if (item.priceMax <= budgetChip.value) {
        score += 25;
        reasons.push(`within ₱${budgetChip.value.toLocaleString()} budget`);
      } else {
        score += 15;
        reasons.push(`options starting at ₱${item.priceMin.toLocaleString()}`);
      }
    }
    if (categoryChip && item.category === categoryChip.value) {
      score += 25;
      reasons.push(item.categoryLabel.toLowerCase());
    }
    if (vibeChip) {
      if (item.atmospheres.includes(vibeChip.value)) {
        score += 20;
        reasons.push(vibeChip.value === "quiet" ? "quiet atmosphere" : `${vibeChip.value} setting`);
      }
    }
    if (areaChip && item.area === areaChip.value) {
      score += 15;
      reasons.push(`in ${item.area === "samal" ? "Samal Island" : "Davao City"}`);
    }
    if (item.verification === "verified") {
      score += 10;
    }
    if (amenityChips.length > 0) {
      score += 5;
      reasons.push(`confirmed ${amenityChips.map(a => a.value.toUpperCase()).join(", ")}`);
    }

    const explanation = reasons.length > 0
      ? "Matches: " + reasons.slice(0, 3).join(" · ")
      : `Verified ${item.categoryLabel.toLowerCase()} in ${item.location}`;

    return { ...item, score, explanation };
  }).sort((a, b) => b.score - a.score);
};
