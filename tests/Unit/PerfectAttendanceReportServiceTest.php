<?php

namespace Tests\Unit;

use App\Models\Employee;
use App\Models\EmployeeEmploymentInformation;
use App\Models\LuDay;
use App\Models\RawEmployeeLoadEntry;
use App\Models\RawEmployeeLoadTransaction;
use App\Models\RawTimekeepingInandout;
use App\Models\RawTimekeepingTransaction;
use App\Models\Report;
use App\Models\ShiftCode;
use App\Models\TimekeepingEmployeeSetup;
use App\Models\TimekeepingHolidayGroup;
use App\Models\User;
use App\Services\Reports\PerfectAttendanceReportService;
use App\Support\ReportPdfDownload;
use App\Support\TimekeepingPolicy as TimekeepingPolicySupport;
use Carbon\CarbonImmutable;
use Database\Seeders\TimekeepingPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PerfectAttendanceReportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['timekeeping.memo.faculty_use_skolaris_schedule' => false]);

        foreach ([
            1 => 'Sunday',
            2 => 'Monday',
            3 => 'Tuesday',
            4 => 'Wednesday',
            5 => 'Thursday',
            6 => 'Friday',
            7 => 'Saturday',
        ] as $id => $day) {
            LuDay::query()->updateOrCreate(['day_id' => $id], ['day' => $day]);
        }
    }

    #[Test]
    public function test_faculty_month_is_one_only_when_every_scheduled_class_is_attended(): void
    {
        $user = User::factory()->create();
        $faculty = Employee::query()->create([
            'employee_number' => 'PA-FAC-1',
            'first_name' => 'Susan',
            'last_name' => 'Agravante',
            'department' => 'Health Sciences',
            'email' => 'susan.pa@example.com',
            'is_active' => true,
        ]);
        $faculty->employmentInformations()->create([
            'user_type' => EmployeeEmploymentInformation::TYPE_FACULTY,
            'position' => 'Instructor',
            'hire_date' => '2023-08-19',
            'sort_order' => 1,
        ]);

        $staff = Employee::query()->create([
            'employee_number' => 'PA-STF-SKIP',
            'first_name' => 'Ben',
            'last_name' => 'Cruz',
            'email' => 'ben.pa.skip@example.com',
        ]);
        $staff->employmentInformations()->create([
            'user_type' => EmployeeEmploymentInformation::TYPE_STAFF,
            'hire_date' => '2020-01-01',
            'sort_order' => 1,
        ]);

        $transaction = RawEmployeeLoadTransaction::query()->create([
            'batch_no' => 1,
            'filename' => 'pa.csv',
            'dt_from' => '2026-04-01',
            'dt_to' => '2026-05-31',
            'dt_uploaded' => now(),
        ]);

        RawEmployeeLoadEntry::query()->create([
            'employee_load_transaction_id' => $transaction->employee_load_transaction_id,
            'employee_id' => $faculty->employee_id,
            'employee_number' => $faculty->employee_number,
            'session_date' => '2026-04-06',
            'class_schedule' => '08:00 AM - 10:00 AM',
            'time_in' => '08:00:00',
            'time_out' => '10:00:00',
            'subject' => 'MATH101',
            'section' => 'A',
        ]);
        RawEmployeeLoadEntry::query()->create([
            'employee_load_transaction_id' => $transaction->employee_load_transaction_id,
            'employee_id' => $faculty->employee_id,
            'employee_number' => $faculty->employee_number,
            'session_date' => '2026-05-04',
            'class_schedule' => '08:00 AM - 10:00 AM',
            'time_in' => null,
            'time_out' => null,
            'subject' => 'MATH101',
            'section' => 'A',
        ]);

        $result = app(PerfectAttendanceReportService::class)->generate(new Report(['title' => 'Perfect Attendance']), [
            'month_from' => 4,
            'year_from' => 2026,
            'month_to' => 5,
            'year_to' => 2026,
            'employee_category_codes' => ['faculty'],
            'output_format' => 'excel',
        ], $user);

        $this->assertSame(
            ['NO.', 'NAME', 'DEPARTMENT', 'DATE HIRED', 'APRIL', 'MAY', 'TOTAL'],
            $result->headers,
        );
        $this->assertSame([
            [1, 'Agravante, Susan', 'Health Sciences', '08/19/2023', 1, 0, 1],
        ], $result->rows);
        $this->assertSame('FACULTY PERFECT ATTENDANCE (APRIL - MAY 2026)', $result->meta['subtitle']);
        $this->assertSame('April 2026', $result->meta['lists'][0]['label']);
        $this->assertSame([
            [
                'no' => 1,
                'name' => 'Agravante, Susan',
                'department' => 'Health Sciences',
                'starting_date' => '8/19/2023',
            ],
        ], $result->meta['lists'][0]['rows']);
        $this->assertSame('May 2026', $result->meta['lists'][1]['label']);
        $this->assertSame([], $result->meta['lists'][1]['rows']);

        $html = view('payroll.reports.pdf-document', [
            'preview' => [
                'title' => $result->title,
                'headers' => $result->headers,
                'rows' => $result->rows,
                'meta' => $result->meta,
            ],
        ])->render();
        $this->assertStringContainsString('PERFECT ATTENDANCE', $html);
        $this->assertStringContainsString('Agravante, Susan', $html);
        $this->assertStringContainsString('April 2026', $html);
        $this->assertStringContainsString('Health Sciences', $html);
        $this->assertStringContainsString('8/19/2023', $html);

        $pdf = ReportPdfDownload::stream($result, 'Perfect_Attendance');
        ob_start();
        $pdf->sendContent();
        $binary = ob_get_clean();
        $this->assertStringStartsWith('%PDF', $binary);
    }

    #[Test]
    public function test_staff_month_is_one_only_when_scheduled_days_have_no_absence_late_or_undertime(): void
    {
        $this->seed(TimekeepingPolicySeeder::class);
        $user = User::factory()->create();
        $shift = ShiftCode::query()->create([
            'shift_code' => 'PA-SH',
            'description' => 'Perfect attendance shift',
            'time_in' => '08:00',
            'time_out' => '17:00',
            'is_flexi_time' => false,
        ]);
        $policy = TimekeepingPolicySupport::createPolicyWithDefaults([
            'policy_code' => 'PA-P',
            'policy_name' => 'Perfect Attendance Policy',
            'description' => 'Perfect attendance tests',
            'is_active' => true,
            'grace_period' => 0,
            'buffer_time_in' => 0,
            'buffer_time_out' => 0,
            'is_allow_flexi_time' => false,
        ]);
        $holidayGroup = TimekeepingHolidayGroup::query()->create([
            'timekeeping_holiday_group_code' => 'PA-HG',
            'description' => 'Perfect attendance holidays',
        ]);
        $mondayId = LuDay::idFromDate(CarbonImmutable::parse('2026-02-02'));

        $perfect = $this->staffEmployee('PA-STF-1', 'Ana', 'Santos', 'Registrar');
        $absent = $this->staffEmployee('PA-STF-2', 'Bea', 'Reyes', 'Registrar');

        foreach ([$perfect, $absent] as $employee) {
            TimekeepingEmployeeSetup::query()->create([
                'employee_id' => $employee->employee_id,
                'timekeeping_holiday_group_id' => $holidayGroup->timekeeping_holiday_group_id,
                'shift_code_id' => $shift->shift_code_id,
                'timekeeping_policy_id' => $policy->timekeeping_policy_id,
            ]);

            foreach (range(1, 7) as $dayId) {
                if ($dayId === $mondayId) {
                    continue;
                }

                $employee->timekeepingRestDays()->create([
                    'day_id' => $dayId,
                    'is_paid' => false,
                ]);
            }
        }

        foreach (['2026-02-02', '2026-02-09', '2026-02-16', '2026-02-23'] as $date) {
            $this->punch($perfect, $date.' 08:00:00', true);
            $this->punch($perfect, $date.' 17:00:00', false);
            if ($date === '2026-02-09') {
                continue;
            }
            $this->punch($absent, $date.' 08:00:00', true);
            $this->punch($absent, $date.' 17:00:00', false);
        }

        $result = app(PerfectAttendanceReportService::class)->generate(new Report(['title' => 'Perfect Attendance']), [
            'month_from' => 2,
            'year_from' => 2026,
            'month_to' => 2,
            'year_to' => 2026,
            'employee_category_codes' => ['staff'],
            'output_format' => 'excel',
        ], $user);

        $this->assertSame([
            [1, 'Reyes, Bea', 'Registrar', '01/01/2020', 0, 0],
            [2, 'Santos, Ana', 'Registrar', '01/01/2020', 1, 1],
        ], $result->rows);
    }

    #[Test]
    public function test_excel_download_uses_the_sample_layout(): void
    {
        $user = User::factory()->create();
        $faculty = Employee::query()->create([
            'employee_number' => 'PA-FAC-X',
            'first_name' => 'Erika',
            'last_name' => 'Agricula',
            'department' => 'ISHTM',
            'email' => 'erika.pa@example.com',
        ]);
        $faculty->employmentInformations()->create([
            'user_type' => EmployeeEmploymentInformation::TYPE_FACULTY,
            'hire_date' => '2025-02-11',
            'sort_order' => 1,
        ]);
        $transaction = RawEmployeeLoadTransaction::query()->create([
            'batch_no' => 2,
            'filename' => 'pa-excel.csv',
            'dt_from' => '2026-04-01',
            'dt_to' => '2026-04-30',
            'dt_uploaded' => now(),
        ]);
        RawEmployeeLoadEntry::query()->create([
            'employee_load_transaction_id' => $transaction->employee_load_transaction_id,
            'employee_id' => $faculty->employee_id,
            'employee_number' => $faculty->employee_number,
            'session_date' => '2026-04-06',
            'class_schedule' => '08:00 AM - 10:00 AM',
            'time_in' => '08:00:00',
            'time_out' => '10:00:00',
        ]);

        $service = app(PerfectAttendanceReportService::class);
        $result = $service->generate(new Report(['title' => 'Perfect Attendance']), [
            'month_from' => 4,
            'year_from' => 2026,
            'month_to' => 4,
            'year_to' => 2026,
            'employee_category_codes' => ['faculty'],
            'output_format' => 'excel',
        ], $user);

        $path = tempnam(sys_get_temp_dir(), 'pa');
        $response = $service->downloadExcel($result);
        ob_start();
        $response->sendContent();
        file_put_contents($path, ob_get_clean());
        $sheet = IOFactory::load($path)->getActiveSheet();

        $this->assertSame('FACULTY PERFECT ATTENDANCE (APRIL 2026)', (string) $sheet->getCell('A2')->getValue());
        $this->assertSame('NAME', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('Agricula, Erika', (string) $sheet->getCell('B5')->getValue());
        $this->assertSame(1, (int) $sheet->getCell('E5')->getCalculatedValue());
        $this->assertSame(1, (int) $sheet->getCell('F5')->getCalculatedValue());

        @unlink($path);
    }

    private function staffEmployee(string $number, string $first, string $last, string $department): Employee
    {
        $employee = Employee::query()->create([
            'employee_number' => $number,
            'first_name' => $first,
            'last_name' => $last,
            'department' => $department,
            'email' => strtolower($number).'@example.com',
            'is_active' => true,
        ]);
        $employee->employmentInformations()->create([
            'user_type' => EmployeeEmploymentInformation::TYPE_STAFF,
            'hire_date' => '2020-01-01',
            'sort_order' => 1,
        ]);

        return $employee;
    }

    private function punch(Employee $employee, string $dateTime, bool $isIn): void
    {
        $transaction = RawTimekeepingTransaction::query()->create([
            'timekeeping_transaction_type_id' => RawTimekeepingTransaction::TYPE_TIME_IN_OUT,
            'dt_from' => $dateTime,
            'dt_to' => $dateTime,
            'uploaded_by_id' => 0,
            'batch_no' => 1,
        ]);

        RawTimekeepingInandout::query()->create([
            'timekeeping_transaction_id' => $transaction->timekeeping_transaction_id,
            'employee_id' => $employee->employee_id,
            'dt_datetime' => $dateTime,
            'is_in' => $isIn,
        ]);
    }
}
