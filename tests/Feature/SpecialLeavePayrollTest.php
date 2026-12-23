<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeEmploymentInformation;
use App\Models\EmployeeSalary;
use App\Models\EmployeeSalaryIncome;
use App\Models\IncomeType;
use App\Models\PayrollBatchDetail;
use App\Models\PayrollCalendar;
use App\Models\PayrollIncome;
use App\Models\PayType;
use App\Models\RateGroup;
use App\Models\User;
use App\Services\EmployeeFormOptions;
use App\Services\PayrollBatchService;
use App\Support\PayrollCalendarModule;
use App\Support\PayrollTransactionModule;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SpecialLeavePayrollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_special_calendar_tab_shows_leave_fields_and_saves_them(): void
    {
        $user = User::query()->firstOrFail();

        $page = $this->actingAs($user)->get(route(PayrollCalendarModule::routeName('pay-type'), [
            'payType' => 'special',
            'year' => 2026,
        ]));

        $page->assertOk();
        $page->assertSee('Special');
        $page->assertSee('Leave Days');
        $page->assertSee('as Basic Income', false);
        $page->assertDontSee('name="leave_income_type_id"', false);
        $page->assertSee('at least 1 year of service', false);

        $missing = $this->actingAs($user)->post(route(PayrollCalendarModule::routeName('store'), ['payType' => 'special']), [
            'pay_year' => 2026,
            'pay_period' => 1,
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
            'is_regular_period' => 1,
            'user_types' => [EmployeeEmploymentInformation::TYPE_ADMIN],
        ]);
        $missing->assertSessionHasErrors(['leave_days']);

        $this->actingAs($user)->post(route(PayrollCalendarModule::routeName('store'), ['payType' => 'special']), [
            'pay_year' => 2026,
            'pay_period' => 1,
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
            'is_regular_period' => 1,
            'user_types' => [EmployeeEmploymentInformation::TYPE_ADMIN],
            'leave_days' => 5,
        ])->assertSessionHasNoErrors();

        $calendar = PayrollCalendar::query()->where('pay_type_id', PayType::SPECIAL)->firstOrFail();
        $this->assertSame('5.00', (string) $calendar->leave_days);
    }

    public function test_special_batch_includes_only_one_year_employees_and_pays_leave_days(): void
    {
        $user = User::query()->firstOrFail();
        $basicIncome = IncomeType::query()->where('income_type_code', 'BASC')->firstOrFail();
        $calendar = PayrollCalendar::query()->create([
            'pay_type_id' => PayType::SPECIAL,
            'pay_year' => 2026,
            'pay_period' => 1,
            'dt_from' => '2026-12-01',
            'dt_to' => '2026-12-31',
            'calendar_month' => 12,
            'is_regular_period' => true,
            'leave_days' => 5,
        ]);
        $calendar->userTypes()->create(['user_type' => EmployeeEmploymentInformation::TYPE_ADMIN]);

        $veteran = $this->employeeWithSalary('SPL-001', '2024-06-01', 10000, 13);
        $exactlyOneYear = $this->employeeWithSalary('SPL-002', '2025-12-31', 13000, 13);
        $newHire = $this->employeeWithSalary('SPL-003', '2026-03-01', 10000, 13);
        $noHireDate = $this->employeeWithSalary('SPL-004', null, 10000, 13);

        $service = app(PayrollBatchService::class);
        $validated = $service->validate([
            'batch_no' => 9101,
            'pay_type_id' => PayType::SPECIAL,
            'pay_year' => 2026,
            'payroll_calendar_id' => $calendar->payroll_calendar_id,
            'withholding_tax_computation_id' => 1,
            'include_all_employees' => true,
        ]);
        $batch = $service->create($user, $validated);

        $assigned = PayrollBatchDetail::query()
            ->where('payroll_batch_id', $batch->payroll_batch_id)
            ->pluck('employee_id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $this->assertSame([(int) $veteran->employee_id, (int) $exactlyOneYear->employee_id], $assigned);

        $page = $this->actingAs($user)->get(route(PayrollTransactionModule::routeName('tab'), [
            'tab' => 'batches',
            'view_payroll_batch' => $batch->payroll_batch_id,
            'add_employees' => 1,
        ]));
        $page->assertOk();
        $page->assertSee('Leave credits');
        $page->assertSee('at least 1 year of service', false);
        $page->assertDontSee('SPL-003');
        $page->assertDontSee('SPL-004');

        $service->processBatch($user, $batch);

        $veteranIncome = PayrollIncome::query()
            ->whereHas('payrollBatchDetail', fn ($query) => $query
                ->where('payroll_batch_id', $batch->payroll_batch_id)
                ->where('employee_id', $veteran->employee_id))
            ->firstOrFail();

        $this->assertSame((int) $basicIncome->income_type_id, (int) $veteranIncome->income_type_id);
        $this->assertSame('3846.15', (string) $veteranIncome->taxable);
        $this->assertSame('5.0000', (string) $veteranIncome->days);
        $this->assertSame('40.0000', (string) $veteranIncome->hours);
        $this->assertSame(1, PayrollIncome::query()->where('payroll_batch_detail_id', $veteranIncome->payroll_batch_detail_id)->count());

        $oneYearIncome = PayrollIncome::query()
            ->whereHas('payrollBatchDetail', fn ($query) => $query
                ->where('payroll_batch_id', $batch->payroll_batch_id)
                ->where('employee_id', $exactlyOneYear->employee_id))
            ->firstOrFail();
        $this->assertSame('5000.00', (string) $oneYearIncome->taxable);

        $this->expectException(ValidationException::class);
        $service->addEmployees($batch->fresh('payrollCalendar'), [(int) $newHire->employee_id]);
    }

    public function test_special_pay_type_is_not_offered_for_employee_salary(): void
    {
        $payTypeIds = app(EmployeeFormOptions::class)->resolve()['payTypes']
            ->pluck('pay_type_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->assertNotContains(PayType::SPECIAL, $payTypeIds);
        $this->assertContains(PayType::SEMI_MONTHLY, $payTypeIds);
        $this->assertSame('Special', PayType::query()->find(PayType::SPECIAL)?->pay_type);
    }

    private function employeeWithSalary(string $number, ?string $hireDate, float $basic, float $daysPerPeriod): Employee
    {
        $employee = Employee::query()->create([
            'employee_number' => $number,
            'first_name' => 'Leave',
            'last_name' => $number,
            'email' => strtolower($number).'@example.com',
            'is_active' => true,
            'employment_status' => Employee::STATUS_ACTIVE,
        ]);

        $employment = EmployeeEmploymentInformation::query()->create([
            'employee_id' => $employee->employee_id,
            'user_type' => EmployeeEmploymentInformation::TYPE_ADMIN,
            'position' => 'Admin',
            'hire_date' => $hireDate,
            'sort_order' => 1,
        ]);

        $salary = EmployeeSalary::query()->create([
            'employment_info_id' => $employment->employment_info_id,
            'pay_type_id' => PayType::SEMI_MONTHLY,
            'basic_computation_id' => 1,
            'rate_group_id' => RateGroup::query()->value('rate_group_id'),
            'date_effective_from' => '2024-01-01',
            'days_per_period' => $daysPerPeriod,
            'hours_per_day' => 8,
        ]);

        EmployeeSalaryIncome::query()->create([
            'employee_salary_id' => $salary->employee_salary_id,
            'income_type_id' => IncomeType::query()->where('income_type_code', 'BASC')->value('income_type_id'),
            'taxable' => $basic,
            'non_taxable' => 0,
        ]);

        return $employee;
    }
}
