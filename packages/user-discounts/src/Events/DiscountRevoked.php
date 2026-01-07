<?php

namespace Acme\UserDiscounts\Events;

class DiscountRevoked
{
    public int $userId;
    public int $discountId;

    public function __construct(int $userId, int $discountId)
    {
        $this->userId = $userId;
        $this->discountId = $discountId;
    }
}
