<?php

namespace App\Services\Reports;

use App\Models\Employee;
use App\Models\EmployeeCampusAssignment;
use App\Models\EmployeeCategory;
use App\Models\EmployeeEmploymentInformation;
use App\Models\LuDay;
use App\Models\Report;
use App\Models\TimekeepingMemoSetup;
use App\Models\User;
use App\Services\EmployeeShiftResolver;
use App\Services\HolidayPayService;
use App\Services\TimekeepingMemoAttendanceService;
use App\Services\TimekeepingMemoFacultyScheduleResolver;
use App\Support\BirFormSettings;
use App\Support\SpreadsheetDownload;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerfectAttendanceReportService
{
    public const MAX_MONTHS = 24;

    public function __construct(
        private readonly TimekeepingMemoAttendanceService $memos,
        private readonly TimekeepingMemoFacultyScheduleResolver $facultySchedule,
        private readonly HolidayPayService $holidayPay,
        private readonly EmployeeShiftResolver $shiftResolver,
    ) {}

    /**
     * @param  array<string, mixed>  $options
     */
    public function generate(Report $report, array $options, User $user): ReportGenerationResult
    {
        $from = CarbonImmutable::create((int) $options['year_from'], (int) $options['month_from'], 1)->startOfMonth();
        $to = CarbonImmutable::create((int) $options['year_to'], (int) $options['month_to'], 1)->endOfMonth();
        $codes = collect($options['employee_category_codes'] ?? [])
            ->map(fn ($code) => strtolower(trim((string) $code)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($to->lt($from)) {
            throw ValidationException::withMessages([
                'month_to' => 'Month To must be the same as or after Month From.',
            ]);
        }

        $months = $this->monthsBetween($from, $to);

        if (count($months) > self::MAX_MONTHS) {
            throw ValidationException::withMessages([
                'month_to' => 'The month range cannot exceed '.self::MAX_MONTHS.' months.',
            ]);
        }

        $employees = $this->employeesForCategories($codes, $from, $to, $user);

        if ($employees->isEmpty()) {
            throw ValidationException::withMessages([
                'employee_category_codes' => 'No employees in the selected categories for this period.',
            ]);
        }

        $teachingIds = $employees
            ->filter(fn (Employee $employee) => $this->usesTeachingLoads($employee, $codes))
            ->map(fn (Employee $employee) => (int) $employee->employee_id)
            ->all();

        if ($teachingIds !== []) {
            $this->facultySchedule->prefetch($teachingIds, $from->toDateString(), $to->toDateString());
        }

        $includeYear = $from->year !== $to->year;
        $headers = ['NO.', 'NAME', 'DEPARTMENT', 'DATE HIRED'];

        foreach ($months as $month) {
            $headers[] = $this->monthHeading($month, $includeYear);
        }

        $headers[] = 'TOTAL';
        $rows = [];
        $hireDates = [];
        $number = 1;

        foreach ($employees as $employee) {
            $flags = [];

            foreach ($months as $month) {
                $flags[] = $this->monthFlag($employee, $codes, $month);
            }

            $window = $this->employmentWindow($employee, $codes);
            $rows[] = array_merge(
                [
                    $number,
                    $this->employeeName($employee),
                    $this->departmentLabel($employee),
                    $window['hire'] instanceof CarbonInterface ? $window['hire']->format('m/d/Y') : '',
                ],
                $flags,
                [array_sum($flags)],
            );
            $hireDates[] = $window['hire'] instanceof CarbonInterface ? $window['hire'] : null;
            $number++;
        }

        $company = BirFormSettings::all();
        $categoryLabel = $this->categoryHeading($codes);
        $companyName = mb_strtoupper(trim((string) ($company['company_name'] ?? '')));

        return new ReportGenerationResult(
            title: $report->title,
            headers: $headers,
            rows: $rows,
            meta: [
                'layout' => 'perfect_attendance',
                'company_name' => $companyName,
                'subtitle' => $categoryLabel.' PERFECT ATTENDANCE ('.$this->rangeLabel($from, $to).')',
                'list_title' => $this->listTitle($companyName, $categoryLabel),
                'lists' => $this->perfectLists($months, $rows, $hireDates),
                'hire_dates' => $hireDates,
                'prepared_by' => trim((string) $user->name),
            ],
        );
    }

    public function downloadExcel(ReportGenerationResult $result): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Perfect Attendance');
        $this->writeSheet($sheet, $result);

        return SpreadsheetDownload::stream(
            $spreadsheet,
            'Perfect_Attendance_'.now()->format('Ymd_His'),
        );
    }

    private function writeSheet(Worksheet $sheet, ReportGenerationResult $result): void
    {
        $headers = $result->headers;
        $lastColumn = Coordinate::stringFromColumnIndex(max(1, count($headers)));
        $company = (string) ($result->meta['company_name'] ?? '');
        $subtitle = (string) ($result->meta['subtitle'] ?? $result->title);

        $sheet->setCellValue('A1', $company !== '' ? $company : config('app.name'));
        $sheet->mergeCells('A1:'.$lastColumn.'1');
        $sheet->setCellValue('A2', $subtitle);
        $sheet->mergeCells('A2:'.$lastColumn.'2');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setName('Tahoma')->setSize(12);
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headerRow = 4;
        $sheet->fromArray($headers, null, 'A'.$headerRow);
        $sheet->getStyle('A'.$headerRow.':'.$lastColumn.$headerRow)->getFont()->setBold(true)->setName('Tahoma')->setSize(9);
        $sheet->getStyle('A'.$headerRow.':'.$lastColumn.$headerRow)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFFF99');
        $sheet->getStyle('A'.$headerRow.':'.$lastColumn.$headerRow)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $hireDates = $result->meta['hire_dates'] ?? [];
        $rowNumber = $headerRow + 1;
        $dateColumn = 4;
        $firstFlagColumn = 5;
        $totalColumn = count($headers);

        foreach ($result->rows as $index => $row) {
            foreach ($row as $columnIndex => $value) {
                $column = $columnIndex + 1;
                $cell = Coordinate::stringFromColumnIndex($column).$rowNumber;

                if ($column === $dateColumn && ($hireDates[$index] ?? null) instanceof CarbonInterface) {
                    $sheet->setCellValue($cell, ExcelDate::PHPToExcel($hireDates[$index]));
                    $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('mm/dd/yyyy');

                    continue;
                }

                $sheet->setCellValue($cell, $value);
            }

            $firstFlag = Coordinate::stringFromColumnIndex($firstFlagColumn).$rowNumber;
            $totalCell = Coordinate::stringFromColumnIndex($totalColumn).$rowNumber;
            $sheet->getStyle($firstFlag.':'.$totalCell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A'.$rowNumber.':'.$lastColumn.$rowNumber)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle('A'.$rowNumber.':'.$lastColumn.$rowNumber)->getFont()->setName('Tahoma')->setSize(9);
            $rowNumber++;
        }

        $sheet->getStyle('A'.$headerRow.':'.$lastColumn.$headerRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(32);
        $sheet->getColumnDimension('C')->setWidth(24);
        $sheet->getColumnDimension('D')->setWidth(14);

        for ($column = $firstFlagColumn; $column <= $totalColumn; $column++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(12);
        }
    }

    /**
     * @param  list<string>  $codes
     */
    private function monthFlag(Employee $employee, array $codes, CarbonImmutable $month): int
    {
        $window = $this->employmentWindow($employee, $codes);
        $clipped = $this->clipToEmployment($window, $month->startOfMonth(), $month->endOfMonth()->startOfDay());

        if ($clipped === null) {
            return 0;
        }

        [$from, $to] = $clipped;

        if ($this->usesTeachingLoads($employee, $codes)) {
            return $this->facultyMonthFlag($employee, $from, $to);
        }

        return $this->staffMonthFlag($employee, $from, $to);
    }

    private function facultyMonthFlag(Employee $employee, CarbonImmutable $from, CarbonImmutable $to): int
    {
        $sessions = $this->facultySchedule->sessionsByDate($employee, $from->toDateString(), $to->toDateString());

        if ($sessions->isEmpty()) {
            return 0;
        }

        foreach (TimekeepingMemoSetup::TYPES as $type) {
            $days = $this->memos->violationDaysForEmployee(
                $employee,
                $from->toDateString(),
                $to->toDateString(),
                $type,
                false,
            );

            if ($days !== []) {
                return 0;
            }
        }

        return 1;
    }

    private function staffMonthFlag(Employee $employee, CarbonImmutable $from, CarbonImmutable $to): int
    {
        $badDates = [];

        foreach (TimekeepingMemoSetup::TYPES as $type) {
            $days = $this->memos->violationDaysForEmployee(
                $employee,
                $from->toDateString(),
                $to->toDateString(),
                $type,
                false,
            );

            foreach ($days as $day) {
                $date = CarbonImmutable::parse((string) $day['work_date'])->startOfDay();

                if ($this->isRestDay($employee, $date) || ! $this->holidayPay->isRegularWorkDay((int) $employee->employee_id, $date)) {
                    continue;
                }

                $badDates[$date->toDateString()] = true;
            }
        }

        if ($badDates !== []) {
            return 0;
        }

        return $this->staffHasRequiredDay($employee, $from, $to) ? 1 : 0;
    }

    private function staffHasRequiredDay(Employee $employee, CarbonImmutable $from, CarbonImmutable $to): bool
    {
        $employee->loadMissing('timekeepingSetup.shiftCode');
        $defaultShift = $employee->timekeepingSetup?->shiftCode;
        $cursor = $from;

        while ($cursor->lte($to)) {
            if (
                ! $this->isRestDay($employee, $cursor)
                && $this->holidayPay->isRegularWorkDay((int) $employee->employee_id, $cursor)
                && $this->shiftResolver->forDate((int) $employee->employee_id, $cursor, $defaultShift) !== null
            ) {
                return true;
            }

            $cursor = $cursor->addDay();
        }

        return false;
    }

    private function isRestDay(Employee $employee, CarbonImmutable $date): bool
    {
        $dayId = LuDay::idFromDate($date);

        return $employee->timekeepingRestDays->contains(
            fn ($restDay) => (int) $restDay->day_id === $dayId,
        );
    }

    /**
     * @param  list<string>  $codes
     * @return array{hire: ?CarbonImmutable, end: ?CarbonImmutable}
     */
    private function employmentWindow(Employee $employee, array $codes): array
    {
        $hire = null;
        $end = null;
        $openEnded = false;

        foreach ($employee->employmentInformations as $info) {
            if (! $info instanceof EmployeeEmploymentInformation) {
                continue;
            }

            if (! in_array(strtolower((string) $info->user_type), $codes, true)) {
                continue;
            }

            $start = $info->hire_date ?? $info->date_effective_from;

            if ($start !== null) {
                $startDay = CarbonImmutable::parse($start)->startOfDay();
                $hire = $hire === null || $startDay->lt($hire) ? $startDay : $hire;
            }

            $stop = $info->separation_date ?? $info->last_payroll_date ?? $info->date_effective_to;

            if ($stop === null) {
                $openEnded = true;

                continue;
            }

            $stopDay = CarbonImmutable::parse($stop)->startOfDay();
            $end = $end === null || $stopDay->gt($end) ? $stopDay : $end;
        }

        return [
            'hire' => $hire,
            'end' => $openEnded ? null : $end,
        ];
    }

    /**
     * @param  array{hire: ?CarbonImmutable, end: ?CarbonImmutable}  $window
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    private function clipToEmployment(array $window, CarbonImmutable $from, CarbonImmutable $to): ?array
    {
        $hire = $window['hire'];
        $end = $window['end'];

        if ($hire !== null && $hire->gt($to)) {
            return null;
        }

        if ($end !== null && $end->lt($from)) {
            return null;
        }

        if ($hire !== null && $hire->gt($from)) {
            $from = $hire;
        }

        if ($end !== null && $end->lt($to)) {
            $to = $end;
        }

        return $to->lt($from) ? null : [$from, $to];
    }

    /**
     * @param  list<string>  $codes
     * @return Collection<int, Employee>
     */
    private function employeesForCategories(array $codes, CarbonImmutable $from, CarbonImmutable $to, User $user): Collection
    {
        $query = Employee::query()
            ->with([
                'employmentInformations',
                'campusAssignments',
                'timekeepingSetup.policy',
                'timekeepingSetup.shiftCode',
                'timekeepingSetup.holidayGroup.holidays',
                'timekeepingRestDays',
            ])
            ->whereHas('employmentInformations', function ($employment) use ($codes) {
                $employment->whereIn('user_type', $codes);
            })
            ->orderBy('last_name')
            ->orderBy('first_name');

        if (! $user->isAdmin()) {
            $query->where(function ($employees) {
                $employees->whereNull('is_confidential')
                    ->orWhere('is_confidential', false);
            });
        }

        return $query->get()->filter(function (Employee $employee) use ($codes, $from, $to) {
            return $this->clipToEmployment(
                $this->employmentWindow($employee, $codes),
                $from,
                $to->startOfDay(),
            ) !== null;
        })->values();
    }

    /**
     * @param  list<string>  $codes
     */
    private function usesTeachingLoads(Employee $employee, array $codes): bool
    {
        foreach ($employee->employmentInformations as $info) {
            if (! $info instanceof EmployeeEmploymentInformation) {
                continue;
            }

            if (! in_array(strtolower((string) $info->user_type), $codes, true)) {
                continue;
            }

            if (EmployeeCategory::usesTeachingLoads($info->user_type)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $codes
     */
    private function categoryHeading(array $codes): string
    {
        $names = EmployeeCategory::query()
            ->whereIn('code', $codes)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name')
            ->map(fn ($name) => mb_strtoupper(trim((string) $name)))
            ->filter()
            ->values()
            ->all();

        return $names === [] ? 'EMPLOYEE' : implode(', ', $names);
    }

    private function employeeName(Employee $employee): string
    {
        $last = trim((string) $employee->last_name);
        $given = trim(implode(' ', array_filter([
            trim((string) $employee->first_name),
            trim((string) $employee->middle_name),
        ])));

        if ($last === '') {
            return $given;
        }

        return $given === '' ? $last : $last.', '.$given;
    }

    private function departmentLabel(Employee $employee): string
    {
        $department = trim((string) $employee->department);

        if ($department !== '') {
            return $department;
        }

        $assignment = $employee->campusAssignments->first(
            fn (EmployeeCampusAssignment $row) => (bool) $row->is_primary,
        ) ?? $employee->campusAssignments->first();

        $department = trim((string) ($assignment?->department ?? ''));

        if ($department !== '') {
            return $department;
        }

        return trim((string) ($employee->college ?: $assignment?->college ?? ''));
    }

    /**
     * Employees with perfect attendance, one section per month.
     *
     * @param  list<CarbonImmutable>  $months
     * @param  list<array<int, int|string>>  $rows
     * @param  list<CarbonInterface|null>  $hireDates
     * @return list<array{label: string, rows: list<array{no: int, name: string, department: string, starting_date: string}>}>
     */
    private function perfectLists(array $months, array $rows, array $hireDates): array
    {
        $lists = [];

        foreach ($months as $index => $month) {
            $people = [];
            $number = 1;
            $flagColumn = 4 + $index;

            foreach ($rows as $rowIndex => $row) {
                if ((int) ($row[$flagColumn] ?? 0) !== 1) {
                    continue;
                }

                $hire = $hireDates[$rowIndex] ?? null;
                $people[] = [
                    'no' => $number,
                    'name' => (string) ($row[1] ?? ''),
                    'department' => (string) ($row[2] ?? ''),
                    'starting_date' => $hire instanceof CarbonInterface ? $hire->format('n/j/Y') : '',
                ];
                $number++;
            }

            $lists[] = [
                'label' => $month->format('F Y'),
                'rows' => $people,
            ];
        }

        return $lists;
    }

    private function listTitle(string $companyName, string $categoryLabel): string
    {
        $short = '';
        if ($companyName !== '') {
            $short = strtoupper((string) strtok($companyName, ' '));
        }

        return trim('PERFECT ATTENDANCE - '.trim($short.' '.$categoryLabel));
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function monthsBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $months = [];
        $cursor = $from->startOfMonth();
        $last = $to->startOfMonth();

        while ($cursor->lte($last)) {
            $months[] = $cursor;
            $cursor = $cursor->addMonth();
        }

        return $months;
    }

    private function monthHeading(CarbonImmutable $month, bool $includeYear): string
    {
        $label = strtoupper($month->format('F'));

        return $includeYear ? $label.' '.$month->year : $label;
    }

    private function rangeLabel(CarbonImmutable $from, CarbonImmutable $to): string
    {
        if ($from->format('Y-m') === $to->format('Y-m')) {
            return strtoupper($from->format('F')).' '.$from->year;
        }

        if ($from->year === $to->year) {
            return strtoupper($from->format('F')).' - '.strtoupper($to->format('F')).' '.$to->year;
        }

        return strtoupper($from->format('F')).' '.$from->year.' - '.strtoupper($to->format('F')).' '.$to->year;
    }
}
