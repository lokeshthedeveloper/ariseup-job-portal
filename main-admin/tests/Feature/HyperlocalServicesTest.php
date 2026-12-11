<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\ServiceCategory;
use Database\Seeders\HomeServiceCategorySeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HyperlocalServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->seed(HomeServiceCategorySeeder::class);
    }

    public function test_corporate_erp_blocks_hyperlocal_routes_and_keeps_english_only_config(): void
    {
        Company::create([
            'name' => 'Corporate Desk ERP',
            'email' => 'corp-hl@example.com',
            'password' => 'Secret123!',
            'subdomain' => 'corp-hl.local',
            'portal_mode' => Company::PORTAL_MODE_CORPORATE,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
        ]);

        $this->postJson('/api/company/config', ['hostname' => 'corp-hl.local'])
            ->assertOk()
            ->assertJsonPath('data.company.portal_mode', 'corporate_erp')
            ->assertJsonPath('data.tenant_settings.supported_locales', ['en']);

        $this->withHeaders(['X-Portal-Hostname' => 'corp-hl.local'])
            ->getJson('/api/portal/services/overview')
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'HYPERLOCAL_MODE_DISABLED');
    }

    public function test_hyperlocal_bilingual_discovery_privacy_gating_job_pick_and_gps_tracking(): void
    {
        $company = Company::create([
            'name' => 'Find Job Local',
            'email' => 'findjob-local@example.com',
            'password' => 'Secret123!',
            'subdomain' => 'findjob.local',
            'portal_mode' => Company::PORTAL_MODE_HYPERLOCAL,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
        ]);

        $this->postJson('/api/company/config', ['hostname' => 'findjob.local'])
            ->assertOk()
            ->assertJsonPath('data.tenant_settings.supported_locales', ['en', 'hi']);

        $overview = $this->withHeaders(['X-Portal-Hostname' => 'findjob.local'])
            ->getJson('/api/portal/services/overview')
            ->assertOk();
        $this->assertCount(8, $overview->json('data.categories'));
        $plumber = ServiceCategory::where('slug', 'plumber-pipework')->firstOrFail();

        // Seeker 1 (Near Bangalore, Public, Available)
        $seeker1 = Employee::create([
            'fullname' => 'Ramesh Plumber',
            'email' => 'ramesh-hl@example.com',
            'mobile_number' => '9988001122',
            'password' => Hash::make('Secret123!'),
            'status' => 1,
        ]);
        CompanyEmployee::create([
            'company_id' => $company->id,
            'employee_id' => $seeker1->id,
            'employee_code' => 'HL-01',
            'status' => CompanyEmployee::STATUS_ACTIVE,
            'joined_at' => now(),
        ]);

        // Seeker 2 (Mumbai, Private, Masked Phone)
        $seeker2 = Employee::create([
            'fullname' => 'Suresh Electrician',
            'email' => 'suresh-hl@example.com',
            'mobile_number' => '9988003344',
            'password' => Hash::make('Secret123!'),
            'status' => 1,
        ]);
        CompanyEmployee::create([
            'company_id' => $company->id,
            'employee_id' => $seeker2->id,
            'employee_code' => 'HL-02',
            'status' => CompanyEmployee::STATUS_ACTIVE,
            'joined_at' => now(),
        ]);

        $s1Login = $this->withHeaders(['X-Portal-Hostname' => 'findjob.local'])
            ->postJson('/api/employee/login', ['email' => 'ramesh-hl@example.com', 'password' => 'Secret123!'])
            ->assertOk();
        $s1Headers = [
            'Authorization' => 'Bearer ' . $s1Login->json('data.token'),
            'X-Portal-Hostname' => 'findjob.local',
        ];

        $this->putJson('/api/seeker/profile', [
            'primary_category_id' => $plumber->id,
            'rate_type' => 'daily',
            'rate_amount' => 700,
            'work_start_time' => '00:00',
            'work_end_time' => '23:59',
            'is_available_now' => true,
            'profile_visibility' => 'public',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'service_radius_km' => 15,
            'preferred_locale' => 'hi',
            'bio_en' => 'Senior pipe & tap specialist',
            'bio_hi' => 'अनुभवी प्लंबर सेवा',
        ], $s1Headers)->assertOk();

        $this->app['auth']->forgetGuards();

        $s2Login = $this->withHeaders(['X-Portal-Hostname' => 'findjob.local'])
            ->postJson('/api/employee/login', ['email' => 'suresh-hl@example.com', 'password' => 'Secret123!'])
            ->assertOk();
        $s2Headers = [
            'Authorization' => 'Bearer ' . $s2Login->json('data.token'),
            'X-Portal-Hostname' => 'findjob.local',
        ];

        $s2ProfileRes = $this->putJson('/api/seeker/profile', [
            'primary_category_id' => $plumber->id,
            'rate_type' => 'hourly',
            'rate_amount' => 300,
            'work_start_time' => '09:00',
            'work_end_time' => '18:00',
            'is_available_now' => true,
            'profile_visibility' => 'private',
            'latitude' => 19.0760,
            'longitude' => 72.8777,
            'service_radius_km' => 10,
            'preferred_locale' => 'en',
        ], $s2Headers)->assertOk();
        $s2ProfileId = $s2ProfileRes->json('data.id');

        $this->app['auth']->forgetGuards();

        // Haversine radius search around Bangalore finds Ramesh only
        $nearRes = $this->withHeaders(['X-Portal-Hostname' => 'findjob.local'])
            ->getJson('/api/portal/services/helpers?lat=12.9750&lng=77.5990&radius_km=20&available_now=1')
            ->assertOk();
        $this->assertCount(1, $nearRes->json('data'));
        $this->assertEquals('Ramesh Plumber', $nearRes->json('data.0.display_name'));
        $this->assertEquals('9988001122', $nearRes->json('data.0.phone'));

        // Provider logs in, checks Mumbai private profile -> contact is locked, sends Request to Contact
        $provider = Employer::create([
            'company_id' => $company->id,
            'role_label' => 'owner',
            'fullname' => 'Ananya Household',
            'company_name' => 'Home Care Needs',
            'company_type' => 'company',
            'email' => 'ananya-hl@example.com',
            'password' => 'Secret123!',
            'mobile_number' => '9876500000',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $pLogin = $this->withHeaders(['X-Portal-Hostname' => 'findjob.local'])
            ->postJson('/api/employer/login', ['email' => 'ananya-hl@example.com', 'password' => 'Secret123!'])
            ->assertOk();
        $pHeaders = [
            'Authorization' => 'Bearer ' . $pLogin->json('data.token'),
            'X-Portal-Hostname' => 'findjob.local',
        ];

        $this->app['auth']->forgetGuards();
        $maskedCheck = $this->getJson('/api/portal/services/helpers?lat=19.0760&lng=72.8777&radius_km=10', $pHeaders)
            ->assertOk();
        $this->assertTrue($maskedCheck->json('data.0.contact_locked'));
        $this->assertNull($maskedCheck->json('data.0.phone'));
        $this->assertEquals('private_profile', $maskedCheck->json('data.0.lock_reason'));

        $reqCreated = $this->postJson('/api/provider/requests', [
            'seeker_service_profile_id' => $s2ProfileId,
            'request_kind' => 'contact',
            'message' => 'Need wiring check in Andheri',
        ], $pHeaders)->assertCreated();
        $contactReqId = $reqCreated->json('data.id');

        // Seeker 2 accepts request -> Provider now sees Suresh's phone unlocked!
        $this->app['auth']->forgetGuards();
        $this->patchJson("/api/seeker/requests/{$contactReqId}/respond", ['status' => 'accepted'], $s2Headers)
            ->assertOk();

        $this->app['auth']->forgetGuards();
        $unlockedCheck = $this->getJson('/api/portal/services/helpers?lat=19.0760&lng=72.8777&radius_km=10', $pHeaders)
            ->assertOk();
        $this->assertFalse($unlockedCheck->json('data.0.contact_locked'));
        $this->assertEquals('9988003344', $unlockedCheck->json('data.0.phone'));

        // Provider posts local bilingual task -> Seeker 1 picks -> pings GPS -> Provider tracks -> Complete
        $localJob = $this->postJson('/api/provider/jobs', [
            'title' => 'Fix Kitchen Sink Pipe',
            'title_hi' => 'रसोई सिंक पाइप मरम्मत',
            'location_text' => 'Indiranagar, Bengaluru',
            'salary_min' => 500,
            'salary_type' => 'daily',
            'description' => 'Urgent morning leak repair.',
        ], $pHeaders)->assertCreated();
        $jobId = $localJob->json('data.id');

        $this->app['auth']->forgetGuards();
        $pickRes = $this->postJson("/api/seeker/jobs/{$jobId}/pick", [], $s1Headers)->assertCreated();
        $pickId = $pickRes->json('data.id');

        $this->postJson("/api/seeker/picks/{$pickId}/ping", [
            'latitude' => 12.9784,
            'longitude' => 77.6408,
        ], $s1Headers)->assertCreated();

        $this->app['auth']->forgetGuards();
        $this->getJson("/api/provider/picks/{$pickId}/tracking", $pHeaders)
            ->assertOk()
            ->assertJsonPath('data.tracking_session.last_latitude', 12.9784);

        $this->app['auth']->forgetGuards();
        $completed = $this->patchJson("/api/seeker/picks/{$pickId}/status", ['status' => 'completed'], $s1Headers)
            ->assertOk();
        $this->assertFalse($completed->json('data.tracking_session.is_active'));
    }
}
