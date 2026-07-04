<?php

namespace Tests\Feature\Card;

use App\Models\Card;
use Database\Factories\CardFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for the weighted gacha RNG in App\Models\Card. Uses a large
 * sample size and generous tolerances so the test is not flaky, while still
 * catching a genuinely broken weighting (e.g. uniform distribution instead
 * of weighted, or a rarity never being drawn).
 */
class GachaDrawTest extends TestCase
{
    use RefreshDatabase;

    private function seedOneCardPerRarity(): void
    {
        foreach (array_keys(Card::$rarityConfig) as $rarity) {
            CardFactory::new()->rarity($rarity)->create(['name' => ucfirst($rarity).' Card']);
        }
    }

    public function test_gacha_draw_returns_null_when_no_cards_exist(): void
    {
        $this->assertNull(Card::gachaDraw());
    }

    public function test_gacha_draw_always_returns_a_persisted_card(): void
    {
        $this->seedOneCardPerRarity();

        $card = Card::gachaDraw();

        $this->assertNotNull($card);
        $this->assertDatabaseHas('cards', ['id' => $card->id]);
    }

    public function test_gacha_draw_multiple_returns_exactly_the_requested_count(): void
    {
        $this->seedOneCardPerRarity();

        $results = Card::gachaDrawMultiple(10);

        $this->assertCount(10, $results);
        $results->each(fn ($card) => $this->assertNotNull($card));
    }

    public function test_gacha_draw_multiple_defaults_to_ten_draws(): void
    {
        $this->seedOneCardPerRarity();

        $results = Card::gachaDrawMultiple();

        $this->assertCount(10, $results);
    }

    /**
     * Weighted distribution sanity check: with one card per rarity
     * (weights 60/25/12/3, total 100) and a large sample, the observed
     * share of draws for each rarity should be roughly proportional to its
     * configured weight. Uses a wide tolerance band to avoid flakiness —
     * this is a smoke test for "the weighting mechanism works at all", not
     * a precise statistical test.
     */
    public function test_gacha_draw_distribution_roughly_matches_configured_rarity_weights(): void
    {
        $this->seedOneCardPerRarity();

        $sampleSize = 4000;
        $counts = array_fill_keys(array_keys(Card::$rarityConfig), 0);

        for ($i = 0; $i < $sampleSize; $i++) {
            $card = Card::gachaDraw();
            $counts[$card->rarity]++;
        }

        $totalWeight = array_sum(array_column(Card::$rarityConfig, 'weight'));

        foreach (Card::$rarityConfig as $rarity => $config) {
            $expectedShare = $config['weight'] / $totalWeight;
            $observedShare = $counts[$rarity] / $sampleSize;

            // Generous absolute tolerance (+/- 5 percentage points) — common
            // is ~60%, rare ~25%, epic ~12%, legendary ~3%.
            $this->assertEqualsWithDelta(
                $expectedShare,
                $observedShare,
                0.05,
                "Observed draw share for rarity '{$rarity}' ({$observedShare}) drifted too far from configured weight share ({$expectedShare})."
            );
        }

        // Every rarity should have been drawn at least once — catches a
        // completely broken weighting (e.g. always returning the first or
        // last card) even with the loose tolerance above.
        foreach ($counts as $rarity => $count) {
            $this->assertGreaterThan(0, $count, "Rarity '{$rarity}' was never drawn in {$sampleSize} draws.");
        }
    }

    public function test_gacha_draw_never_selects_a_card_with_zero_weight_when_positive_weight_cards_exist(): void
    {
        CardFactory::new()->create(['rarity' => 'common', 'rarity_weight' => 0]);
        $onlyDrawable = CardFactory::new()->create(['rarity' => 'legendary', 'rarity_weight' => 100]);

        for ($i = 0; $i < 25; $i++) {
            $card = Card::gachaDraw();
            $this->assertSame($onlyDrawable->id, $card->id);
        }
    }
}
