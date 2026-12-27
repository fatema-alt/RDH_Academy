<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FinalSecurityAndQaAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_role_boundaries_idor_and_secret_protection(): void
    {
        $course = Course::firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        $order = Order::create([
            'order_number' => 'RDH-QA-001',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01700000001',
            'subtotal' => 1000,
            'discount_amount' => 0,
            'total_amount' => 1000,
            'status' => 'pending',
            'payment_method' => 'bkash',
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'bkash',
            'transaction_reference' => 'QA-TRX-001',
            'idempotency_key' => 'qa-idem-001',
            'amount' => 1000,
            'currency' => 'BDT',
            'status' => 'pending',
        ]);

        // Admission Officer cannot verify payments or edit courses
        $officer = User::create([
            'name' => 'Officer QA',
            'email' => 'officer.qa@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $officer->roles()->sync([Role::where('slug', 'admission-officer')->firstOrFail()->id]);

        $this->actingAs($officer)->post(route('admin.payments.verify', $payment), ['status' => 'paid'])->assertForbidden();
        $this->actingAs($officer)->put(route('admin.courses.update', $course), ['title' => 'Hacked'])->assertForbidden();

        // Accountant cannot change course pricing or create roles
        $accountant = User::create([
            'name' => 'Accountant QA',
            'email' => 'accountant.qa@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $accountant->roles()->sync([Role::where('slug', 'accountant')->firstOrFail()->id]);

        $this->actingAs($accountant)->put(route('admin.courses.update', $course), ['regular_price' => 1])->assertForbidden();
        $this->actingAs($accountant)->post(route('admin.roles.store'), ['name' => 'Evil Role'])->assertForbidden();

        // Trainer cannot access unassigned batch via URL ID (IDOR)
        $trainer = User::where('email', 'instructor@rdhacademy.com')->firstOrFail();
        $otherUser = User::create([
            'name' => 'Other QA Trainer',
            'email' => 'other.qa@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $otherInstructor = Instructor::create(['user_id' => $otherUser->id, 'name' => 'Other QA', 'slug' => 'other-qa', 'is_active' => true]);
        $course->update(['instructor_id' => $otherInstructor->id]);

        $unassignedBatch = Batch::create([
            'course_id' => $course->id,
            'name' => 'QA Restricted Batch',
            'seat_limit' => 20,
            'status' => 'upcoming',
        ]);

        $this->actingAs($trainer)->get(route('admin.batches.show', $unassignedBatch))->assertForbidden();

        // EPS secrets are never leaked in System Health / Logs view
        Setting::setValue('eps_password', 'SUPER_SECRET_EPS_PASS');
        Setting::setValue('eps_hash_key', 'SUPER_SECRET_HASH_KEY');
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.logs'))
            ->assertOk()
            ->assertDontSee('SUPER_SECRET_EPS_PASS')
            ->assertDontSee('SUPER_SECRET_HASH_KEY');
    }

    public function test_bengali_and_english_locale_rendering_works(): void
    {
        $this->get(route('locale.switch', 'bn'))->assertRedirect();
        $this->get(route('home'))->assertOk();
        $this->get(route('locale.switch', 'en'))->assertRedirect();
        $this->get(route('home'))->assertOk();
    }
}
