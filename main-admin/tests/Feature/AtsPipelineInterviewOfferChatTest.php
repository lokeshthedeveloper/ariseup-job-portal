<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Domain;
use App\Models\JobPosting;
use App\Services\AtsWorkflowService;
use App\Services\FeatureAuthorizationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AtsPipelineInterviewOfferChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createVerifiedTenant(string $name, string $subdomain): Company
    {
        $company = Company::create([
            'contact_name' => $name . ' Owner',
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)) . '@example.test',
            'password' => Hash::make('secret123'),
            'subdomain' => $subdomain,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'portal_mode' => Company::PORTAL_MODE_CORPORATE,
            'identity_mode' => Company::IDENTITY_MODE_NETWORK,
        ]);

        Domain::create([
            'company_id' => $company->id,
            'domain' => $subdomain,
            'type' => Domain::TYPE_SUBDOMAIN,
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        return $company;
    }

    public function test_end_to_end_apply_ats_interview_offer_chat_and_strict_scoping(): void
    {
        $tenantA = $this->createVerifiedTenant('Tenant A Corp', 'ats-a.local');
        $tenantB = $this->createVerifiedTenant('Tenant B Corp', 'ats-b.local');

        $empARes = $this->withHeaders(['X-Portal-Hostname' => 'ats-a.local'])
            ->postJson('/api/employer/register', [
                'fullname' => 'Employer A',
                'company_name' => 'A Labs',
                'email' => 'empa@atsa.test',
                'mobile_number' => '9111111111',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $empBRes = $this->withHeaders(['X-Portal-Hostname' => 'ats-a.local'])
            ->postJson('/api/employer/register', [
                'fullname' => 'Employer B',
                'company_name' => 'B Labs',
                'email' => 'empb@atsa.test',
                'mobile_number' => '9111111112',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $tokenEmpA = $empARes->json('data.token');
        $tokenEmpB = $empBRes->json('data.token');

        // Employer A creates job with 1 required screening question
        $jobRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->postJson('/api/employer/jobs', [
            'title' => 'Staff Frontend Engineer',
            'employment_type' => 'full_time',
            'work_mode' => 'remote',
            'description' => 'Build Nuxt 3 dashboards.',
            'screening_questions' => [
                [
                    'question_key' => 'expected_salary',
                    'question_text' => 'What is your expected CTC?',
                    'answer_type' => 'number',
                    'is_required' => true,
                    'is_enabled' => true,
                ],
            ],
        ])->assertStatus(201);

        $jobId = $jobRes->json('data.id');

        // Register Candidate
        $candRes = $this->withHeaders(['X-Portal-Hostname' => 'ats-a.local'])
            ->postJson('/api/employee/register', [
                'fullname' => 'Vikram Rao',
                'email' => 'vikram@atsa.test',
                'mobile_number' => '9222222222',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $candToken = $candRes->json('data.token');

        // Missing required screening answer fails 422
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->postJson('/api/employee/jobs/' . $jobId . '/apply', [
            'cover_note' => 'Excited to join!',
        ])->assertStatus(422);

        // Apply with screening answer succeeds & prevents duplicate
        $appRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->postJson('/api/employee/jobs/' . $jobId . '/apply', [
            'cover_note' => 'Excited to join!',
            'screening_answers' => ['expected_salary' => '2400000'],
        ])->assertStatus(201);

        $applicationId = $appRes->json('data.id');
        $this->assertSame(1, JobPosting::findOrFail($jobId)->applications_count);

        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->postJson('/api/employee/jobs/' . $jobId . '/apply', [
            'screening_answers' => ['expected_salary' => '2400000'],
        ])->assertStatus(422);

        // Employer B CANNOT see or touch Employer A's job application
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpB,
        ])->getJson('/api/employer/ats/applications/' . $applicationId)->assertStatus(404);

        // Employer A inspects & moves stage to Shortlisted, rates, adds note
        $this->app['auth']->forgetGuards();
        $listRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->getJson('/api/employer/ats/applications')->assertOk();

        $stages = collect($listRes->json('pipeline.stages'));
        $shortlistedStageId = $stages->firstWhere('slug', 'shortlisted')['id'];

        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->postJson('/api/employer/ats/applications/' . $applicationId . '/move-stage', [
            'stage_id' => $shortlistedStageId,
            'remarks' => 'Strong portfolio',
        ])->assertOk()->assertJsonPath('data.status', 'shortlisted');

        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->patchJson('/api/employer/ats/applications/' . $applicationId . '/rating', [
            'rating' => 5,
        ])->assertOk();

        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->postJson('/api/employer/ats/applications/' . $applicationId . '/notes', [
            'note' => 'Top technical depth.',
        ])->assertStatus(201);

        // Schedule Interview + ICS export
        $ivRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->postJson('/api/employer/ats/applications/' . $applicationId . '/interviews', [
            'interview_type' => 'video',
            'scheduled_at' => now()->addDays(2)->toIso8601String(),
            'meeting_url' => 'https://meet.example.test/room1',
        ])->assertStatus(201);

        $interviewId = $ivRes->json('data.id');

        // Candidate accepts interview & downloads .ics
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->patchJson('/api/employee/interviews/' . $interviewId . '/respond', [
            'status' => 'accepted',
        ])->assertOk();

        $icsRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->get('/api/employee/interviews/' . $interviewId . '/ics')->assertOk();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $icsRes->getContent());

        // Employer sends feedback & issues Offer Letter PDF
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->postJson('/api/employer/ats/interviews/' . $interviewId . '/feedback', [
            'feedback_notes' => 'Passed system design round.',
            'feedback_rating' => 5,
        ])->assertOk();

        $offerRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->postJson('/api/employer/ats/applications/' . $applicationId . '/offers', [
            'offered_ctc' => 2500000,
            'currency' => 'INR',
            'joining_date' => now()->addMonth()->toDateString(),
            'letter_content' => 'Welcome aboard as Staff Frontend Engineer.',
        ])->assertStatus(201);

        $offerId = $offerRes->json('data.id');

        // Candidate downloads PDF & accepts Offer -> ATS stage becomes offer_accepted
        $this->app['auth']->forgetGuards();
        $pdfRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->get('/api/employee/offers/' . $offerId . '/pdf')->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->patchJson('/api/employee/offers/' . $offerId . '/respond', [
            'status' => 'accepted',
        ])->assertOk();

        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->getJson('/api/employee/applications')
            ->assertOk()
            ->assertJsonPath('data.data.0.status', 'offer_accepted');

        // 1-to-1 Chat between Employer A & Candidate (blocked for Employer B)
        $this->app['auth']->forgetGuards();
        $convRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->postJson('/api/employer/chat/open', [
            'application_id' => $applicationId,
        ])->assertOk();

        $convId = $convRes->json('data.id');

        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpA,
        ])->postJson('/api/employer/chat/conversations/' . $convId . '/messages', [
            'body' => 'Looking forward to your joining day!',
        ])->assertStatus(201);

        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $tokenEmpB,
        ])->getJson('/api/employer/chat/conversations/' . $convId . '/messages')->assertStatus(404);

        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ats-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->postJson('/api/employee/chat/conversations/' . $convId . '/messages', [
            'body' => 'Thank you! Signed the offer.',
        ])->assertStatus(201);

        // Company Admin A views all applications, Company Admin B receives 404
        $this->actingAs($tenantA, 'company')
            ->get(route('company.applications.index'))
            ->assertOk()
            ->assertSee('Vikram Rao');

        $this->actingAs($tenantB, 'company')
            ->get(route('company.applications.show', $applicationId))
            ->assertStatus(404);
    }
}
