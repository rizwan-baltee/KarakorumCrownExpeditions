<?php

namespace Tests\Feature;

use Tests\TestCase;

class BookingPrivacyTest extends TestCase
{
    public function test_booking_detail_routes_reject_unsigned_id_based_requests(): void
    {
        $this->get('/booking/thankyou/1')->assertForbidden();
        $this->get('/booking/1/download')->assertForbidden();
    }
}
