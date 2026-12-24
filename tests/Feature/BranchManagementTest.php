<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Client;
use App\Models\Sale;
use App\Models\Service;
use App\Models\Target;
use App\Models\TargetParticipant;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use RefreshDatabase;

    private string $demoPassword = 'Demo@Branch2026!';

    protected function setUp(): void
    {
        parent::setUp();
        putenv('DEMO_USER_PASSWORD=' . $this->demoPassword);
        $_ENV['DEMO_USER_PASSWORD'] = $this->demoPassword;
        $_SERVER['DEMO_USER_PASSWORD'] = $this->demoPassword;
        $this->seed(DemoSeeder::class);
    }

    private function tokenFor(string $email): string
    {
        return $this->postJson('/api/login', [
            'email' => $email,
            'password' => $this->demoPassword,
        ])->assertOk()->json('token');
    }

    private function auth(string $email): array
    {
        // Switching users inside one test: drop cached guards first.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer ' . $this->tokenFor($email)];
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/profile')->assertUnauthorized();
        $this->getJson('/api/sales')->assertUnauthorized();
        $this->getJson('/api/owner/regions')->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'employee@branch.test', 'password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    public function test_each_demo_role_can_login(): void
    {
        $roles = [
            'owner@branch.test' => 'owner',
            'region@branch.test' => 'region-manager',
            'manager@branch.test' => 'branch-manager',
            'employee@branch.test' => 'employee',
        ];

        foreach ($roles as $email => $type) {
            $response = $this->postJson('/api/login', [
                'email' => $email,
                'password' => $this->demoPassword,
            ])->assertOk();

            $this->assertSame($type, $response->json('user.type'));
            $this->assertNotEmpty($response->json('token'));
        }
    }

    public function test_public_registration_cannot_escalate_to_owner(): void
    {
        $response = $this->postJson('/api/register', [
            'fname' => 'Eve',
            'lname' => 'Attacker',
            'email' => 'eve@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'type' => 'owner',
            'salary' => 999999,
        ])->assertCreated();

        $this->assertSame('employee', $response->json('user.type'));
        $this->assertSame(0, (int) $response->json('user.salary'));

        $this->withHeaders(['Authorization' => 'Bearer ' . $response->json('token')])
            ->getJson('/api/owner/regions')
            ->assertForbidden();
    }

    public function test_profile_update_cannot_change_salary_or_role(): void
    {
        $headers = $this->auth('employee@branch.test');

        $this->withHeaders($headers)->putJson('/api/profile', [
            'fname' => 'Renamed',
            'salary' => 999999,
            'commission_salary' => 999999,
            'type' => 'owner',
        ])->assertOk()->assertJsonPath('user.fname', 'Renamed');

        $employee = User::where('email', 'employee@branch.test')->first();
        $this->assertSame(8000, (int) $employee->salary);
        $this->assertSame(200, (int) $employee->commission_salary);
        $this->assertSame('employee', $employee->type);
    }

    public function test_role_and_branch_isolation(): void
    {
        // Employee cannot reach branch-manager or owner surfaces.
        $employee = $this->auth('employee@branch.test');
        $this->withHeaders($employee)->getJson('/api/branch-manager/employees')->assertForbidden();
        $this->withHeaders($employee)->getJson('/api/owner/branches-summary')->assertForbidden();

        // Employee cannot read another employee's sale.
        $otherSale = Sale::whereHas('employee', fn ($q) => $q->where('email', 'employee2@branch.test'))->first();
        $this->withHeaders($employee)->getJson('/api/sales/' . $otherSale->id)->assertForbidden();

        // Beta region manager does not see Alpha branch manager.
        $this->actingAs(User::where('email', 'region2@branch.test')->first(), 'sanctum');
        $emails = collect($this->getJson('/api/branch-managers')->assertOk()->json('data'))
            ->pluck('email');
        $this->assertContains('manager2@branch.test', $emails);
        $this->assertNotContains('manager@branch.test', $emails);

        // Alpha branch manager only lists Alpha employees.
        $this->actingAs(User::where('email', 'manager@branch.test')->first(), 'sanctum');
        $employeeEmails = collect($this->getJson('/api/branch-manager/employees')->assertOk()->json('employees'))
            ->pluck('email');
        $this->assertContains('employee@branch.test', $employeeEmails);
        $this->assertNotContains('employee3@branch.test', $employeeEmails);
    }

    public function test_sale_updates_totals_commission_progress_and_notifies_manager(): void
    {
        $headers = $this->auth('employee@branch.test');
        $client = Client::where('email', 'client1@branch.test')->first();
        $internet = Service::where('name', 'Demo Internet Plan')->first();
        $target = Target::where('title', 'Demo Alpha Monthly Target')->first();
        $manager = User::where('email', 'manager@branch.test')->first();
        $notificationsBefore = $manager->notifications()->count();

        // 3 x 1000 = 3000 total, 10% commission = 300.
        $response = $this->withHeaders($headers)->postJson('/api/sales', [
            'client_id' => $client->id,
            'source_type' => 'target',
            'source_id' => $target->id,
            'items' => [['service_id' => $internet->id, 'quantity' => 3]],
        ])->assertCreated();

        $this->assertSame(3000, (int) $response->json('sale_summary.total_amount'));
        $this->assertSame(300, (int) $response->json('sale_summary.total_commission'));

        $employee = User::where('email', 'employee@branch.test')->first();
        $this->assertSame(500, (int) $employee->commission_salary); // 200 seeded + 300

        $participant = TargetParticipant::where('target_id', $target->id)
            ->where('employee_id', $employee->id)->first();
        $internetRow = $participant->services()->where('service_id', $internet->id)->first();
        $this->assertSame(5, (int) $internetRow->sold); // 2 seeded + 3
        // Average progress: internet 5/10=50%, mobile 1/10=10% -> 30%.
        $this->assertSame(30, (int) $participant->progress);

        $this->assertSame($notificationsBefore + 1, $manager->fresh()->notifications()->count());
    }

    public function test_sale_beyond_target_quantity_rolls_back(): void
    {
        $headers = $this->auth('employee@branch.test');
        $client = Client::where('email', 'client1@branch.test')->first();
        $internet = Service::where('name', 'Demo Internet Plan')->first();
        $target = Target::where('title', 'Demo Alpha Monthly Target')->first();
        $salesBefore = Sale::count();

        // Only 8 of 10 remain; selling 100 must fail and change nothing.
        $this->withHeaders($headers)->postJson('/api/sales', [
            'client_id' => $client->id,
            'source_type' => 'target',
            'source_id' => $target->id,
            'items' => [['service_id' => $internet->id, 'quantity' => 100]],
        ])->assertUnprocessable();

        $this->assertSame($salesBefore, Sale::count());
        $employee = User::where('email', 'employee@branch.test')->first();
        $this->assertSame(200, (int) $employee->commission_salary);
        $participant = TargetParticipant::where('target_id', $target->id)
            ->where('employee_id', $employee->id)->first();
        $this->assertSame(2, (int) $participant->services()->where('service_id', $internet->id)->first()->sold);
    }

    public function test_sale_for_another_employees_client_is_rejected(): void
    {
        $headers = $this->auth('employee@branch.test');
        $otherClient = Client::where('email', 'client2@branch.test')->first();
        $internet = Service::where('name', 'Demo Internet Plan')->first();
        $target = Target::where('title', 'Demo Alpha Monthly Target')->first();

        $this->withHeaders($headers)->postJson('/api/sales', [
            'client_id' => $otherClient->id,
            'source_type' => 'target',
            'source_id' => $target->id,
            'items' => [['service_id' => $internet->id, 'quantity' => 1]],
        ])->assertUnprocessable();
    }

    public function test_challenge_sale_and_sale_delete_restore_progress(): void
    {
        $headers = $this->auth('employee@branch.test');
        $client = Client::where('email', 'client1@branch.test')->first();
        $internet = Service::where('name', 'Demo Internet Plan')->first();
        $challenge = Challenge::where('title', 'Demo Alpha Sales Challenge')->first();

        $this->withHeaders($headers)->postJson('/api/sales', [
            'client_id' => $client->id,
            'source_type' => 'challenge',
            'source_id' => $challenge->id,
            'items' => [['service_id' => $internet->id, 'quantity' => 1]],
        ])->assertCreated()
            ->assertJsonPath('sale_summary.total_amount', 1000)
            ->assertJsonPath('sale_summary.total_commission', 100);

        $employee = User::where('email', 'employee@branch.test')->first();
        $this->assertSame(300, (int) $employee->commission_salary);

        $sale = Sale::where('employee_id', $employee->id)
            ->where('source_type', 'challenge')->latest('id')->first();

        $this->withHeaders($headers)->deleteJson('/api/sales/' . $sale->id)->assertOk();

        $this->assertSame(200, (int) $employee->fresh()->commission_salary);
        $participant = $challenge->participants()->where('employee_id', $employee->id)->first();
        $this->assertSame(1, (int) $participant->services()->where('service_id', $internet->id)->first()->sold);
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $counts = fn () => [
            User::count(), Sale::count(), Client::count(), Target::count(), Challenge::count(),
        ];
        $before = $counts();
        $this->seed(DemoSeeder::class);
        $this->assertSame($before, $counts());
    }
}
