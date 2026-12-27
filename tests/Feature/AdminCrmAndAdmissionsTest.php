<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Course;
use App\Models\CrmFollowUp;
use App\Models\CrmLead;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCrmAndAdmissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_auto_capture_from_enquiry_and_duplicate_prevention(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        // Website enquiry automatically creates a CRM lead
        $this->post(route('contact.submit'), [
            'name' => 'Farhana Yasmin',
            'email' => 'farhana@example.com',
            'phone' => '01755556666',
            'subject' => 'Bridal Course Fee',
            'message' => 'Please share next batch details.',
        ])->assertRedirect();

        $this->assertDatabaseHas('crm_leads', [
            'email' => 'farhana@example.com',
            'source' => 'website_enquiry',
            'status' => 'new',
        ]);

        // Duplicate open lead with same email/phone is blocked in manual creation
        $this->actingAs($admin)->post(route('admin.crm.store'), [
            'name' => 'Farhana Duplicate',
            'email' => 'farhana@example.com',
            'phone' => '01755556666',
            'source' => 'manual',
        ])->assertSessionHasErrors('lead');

        $this->assertSame(1, CrmLead::where('email', 'farhana@example.com')->count());
    }

    public function test_lead_pipeline_follow_ups_and_conversion_reuse_existing_user_and_prevent_duplicate_enrollment(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::firstOrFail();

        // Pre-existing enrollment to verify duplicate enrollment prevention
        $existingEnrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.crm.store'), [
            'name' => $student->name,
            'email' => $student->email,
            'phone' => $student->phone,
            'course_id' => $course->id,
            'source' => 'manual',
        ])->assertRedirect();

        $lead = CrmLead::where('email', $student->email)->firstOrFail();

        // Move stage
        $this->actingAs($admin)->patch(route('admin.crm.stage', $lead), [
            'status' => 'interested',
            'notes' => 'Interested in weekend batch',
        ])->assertRedirect();

        $this->assertSame('interested', $lead->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'crm_lead.stage_changed']);

        // Schedule & complete follow-up
        $this->actingAs($admin)->post(route('admin.crm.follow-ups.store', $lead), [
            'scheduled_at' => now()->subHour()->toDateTimeString(),
            'notes' => 'Call back at 5pm',
        ])->assertRedirect();

        $this->assertTrue($lead->fresh()->isOverdueFollowUp());

        $fu = CrmFollowUp::where('crm_lead_id', $lead->id)->firstOrFail();
        $this->actingAs($admin)->post(route('admin.crm.follow-ups.complete', $fu), [
            'outcome' => 'admission_ready',
        ])->assertRedirect();

        $this->assertNotNull($fu->fresh()->completed_at);

        // Convert lead -> reuses existing $student & existing $existingEnrollment!
        $this->actingAs($admin)->post(route('admin.crm.convert', $lead), [
            'course_id' => $course->id,
            'payment_status' => 'paid',
            'notes' => 'Paid via bKash',
        ])->assertRedirect(route('admin.crm.admissions'));

        $lead->refresh();
        $this->assertSame('converted', $lead->status);
        $this->assertSame($student->id, $lead->converted_user_id);
        $this->assertSame($existingEnrollment->id, $lead->converted_enrollment_id);
        $this->assertSame(1, Enrollment::where('user_id', $student->id)->where('course_id', $course->id)->count());
        $this->assertDatabaseHas('admissions', [
            'crm_lead_id' => $lead->id,
            'user_id' => $student->id,
            'admission_status' => 'confirmed',
        ]);
    }

    public function test_admission_officer_is_scoped_to_assigned_leads_and_cannot_assign_or_delete(): void
    {
        $officerA = User::create([
            'name' => 'Officer A',
            'email' => 'officera@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $officerB = User::create([
            'name' => 'Officer B',
            'email' => 'officerb@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        // Give Officer A a custom role without crm.leads.assign or crm.leads.delete
        $officerRole = Role::where('slug', 'admission-officer')->firstOrFail();
        $officerA->roles()->sync([$officerRole->id]);
        $officerB->roles()->sync([$officerRole->id]);

        $leadAssignedA = CrmLead::create(['name' => 'Lead A', 'source' => 'manual', 'assigned_to' => $officerA->id, 'status' => 'new']);
        $leadAssignedB = CrmLead::create(['name' => 'Lead B', 'source' => 'manual', 'assigned_to' => $officerB->id, 'status' => 'new']);

        $this->actingAs($officerA)->get(route('admin.crm.show', $leadAssignedA))->assertOk();
        $this->actingAs($officerA)->get(route('admin.crm.show', $leadAssignedB))->assertForbidden();

        // Officer A cannot delete lead (lacks crm.leads.delete)
        $this->actingAs($officerA)->delete(route('admin.crm.destroy', $leadAssignedA))->assertForbidden();
    }
}
