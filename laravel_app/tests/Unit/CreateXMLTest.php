<?php

namespace Tests\Unit;

use App\Http\Controllers\CustomerReturnController;
use PHPUnit\Framework\TestCase;

class CreateXMLTest extends TestCase
{
    /**
     * A basic unit test example.
     *
     * @return void
     */
    public function test_create_xml_order()
    {
        $order = new CustomerReturnController();
         $xml = $order->CreateTest();
        $this->assertTrue(true);
    }
}
