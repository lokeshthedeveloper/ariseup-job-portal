<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Company;
use App\Models\Country;
use App\Models\District;
use App\Models\State;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class MultiStepRegistrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_multi_step_registration_flow(): void
    {
        $country = Country::create(['name' => 'India', 'code' => 'IN', 'status' => 1]);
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
}
