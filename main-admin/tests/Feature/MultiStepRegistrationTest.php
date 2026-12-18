<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Company;
use App\Models\Country;
use App\Models\District;
use App\Models\Industry;
use App\Models\Otp;
use App\Models\State;
use Database\Seeders\IndustrySeeder;
use Database\Seeders\LocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiStepRegistrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_multi_step_registration_flow(): void
    {
        $country = Country::create(['name' => 'India', 'code' => 'IN', 'sortname' => 'IN', 'phonecode' => 91, 'status' => 1]);
        $state = State::create(['country_id' => $country->id, 'name' => 'Maharashtra', 'code' => 'MH', 'status' => 1]);
        $district = District::create(['state_id' => $state->id, 'name' => 'Pune', 'status' => 1]);
        $city = City::create(['country_id' => $country->id, 'state_id' => $state->id, 'district_id' => $district->id, 'name' => 'Pune', 'status' => 1]);

        $step1Data = [
            'contact_name' => $this->faker->name,
            'email' => $this->faker->unique()->safeEmail,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '+919876543210',
            'terms_accepted' => true,
        ];

        $response1 = $this->postJson('/company/register-step1', $step1Data);

        $response1->assertStatus(201)
            ->assertJsonStructure(['success', 'message', 'company_id']);

        $companyId = $response1->json('company_id');
        $this->assertDatabaseHas('companies', [
            'id' => $companyId,
            'email' => $step1Data['email'],
            'approval_status' => Company::APPROVAL_PENDING,
            'is_active' => false,
        ]);

        $step2Data = [
            'company_id' => $companyId,
            'name' => $this->faker->company,
            'company_type' => 'company',
            'industry' => 'IT',
            'company_size' => '51-200',
            'country' => $country->id,
            'state' => $state->id,
            'district' => $district->id,
            'city' => $city->id,
            'website' => 'https://example-tenant.test',
        ];

        $response2 = $this->postJson('/company/register-step2', $step2Data);

        $response2->assertStatus(201)
            ->assertJsonStructure(['success', 'message', 'company_id']);

        $this->assertDatabaseHas('companies', [
            'id' => $companyId,
            'name' => $step2Data['name'],
        ]);
    }

    public function test_step1_validation(): void
    {
        $response = $this->postJson('/company/register-step1', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['contact_name', 'email', 'password', 'phone']);
    }

    public function test_step2_validation(): void
    {
        $response = $this->postJson('/company/register-step2', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['company_id', 'name', 'company_type']);
    }

    public function test_back_navigation_step1_edit_account_types_optional_website_about_max_and_otp_contact_change(): void
    {
        $country = Country::create(['name' => 'United States', 'code' => 'US', 'sortname' => 'US', 'phonecode' => 1, 'status' => 1]);
        $state = State::create(['country_id' => $country->id, 'name' => 'California', 'status' => 1]);
        $district = District::create(['state_id' => $state->id, 'name' => 'Santa Clara County', 'status' => 1]);
        $city = City::create(['country_id' => $country->id, 'state_id' => $state->id, 'district_id' => $district->id, 'name' => 'San Jose', 'status' => 1]);
        $industry = Industry::create(['name' => 'DeepTech', 'code' => 'DEEPTECH', 'status' => 1]);

        $step1Res = $this->postJson('/company/register-step1', [
            'contact_name' => 'Initial Owner',
            'email' => 'initial@personal.test',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
            'phone' => '+14155550101',
            'terms_accepted' => true,
        ])->assertStatus(201);

        $companyId = $step1Res->json('company_id');

        // Returning to Step 1 while authenticated & pending renders prefilled form
        $this->get('/company/register?step=1')
            ->assertOk()
            ->assertSee('Initial Owner')
            ->assertSee('Account Details')
            ->assertSee('Personal / Individual Recruiter');

        // Updating Step 1 contact details without password updates the same Company (no duplicate row)
        $this->postJson('/company/register-step1', [
            'contact_name' => 'Updated Owner',
            'email' => 'updated-step1@personal.test',
            'phone' => '+14155550102',
            'terms_accepted' => true,
        ])->assertOk()
            ->assertJsonPath('company_id', $companyId);

        $this->assertSame(1, Company::count());
        $company = Company::findOrFail($companyId);
        $this->assertSame('Updated Owner', $company->contact_name);
        $this->assertSame('updated-step1@personal.test', $company->email);
        $this->assertTrue(Hash::check('SecretPass123', $company->password));

        // About exceeding 1000 chars is rejected
        $this->postJson('/company/register-step2', [
            'company_id' => $companyId,
            'name' => 'Solo Talent Hub',
            'company_type' => 'personal',
            'industry_id' => $industry->id,
            'company_size' => 'solo',
            'country' => $country->id,
            'state' => $state->id,
            'district' => $district->id,
            'city' => $city->id,
            'about_us' => str_repeat('A', 1001),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['about_us']);

        // Step 2 succeeds for personal account type without website and with max 1000 char about_us
        $this->postJson('/company/register-step2', [
            'company_id' => $companyId,
            'name' => 'Solo Talent Hub',
            'company_type' => 'personal',
            'industry_id' => $industry->id,
            'company_size' => 'solo',
            'country' => $country->id,
            'state' => $state->id,
            'district' => $district->id,
            'city' => $city->id,
            'website' => '',
            'about_us' => str_repeat('B', 1000),
        ])->assertStatus(201);

        $company->refresh();
        $this->assertSame('personal', $company->company_type);
        $this->assertNull($company->website);
        $this->assertSame(1000, strlen((string) $company->about_us));
        $this->assertSame($industry->id, (int) $company->industry_id);

        // User can navigate back cleanly from verify-otp to Step 2 or Step 1
        $this->get('/company-registration/verify-otp')
            ->assertOk()
            ->assertSee('Change Email / Phone');

        $this->get('/company/register?step=2')
            ->assertOk()
            ->assertSee('Solo Talent Hub')
            ->assertSee('DeepTech');

        // User can change email and phone directly on Verify OTP screen and receive fresh OTPs
        $updateContact = $this->postJson('/company/update-verification-contact', [
            'email' => 'final-verified@personal.test',
            'phone' => '+14155550999',
        ])->assertOk()
            ->assertJsonPath('email', 'final-verified@personal.test')
            ->assertJsonPath('phone', '+14155550999')
            ->assertJsonPath('email_changed', true)
            ->assertJsonPath('phone_changed', true);

        $this->assertTrue($updateContact->json('verification_needed.email'));
        $this->assertTrue($updateContact->json('verification_needed.phone'));

        $emailOtp = Otp::where('identifier', 'final-verified@personal.test')
            ->where('type', 'email')
            ->where('is_verified', false)
            ->latest('id')
            ->firstOrFail();

        $phoneOtp = Otp::where('identifier', '+14155550999')
            ->where('type', 'phone')
            ->where('is_verified', false)
            ->latest('id')
            ->firstOrFail();

        $this->postJson('/company/verify-both-otps', [
            'email' => 'final-verified@personal.test',
            'phone' => '+14155550999',
            'email_otp' => $emailOtp->otp,
            'phone_otp' => $phoneOtp->otp,
        ])->assertOk()
            ->assertJsonPath('success', true);

        $company->refresh();
        $this->assertNotNull($company->email_verified_at);
        $this->assertNotNull($company->phone_verified_at);
        $this->assertTrue((bool) $company->email_verified);
    }

    public function test_world_location_and_sorted_industry_seeders_populate_all_countries_and_industries(): void
    {
        $this->seed(LocationSeeder::class);
        $this->seed(IndustrySeeder::class);

        $countryCount = Country::count();
        $this->assertSame(249, $countryCount);

        // Every seeded country must have at least one active state and city
        $countriesWithStates = State::where('status', 1)->distinct('country_id')->count('country_id');
        $countriesWithCities = City::where('status', 1)->distinct('country_id')->count('country_id');
        $this->assertSame($countryCount, $countriesWithStates);
        $this->assertSame($countryCount, $countriesWithCities);

        // Verify international cascade works via web endpoints (e.g. United States)
        $us = Country::where('code', 'US')->firstOrFail();
        $statesRes = $this->getJson("/company/get-states/{$us->id}")->assertOk();
        $california = collect($statesRes->json())->firstWhere('name', 'California');
        $this->assertNotNull($california);

        $districtsRes = $this->getJson("/company/get-districts/{$california['id']}")->assertOk();
        $santaClara = collect($districtsRes->json())->firstWhere('name', 'Santa Clara County');
        $this->assertNotNull($santaClara);

        $citiesRes = $this->getJson("/company/get-cities/{$santaClara['id']}")->assertOk();
        $sanJose = collect($citiesRes->json())->firstWhere('name', 'San Jose');
        $this->assertNotNull($sanJose);

        // Verify sorted expanded industries
        $this->assertSame(245, Industry::count());
        $this->assertDatabaseHas('industries', ['id' => 1, 'name' => '3D Printing']);
        $this->assertDatabaseHas('industries', ['id' => 178, 'name' => 'AdTech']);
        $this->assertDatabaseHas('industries', ['id' => 243, 'name' => 'Warehousing & Cold Chain']);
    }
}
