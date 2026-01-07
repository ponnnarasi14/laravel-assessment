<?php

namespace Acme\UserDiscounts\Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Acme\UserDiscounts\Models\Discount;
use Acme\UserDiscounts\Services\DiscountService;
use App\Models\User;

class DiscountServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_discount_usage_cap_is_enforced()
    {
        $user = User::factory()->create();

        $discount = Discount::create([
            'code'       => 'TEST10',
            'name'       => '10% Off',
            'type'       => 'percentage',
            'value'      => 10,
            'usage_cap'  => 1,
            'is_active'  => true,
        ]);

        $service = app(DiscountService::class);

        // Assign discount
        $service->assign($user->id, $discount);

        // First apply → allowed
        $amount1 = $service->apply($user->id, 100);
        $this->assertEquals(90, $amount1);

        // Second apply → cap reached, no discount
        $amount2 = $service->apply($user->id, 100);
        $this->assertEquals(100, $amount2);
    }
}
