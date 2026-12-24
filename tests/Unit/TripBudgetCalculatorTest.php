<?php

namespace Tests\Unit;

use App\Domains\TripPlanning\Models\Itinerary;
use App\Domains\TripPlanning\Models\ItineraryActivity;
use App\Domains\TripPlanning\Models\ItineraryDay;
use App\Domains\TripPlanning\TripBudgetCalculator;
use PHPUnit\Framework\TestCase;

class TripBudgetCalculatorTest extends TestCase
{
    public function test_exact_centavo_rules_for_entrance_accommodation_group_and_dining(): void
    {
        $calc = new TripBudgetCalculator();

        // Entrance fee: ₱300/person × 4 travelers = ₱1,200 (120000 centavos)
        $entrance = new ItineraryActivity([
            'id' => 1, 'title' => 'Beach Entrance', 'price_unit' => 'entrance_fee',
            'estimated_min_centavos' => 30000, 'estimated_max_centavos' => 30000,
            'cost_source' => 'destination_verified', 'is_manual_override' => false,
        ]);
        $r1 = $calc->calculateActivity($entrance, 4, 2);
        $this->assertSame(120000, $r1['min_centavos']);
        $this->assertSame(120000, $r1['max_centavos']);

        // Accommodation: ₱2,000/room/night × 2 rooms × 2 nights = ₱8,000 (800000 centavos)
        $hotel = new ItineraryActivity([
            'id' => 2, 'title' => 'Resort Stay', 'price_unit' => 'per_night',
            'rooms_count' => 2, 'estimated_min_centavos' => 200000, 'estimated_max_centavos' => 200000,
            'cost_source' => 'destination_verified', 'is_manual_override' => false,
        ]);
        $r2 = $calc->calculateActivity($hotel, 4, 2);
        $this->assertSame(800000, $r2['min_centavos']);

        // Group transport: ₱1,500 per group = ₱1,500 (NEVER multiplied by 4 travelers!)
        $van = new ItineraryActivity([
            'id' => 3, 'title' => 'Van Transfer', 'price_unit' => 'per_group',
            'unit_quantity' => 1, 'estimated_min_centavos' => 150000, 'estimated_max_centavos' => 150000,
            'cost_source' => 'custom', 'is_manual_override' => false,
        ]);
        $r3 = $calc->calculateActivity($van, 4, 2);
        $this->assertSame(150000, $r3['min_centavos']);

        // Dining range: ₱400–₱600/person × 3 travelers = ₱1,200–₱1,800
        $dining = new ItineraryActivity([
            'id' => 4, 'title' => 'Dinner', 'price_unit' => 'per_person',
            'estimated_min_centavos' => 40000, 'estimated_max_centavos' => 60000,
            'cost_source' => 'destination_estimated', 'is_manual_override' => false,
        ]);
        $r4 = $calc->calculateActivity($dining, 3, 2);
        $this->assertSame(120000, $r4['min_centavos']);
        $this->assertSame(180000, $r4['max_centavos']);
    }

    public function test_missing_traveler_count_and_unknown_cost_yield_incomplete_partial_estimate(): void
    {
        $calc = new TripBudgetCalculator();

        $perPerson = new ItineraryActivity([
            'id' => 1, 'title' => 'Café', 'price_unit' => 'per_person',
            'estimated_min_centavos' => 25000, 'estimated_max_centavos' => 25000,
            'cost_source' => 'destination_estimated',
        ]);
        $res = $calc->calculateActivity($perPerson, null, null);
        $this->assertSame('incomplete', $res['status']);
        $this->assertSame(0, $res['min_centavos']);
    }

    public function test_manual_override_is_respected_verbatim(): void
    {
        $calc = new TripBudgetCalculator();
        $act = new ItineraryActivity([
            'id' => 1, 'title' => 'Custom Dinner', 'price_unit' => 'per_person',
            'estimated_min_centavos' => 99900, 'estimated_max_centavos' => 99900,
            'cost_source' => 'user_override', 'is_manual_override' => true,
        ]);
        $res = $calc->calculateActivity($act, 5, 2);
        $this->assertSame(99900, $res['min_centavos']);
    }
}
