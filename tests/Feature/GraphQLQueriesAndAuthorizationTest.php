<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\TestCase;

class GraphQLQueriesAndAuthorizationTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    public function test_average_event_price_multiplier_is_aggregated(): void
    {
        Event::factory()->create(['price_multiplier' => 1.2]);
        Event::factory()->create(['price_multiplier' => 1.8]);

        $this->graphQL('{ averageEventPriceMultiplier }')
            ->assertJsonPath('data.averageEventPriceMultiplier', 1.5);
    }

    public function test_event_can_be_found_with_the_raw_sql_title_query(): void
    {
        Event::factory()->create(['title' => 'GraphQL workshop']);
        Event::factory()->create(['title' => 'Laravel workshop']);

        $this->graphQL('query($title: String!) { eventByTitle(title: $title) { title } }', [
            'title' => 'GraphQL workshop',
        ])->assertJsonPath('data.eventByTitle.title', 'GraphQL workshop');
    }

    public function test_only_the_registration_owner_can_permanently_delete_it(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $event = Event::factory()->create();
        $registration = Registration::factory()->create([
            'user_id' => $owner->id,
            'event_id' => $event->id,
        ]);
        $registration->delete();

        $this->actingAs($otherUser)
            ->graphQL('mutation($id: ID!) { forceDeleteRegistration(id: $id) { id } }', [
                'id' => $registration->id,
            ])
            ->assertJsonStructure(['errors']);

        $this->assertDatabaseHas('registrations', ['id' => $registration->id]);

        $this->actingAs($owner)
            ->graphQL('mutation($id: ID!) { forceDeleteRegistration(id: $id) { id } }', [
                'id' => $registration->id,
            ])
            ->assertJsonPath('data.forceDeleteRegistration.id', (string) $registration->id);

        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);
    }
}
