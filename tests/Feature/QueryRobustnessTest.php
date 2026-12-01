<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueryRobustnessTest extends TestCase
{
    use RefreshDatabase;

    public function test_filter_queries_ignore_arrays_and_invalid_dates(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $uris = [
            '/products?q[]=semen',
            '/users?q[]=owner',
            '/stock-movements?q[]=semen',
            '/stock-movements?date_from=abc',
            '/stock-movements?date_to[]=2026-01-31',
            '/stock-movements?product_id[]=1',
            '/stock-movements?jenis[]=in',
            '/damaged-items?q[]=semen',
            '/damaged-items?type[]=rusak',
            '/damaged-items?date_from=abc',
            '/damaged-items?date_to[]=2026-01-31',
            '/reports/sales?date_start[]=2026-01-01',
            '/reports/sales?date_end=abc',
            '/reports/stock-movements?date_start=abc',
            '/reports/stock-movements?date_end[]=2026-01-31',
            '/reports/stock-movements?type[]=in',
            '/reports/stock-movements?product_id[]=1',
            '/reports/deliveries?status[]=pending',
        ];

        foreach ($uris as $uri) {
            $this->actingAs($owner)->get($uri)->assertOk();
        }
    }
}
