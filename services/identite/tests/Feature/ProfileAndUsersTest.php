<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class ProfileAndUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_update_saves_name_and_phone_and_publishes_an_event(): void
    {
        $this->actingAsRole('client');

        $this->putJson('/api/profile', ['nom' => 'Salma', 'telephone' => '06 12-34.56 78', 'adresse' => '12 rue des Roses'])
            ->assertOk()->assertJsonPath('profile.phone', '0612345678');

        $this->assertSame(['utilisateur.modifie'], $this->events());
    }

    public function test_a_minor_birth_date_is_refused(): void
    {
        $this->actingAsRole('client');

        $this->putJson('/api/profile', ['nom' => 'Salma', 'date_naissance' => now()->subYears(17)->toDateString()])
            ->assertStatus(422)->assertJsonValidationErrors('date_naissance');
    }

    public function test_profile_is_for_clients_only(): void
    {
        $this->actingAsRole('admin');

        $this->getJson('/api/profile')->assertForbidden();
    }

    public function test_the_image_goes_through_the_media_service(): void
    {
        $this->actingAsRole('client');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->postJson('/api/profile/image', ['image' => UploadedFile::fake()->createWithContent('a.png', $png)])
            ->assertOk()->assertJsonPath('profile.image_url', 'http://localhost:8000/images/avatar-abc.png');

        Http::assertSent(fn ($r) => $r->url() === 'http://medias.test/internal/medias' && $r->hasHeader('X-Service-Token', 'test-token'));
    }

    public function test_deleting_without_orders_removes_the_account(): void
    {
        $user = $this->actingAsRole('client');

        $this->deleteJson('/api/profile', ['password' => self::PASSWORD])->assertOk();

        $this->assertNull(User::find($user->id));
        $this->assertSame(['utilisateur.supprime'], $this->events());
    }

    public function test_deleting_with_past_orders_anonymises_the_account(): void
    {
        $user = $this->actingAsRole('client');
        $this->orders = [$user->id => ['total' => 2, 'en_cours' => 0]];

        $this->deleteJson('/api/profile', ['password' => self::PASSWORD])->assertOk();

        $this->assertSame('Compte supprimé', $user->fresh()->nom);
        $this->assertSame(['utilisateur.anonymise'], $this->events());
    }

    public function test_deleting_is_refused_while_an_order_is_in_progress(): void
    {
        $user = $this->actingAsRole('client');
        $this->orders = [$user->id => ['total' => 1, 'en_cours' => 1]];

        $this->deleteJson('/api/profile', ['password' => self::PASSWORD])->assertStatus(422);

        $this->assertNotNull(User::find($user->id));
    }

    public function test_deleting_fails_closed_when_orders_service_is_down(): void
    {
        $user = $this->actingAsRole('client');
        config(['services.commandes.url' => 'http://panne.test']);
        Http::fake(['panne.test/*' => Http::response('', 500)]);

        $this->deleteJson('/api/profile', ['password' => self::PASSWORD])->assertStatus(503);

        $this->assertNotNull(User::find($user->id));
    }

    public function test_admin_manages_users_but_cannot_delete_a_buyer(): void
    {
        $this->actingAsRole('admin');
        $buyer = $this->user();
        $this->orders = [$buyer->id => ['total' => 3, 'en_cours' => 0]];

        $this->getJson('/api/admin/users')->assertOk()->assertJsonPath('0.orders_count', 3);
        $this->deleteJson("/api/admin/users/{$buyer->id}")->assertStatus(422);
        $this->putJson("/api/admin/users/{$buyer->id}", ['nom' => 'Nouveau nom', 'email' => 'n@test.ma', 'role' => 'admin'])
            ->assertStatus(422)->assertJsonValidationErrors('role');
    }

    public function test_a_client_cannot_reach_admin_routes(): void
    {
        $this->actingAsRole('client');

        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_internal_routes_need_the_service_token(): void
    {
        $user = $this->user('responsable_produits');
        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])->json('token');

        $this->withToken($token)->getJson('/internal/auth/introspect')->assertForbidden();
        $this->withToken($token)->getJson('/internal/auth/introspect', ['X-Service-Token' => 'test-token'])
            ->assertOk()->assertHeader('X-User-Id', (string) $user->id)->assertHeader('X-User-Role', 'responsable_produits');

        $this->getJson("/internal/users/{$user->id}", ['X-Service-Token' => 'faux'])->assertForbidden();
        $this->getJson("/internal/users/{$user->id}", ['X-Service-Token' => 'test-token'])
            ->assertOk()->assertJsonMissingPath('mot_de_passe');
        $this->getJson('/internal/stats', ['X-Service-Token' => 'test-token'])->assertOk()->assertJsonPath('total', 1);
    }

    public function test_introspect_rejects_a_bad_token(): void
    {
        $this->withToken('queen_faux')->getJson('/internal/auth/introspect', ['X-Service-Token' => 'test-token'])->assertUnauthorized();
    }

    public function test_events_are_published_once(): void
    {
        $this->actingAsRole('client');
        $this->putJson('/api/profile', ['nom' => 'Salma'])->assertOk();
        Redis::shouldReceive('xadd')->once()->andReturn('1-0');

        $this->artisan('events:publish --once')->assertSuccessful();
        $this->artisan('events:publish --once')->assertSuccessful();
    }
}
