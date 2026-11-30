<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationStatusTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(string $slug): Tenant
    {
        $t = new Tenant(['name' => $slug, 'slug' => $slug, 'active' => true, 'provider' => 'twilio']);
        $t->generateCredentials();
        $t->save();

        return $t;
    }

    private function fallido(Tenant $t): Notification
    {
        return $t->notifications()->create([
            'channel' => 'whatsapp', 'direction' => 'outbound', 'to_address' => '50378845819', 'type' => 'text',
            'provider' => 'twilio', 'status' => 'failed', 'error' => 'Primary compliance profile is not approved.', 'reference' => 'agente:1',
        ]);
    }

    public function test_devuelve_el_estado_y_el_error_del_proveedor(): void
    {
        $t = $this->tenant('botania');
        $n = $this->fallido($t);

        $this->withToken($t->createToken('x')->plainTextToken)->getJson("/api/notification/{$n->id}")
            ->assertOk()->assertJson(['id' => $n->id, 'status' => 'failed', 'error' => 'Primary compliance profile is not approved.', 'referencia' => 'agente:1']);
    }

    public function test_otra_instancia_no_lo_ve(): void
    {
        $n = $this->fallido($this->tenant('botania'));
        $otra = $this->tenant('clinea');

        $this->withToken($otra->createToken('x')->plainTextToken)->getJson("/api/notification/{$n->id}")->assertNotFound();
    }

    public function test_sin_token_no(): void
    {
        $n = $this->fallido($this->tenant('botania'));

        $this->getJson("/api/notification/{$n->id}")->assertUnauthorized();
    }
}
