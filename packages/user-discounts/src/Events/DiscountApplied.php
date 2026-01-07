<?php

namespace Acme\UserDiscounts\Events;

class DiscountApplied
{
    public int $userId;
    public int $discountId;
    public float $amount;

    public function __construct(int $userId, int $discountId, float $amount)
    {
        $this->userId = $userId;
        $this->discountId = $discountId;
        $this->amount = $amount;
    }
}
