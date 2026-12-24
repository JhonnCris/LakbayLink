/**
 * LakbayLink Concept D — Preference Interpretation & Recommendation Engine
 * NOTE: Sample records + licensed illustrative travel photography for Batch 0 evaluation only.
 */
(function (root) {
  const SAMPLE_DESTINATIONS = [
    {
      id: "kapewenos-roastery",
      name: "Kapeweños Roastery",
      category: "cafes",
      categoryLabel: "Café",
      location: "Obrero, Davao City",
      area: "davao",
      priceMin: 180,
      priceMax: 380,
      priceUnit: "per person",
      atmospheres: ["quiet", "cozy", "study"],
      amenities: ["wifi", "outlets", "aircon"],
      hours: "7:00 AM – 10:00 PM",
      distance: "1.4 km from Poblacion",
      lat: 7.0842,
      lng: 125.6131,
      summary: "Single-origin Mindanao pour-overs with dedicated quiet study tables and reliable fiber Wi-Fi.",
      image: "./photos/cafe-interior.jpg",
      gallery: ["./photos/cafe-interior.jpg", "./photos/study-cafe.jpg"],
      policies: ["Power outlets at wall booths", "No time limit on weekdays"],
      transport: "10-minute ride from Poblacion via J.P. Laurel Ave.",
      provenance: "Sample Prototype Record · Illustrative Photo"
    },
    {
      id: "huckleberry-kitchen",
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
      hours: "11:00 AM – 11:00 PM",
      distance: "0.8 km from Poblacion",
      lat: 7.0684,
      lng: 125.6052,
      summary: "Restored 1930s ancestral home serving Southern-inspired plates and craft cocktails in an intimate setting.",
      image: "./photos/dining-evening.jpg",
      gallery: ["./photos/dining-evening.jpg", "./photos/local-flavors.jpg"],
      policies: ["Dinner reservations recommended", "Smart casual dress"],
      transport: "Walking distance from People's Park, Downtown Davao.",
      provenance: "Sample Prototype Record · Illustrative Photo"
    },
    {
      id: "pearl-farm-samal",
      name: "Pearl Farm Beach Resort",
      category: "beaches",
      categoryLabel: "Beach & Resort",
      location: "Kaputian, Samal Island",
      area: "samal",
      priceMin: 2500,
      priceMax: 12000,
      priceUnit: "day tour / night",
      atmospheres: ["peaceful", "scenic", "family", "romantic"],
      amenities: ["pool", "beachfront", "boat_transfer"],
      hours: "24 hours (Boat 8:00 AM – 5:00 PM)",
      distance: "45 min boat from Davao",
      lat: 6.9765,
      lng: 125.7069,
      summary: "Iconic Samal cove resort with white-sand shoreline, stilt villas, and guided marine sanctuary access.",
      image: "./photos/samal-coast.jpg",
      gallery: ["./photos/samal-coast.jpg", "./photos/coastal-stay.jpg"],
      policies: ["Advance boat reservation required", "Day-tour slots subject to capacity"],
      transport: "Private resort boat from Marina Wharf, Lanang (45 minutes).",
      provenance: "Sample Prototype Record · Illustrative Photo"
    },
    {
      id: "eden-nature-park",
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
      hours: "8:00 AM – 5:00 PM",
      distance: "28 km from Downtown",
      lat: 7.0315,
      lng: 125.4328,
      summary: "80-hectare mountain sanctuary at 3,000 ft elevation with pine trails, organic gardens, and family activities.",
      image: "./photos/highland-nature.jpg",
      gallery: ["./photos/highland-nature.jpg", "./photos/local-flavors.jpg"],
      policies: ["Outside food restricted in dining pavilions", "Guided shuttle available"],
      transport: "45-minute drive south via McArthur Highway and Eden Road.",
      provenance: "Sample Prototype Record · Illustrative Photo"
    },
    {
      id: "bluejaz-samal",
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
      hours: "7:00 AM – 6:00 PM",
      distance: "15 min ferry + 10 min ride",
      lat: 7.1244,
      lng: 125.6725,
      summary: "Accessible Samal day-trip resort with waterslides, open cottages, and family-friendly shallow waters.",
      image: "./photos/beach-daytrip.jpg",
      gallery: ["./photos/beach-daytrip.jpg", "./photos/samal-coast.jpg"],
      policies: ["Day-trip cottages available on arrival", "Corkage applies for select items"],
      transport: "15-minute barge from Sasa Wharf to Babak, then 10-minute tricycle.",
      provenance: "Sample Prototype Record · Illustrative Photo"
    },
    {
      id: "tolas-cafe",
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
      hours: "8:00 AM – 9:00 PM",
      distance: "3.2 km from Poblacion",
      lat: 7.0568,
      lng: 125.5887,
      summary: "Garden-courtyard café favored by students and remote workers for calm mornings and affordable brews.",
      image: "./photos/study-cafe.jpg",
      gallery: ["./photos/study-cafe.jpg", "./photos/cafe-interior.jpg"],
      policies: ["Indoor quiet zone available", "Free Wi-Fi voucher per order"],
      transport: "12-minute jeepney or ride-hailing from Downtown Davao.",
      provenance: "Sample Prototype Record · Illustrative Photo"
    },
    {
      id: "jacks-ridge",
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
      hours: "10:00 AM – 10:00 PM",
      distance: "4.5 km from Poblacion",
      lat: 7.0598,
      lng: 125.5801,
      summary: "Hilltop dining terrace overlooking Davao Gulf with Mindanao grilled classics and sunset views.",
      image: "./photos/local-flavors.jpg",
      gallery: ["./photos/local-flavors.jpg", "./photos/dining-evening.jpg"],
      policies: ["Outdoor terrace seating first-come", "Group tables available"],
      transport: "15-minute drive up Shrine Hills Road from Matina.",
      provenance: "Sample Prototype Record · Illustrative Photo"
    },
    {
      id: "villa-amparo-samal",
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
      hours: "Check-in 2:00 PM · Check-out 12:00 PM",
      distance: "25 min from Babak Wharf",
      lat: 7.0631,
      lng: 125.7145,
      summary: "Intimate coastal cottages with private garden paths, pool access, and calm beachfront mornings.",
      image: "./photos/coastal-stay.jpg",
      gallery: ["./photos/coastal-stay.jpg", "./photos/samal-coast.jpg"],
      policies: ["Breakfast included for overnight guests", "Quiet hours after 10:00 PM"],
      transport: "25-minute van or tricycle from Babak Wharf.",
      provenance: "Sample Prototype Record · Illustrative Photo"
    },
    {
      id: "samal-seaside-eatery",
      name: "Babak Pier Seafood Grill",
      category: "dining",
      categoryLabel: "Dining",
      location: "Babak, Samal Island",
      area: "samal",
      priceMin: 180,
      priceMax: 420,
      priceUnit: "per person",
      atmospheres: ["casual", "barkada", "family"],
      amenities: ["outdoor_seating"],
      hours: "9:00 AM – 8:30 PM",
      distance: "5 min from Babak Wharf",
      lat: 7.1292,
      lng: 125.6761,
      summary: "Open-air coastal eatery near Babak port serving fresh grilled fish, kinilaw, and budget-friendly meals.",
      image: "./photos/local-flavors.jpg",
      gallery: ["./photos/local-flavors.jpg"],
      policies: ["Cash & GCash accepted"],
      transport: "5-minute walk or tricycle from Babak Ferry Terminal.",
      provenance: "Sample Prototype Record · Illustrative Photo"
    }
  ];

  /**
   * Deterministic EN / Filipino / Bisaya Preference Interpreter
   * Strictly separates: explicit requirements, soft preferences, and suggested refinements.
   * Never invents unstated categories or hard budget caps from vague terms like "barato".
   */
  function interpretQuery(rawQuery) {
    const q = (rawQuery || "").trim().toLowerCase();
    const explicit = [];
    const soft = [];
    const suggestions = [];

    if (!q) {
      return { rawQuery: "", explicit, soft, suggestions, isAmbiguous: false };
    }

    // 1. Explicit Category (only when clearly named)
    if (/(caf[eé]|coffee|kape)/i.test(q)) {
      explicit.push({ key: "category", value: "cafes", label: "Cafés", kind: "explicit" });
    } else if (/(beach|resort|dagat)/i.test(q)) {
      explicit.push({ key: "category", value: "beaches", label: "Beaches & Resorts", kind: "explicit" });
    } else if (/(staycation|hotel|villa|overnight)/i.test(q)) {
      explicit.push({ key: "category", value: "stays", label: "Stays", kind: "explicit" });
    } else if (/(nature|mountain|hike|park|eden|bukid)/i.test(q)) {
      explicit.push({ key: "category", value: "nature", label: "Nature", kind: "explicit" });
    } else if (/(restaurant|dinner|lunch|eat|kaon|food|dining)/i.test(q)) {
      explicit.push({ key: "category", value: "dining", label: "Dining", kind: "explicit" });
    }

    // 2. Explicit Location
    if (/(samal|igacos|babak|kaputian|peñaplata)/i.test(q)) {
      explicit.push({ key: "area", value: "samal", label: "Samal Island", kind: "explicit" });
    } else if (/(davao|downtown|poblacion|obrero|matina|toril)/i.test(q)) {
      explicit.push({ key: "area", value: "davao", label: "Davao City", kind: "explicit" });
    }

    // 3. Explicit Numeric Budget vs. Soft Affordability
    const budgetMatch = q.match(/(?:under|below|max|<=|₱|php|budget)\s*₱?\s*(\d{2,5})/i);
    if (budgetMatch) {
      const amount = parseInt(budgetMatch[1], 10);
      explicit.push({ key: "budget", value: amount, label: `Under ₱${amount.toLocaleString()}`, kind: "explicit" });
    } else if (/(barato|affordable|cheap|tipid|mura|budget-friendly)/i.test(q)) {
      // Soft preference ONLY — never invent ₱500 as a hard cutoff!
      soft.push({ key: "affordability", value: "affordable", label: "Affordable options", kind: "soft" });
      suggestions.push({ key: "budget", value: 500, label: "Try under ₱500" });
    }

    // 4. Soft Atmosphere & Social Context (EN / FIL / BIS)
    if (/(quiet|peaceful|calm|chill|dili crowded|not crowded|hilom|relax|study|mag-study)/i.test(q)) {
      soft.push({ key: "atmosphere", value: "quiet", label: "Quiet & uncrowded", kind: "soft" });
    }
    if (/(romantic|pang-date|date)/i.test(q)) {
      soft.push({ key: "atmosphere", value: "romantic", label: "Good for two / date", kind: "soft" });
    }
    if (/(family|children|kids|pamilya)/i.test(q)) {
      soft.push({ key: "atmosphere", value: "family", label: "Family-friendly", kind: "soft" });
    }
    if (/(barkada|friends|group)/i.test(q)) {
      soft.push({ key: "atmosphere", value: "barkada", label: "Great for groups", kind: "soft" });
    }

    // 5. Explicit Amenities
    if (/(wi-?fi|internet)/i.test(q)) {
      explicit.push({ key: "amenity", value: "wifi", label: "Has Wi-Fi", kind: "explicit" });
    }
    if (/(outlet|socket|plug)/i.test(q)) {
      explicit.push({ key: "amenity", value: "outlets", label: "Power outlets", kind: "explicit" });
    }
    if (/(pool|swimming pool)/i.test(q)) {
      explicit.push({ key: "amenity", value: "pool", label: "Swimming pool", kind: "explicit" });
    }

    // 6. Contextual Suggested Refinements when category is unspecified
    const hasCategory = explicit.some(c => c.key === "category");
    if (!hasCategory) {
      if (explicit.some(c => c.key === "area" && c.value === "samal")) {
        suggestions.push(
          { key: "category", value: "beaches", label: "Beaches & Resorts" },
          { key: "category", value: "dining", label: "Local Dining" },
          { key: "category", value: "stays", label: "Overnight Stays" }
        );
      } else if (soft.some(c => c.value === "quiet")) {
        suggestions.push(
          { key: "category", value: "cafes", label: "Quiet Cafés" },
          { key: "category", value: "nature", label: "Peaceful Nature" }
        );
      } else if (soft.some(c => c.value === "romantic")) {
        suggestions.push(
          { key: "category", value: "dining", label: "Romantic Dining" },
          { key: "category", value: "stays", label: "Intimate Stays" }
        );
      }
    }

    return {
      rawQuery,
      explicit,
      soft,
      suggestions,
      isAmbiguous: !hasCategory && (explicit.length > 0 || soft.length > 0)
    };
  }

  /**
   * Weighted Recommendation Scorer (25/25/20/15/10/5 normalized across specified criteria)
   * Explicit items filter strictly; soft preferences boost rank without hiding alternatives.
   */
  function rankDestinations(intent) {
    const explicit = intent.explicit || [];
    const soft = intent.soft || [];

    const catReq = explicit.find(c => c.key === "category");
    const areaReq = explicit.find(c => c.key === "area");
    const budgetReq = explicit.find(c => c.key === "budget");
    const amenityReqs = explicit.filter(c => c.key === "amenity");

    const filtered = SAMPLE_DESTINATIONS.filter(item => {
      if (catReq && item.category !== catReq.value) return false;
      if (areaReq && item.area !== areaReq.value) return false;
      if (budgetReq && item.priceMin > budgetReq.value) return false;
      for (const am of amenityReqs) {
        if (!item.amenities.includes(am.value)) return false;
      }
      return true;
    });

    const wantAffordable = soft.some(c => c.key === "affordability");
    const vibePrefs = soft.filter(c => c.key === "atmosphere").map(c => c.value);

    return filtered.map(item => {
      let score = 0;
      const reasons = [];

      if (budgetReq) {
        score += item.priceMax <= budgetReq.value ? 25 : 15;
        reasons.push(item.priceMax <= budgetReq.value
          ? `within your ₱${budgetReq.value.toLocaleString()} budget`
          : `options starting at ₱${item.priceMin.toLocaleString()}`);
      } else if (wantAffordable) {
        if (item.priceMin <= 300) { score += 25; reasons.push("budget-friendly pricing"); }
        else if (item.priceMin <= 600) { score += 16; reasons.push("moderate pricing"); }
        else { score += 5; }
      }

      if (catReq) {
        score += 25;
        reasons.push(item.categoryLabel.toLowerCase());
      }

      if (vibePrefs.length > 0) {
        const matchedVibe = vibePrefs.find(v => item.atmospheres.includes(v));
        if (matchedVibe) {
          score += 20;
          const labelMap = {
            quiet: "quiet, relaxed atmosphere",
            romantic: "intimate setting for two",
            family: "family-friendly environment",
            barkada: "great for groups"
          };
          reasons.push(labelMap[matchedVibe] || matchedVibe);
        }
      }

      if (areaReq) {
        score += 15;
        reasons.push(item.area === "samal" ? "in Samal Island" : "in Davao City");
      }

      if (amenityReqs.length > 0) {
        score += 5;
        reasons.push(`has ${amenityReqs.map(a => a.value === "wifi" ? "Wi-Fi" : a.value).join(", ")}`);
      }

      const explanation = reasons.length > 0
        ? "Good fit: " + reasons.slice(0, 3).join(", ") + "."
        : `${item.categoryLabel} in ${item.location}.`;

      return { ...item, score, explanation };
    }).sort((a, b) => b.score - a.score || a.priceMin - b.priceMin);
  }

  const api = { SAMPLE_DESTINATIONS, interpretQuery, rankDestinations };
  if (typeof module !== "undefined" && module.exports) {
    module.exports = api;
  } else {
    root.LakbayEngine = api;
  }
})(typeof window !== "undefined" ? window : globalThis);
