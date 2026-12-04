<?php

namespace App\Services\Payments;

use RuntimeException;

class XenditUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Payment provider unavailable or response requires reconciliation.');
    }
}
