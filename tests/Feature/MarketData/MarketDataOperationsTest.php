<?php

namespace Tests\Feature\MarketData;

use App\Jobs\RefreshSpusSnapshot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MarketDataOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_verified_configured_operator_can_open_or_submit_data_operations(): void
    {
        $operator = User::factory()->create();
        config(['research.operator_email' => $operator->email]);
        Queue::fake();

        $this->actingAs(User::factory()->create())->get(route('data.index'))->assertForbidden();
        $this->post(route('data.snapshot'))->assertForbidden();
        $this->post(route('data.run'))->assertForbidden();
        $this->post(route('data.refresh'), ['limit' => 10])->assertForbidden();

        $this->actingAs($operator)->get(route('data.index'))->assertInertia(fn (Assert $page) => $page->component('data'));
        $this->post(route('data.snapshot'))->assertRedirect(route('data.index'));
        Queue::assertPushed(RefreshSpusSnapshot::class, 1);
        $this->post(route('data.run'))->assertRedirect(route('dashboard'));
        Queue::assertPushed(RefreshSpusSnapshot::class, fn ($job) => $job->refreshLimit === 10);
        $this->post(route('data.refresh'), ['limit' => 401])->assertSessionHasErrors('limit');
    }
}
