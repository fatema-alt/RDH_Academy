<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAnalyticsAndSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_dashboard_reports_and_system_health_render_with_real_data(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reports'))->assertOk();
        $this->actingAs($admin)->get(route('admin.logs'))
            ->assertOk()
            ->assertSee('EPS Gateway')
            ->assertSee('Failed Jobs');
    }

    public function test_bulk_student_export_requires_both_export_and_student_permissions(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        // Report Analyst has reports.export, but NOT students.view|students.manage -> 403 on bulk student export
        $analyst = User::create([
            'name' => 'Report Analyst',
            'email' => 'analyst@rdhacademy.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $analyst->roles()->sync([Role::where('slug', 'report-analyst')->firstOrFail()->id]);

        $this->actingAs($analyst)->get(route('admin.reports.export', ['status' => 'paid']))->assertOk();
        $this->actingAs($analyst)->get(route('admin.reports.students'))->assertForbidden();

        // Super admin can export students and action is audited
        $this->actingAs($admin)->get(route('admin.reports.students'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertDatabaseHas('audit_logs', ['action' => 'report.students_exported']);
    }

    public function test_backup_creation_verification_and_restore_safeguards(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir);

        // Create SQL dump backup
        $this->actingAs($admin)->post(route('admin.backups.store'), [
            'format' => 'sql',
        ])->assertRedirect();

        $latest = collect(File::files($dir))->sortByDesc(fn ($f) => $f->getMTime())->first();
        $this->assertNotNull($latest);
        $filename = $latest->getFilename();

        $this->actingAs($admin)->post(route('admin.backups.verify', $filename))->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'database.backup_verified']);

        // Student cannot verify or restore
        $this->actingAs($student)->post(route('admin.backups.restore', $filename), [
            'confirmation' => 'RESTORE',
            'confirm_filename' => $filename,
        ])->assertForbidden();

        // Clean up test backup file
        File::delete($latest->getPathname());
    }
}
