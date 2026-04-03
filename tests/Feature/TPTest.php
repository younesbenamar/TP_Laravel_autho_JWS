<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;

class TPTest extends TestCase
{
    use RefreshDatabase;

    public function test_scenario_1_unauthenticated_wallet_access()
    {
        // Scenario 1 — Accès sans token Appelez GET /api/wallet sans header Authorization. Réponse attendue : 401.
        $response = $this->getJson('/api/wallet');
        $response->assertStatus(401);
    }

    public function test_scenario_2_register_and_login_and_me()
    {
        // Scénario 2 — Inscription et connexion Inscrivez un utilisateur, connectez-vous et récupérez le token JWT.
        // Vérifiez que GET /api/auth/me retourne bien ses informations.
        $this->postJson('/api/auth/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'secret123'
        ])->assertStatus(201);

        $responseLogin = $this->postJson('/api/auth/login', [
            'email' => 'john@example.com',
            'password' => 'secret123'
        ]);
        $responseLogin->assertStatus(200);
        
        $token = $responseLogin->json('access_token');

        $meResponse = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/auth/me');
        $meResponse->assertStatus(200);
        $meResponse->assertJsonFragment(['email' => 'john@example.com']);
    }

    public function test_scenario_3_consultation_du_solde()
    {
        // Scénario 3 — Consultation du solde Appelez GET /api/wallet avec le token. Vérifiez que le solde initial est 0.
        $user = User::factory()->create(['solde' => 0]);
        $token = auth('api')->login($user);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/wallet');
        $response->assertStatus(200);
        $response->assertJsonFragment(['solde' => 0]);
    }

    public function test_scenario_4_depense_invalide()
    {
        // Scénario 4 — Dépense invalide
        // montant = 5 -> 422
        // montant = 50 -> 422 (solde insuffisant)
        $user = User::factory()->create(['solde' => 0]);
        $token = auth('api')->login($user);

        $response1 = $this->withHeader('Authorization', 'Bearer ' . $token)
             ->postJson('/api/wallet/spend', ['montant' => 5]);
        $response1->assertStatus(422);

        $response2 = $this->withHeader('Authorization', 'Bearer ' . $token)
             ->postJson('/api/wallet/spend', ['montant' => 50]);
        $response2->assertStatus(422);
    }

    public function test_scenario_5_credit_par_admin()
    {
        // Scénario 5 — Crédit par l'admin
        $user = User::factory()->create(['solde' => 0]);
        $admin = User::factory()->create(['role' => 'admin']);
        $token = auth('api')->login($admin);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
             ->postJson('/api/admin/wallet/' . $user->id . '/credit', ['montant' => 100]);
        
        $response->assertStatus(200);
        $this->assertEquals(100, $user->fresh()->solde);
    }

    public function test_scenario_6_depense_valide()
    {
        // Scénario 6 — Dépense valide (with montant 30, solde initial 100, wait user solde should be 70)
        $user = User::factory()->create(['solde' => 100]);
        $token = auth('api')->login($user);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
             ->postJson('/api/wallet/spend', ['montant' => 30]);

        $response->assertStatus(200);
        $this->assertEquals(70, $user->fresh()->solde);
    }

    public function test_scenario_7_debit_admin_au_dela_du_solde()
    {
        // Scénario 7 — Débit admin au-delà du solde
        $user = User::factory()->create(['solde' => 100]);
        $admin = User::factory()->create(['role' => 'admin']);
        $token = auth('api')->login($admin);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
             ->postJson('/api/admin/wallet/' . $user->id . '/debit', ['montant' => 200]);

        $response->assertStatus(422);
    }

    public function test_scenario_8_acces_admin_refuse_a_un_user()
    {
        // Scénario 8 — Accès admin refusé à un user
        $user = User::factory()->create(['solde' => 100]);
        $userTarget = User::factory()->create(['solde' => 100]);
        $token = auth('api')->login($user);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
             ->postJson('/api/admin/wallet/' . $userTarget->id . '/credit', ['montant' => 100]);

        $response->assertStatus(403);
    }
}
