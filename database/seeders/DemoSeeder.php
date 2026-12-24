<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Challenge;
use App\Models\ChallengeParticipant;
use App\Models\ChallengeParticipantService;
use App\Models\ChallengeService;
use App\Models\City;
use App\Models\Client;
use App\Models\Loan;
use App\Models\Note;
use App\Models\Region;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use App\Models\ServiceCommission;
use App\Models\Target;
use App\Models\TargetParticipant;
use App\Models\TargetParticipantService;
use App\Models\TargetService;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Rich, idempotent demo data for an interactive sandbox.
 * Runs only when DEMO_USER_PASSWORD is set in the environment; the same
 * password is used for every demo account. Safe to run repeatedly:
 * records are matched by natural keys and updated in place.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('DEMO_USER_PASSWORD');

        if (!$password) {
            return;
        }

        DB::transaction(function () use ($password) {
            $hash = Hash::make($password);

            $cairo = City::updateOrCreate(['name' => 'Cairo']);
            $giza = City::updateOrCreate(['name' => 'Giza']);
            $alex = City::updateOrCreate(['name' => 'Alexandria']);

            $owner = $this->user(env('DEMO_OWNER_EMAIL', 'owner@branch.test'), 'Demo', 'Owner', User::TYPE_OWNER, $hash, ['salary' => 30000, 'position' => 'Owner']);
            $regionManager = $this->user(env('DEMO_REGION_MANAGER_EMAIL', 'region@branch.test'), 'Demo', 'Region Manager', User::TYPE_REGION_MANAGER, $hash, ['salary' => 20000, 'position' => 'Region Manager']);
            $regionManager2 = $this->user(env('DEMO_REGION_MANAGER_2_EMAIL', 'region2@branch.test'), 'Demo', 'Region Manager Two', User::TYPE_REGION_MANAGER, $hash, ['salary' => 20000, 'position' => 'Region Manager']);

            $alpha = Region::updateOrCreate(['name' => 'Demo Alpha Region'], ['region_manager_id' => $regionManager->id]);
            $beta = Region::updateOrCreate(['name' => 'Demo Beta Region'], ['region_manager_id' => $regionManager2->id]);
            $regionManager->update(['region_id' => $alpha->id]);
            $regionManager2->update(['region_id' => $beta->id]);

            $manager = $this->user(env('DEMO_BRANCH_MANAGER_EMAIL', 'manager@branch.test'), 'Demo', 'Branch Manager', User::TYPE_BRANCH_MANAGER, $hash, ['salary' => 15000, 'position' => 'Branch Manager', 'region_id' => $alpha->id]);
            $manager2 = $this->user(env('DEMO_BRANCH_MANAGER_2_EMAIL', 'manager2@branch.test'), 'Demo', 'Branch Manager Two', User::TYPE_BRANCH_MANAGER, $hash, ['salary' => 15000, 'position' => 'Branch Manager', 'region_id' => $beta->id]);

            $alphaBranch = Branch::updateOrCreate(['name' => 'Demo Alpha Branch'], [
                'city_id' => $cairo->id, 'address' => '1 Demo Street, Cairo',
                'branch_manager_id' => $manager->id, 'region_id' => $alpha->id,
                'region_manager_id' => $regionManager->id,
            ]);
            $betaBranch = Branch::updateOrCreate(['name' => 'Demo Beta Branch'], [
                'city_id' => $giza->id, 'address' => '2 Demo Street, Giza',
                'branch_manager_id' => $manager2->id, 'region_id' => $beta->id,
                'region_manager_id' => $regionManager2->id,
            ]);
            Branch::updateOrCreate(['name' => 'Demo Alpha Alexandria Branch'], [
                'city_id' => $alex->id, 'address' => '3 Demo Street, Alexandria',
                'branch_manager_id' => $manager->id, 'region_id' => $alpha->id,
                'region_manager_id' => $regionManager->id,
            ]);
            $manager->update(['branch_id' => $alphaBranch->id]);
            $manager2->update(['branch_id' => $betaBranch->id]);

            $employee = $this->user(env('DEMO_EMPLOYEE_EMAIL', 'employee@branch.test'), 'Demo', 'Employee', User::TYPE_EMPLOYEE, $hash, [
                'salary' => 8000, 'commission_salary' => 200, 'position' => 'Sales Employee',
                'branch_id' => $alphaBranch->id, 'branch_manager_id' => $manager->id, 'region_id' => $alpha->id,
            ]);
            $employee2 = $this->user(env('DEMO_EMPLOYEE_2_EMAIL', 'employee2@branch.test'), 'Demo', 'Employee Two', User::TYPE_EMPLOYEE, $hash, [
                'salary' => 7500, 'commission_salary' => 25, 'position' => 'Sales Employee',
                'branch_id' => $alphaBranch->id, 'branch_manager_id' => $manager->id, 'region_id' => $alpha->id,
            ]);
            $employee3 = $this->user(env('DEMO_EMPLOYEE_3_EMAIL', 'employee3@branch.test'), 'Demo', 'Employee Three', User::TYPE_EMPLOYEE, $hash, [
                'salary' => 7500, 'position' => 'Sales Employee',
                'branch_id' => $betaBranch->id, 'branch_manager_id' => $manager2->id, 'region_id' => $beta->id,
            ]);

            $internet = Service::updateOrCreate(['name' => 'Demo Internet Plan'], ['base_price' => 1000]);
            $mobile = Service::updateOrCreate(['name' => 'Demo Mobile Line'], ['base_price' => 500]);
            $cloud = Service::updateOrCreate(['name' => 'Demo Cloud Storage'], ['base_price' => 300]);
            Service::updateOrCreate(['name' => 'Demo Support Package'], ['base_price' => 200]);

            // Branch-manager default commission rates for Alpha branch.
            ServiceCommission::updateOrCreate(
                ['branch_manager_id' => $manager->id, 'service_id' => $internet->id, 'employee_id' => null],
                ['commission_rate' => 10]
            );
            ServiceCommission::updateOrCreate(
                ['branch_manager_id' => $manager->id, 'service_id' => $mobile->id, 'employee_id' => null],
                ['commission_rate' => 5]
            );
            ServiceCommission::updateOrCreate(
                ['branch_manager_id' => $manager->id, 'service_id' => $cloud->id, 'employee_id' => $employee->id],
                ['commission_rate' => 15]
            );
            ServiceCommission::updateOrCreate(
                ['branch_manager_id' => $manager2->id, 'service_id' => $internet->id, 'employee_id' => null],
                ['commission_rate' => 8]
            );

            $client = Client::updateOrCreate(['email' => 'client1@branch.test'], [
                'name' => 'Demo Client One', 'phone' => '01000000001', 'address' => 'Cairo',
                'city_id' => $cairo->id, 'created_by' => $employee->id,
            ]);
            $client2 = Client::updateOrCreate(['email' => 'client2@branch.test'], [
                'name' => 'Demo Client Two', 'phone' => '01000000002', 'address' => 'Cairo',
                'city_id' => $cairo->id, 'created_by' => $employee2->id,
            ]);
            Client::updateOrCreate(['email' => 'client3@branch.test'], [
                'name' => 'Demo Client Three', 'phone' => '01000000003', 'address' => 'Giza',
                'city_id' => $giza->id, 'created_by' => $employee3->id,
            ]);
            $client->services()->syncWithoutDetaching([$internet->id, $mobile->id]);
            $client2->services()->syncWithoutDetaching([$mobile->id]);

            $start = now()->subDays(7)->toDateString();
            $end = now()->addDays(23)->toDateString();

            $target = Target::updateOrCreate(
                ['branch_id' => $alphaBranch->id, 'title' => 'Demo Alpha Monthly Target'],
                [
                    'region_manager_id' => $regionManager->id, 'start_date' => $start, 'end_date' => $end,
                    'status' => 'active', 'target_services' => 20, 'achieved_services' => 3, 'progress' => 15,
                    'notes' => 'Demo target for the Alpha branch.',
                ]
            );
            TargetService::updateOrCreate(['target_id' => $target->id, 'service_id' => $internet->id], ['target_quantity' => 10]);
            TargetService::updateOrCreate(['target_id' => $target->id, 'service_id' => $mobile->id], ['target_quantity' => 10]);

            $participant = TargetParticipant::updateOrCreate(
                ['target_id' => $target->id, 'employee_id' => $employee->id],
                ['status' => 'in_progress', 'progress' => 15]
            );
            TargetParticipantService::updateOrCreate(
                ['target_participant_id' => $participant->id, 'service_id' => $internet->id],
                ['target_quantity' => 10, 'sold' => 2]
            );
            TargetParticipantService::updateOrCreate(
                ['target_participant_id' => $participant->id, 'service_id' => $mobile->id],
                ['target_quantity' => 10, 'sold' => 1]
            );
            $participant2 = TargetParticipant::updateOrCreate(
                ['target_id' => $target->id, 'employee_id' => $employee2->id],
                ['status' => 'in_progress', 'progress' => 10]
            );
            TargetParticipantService::updateOrCreate(
                ['target_participant_id' => $participant2->id, 'service_id' => $mobile->id],
                ['target_quantity' => 10, 'sold' => 1]
            );

            $challenge = Challenge::updateOrCreate(
                ['branch_id' => $alphaBranch->id, 'title' => 'Demo Alpha Sales Challenge'],
                [
                    'branch_manager_id' => $manager->id, 'description' => 'Sell internet plans this month.',
                    'reward' => 'Demo bonus', 'start_date' => $start, 'end_date' => $end, 'status' => 'active',
                ]
            );
            ChallengeService::updateOrCreate(
                ['challenge_id' => $challenge->id, 'service_id' => $internet->id],
                ['target_quantity' => 5]
            );
            $challengeParticipant = ChallengeParticipant::updateOrCreate(
                ['challenge_id' => $challenge->id, 'employee_id' => $employee->id],
                ['status' => 'accepted', 'progress' => 20]
            );
            ChallengeParticipantService::updateOrCreate(
                ['challenge_participant_id' => $challengeParticipant->id, 'service_id' => $internet->id],
                ['target_quantity' => 5, 'sold' => 1]
            );
            ChallengeParticipant::updateOrCreate(
                ['challenge_id' => $challenge->id, 'employee_id' => $employee2->id],
                ['status' => 'pending', 'progress' => 0]
            );

            $sale = Sale::updateOrCreate(
                ['employee_id' => $employee->id, 'client_id' => $client->id, 'source_type' => 'target', 'source_id' => $target->id],
                ['branch_id' => $alphaBranch->id, 'total_amount' => 2000, 'total_commission' => 200, 'total_services' => 2]
            );
            SaleItem::updateOrCreate(
                ['sale_id' => $sale->id, 'service_id' => $internet->id],
                ['quantity' => 2, 'price' => 1000, 'total' => 2000]
            );
            $sale2 = Sale::updateOrCreate(
                ['employee_id' => $employee2->id, 'client_id' => $client2->id, 'source_type' => 'target', 'source_id' => $target->id],
                ['branch_id' => $alphaBranch->id, 'total_amount' => 500, 'total_commission' => 25, 'total_services' => 1]
            );
            SaleItem::updateOrCreate(
                ['sale_id' => $sale2->id, 'service_id' => $mobile->id],
                ['quantity' => 1, 'price' => 500, 'total' => 500]
            );

            Note::updateOrCreate(
                ['employee_id' => $employee->id, 'title' => 'Demo follow-up note'],
                ['branch_manager_id' => $manager->id, 'description' => 'Client asked for a callback next week.', 'status' => 'pending']
            );
            Note::updateOrCreate(
                ['employee_id' => $employee2->id, 'title' => 'Demo reviewed note'],
                ['branch_manager_id' => $manager->id, 'description' => 'Weekly report submitted.', 'status' => 'reviewed']
            );

            Loan::updateOrCreate(
                ['employee_id' => $employee->id, 'reason' => 'Demo advance request'],
                ['branch_manager_id' => $manager->id, 'amount' => 1000, 'status' => 'pending']
            );
            Loan::updateOrCreate(
                ['employee_id' => $employee2->id, 'reason' => 'Demo approved advance'],
                ['branch_manager_id' => $manager->id, 'amount' => 500, 'status' => 'approved']
            );

            foreach ([$manager, $employee] as $notifiable) {
                $exists = $notifiable->notifications()
                    ->where('type', 'demo.seed')
                    ->exists();
                if (!$exists) {
                    $notifiable->notifications()->create([
                        'id' => (string) \Illuminate\Support\Str::uuid(),
                        'type' => 'demo.seed',
                        'data' => ['title' => 'Welcome to the demo', 'body' => 'Demo data is ready to explore.'],
                    ]);
                }
            }
        });
    }

    private function user(string $email, string $fname, string $lname, string $type, string $passwordHash, array $extra = []): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            array_merge([
                'fname' => $fname,
                'lname' => $lname,
                'password' => $passwordHash,
                'phone' => '01000000000',
                'department' => 'Sales',
                'type' => $type,
            ], $extra)
        );
    }
}
