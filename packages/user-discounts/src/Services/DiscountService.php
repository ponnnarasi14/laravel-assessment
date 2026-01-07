<?php

namespace Acme\UserDiscounts\Services;

use Acme\UserDiscounts\Models\Discount;
use Acme\UserDiscounts\Models\UserDiscount;
use Acme\UserDiscounts\Models\DiscountAudit;
use Acme\UserDiscounts\Events\DiscountAssigned;
use Acme\UserDiscounts\Events\DiscountRevoked;
use Acme\UserDiscounts\Events\DiscountApplied;
use Illuminate\Support\Facades\DB;

class DiscountService
{
    /**
     * Assign a discount to a user (idempotent)
     */
    public function assign(int $userId, Discount $discount): UserDiscount
    {
        return DB::transaction(function () use ($userId, $discount) {

            $userDiscount = UserDiscount::firstOrCreate(
                [
                    'user_id'     => $userId,
                    'discount_id' => $discount->id,
                ],
                [
                    'assigned_at' => now(),
                    'usage_cap'  => $discount->usage_cap,
                ]
            );

            DiscountAudit::create([
                'user_id'     => $userId,
                'discount_id' => $discount->id,
                'action'      => 'assigned',
            ]);

            event(new DiscountAssigned($userId, $discount->id));

            return $userDiscount;
        });
    }

    /**
     * Revoke discount from user (idempotent)
     */
    public function revoke(int $userId, Discount $discount): void
    {
        DB::transaction(function () use ($userId, $discount) {

            $userDiscount = UserDiscount::where('user_id', $userId)
                ->where('discount_id', $discount->id)
                ->lockForUpdate()
                ->first();

            if (!$userDiscount || $userDiscount->revoked_at) {
                return; // idempotent
            }

            $userDiscount->update([
                'revoked_at' => now(),
            ]);

            DiscountAudit::create([
                'user_id'     => $userId,
                'discount_id' => $discount->id,
                'action'      => 'revoked',
            ]);

            event(new DiscountRevoked($userId, $discount->id));
        });
    }

    /**
     * Check eligible discounts for a user
     */
    public function eligibleFor(int $userId)
    {
        return UserDiscount::query()
            ->active()
            ->where('user_id', $userId)
            ->whereHas('discount', function ($q) {
                $q->active();
            })
            ->with('discount')
            ->get()
            ->filter(fn ($ud) => $ud->canBeUsed());
    }

    /**
     * Apply discounts deterministically & safely
     */
    public function apply(int $userId, float $amount): float
    {
        return DB::transaction(function () use ($userId, $amount) {

            $discounts = $this->eligibleFor($userId);

            $finalAmount = $amount;

            foreach ($discounts as $userDiscount) {
                $discount = $userDiscount->discount;

                // lock per user-discount to prevent race conditions
                $locked = UserDiscount::where('id', $userDiscount->id)
                    ->lockForUpdate()
                    ->first();

                if (!$locked->canBeUsed()) {
                    continue;
                }

                if ($discount->type === 'percentage') {
                    $deduction = ($finalAmount * $discount->value) / 100;
                } else {
                    $deduction = $discount->value;
                }

                $finalAmount -= $deduction;
                $finalAmount = max($finalAmount, 0);

                $locked->increment('used_count');

                DiscountAudit::create([
                    'user_id'     => $userId,
                    'discount_id' => $discount->id,
                    'action'      => 'applied',
                    'amount'      => $deduction,
                ]);

                event(new DiscountApplied($userId, $discount->id, $deduction));
            }

            return round($finalAmount, 2);
        });
    }
}
