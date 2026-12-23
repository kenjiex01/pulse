<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\ReportSeeder;
use Database\Seeders\RoleModuleSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerfectAttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_perfect_attendance_options_ask_for_month_range_and_categories(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(ModuleSeeder::class);
        $this->seed(SubModuleSeeder::class);
        $this->seed(RoleModuleSeeder::class);
        $this->seed(ReportSeeder::class);

        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', Role::SLUG_ADMIN)->value('id'));

        $report = Report::query()->where('title', 'Perfect Attendance')->firstOrFail();

        $this->actingAs($user)
            ->get(route('payroll.reports.options', [
                'report' => $report->report_id,
                'classification' => 'timekeeping',
            ]))
            ->assertOk()
            ->assertSee('Perfect Attendance Options')
            ->assertSee('Month From')
            ->assertSee('Month To')
            ->assertSee('Year From')
            ->assertSee('Year To')
            ->assertSee('name="employee_category_codes[]"', false)
            ->assertSee('Faculty')
            ->assertSee('Staff')
            ->assertSee('PDF')
            ->assertSee('one month per page');
    }
}
