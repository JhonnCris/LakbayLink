<?php

namespace Tests\Unit;

use App\Domains\Recommendation\PreferenceInterpreter;
use PHPUnit\Framework\TestCase;

class PreferenceInterpreterTest extends TestCase
{
    public function test_bisaya_affordability_query_does_not_invent_category_or_hard_budget(): void
    {
        $interpreter = new PreferenceInterpreter();
        $result = $interpreter->interpret('Kanang barato lang sa Samal');

        $this->assertTrue(collect($result['explicit'])->contains(fn ($c) => $c['key'] === 'area' && $c['value'] === 'samal'));
        $this->assertFalse(collect($result['explicit'])->contains(fn ($c) => $c['key'] === 'category'));
        $this->assertFalse(collect($result['explicit'])->contains(fn ($c) => $c['key'] === 'budget'));
        $this->assertTrue(collect($result['soft'])->contains(fn ($c) => $c['key'] === 'affordability'));
        $this->assertNotEmpty($result['suggestions']);
        $this->assertTrue($result['is_ambiguous']);
    }

    public function test_explicit_english_query_extracts_category_location_budget_and_amenity(): void
    {
        $interpreter = new PreferenceInterpreter();
        $result = $interpreter->interpret('Quiet café in Davao with Wi-Fi under ₱500');

        $this->assertTrue(collect($result['explicit'])->contains(fn ($c) => $c['key'] === 'category' && $c['value'] === 'cafes'));
        $this->assertTrue(collect($result['explicit'])->contains(fn ($c) => $c['key'] === 'area' && $c['value'] === 'davao'));
        $this->assertTrue(collect($result['explicit'])->contains(fn ($c) => $c['key'] === 'budget' && $c['value'] === 500));
        $this->assertTrue(collect($result['explicit'])->contains(fn ($c) => $c['key'] === 'amenity' && $c['value'] === 'wifi'));
        $this->assertTrue(collect($result['soft'])->contains(fn ($c) => $c['value'] === 'quiet'));
        $this->assertFalse($result['is_ambiguous']);
    }

    public function test_filipino_and_bisaya_mood_expressions(): void
    {
        $interpreter = new PreferenceInterpreter();

        $date = $interpreter->interpret('Pang-date unta');
        $this->assertTrue(collect($date['soft'])->contains(fn ($c) => $c['value'] === 'romantic'));

        $chill = $interpreter->interpret('Asa nice mag-chill? Kanang dili crowded');
        $this->assertTrue(collect($chill['soft'])->contains(fn ($c) => $c['value'] === 'quiet'));

        $barkada = $interpreter->interpret('Pang-barkada');
        $this->assertTrue(collect($barkada['soft'])->contains(fn ($c) => $c['value'] === 'barkada'));

        $family = $interpreter->interpret('Somewhere suitable for children');
        $this->assertTrue(collect($family['soft'])->contains(fn ($c) => $c['value'] === 'family'));
    }
}
