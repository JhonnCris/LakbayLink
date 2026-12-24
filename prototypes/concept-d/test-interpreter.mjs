import assert from "node:assert/strict";
import { createRequire } from "node:module";

const require = createRequire(import.meta.url);
const { interpretQuery, rankDestinations } = require("./lakbay-engine.js");

// 1. Bisaya ambiguous affordability query: "Kanang barato lang sa Samal"
{
  const intent = interpretQuery("Kanang barato lang sa Samal");
  assert.equal(intent.explicit.some(c => c.key === "area" && c.value === "samal"), true, "Should detect Samal Island");
  assert.equal(intent.explicit.some(c => c.key === "category"), false, "Must NOT invent a category for 'Kanang barato lang sa Samal'");
  assert.equal(intent.explicit.some(c => c.key === "budget"), false, "Must NOT invent a hard ₱500 cap");
  assert.equal(intent.soft.some(c => c.key === "affordability"), true, "Should record soft affordability preference");
  assert.equal(intent.suggestions.length > 0, true, "Should offer suggested refinements");

  const results = rankDestinations(intent);
  assert.equal(results.every(r => r.area === "samal"), true, "All results must be in Samal Island");
  assert.equal(results.some(r => r.category === "dining"), true, "Should include affordable Samal dining, not just beaches");
  assert.equal(results[0].priceMin <= 200, true, "Affordable options should rank first");
}

// 2. English explicit multi-constraint query
{
  const intent = interpretQuery("Quiet café in Davao with Wi-Fi under ₱500");
  assert.equal(intent.explicit.some(c => c.key === "category" && c.value === "cafes"), true);
  assert.equal(intent.explicit.some(c => c.key === "area" && c.value === "davao"), true);
  assert.equal(intent.explicit.some(c => c.key === "budget" && c.value === 500), true);
  assert.equal(intent.explicit.some(c => c.key === "amenity" && c.value === "wifi"), true);

  const results = rankDestinations(intent);
  assert.equal(results.length >= 2, true);
  assert.equal(results.every(r => r.category === "cafes" && r.amenities.includes("wifi") && r.priceMin <= 500), true);
}

// 3. Bisaya / Filipino expressions
{
  const dateIntent = interpretQuery("Pang-date unta");
  assert.equal(dateIntent.soft.some(c => c.value === "romantic"), true);
  assert.equal(dateIntent.explicit.some(c => c.key === "category"), false);

  const chillIntent = interpretQuery("Asa nice mag-chill? Kanang dili crowded");
  assert.equal(chillIntent.soft.some(c => c.value === "quiet"), true);

  const barkadaIntent = interpretQuery("Pang-barkada");
  assert.equal(barkadaIntent.soft.some(c => c.value === "barkada"), true);

  const familyIntent = interpretQuery("Somewhere suitable for children");
  assert.equal(familyIntent.soft.some(c => c.value === "family"), true);
}

console.log("All Concept D preference interpretation regression tests passed (6/6).");
