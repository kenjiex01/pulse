<?php

namespace App\Services;

use App\Models\DeductionType;
use App\Models\Employee;
use App\Models\EmployeeCategory;
use App\Models\EmployeeEmploymentInformation;
use App\Models\EmployeeLoan;
use App\Models\EmployeeSalary;
use App\Models\IncomeType;
use App\Models\PayrollBatch;
use App\Models\PayrollBatchDetail;
use App\Models\PayrollBatchStatus;
use App\Models\PayrollCalendar;
use App\Models\PayrollDeduction;
use App\Models\PayrollIncome;
use App\Models\PayrollLeave;
use App\Models\PayrollLoanPayment;
use App\Models\PayrollSettingOther;
use App\Models\PayType;
use App\Models\RawPayrollDeduction;
use App\Models\RawPayrollIncome;
use App\Models\RawPayrollLeave;
use App\Models\RawPayrollTransaction;
use App\Models\ShiftCode;
use App\Models\TimekeepingPolicy;
use App\Models\User;
use App\Models\WithholdingTaxComputation;
use App\Support\EmployeePayrollPeriod;
use App\Support\PayrollCalendarWorkingDays;
use App\Support\PayrollPeriodComputation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PayrollBatchService
{
    public function __construct(
        private readonly EmployeeLoadPayrollService $employeeLoadPayroll,
        private readonly TimeLogsPayrollService $timeLogsPayroll,
        private readonly FacultyLoadPayrollService $facultyLoadPayroll,
        private readonly PayrollAttendanceLeaveService $attendanceLeavePayroll,
        private readonly PayrollOvertimeService $overtimePayroll,
        private readonly EmployeeOvertimeApprovalService $overtimeApprovals,
        private readonly PayrollHoursWorkedPayrollService $hoursWorkedPayroll,
        private readonly GovernmentDeductionPayrollService $governmentDeductionPayroll,
        private readonly EmployeeSalaryResolverService $salaryResolver,
        private readonly PayrollAttendanceDayPersistenceService $attendanceDayPersistence,
        private readonly LoanPayrollService $loanPayroll,
        private readonly EmployeeDeductionPayrollService $employeeDeductionPayroll,
        private readonly PayrollDisputeService $disputePayroll,
        private readonly EmployeeRequestPayrollService $employeeRequestPayroll,
        private readonly ManualAttendanceDeductionService $manualAttendanceDeductions,
        private readonly FacultyConsultationAllowancePayrollService $facultyConsultationAllowance,
        private readonly StaffAllowancePayrollService $staffAllowancePayroll,
    ) {}

    /**
     * @return array{
     *     payTypes: \Illuminate\Database\Eloquent\Collection<int, PayType>,
     *     taxComputations: \Illuminate\Database\Eloquent\Collection<int, WithholdingTaxComputation>,
     *     suggestedBatchNo: int,
     *     yearsByPayType: array<int|string, list<int>>,
     *     periodsByPayType: array<int|string, array<int|string, list<array{id: int, label: string}>>>,
     *     postedSourceBatches: list<array{id: int, label: string}>
     * }
     */
    public function formData(bool $forUpload = false): array
    {
        $payTypes = PayType::query()
            ->when($forUpload, fn (Builder $query) => $query->whereNotIn('pay_type_id', PayType::NON_SALARY_PAY_TYPES))
            ->orderBy('pay_type_id')
            ->get();
        $taxComputations = WithholdingTaxComputation::query()
            ->orderBy('withholding_tax_computation_id')
            ->get();
        $suggestedBatchNo = $this->suggestedBatchNo();

        $calendarPeriods = PayrollCalendar::query()
            ->when($forUpload, fn (Builder $query) => $query->whereNotIn(
                'payroll_calendar_id',
                $this->postedPayrollCalendarIds(),
            ))
            ->orderByDesc('pay_year')
            ->orderBy('pay_period')
            ->get();

        $yearsByPayType = $calendarPeriods
            ->groupBy('pay_type_id')
            ->map(fn (Collection $periods) => $periods
                ->pluck('pay_year')
                ->map(fn ($year) => (int) $year)
                ->unique()
                ->sortDesc()
                ->values()
                ->all())
            ->all();

        $periodsByPayType = $calendarPeriods
            ->groupBy('pay_type_id')
            ->map(function (Collection $periods) {
                return $periods
                    ->groupBy(fn (PayrollCalendar $period) => (int) $period->pay_year)
                    ->map(function (Collection $yearPeriods) {
                        return $yearPeriods
                            ->map(fn (PayrollCalendar $period) => [
                                'id' => $period->payroll_calendar_id,
                                'label' => $period->formattedPayPeriod()
                                    .' ('.$period->dt_from->format('M j')
                                    .' – '.$period->dt_to->format('M j, Y').')',
                            ])
                            ->values()
                            ->all();
                    })
                    ->all();
            })
            ->all();

        $postedSourceBatches = $forUpload ? [] : $this->postedSourceBatchOptions();

        return compact('payTypes', 'taxComputations', 'suggestedBatchNo', 'yearsByPayType', 'periodsByPayType', 'postedSourceBatches');
    }

    public function assertCalendarOpenForUpload(int $calendarId): void
    {
        if (in_array($calendarId, $this->postedPayrollCalendarIds(), true)) {
            throw ValidationException::withMessages([
                'payroll_calendar_id' => 'The selected pay period has a posted payroll batch and cannot accept uploads.',
            ]);
        }
    }

    /**
     * @return list<int>
     */
    private function postedPayrollCalendarIds(): array
    {
        return PayrollBatch::query()
            ->where('payroll_batch_status_id', PayrollBatchStatus::POSTED)
            ->distinct()
            ->pluck('payroll_calendar_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return list<array{id: int, label: string}>
     */
    private function postedSourceBatchOptions(): array
    {
        return PayrollBatch::query()
            ->where('payroll_batch_status_id', PayrollBatchStatus::POSTED)
            ->whereHas('payrollCalendar', fn (Builder $query) => $query->whereNotIn('pay_type_id', PayType::NON_SALARY_PAY_TYPES))
            ->with(['payrollCalendar.payType'])
            ->orderByDesc('batch_no')
            ->get()
            ->map(fn (PayrollBatch $batch) => [
                'id' => (int) $batch->payroll_batch_id,
                'label' => $batch->sourceOptionLabel(),
            ])
            ->values()
            ->all();
    }

    /**
     * Pay earned on the selected posted batches, excluding holiday pay, divided by 12.
     * Hours worked on a holiday are stored as Holiday Pay and are left out.
     *
     * @param  list<int>  $sourceBatchIds
     */
    public function thirteenthMonthPay(int $employeeId, array $sourceBatchIds): float
    {
        $sourceBatchIds = array_values(array_unique(array_filter(array_map('intval', $sourceBatchIds))));

        if ($employeeId <= 0 || $sourceBatchIds === []) {
            return 0.0;
        }

        $query = PayrollIncome::query()
            ->whereHas('payrollBatchDetail', function (Builder $query) use ($employeeId, $sourceBatchIds) {
                $query->where('employee_id', $employeeId)
                    ->whereIn('payroll_batch_id', $sourceBatchIds);
            });

        $holidayIncomeTypeIds = $this->holidayPayIncomeTypeIds();

        if ($holidayIncomeTypeIds !== []) {
            $query->where(function (Builder $query) use ($holidayIncomeTypeIds) {
                $query->whereNull('income_type_id')
                    ->orWhereNotIn('income_type_id', $holidayIncomeTypeIds);
            });
        }

        $gross = (float) $query->sum(DB::raw('COALESCE(taxable, 0) + COALESCE(non_taxable, 0)'));

        return round($gross / 12, 2);
    }

    /**
     * Holiday Pay income types. Worked and unworked holiday amounts are posted on these lines.
     *
     * @return list<int>
     */
    private function holidayPayIncomeTypeIds(): array
    {
        return IncomeType::query()
            ->where(function (Builder $query) {
                $query->where('income_type_code', 'like', '%HOL%')
                    ->orWhere('income_type_code', 'like', 'HPAY');
            })
            ->pluck('income_type_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function prepareThirteenthMonthDetail(PayrollBatchDetail $detail): void
    {
        $batch = $detail->payrollBatch;

        if ($batch === null) {
            return;
        }

        $sourceIds = $batch->sourceLinks()
            ->pluck('source_payroll_batch_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $amount = $this->thirteenthMonthPay((int) $detail->employee_id, $sourceIds);

        if ($amount <= 0) {
            return;
        }

        $incomeType = IncomeType::query()->where('income_type_code', '13TH')->first();

        if ($incomeType === null) {
            throw ValidationException::withMessages([
                'batch' => '13th Month Pay income type is not set up.',
            ]);
        }

        $nonTaxable = $incomeType->is_non_taxable ? $amount : 0.0;
        $taxable = $incomeType->is_non_taxable ? 0.0 : $amount;

        PayrollIncome::query()->create([
            'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
            'income_type_id' => $incomeType->income_type_id,
            'taxable' => $taxable,
            'non_taxable' => $nonTaxable,
            'orig_taxable' => $taxable,
            'orig_non_taxable' => $nonTaxable,
            'is_manual' => false,
            'is_editable' => true,
            'is_deletable' => true,
        ]);
    }

    /**
     * Leave Days on the Special pay period × the employee's daily rate, posted as Basic Income.
     */
    public function specialLeavePay(int $employeeId, PayrollCalendar $calendar): array
    {
        $leaveDays = (float) ($calendar->leave_days ?? 0);
        $salary = $this->specialLeaveSalary($employeeId, $calendar);
        $dailyRate = $salary !== null ? $this->specialLeaveDailyRate($salary) : null;

        if ($leaveDays <= 0 || $dailyRate === null || $dailyRate <= 0) {
            return ['days' => $leaveDays, 'hours' => 0.0, 'daily_rate' => (float) ($dailyRate ?? 0), 'amount' => 0.0];
        }

        $hoursPerDay = (float) ($salary->hours_per_day ?? 0);

        return [
            'days' => $leaveDays,
            'hours' => $hoursPerDay > 0 ? round($leaveDays * $hoursPerDay, 4) : 0.0,
            'daily_rate' => round($dailyRate, 4),
            'amount' => round($dailyRate * $leaveDays, 2),
        ];
    }

    private function prepareSpecialLeaveDetail(PayrollBatchDetail $detail): void
    {
        $calendar = $detail->payrollBatch?->payrollCalendar;

        if ($calendar === null) {
            return;
        }

        $incomeType = IncomeType::query()->where('is_default_basic', true)->orderBy('income_type_id')->first()
            ?? IncomeType::query()->where('income_type_code', 'BASC')->first();

        if ($incomeType === null) {
            throw ValidationException::withMessages([
                'batch' => 'Basic Income type is not set up.',
            ]);
        }

        $pay = $this->specialLeavePay((int) $detail->employee_id, $calendar);

        if ($pay['amount'] <= 0) {
            return;
        }

        $nonTaxable = $incomeType->is_non_taxable ? $pay['amount'] : 0.0;
        $taxable = $incomeType->is_non_taxable ? 0.0 : $pay['amount'];

        PayrollIncome::query()->create([
            'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
            'income_type_id' => $incomeType->income_type_id,
            'days' => $pay['days'],
            'hours' => $pay['hours'],
            'taxable' => $taxable,
            'non_taxable' => $nonTaxable,
            'orig_taxable' => $taxable,
            'orig_non_taxable' => $nonTaxable,
            'remarks' => rtrim(rtrim(number_format($pay['days'], 2, '.', ''), '0'), '.').' leave day(s) × '.number_format($pay['daily_rate'], 2),
            'is_manual' => false,
            'is_editable' => true,
            'is_deletable' => true,
        ]);
    }

    /**
     * Salary in effect on the pay period's Date To, from an employment in the pay period's categories.
     */
    private function specialLeaveSalary(int $employeeId, PayrollCalendar $calendar): ?EmployeeSalary
    {
        $userTypes = $this->calendarUserTypes($calendar);

        return EmployeeSalary::query()
            ->whereNotIn('pay_type_id', PayType::NON_SALARY_PAY_TYPES)
            ->where('date_effective_from', '<=', $calendar->dt_to)
            ->where(function (Builder $query) use ($calendar) {
                $query->whereNull('date_effective_to')
                    ->orWhere('date_effective_to', '>=', $calendar->dt_to);
            })
            ->whereHas('employmentInformation', function (Builder $employment) use ($employeeId, $userTypes) {
                $employment->where('employee_id', $employeeId)
                    ->whereNull('lineage_employment_info_id');

                if ($userTypes !== []) {
                    $employment->whereIn('user_type', $userTypes);
                }
            })
            ->with('incomes.incomeType')
            ->orderByDesc('date_effective_from')
            ->orderByDesc('employee_salary_id')
            ->first();
    }

    private function specialLeaveDailyRate(EmployeeSalary $salary): ?float
    {
        $hoursPerDay = (float) ($salary->hours_per_day ?? 0);

        if ($salary->use_basic_income_as_hourly_rate && $hoursPerDay <= 0) {
            $hoursPerDay = 8.0;
        }

        $hourly = $salary->preciseHourlyRate();

        if ($hourly !== null && $hourly > 0 && $hoursPerDay > 0) {
            return $hourly * $hoursPerDay;
        }

        return $this->employeeLoadPayroll->dailyRate($salary);
    }

    public function suggestedBatchNo(): int
    {
        $lastBatchNo = (int) PayrollSettingOther::settings()->last_batch_no;

        return max(1, $lastBatchNo + 1);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function validate(array $input): array
    {
        $calendarId = (int) ($input['payroll_calendar_id'] ?? 0);

        return validator($input, [
            'batch_no' => [
                'required',
                'integer',
                'min:1',
                'max:99999999',
                Rule::unique('trn_payroll_batches', 'batch_no')
                    ->where(fn ($query) => $query
                        ->where('payroll_calendar_id', $calendarId)
                        ->whereNull('deleted_at')),
            ],
            'pay_type_id' => ['required', Rule::exists('lu_pay_types', 'pay_type_id')],
            'pay_year' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
                Rule::exists('tbl_payroll_calendar', 'pay_year')
                    ->where(fn ($query) => $query->where('pay_type_id', (int) ($input['pay_type_id'] ?? 0))),
            ],
            'payroll_calendar_id' => ['required', Rule::exists('tbl_payroll_calendar', 'payroll_calendar_id')],
            'withholding_tax_computation_id' => [
                'required',
                Rule::exists('lu_withholding_tax_computations', 'withholding_tax_computation_id'),
            ],
            'include_all_employees' => ['sometimes', 'boolean'],
            'source_payroll_batch_ids' => [
                Rule::excludeIf(fn () => (int) ($input['pay_type_id'] ?? 0) !== PayType::THIRTEENTH_MONTH),
                'required',
                'array',
                'min:1',
            ],
            'source_payroll_batch_ids.*' => [
                Rule::excludeIf(fn () => (int) ($input['pay_type_id'] ?? 0) !== PayType::THIRTEENTH_MONTH),
                'integer',
                'distinct',
                Rule::exists('trn_payroll_batches', 'payroll_batch_id')->where(function ($query) {
                    $query->where('payroll_batch_status_id', PayrollBatchStatus::POSTED)
                        ->whereNull('deleted_at')
                        ->whereIn('payroll_calendar_id', function ($calendar) {
                            $calendar->select('payroll_calendar_id')
                                ->from('tbl_payroll_calendar')
                                ->whereNotIn('pay_type_id', PayType::NON_SALARY_PAY_TYPES);
                        });
                }),
            ],
        ], [
            'source_payroll_batch_ids.required' => 'Select at least one posted payroll batch to include in 13th month pay.',
            'source_payroll_batch_ids.min' => 'Select at least one posted payroll batch to include in 13th month pay.',
            'source_payroll_batch_ids.*.exists' => 'Only posted payroll batches can be included in 13th month pay.',
        ])->validate();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(User $user, array $validated): PayrollBatch
    {
        $calendar = PayrollCalendar::query()->findOrFail($validated['payroll_calendar_id']);

        if ((int) $calendar->pay_type_id !== (int) $validated['pay_type_id']) {
            throw ValidationException::withMessages([
                'payroll_calendar_id' => 'The selected pay period does not match the pay type.',
            ]);
        }

        if ((int) $calendar->pay_year !== (int) $validated['pay_year']) {
            throw ValidationException::withMessages([
                'payroll_calendar_id' => 'The selected pay period does not match the pay year.',
            ]);
        }

        return DB::transaction(function () use ($user, $validated, $calendar) {
            $batch = PayrollBatch::query()->create([
                'payroll_calendar_id' => $calendar->payroll_calendar_id,
                'batch_no' => (int) $validated['batch_no'],
                'created_by_id' => $user->id,
                'dt_created' => now(),
                'payroll_batch_status_id' => PayrollBatchStatus::PENDING,
                'withholding_tax_computation_id' => (int) $validated['withholding_tax_computation_id'],
            ]);

            if ((int) $calendar->pay_type_id === PayType::THIRTEENTH_MONTH) {
                foreach (array_unique(array_map('intval', $validated['source_payroll_batch_ids'] ?? [])) as $sourceBatchId) {
                    $batch->sourceLinks()->create([
                        'source_payroll_batch_id' => $sourceBatchId,
                    ]);
                }
            }

            if (! empty($validated['include_all_employees'])) {
                $batch->load('payrollCalendar');
                $this->attachEligibleEmployees($batch);
            }

            PayrollSettingOther::settings()->update([
                'last_batch_no' => (int) $validated['batch_no'],
            ]);

            return $batch->fresh(['payrollCalendar.payType', 'status', 'createdBy']);
        });
    }

    public function isBatchEditable(PayrollBatch $batch): bool
    {
        return in_array((int) $batch->payroll_batch_status_id, [
            PayrollBatchStatus::PENDING,
            PayrollBatchStatus::LOCKED,
            PayrollBatchStatus::PROCESSED,
        ], true);
    }

    /**
     * Soft-delete payroll batches that are not posted or in posting workflow (Pending, Locked, or Processed only).
     *
     * @param  list<int>  $ids
     */
    public function purgeBatches(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        $deletableStatuses = [
            PayrollBatchStatus::PENDING,
            PayrollBatchStatus::LOCKED,
            PayrollBatchStatus::PROCESSED,
        ];

        return DB::transaction(function () use ($ids, $deletableStatuses) {
            $batches = PayrollBatch::query()
                ->whereIn('payroll_batch_id', $ids)
                ->whereIn('payroll_batch_status_id', $deletableStatuses)
                ->get();

            foreach ($batches as $batch) {
                $batch->delete();
            }

            return $batches->count();
        });
    }

    public function canProcessBatch(PayrollBatch $batch): bool
    {
        return (int) $batch->payroll_batch_status_id === PayrollBatchStatus::PENDING
            && $batch->details()->exists();
    }

    public function canReprocessBatch(PayrollBatch $batch): bool
    {
        return (int) $batch->payroll_batch_status_id === PayrollBatchStatus::PROCESSED
            && $batch->details()->exists();
    }

    public function canPostBatch(PayrollBatch $batch): bool
    {
        return (int) $batch->payroll_batch_status_id === PayrollBatchStatus::PROCESSED
            && $batch->details()->exists();
    }

    public function canUnpostBatch(PayrollBatch $batch): bool
    {
        return (int) $batch->payroll_batch_status_id === PayrollBatchStatus::POSTED;
    }

    public function detailHasPayrollData(PayrollBatchDetail $detail): bool
    {
        return $detail->incomes()->exists() || $detail->deductions()->exists();
    }

    /**
     * @param  array{
     *     income_type_id: int,
     *     hours?: float|null,
     *     days?: float|null,
     *     taxable?: float|null,
     *     non_taxable?: float|null
     * }  $validated
     */
    public function addIncomeToDetail(PayrollBatch $batch, PayrollBatchDetail $detail, array $validated): PayrollIncome
    {
        $this->assertDetailLinesEditable($batch, $detail, 'income');
        $attributes = $this->manualIncomeAttributes($validated);

        return DB::transaction(function () use ($batch, $detail, $attributes) {
            $income = PayrollIncome::query()->create([
                ...$attributes,
                'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                'is_manual' => true,
                'is_editable' => true,
                'is_deletable' => true,
            ]);

            $detail->load('incomes');
            $this->governmentDeductionPayroll->refreshGovernmentDeductionsForDetail($detail, $batch);

            return $income->load('incomeType');
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateIncomeOnDetail(PayrollBatch $batch, PayrollBatchDetail $detail, PayrollIncome $income, array $validated): PayrollIncome
    {
        $this->assertManualLine($batch, $detail, (int) $income->payroll_batch_detail_id, (bool) $income->is_manual, 'income');
        $attributes = $this->manualIncomeAttributes($validated);

        return DB::transaction(function () use ($batch, $detail, $income, $attributes) {
            $income->update($attributes);

            $detail->load('incomes');
            $this->governmentDeductionPayroll->refreshGovernmentDeductionsForDetail($detail, $batch);

            return $income->load('incomeType');
        });
    }

    public function deleteIncomeFromDetail(PayrollBatch $batch, PayrollBatchDetail $detail, PayrollIncome $income): void
    {
        $this->assertManualLine($batch, $detail, (int) $income->payroll_batch_detail_id, (bool) $income->is_manual, 'income');

        DB::transaction(function () use ($batch, $detail, $income) {
            $income->delete();

            $detail->load('incomes');
            $this->governmentDeductionPayroll->refreshGovernmentDeductionsForDetail($detail, $batch);
        });
    }

    /**
     * @param  array{
     *     deduction_type_id: int,
     *     hours?: float|null,
     *     days?: float|null,
     *     employee_amount?: float|null,
     *     employer_amount?: float|null,
     *     reference_number?: string|null,
     *     reference_date?: string|null
     * }  $validated
     */
    public function addDeductionToDetail(PayrollBatch $batch, PayrollBatchDetail $detail, array $validated): PayrollDeduction
    {
        $this->assertDetailLinesEditable($batch, $detail, 'deduction');
        $attributes = $this->manualDeductionAttributes($detail, $validated);

        return DB::transaction(function () use ($detail, $attributes) {
            return PayrollDeduction::query()->create([
                ...$attributes,
                'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                'is_manual' => true,
                'is_editable' => true,
                'is_deletable' => true,
            ])->load('deductionType');
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateDeductionOnDetail(PayrollBatch $batch, PayrollBatchDetail $detail, PayrollDeduction $deduction, array $validated): PayrollDeduction
    {
        $this->assertManualLine($batch, $detail, (int) $deduction->payroll_batch_detail_id, (bool) $deduction->is_manual, 'deduction');
        $attributes = $this->manualDeductionAttributes($detail, $validated);

        $deduction->update($attributes);

        return $deduction->load('deductionType');
    }

    public function deleteDeductionFromDetail(PayrollBatch $batch, PayrollBatchDetail $detail, PayrollDeduction $deduction): void
    {
        $this->assertManualLine($batch, $detail, (int) $deduction->payroll_batch_detail_id, (bool) $deduction->is_manual, 'deduction');

        $deduction->delete();
    }

    /**
     * Employee loans that can still be deducted on this batch detail.
     *
     * @return Collection<int, EmployeeLoan>
     */
    public function loansAvailableForDetail(PayrollBatchDetail $detail): Collection
    {
        if ($detail->employee_id === null) {
            return collect();
        }

        return EmployeeLoan::query()
            ->with(['loanType', 'payments'])
            ->where('employee_id', $detail->employee_id)
            ->orderByDesc('dt_loan')
            ->orderByDesc('employee_loan_id')
            ->get()
            ->filter(fn (EmployeeLoan $loan) => $loan->loanBalance() + $this->paymentOnDetail($loan, $detail) > 0)
            ->values();
    }

    /**
     * @param  array{employee_loan_id: int, payment: float|string, penalty?: float|string|null}  $validated
     */
    public function addLoanPaymentToDetail(PayrollBatch $batch, PayrollBatchDetail $detail, array $validated): PayrollLoanPayment
    {
        $this->assertDetailLinesEditable($batch, $detail, 'loan');

        $loan = $this->loanForDetail($detail, (int) $validated['employee_loan_id']);

        $hasManual = $detail->loanPayments()
            ->where('employee_loan_id', $loan->employee_loan_id)
            ->where('is_manual', true)
            ->exists();

        if ($hasManual) {
            throw ValidationException::withMessages([
                'employee_loan_id' => 'This loan already has a manual deduction in this batch. Edit that line instead.',
            ]);
        }

        $attributes = $this->manualLoanPaymentAttributes($loan, $validated, $this->paymentOnDetail($loan, $detail));

        return DB::transaction(function () use ($detail, $loan, $attributes) {
            $detail->loanPayments()
                ->where('employee_loan_id', $loan->employee_loan_id)
                ->where(fn (Builder $query) => $query->where('is_manual', false)->orWhereNull('is_manual'))
                ->withTrashed()
                ->each(fn (PayrollLoanPayment $payment) => $payment->forceDelete());

            return PayrollLoanPayment::query()->create([
                ...$attributes,
                'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                'employee_loan_id' => $loan->employee_loan_id,
                'is_manual' => true,
                'is_editable' => true,
                'is_deletable' => true,
            ])->load('employeeLoan.loanType');
        });
    }

    /**
     * @param  array{payment: float|string, penalty?: float|string|null}  $validated
     */
    public function updateLoanPaymentOnDetail(PayrollBatch $batch, PayrollBatchDetail $detail, PayrollLoanPayment $payment, array $validated): PayrollLoanPayment
    {
        $this->assertManualLine($batch, $detail, (int) $payment->payroll_batch_detail_id, (bool) $payment->is_manual, 'loan');

        $loan = $this->loanForDetail($detail, (int) $payment->employee_loan_id);
        $payment->update($this->manualLoanPaymentAttributes($loan, $validated, $payment->amount()));

        return $payment->load('employeeLoan.loanType');
    }

    public function deleteLoanPaymentFromDetail(PayrollBatch $batch, PayrollBatchDetail $detail, PayrollLoanPayment $payment): void
    {
        $this->assertManualLine($batch, $detail, (int) $payment->payroll_batch_detail_id, (bool) $payment->is_manual, 'loan');

        $payment->delete();
    }

    private function loanForDetail(PayrollBatchDetail $detail, int $employeeLoanId): EmployeeLoan
    {
        $loan = EmployeeLoan::query()
            ->with('loanType')
            ->where('employee_id', $detail->employee_id)
            ->find($employeeLoanId);

        if ($loan === null) {
            throw ValidationException::withMessages([
                'employee_loan_id' => 'Select a loan that belongs to this employee.',
            ]);
        }

        return $loan;
    }

    private function paymentOnDetail(EmployeeLoan $loan, PayrollBatchDetail $detail): float
    {
        $payments = $loan->relationLoaded('payments')
            ? $loan->payments
            : $loan->payments()->get();

        return round($payments
            ->where('payroll_batch_detail_id', $detail->payroll_batch_detail_id)
            ->sum(fn (PayrollLoanPayment $payment) => $payment->amount()), 2);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{payment: float, penalty: float}
     */
    private function manualLoanPaymentAttributes(EmployeeLoan $loan, array $validated, float $amountReplaced): array
    {
        $payment = round((float) ($validated['payment'] ?? 0), 2);
        $penalty = round((float) ($validated['penalty'] ?? 0), 2);

        if ($payment <= 0) {
            throw ValidationException::withMessages([
                'payment' => 'Payment must be greater than zero.',
            ]);
        }

        $available = round($loan->loanBalance() + $amountReplaced, 2);

        if ($payment + $penalty > $available) {
            throw ValidationException::withMessages([
                'payment' => 'Payment plus penalty cannot exceed the loan balance of '.number_format($available, 2).'.',
            ]);
        }

        return [
            'payment' => $payment,
            'penalty' => $penalty,
        ];
    }

    private function assertDetailLinesEditable(PayrollBatch $batch, PayrollBatchDetail $detail, string $lineLabel): void
    {
        if ((int) $detail->payroll_batch_id !== (int) $batch->payroll_batch_id) {
            abort(404);
        }

        if (! $this->isBatchEditable($batch)) {
            throw ValidationException::withMessages([
                'batch' => 'This payroll batch cannot be modified.',
            ]);
        }

        if (! $this->detailHasPayrollData($detail)) {
            throw ValidationException::withMessages([
                'batch' => 'Process the payroll batch first before adding '.$lineLabel.' lines.',
            ]);
        }
    }

    /**
     * Only lines added by a user (is_manual) may be edited or deleted; system-computed lines are rebuilt on Process/Reprocess.
     */
    private function assertManualLine(PayrollBatch $batch, PayrollBatchDetail $detail, int $lineDetailId, bool $isManual, string $lineLabel): void
    {
        if ((int) $detail->payroll_batch_id !== (int) $batch->payroll_batch_id || $lineDetailId !== (int) $detail->payroll_batch_detail_id) {
            abort(404);
        }

        if (! $this->isBatchEditable($batch)) {
            throw ValidationException::withMessages([
                'batch' => 'This payroll batch cannot be modified.',
            ]);
        }

        if (! $isManual) {
            throw ValidationException::withMessages([
                'batch' => 'System-computed '.$lineLabel.' lines cannot be edited or deleted. Only manually added lines can be changed.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function manualIncomeAttributes(array $validated): array
    {
        $taxable = round((float) ($validated['taxable'] ?? 0), 2);
        $nonTaxable = round((float) ($validated['non_taxable'] ?? 0), 2);

        if ($taxable <= 0 && $nonTaxable <= 0) {
            throw ValidationException::withMessages([
                'taxable' => 'Enter a taxable and/or non-taxable amount greater than zero.',
            ]);
        }

        $incomeType = IncomeType::query()->find((int) $validated['income_type_id']);

        if ($incomeType === null) {
            throw ValidationException::withMessages([
                'income_type_id' => 'Invalid income type.',
            ]);
        }

        $hours = isset($validated['hours']) ? round((float) $validated['hours'], 4) : null;
        $days = isset($validated['days']) ? round((float) $validated['days'], 4) : null;
        $code = $incomeType->income_type_code;

        if (in_array($code, ['BASC', 'OVRT'], true)) {
            if ($hours === null || $hours <= 0) {
                throw ValidationException::withMessages([
                    'hours' => 'Hours is required and must be greater than zero for Basic (BASC) and Overtime (OVRT).',
                ]);
            }

            if ($days === null || $days <= 0) {
                throw ValidationException::withMessages([
                    'days' => 'Days is required and must be greater than zero for Basic (BASC) and Overtime (OVRT).',
                ]);
            }
        } else {
            $hours = $hours !== null && $hours > 0 ? $hours : null;
            $days = $days !== null && $days > 0 ? $days : null;
        }

        return [
            'income_type_id' => (int) $incomeType->income_type_id,
            'hours' => $hours,
            'days' => $days,
            'taxable' => $taxable,
            'non_taxable' => $nonTaxable,
            'orig_taxable' => $taxable,
            'orig_non_taxable' => $nonTaxable,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function manualDeductionAttributes(PayrollBatchDetail $detail, array $validated): array
    {
        $deductionType = DeductionType::query()->find((int) $validated['deduction_type_id']);

        if (! $deductionType || $deductionType->is_valid_govt_deduction) {
            throw ValidationException::withMessages([
                'deduction_type_id' => 'Government deductions cannot be added manually. They are computed automatically.',
            ]);
        }

        $employeeAmount = round((float) ($validated['employee_amount'] ?? 0), 2);
        $employerAmount = round((float) ($validated['employer_amount'] ?? 0), 2);
        $hours = isset($validated['hours']) && $validated['hours'] !== '' ? round((float) $validated['hours'], 4) : null;
        $days = isset($validated['days']) ? round((float) $validated['days'], 4) : null;
        $referenceDate = $validated['reference_date'] ?? null;
        $code = $deductionType->deduction_type_code;
        $timeIn = null;
        $timeOut = null;

        if (ManualAttendanceDeductionService::isAttendanceCode($code)) {
            $isLate = $code === ManualAttendanceDeductionService::LATE;
            $timeField = $isLate ? 'time_in' : 'time_out';
            $time = $this->manualAttendanceDeductions->normalizeTime($validated[$timeField] ?? null);

            if (empty($referenceDate)) {
                throw ValidationException::withMessages([
                    'reference_date' => 'Reference date (work date) is required for Late (LTDE) and Undertime (UTDE).',
                ]);
            }

            if ($time === null) {
                throw ValidationException::withMessages([
                    $timeField => ($isLate ? 'Time In' : 'Time Out').' is required for '.($isLate ? 'Late (LTDE)' : 'Undertime (UTDE)').'.',
                ]);
            }

            $preview = $this->manualAttendanceDeductions->preview(
                $detail,
                $code,
                Carbon::parse((string) $referenceDate)->toDateString(),
                $time,
                $hours,
            );

            if (($preview['hours'] ?? null) === null || $preview['hours'] <= 0) {
                throw ValidationException::withMessages([
                    'hours' => $preview['message'] ?? 'Hours is required and must be greater than zero for Late (LTDE) and Undertime (UTDE).',
                ]);
            }

            if (! $preview['ok'] || $preview['amount'] === null) {
                throw ValidationException::withMessages([
                    'employee_amount' => $preview['message'] ?? 'Unable to compute the employee amount.',
                ]);
            }

            $hours = $preview['hours'];
            $days = 1;
            $employeeAmount = $preview['amount'];
            $employerAmount = 0.0;
            $timeIn = $isLate ? $time : null;
            $timeOut = $isLate ? null : $time;
        } else {
            $hours = null;
            $days = $days !== null && $days > 0 ? $days : null;
        }

        if ($employeeAmount <= 0 && $employerAmount <= 0) {
            throw ValidationException::withMessages([
                'employee_amount' => 'Enter an employee amount and/or employer share greater than zero.',
            ]);
        }

        return [
            'deduction_type_id' => $deductionType->deduction_type_id,
            'hours' => $hours,
            'days' => $days,
            'employee_amount' => $employeeAmount,
            'employer_amount' => $employerAmount,
            'reference_number' => $validated['reference_number'] ?? null,
            'dt_reference' => ! empty($referenceDate) ? Carbon::parse((string) $referenceDate) : null,
            'time_in' => $timeIn,
            'time_out' => $timeOut,
        ];
    }

    public function processBatch(User $user, PayrollBatch $batch): int
    {
        if (! $this->canProcessBatch($batch)) {
            throw ValidationException::withMessages([
                'batch' => 'This payroll batch cannot be processed.',
            ]);
        }

        $details = PayrollBatchDetail::query()
            ->where('payroll_batch_id', $batch->payroll_batch_id)
            ->with(['payrollBatch.payrollCalendar', 'employee.timekeepingSetup.policy', 'employee.timekeepingSetup.shiftCode'])
            ->get();

        $processed = 0;

        DB::transaction(function () use ($user, $batch, $details, &$processed) {
            foreach ($details as $detail) {
                $this->prepareDetailTransactions($detail);
                $processed++;
            }

            $batch->update([
                'payroll_batch_status_id' => PayrollBatchStatus::PROCESSED,
                'processed_by_id' => $user->id,
                'dt_processed' => now(),
                'progress_total' => $details->count(),
                'progress_current' => $details->count(),
            ]);
        });

        return $processed;
    }

    public function reprocessBatch(User $user, PayrollBatch $batch): int
    {
        if (! $this->canReprocessBatch($batch)) {
            throw ValidationException::withMessages([
                'batch' => 'This payroll batch cannot be re-processed.',
            ]);
        }

        $details = PayrollBatchDetail::query()
            ->where('payroll_batch_id', $batch->payroll_batch_id)
            ->with(['payrollBatch.payrollCalendar', 'employee.timekeepingSetup.policy', 'employee.timekeepingSetup.shiftCode'])
            ->get();

        $processed = 0;

        DB::transaction(function () use ($user, $batch, $details, &$processed) {
            foreach ($details as $detail) {
                $this->clearDetailTransactions($detail, preserveManualLines: true);
                $this->prepareDetailTransactions($detail);
                $processed++;
            }

            $batch->update([
                'payroll_batch_status_id' => PayrollBatchStatus::PROCESSED,
                'processed_by_id' => $user->id,
                'dt_processed' => now(),
                'progress_total' => $details->count(),
                'progress_current' => $details->count(),
            ]);
        });

        return $processed;
    }

    public function postBatch(User $user, PayrollBatch $batch): void
    {
        if (! $this->canPostBatch($batch)) {
            throw ValidationException::withMessages([
                'batch' => 'This payroll batch cannot be posted.',
            ]);
        }

        $batch->update([
            'payroll_batch_status_id' => PayrollBatchStatus::POSTED,
            'posted_by_id' => $user->id,
            'dt_posted' => now(),
        ]);
    }

    public function unpostBatch(User $user, PayrollBatch $batch): void
    {
        if (! $this->canUnpostBatch($batch)) {
            throw ValidationException::withMessages([
                'batch' => 'This payroll batch cannot be unposted.',
            ]);
        }

        $batch->update([
            'payroll_batch_status_id' => PayrollBatchStatus::PROCESSED,
            'posted_by_id' => null,
            'dt_posted' => null,
        ]);
    }

    public function loadBatchForView(int $batchId): ?PayrollBatch
    {
        return PayrollBatch::query()
            ->with([
                'payrollCalendar.payType',
                'status',
                'createdBy',
                'processedBy',
                'postedBy',
                'withholdingTaxComputation',
                'sourceLinks.sourceBatch.payrollCalendar.payType',
            ])
            ->find($batchId);
    }

    public function loadBatchDetailForView(int $detailId, int $batchId): ?PayrollBatchDetail
    {
        return PayrollBatchDetail::query()
            ->with([
                'employee',
                'payrollBatch.payrollCalendar.payType',
                'payrollBatch.status',
                'incomes.incomeType',
                'deductions.deductionType',
                'leaves.leaveType',
                'loanPayments.employeeLoan.loanType',
            ])
            ->where('payroll_batch_id', $batchId)
            ->find($detailId);
    }

    public function prepareDetailTransactions(PayrollBatchDetail $detail): void
    {
        if ($detail->incomes()->where(function (Builder $query) {
            $query->where('is_manual', false)->orWhereNull('is_manual');
        })->exists()) {
            if (! $detail->attendanceDays()->exists()) {
                $this->attendanceDayPersistence->replaceForDetail($detail);
            }

            return;
        }

        $batch = $detail->payrollBatch;
        $calendar = $batch?->payrollCalendar;
        $payTypeId = $calendar?->pay_type_id;

        if (! $payTypeId || ! $calendar) {
            return;
        }

        if ((int) $payTypeId === PayType::THIRTEENTH_MONTH) {
            $this->prepareThirteenthMonthDetail($detail);

            return;
        }

        if ((int) $payTypeId === PayType::SPECIAL) {
            $this->prepareSpecialLeaveDetail($detail);

            return;
        }

        $employee = $detail->employee?->loadMissing(['timekeepingSetup.policy', 'timekeepingSetup.shiftCode.breaks']);

        if ($employee === null) {
            return;
        }

        $calendar->loadMissing('userTypes');
        $slices = $this->payrollComputationSlices($employee, $calendar, (int) $payTypeId);

        if ($slices === []) {
            $this->loanPayroll->syncForDetail($detail);
            $this->employeeDeductionPayroll->syncForDetail($detail);

            return;
        }

        $policy = $employee->timekeepingSetup?->policy;
        $shiftCode = $employee->timekeepingSetup?->shiftCode;
        $autoComputeExcessAsOt = (bool) ($employee->timekeepingSetup?->is_auto_compute_excess_as_ot ?? false);
        $allSalaries = collect($slices)->flatMap(fn (array $slice) => $slice['salaries']);
        $primarySalary = $allSalaries->last();

        if ($primarySalary === null) {
            return;
        }

        $computesBasic = $calendar->computesBasic();
        $hoursWorkedIncomes = $this->hoursWorkedPayroll->computeIncomeTotalsForDetail($detail, $primarySalary);
        $hasUploadedHoursWorked = $this->hoursWorkedPayroll->uploadedRowsForDetail($detail)->isNotEmpty();
        $attendanceTo = $computesBasic
            ? EmployeePayrollPeriod::effectiveEnd($employee, $calendar->dt_from, $calendar->dt_to)
            : null;

        DB::transaction(function () use (
            $detail,
            $slices,
            $batch,
            $hoursWorkedIncomes,
            $calendar,
            $computesBasic,
            $hasUploadedHoursWorked,
            $employee,
            $policy,
            $shiftCode,
            $autoComputeExcessAsOt,
            $attendanceTo,
        ) {
            $allSalaryIncomeTypeIds = collect($slices)
                ->flatMap(fn (array $slice) => $slice['salaries'])
                ->flatMap(fn (EmployeeSalary $salaryRecord) => $salaryRecord->incomes->pluck('income_type_id'))
                ->unique()
                ->values()
                ->all();

            $leaveRecords = [];
            $hoursWorkedApplied = false;

            foreach ($slices as $slice) {
                /** @var Collection<int, EmployeeSalary> $salaries */
                $salaries = $slice['salaries'];
                $salary = $salaries->last();

                if ($salary === null) {
                    continue;
                }

                $useFacultyPath = $slice['use_faculty_path'];
                $usesAttendancePayroll = $computesBasic && ($useFacultyPath || $this->employeeLoadPayroll->usesEmployeeLoad($salary));
                $loadPayroll = ($usesAttendancePayroll && $attendanceTo !== null)
                    ? $this->resolveAttendancePayroll(
                        $salaries,
                        $employee,
                        (int) $detail->employee_id,
                        $employee->employee_number,
                        $calendar->dt_from,
                        $attendanceTo,
                        $policy,
                        $shiftCode?->time_in,
                        $shiftCode?->time_out,
                        $shiftCode,
                        $useFacultyPath,
                        $autoComputeExcessAsOt,
                    )
                    : null;

                if ($computesBasic && $policy && $attendanceTo !== null && $this->employeeLoadPayroll->usesEmployeeLoad($salary)) {
                    $leaveRecords = array_merge(
                        $leaveRecords,
                        $this->resolveAttendanceLeaveRecords(
                            $salary,
                            (int) $detail->employee_id,
                            $employee->employee_number,
                            $calendar->dt_from,
                            $attendanceTo,
                            $policy,
                            $shiftCode?->time_in,
                            $shiftCode?->time_out,
                            $shiftCode,
                        ),
                    );
                }

                $isFixedRate = (bool) $salary->is_fixed_rate;
                $usesCalendarDays = (bool) $salary->use_payroll_calendar_days;

                foreach ($this->proratedIncomeLines($salaries, $calendar->dt_from, $calendar->dt_to) as $incomeLine) {
                    if (! PayrollPeriodComputation::includesIncomeType($incomeLine['incomeType'], $calendar)) {
                        continue;
                    }

                    if ($this->facultyConsultationAllowance->shouldSkipAllowanceIncome(
                        $employee,
                        $useFacultyPath,
                        $incomeLine['incomeType'],
                    )) {
                        continue;
                    }

                    $taxable = (float) $incomeLine['taxable'];
                    $nonTaxable = (float) $incomeLine['non_taxable'];
                    $isBasicIncome = PayrollPeriodComputation::isBasicIncomeType($incomeLine['incomeType']);
                    $days = null;

                    if ($computesBasic && $useFacultyPath && $isBasicIncome && ! $hasUploadedHoursWorked) {
                        // Faculty basic follows teaching loads. Punches and the salary BASC amount do not fill it.
                        $taxable = (float) ($loadPayroll['basic_taxable'] ?? 0);
                        $nonTaxable = (float) ($loadPayroll['basic_non_taxable'] ?? 0);
                        $hours = $this->incomeHoursFromAmounts([
                            'hours' => (float) ($loadPayroll['computed_hours'] ?? 0),
                        ]);
                        $days = $this->incomeDaysFromCount((float) ($loadPayroll['worked_days'] ?? 0));
                    } elseif (($isFixedRate || $usesCalendarDays) && $isBasicIncome) {
                        $hours = null;
                        $days = null;
                    } elseif ($computesBasic && $hoursWorkedIncomes !== null && $isBasicIncome && ! $hoursWorkedApplied) {
                        $amounts = $hoursWorkedIncomes['by_income_type'][$incomeLine['income_type_id']] ?? [
                            'taxable' => 0.0,
                            'non_taxable' => 0.0,
                            'hours' => 0.0,
                        ];
                        $taxable = $amounts['taxable'];
                        $nonTaxable = $amounts['non_taxable'];
                        $hours = $this->incomeHoursFromAmounts($amounts);
                        $days = $this->incomeDaysFromAmounts($amounts);
                        $hoursWorkedApplied = true;
                    } elseif ($computesBasic && $loadPayroll !== null && $isBasicIncome) {
                        $taxable = $loadPayroll['basic_taxable'];
                        $nonTaxable = $loadPayroll['basic_non_taxable'];
                        $hours = $this->incomeHoursFromAmounts([
                            'hours' => (float) ($loadPayroll['computed_hours'] ?? 0),
                        ]);
                        $days = $this->incomeDaysFromCount((float) ($loadPayroll['worked_days'] ?? 0));
                    } elseif ($computesBasic && $usesAttendancePayroll && $isBasicIncome) {
                        $taxable = 0.0;
                        $nonTaxable = 0.0;
                        $hours = null;
                        $days = null;
                    } else {
                        $hours = null;
                        $days = null;
                    }

                    PayrollIncome::query()->create([
                        'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                        'income_type_id' => $incomeLine['income_type_id'],
                        'hours' => $hours,
                        'days' => $days,
                        'taxable' => $taxable,
                        'non_taxable' => $nonTaxable,
                        'orig_taxable' => $taxable,
                        'orig_non_taxable' => $nonTaxable,
                        'is_manual' => false,
                        'is_editable' => true,
                        'is_deletable' => true,
                    ]);
                }

                foreach ($this->proratedDeductionLines($salaries, $calendar->dt_from, $calendar->dt_to) as $deductionLine) {
                    if ($deductionLine['deductionType']?->is_valid_govt_deduction) {
                        continue;
                    }

                    PayrollDeduction::query()->create([
                        'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                        'deduction_type_id' => $deductionLine['deduction_type_id'],
                        'employee_amount' => $deductionLine['employee_amount'],
                        'employer_amount' => $deductionLine['employer_amount'],
                        'is_manual' => false,
                        'is_editable' => true,
                        'is_deletable' => true,
                    ]);
                }

                // Hours-worked basic already drops these minutes. The lines stay on
                // Net Pay for display and are left out of the total.
                $alreadyInBasic = $hoursWorkedApplied;

                if ($computesBasic && ! $isFixedRate && $loadPayroll !== null) {
                    $lateMinutes = (int) ($loadPayroll['late_minutes'] ?? 0) + (int) ($loadPayroll['break_late_minutes'] ?? 0);
                    $lateDeduction = round((float) ($loadPayroll['late_deduction'] ?? 0) + (float) ($loadPayroll['break_late_deduction'] ?? 0), 2);

                    if ($lateDeduction > 0) {
                        $lateDeductionTypeId = $this->timeLogsPayroll->lateDeductionTypeId()
                            ?? $this->employeeLoadPayroll->lateDeductionTypeId();

                        if ($lateDeductionTypeId !== null) {
                            PayrollDeduction::query()->create([
                                'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                                'deduction_type_id' => $lateDeductionTypeId,
                                'hours' => round($lateMinutes / 60, 4),
                                'days' => $this->incomeDaysFromCount((int) ($loadPayroll['late_days'] ?? 0)),
                                'employee_amount' => $lateDeduction,
                                'employer_amount' => 0,
                                'is_manual' => false,
                                'is_editable' => true,
                                'is_deletable' => true,
                                'counts_toward_net' => ! $alreadyInBasic,
                            ]);
                        }
                    }
                }

                if ($computesBasic && ! $isFixedRate && $loadPayroll !== null && ($loadPayroll['undertime_deduction'] ?? 0) > 0) {
                    $undertimeDeductionTypeId = $this->timeLogsPayroll->undertimeDeductionTypeId()
                        ?? $this->employeeLoadPayroll->undertimeDeductionTypeId();

                    if ($undertimeDeductionTypeId !== null) {
                        PayrollDeduction::query()->create([
                            'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                            'deduction_type_id' => $undertimeDeductionTypeId,
                            'hours' => round(((int) ($loadPayroll['undertime_minutes'] ?? 0)) / 60, 4),
                            'days' => $this->incomeDaysFromCount((int) ($loadPayroll['undertime_days'] ?? 0)),
                            'employee_amount' => $loadPayroll['undertime_deduction'],
                            'employer_amount' => 0,
                            'is_manual' => false,
                            'is_editable' => true,
                            'is_deletable' => true,
                            'counts_toward_net' => ! $alreadyInBasic,
                        ]);
                    }
                }

                $attendance = is_array($loadPayroll) ? $loadPayroll : [];
                $absentAmount = (float) ($attendance['absent_deduction'] ?? 0);
                $absentDays = (float) ($attendance['absent_days'] ?? 0);
                $absentHours = (float) ($attendance['absent_hours'] ?? 0);

                if ($computesBasic && $usesCalendarDays && ! $useFacultyPath) {
                    $employeeId = (int) $detail->employee_id;
                    $rateDays = PayrollCalendarWorkingDays::forEmployeeSalary(
                        $salary,
                        $employeeId,
                        $calendar->dt_from,
                        $calendar->dt_to,
                    );
                    $unworked = PayrollCalendarWorkingDays::unworkedAbsence(
                        $salary,
                        $rateDays,
                        (float) ($attendance['worked_days'] ?? 0),
                        $calendar->dt_from,
                        $calendar->dt_to,
                        PayrollCalendarWorkingDays::restDayIdsForEmployee($employeeId),
                        array_values(array_filter(
                            (array) ($attendance['worked_dates'] ?? []),
                            fn ($date) => is_string($date) && $date !== '',
                        )),
                    );
                    $absentAmount = round($absentAmount + $unworked['amount'], 2);
                    $absentDays += $unworked['days'];
                    $hoursPerDay = (float) ($salary->hours_per_day ?? 0);
                    if ($hoursPerDay > 0) {
                        $absentHours += $unworked['days'] * $hoursPerDay;
                    }
                }

                if ($computesBasic && ! $isFixedRate && $absentAmount > 0) {
                    $absentDeductionTypeId = $this->timeLogsPayroll->absentDeductionTypeId()
                        ?? $this->employeeLoadPayroll->absentDeductionTypeId();

                    if ($absentDeductionTypeId !== null) {
                        PayrollDeduction::query()->create([
                            'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                            'deduction_type_id' => $absentDeductionTypeId,
                            'hours' => round($absentHours, 4) ?: null,
                            'days' => $this->incomeDaysFromCount($absentDays),
                            'employee_amount' => $absentAmount,
                            'employer_amount' => 0,
                            'is_manual' => false,
                            'is_editable' => true,
                            'is_deletable' => true,
                            'counts_toward_net' => ! $alreadyInBasic,
                        ]);
                    }
                }

                if ($computesBasic && $loadPayroll !== null && ($loadPayroll['overtime_pay'] ?? 0) > 0 && ! ($hoursWorkedIncomes['has_overtime'] ?? false)) {
                    $this->persistOvertimeIncome(
                        $detail,
                        (float) $loadPayroll['overtime_pay'],
                        round(((int) ($loadPayroll['overtime_minutes'] ?? 0)) / 60, 4),
                    );
                }
            }

            $this->facultyConsultationAllowance->applyForDetail($detail, $calendar, $employee, $slices);
            $this->staffAllowancePayroll->applyForDetail(
                $detail,
                $calendar,
                $employee,
                $slices,
                $policy,
                $shiftCode,
                $autoComputeExcessAsOt,
            );

            $useFacultyPathInBatch = collect($slices)->contains(
                fn (array $slice) => (bool) ($slice['use_faculty_path'] ?? false),
            );
            $facultyOnlyBatch = collect($slices)->every(
                fn (array $slice) => (bool) ($slice['use_faculty_path'] ?? false),
            );

            if ($hoursWorkedIncomes !== null && ! ($facultyOnlyBatch && ! $hasUploadedHoursWorked)) {
                $extraIncomeTypes = IncomeType::query()
                    ->whereIn('income_type_id', array_keys($hoursWorkedIncomes['by_income_type']))
                    ->get()
                    ->keyBy('income_type_id');

                foreach ($hoursWorkedIncomes['by_income_type'] as $incomeTypeId => $amounts) {
                    if (in_array($incomeTypeId, $allSalaryIncomeTypeIds, true)) {
                        continue;
                    }

                    if (($amounts['taxable'] ?? 0) <= 0 && ($amounts['non_taxable'] ?? 0) <= 0) {
                        continue;
                    }

                    $incomeType = $extraIncomeTypes->get((int) $incomeTypeId);

                    if (! PayrollPeriodComputation::includesIncomeType($incomeType, $calendar)) {
                        continue;
                    }

                    if ($this->facultyConsultationAllowance->shouldSkipAllowanceIncome(
                        $employee,
                        $useFacultyPathInBatch,
                        $incomeType,
                    )) {
                        continue;
                    }

                    PayrollIncome::query()->create([
                        'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                        'income_type_id' => $incomeTypeId,
                        'hours' => $this->incomeHoursFromAmounts($amounts),
                        'days' => $this->incomeDaysFromAmounts($amounts),
                        'taxable' => $amounts['taxable'],
                        'non_taxable' => $amounts['non_taxable'],
                        'orig_taxable' => $amounts['taxable'],
                        'orig_non_taxable' => $amounts['non_taxable'],
                        'is_manual' => false,
                        'is_editable' => true,
                        'is_deletable' => true,
                    ]);
                }
            }

            $this->disputePayroll->applyToDetail($detail);
            $this->employeeRequestPayroll->applyToDetail($detail);

            $detail->load('incomes');
            $batch->loadMissing('payrollCalendar.deductions.deductionType');
            $this->governmentDeductionPayroll->persistLines(
                $detail,
                $this->governmentDeductionPayroll->computeForDetail($detail, $batch),
            );

            $this->persistAttendanceLeaveRecords($detail, $leaveRecords);
            $this->applyUploadedDeductionsToDetail($detail);
            $this->applyUploadedIncomesToDetail($detail);
            $this->applyUploadedLeavesToDetail($detail);
            $this->loanPayroll->syncForDetail($detail);
            $this->employeeDeductionPayroll->syncForDetail($detail);
            $this->attendanceDayPersistence->replaceForDetail($detail);
        });

        $detail->load(['incomes.incomeType', 'deductions.deductionType', 'leaves.leaveType', 'loanPayments.employeeLoan.loanType']);
    }

    /**
     * Apply raw uploaded deduction rows for this employee's calendar onto a batch detail.
     * Prefer emp_amount / empr_amount; fall back to amount as employee share when those are blank.
     */
    public function applyUploadedDeductionsToDetail(PayrollBatchDetail $detail): int
    {
        $batch = $detail->payrollBatch ?? $detail->loadMissing('payrollBatch')->payrollBatch;
        $calendarId = $batch?->payroll_calendar_id;

        if ($calendarId === null) {
            return 0;
        }

        $rows = RawPayrollDeduction::query()
            ->where('employee_id', $detail->employee_id)
            ->whereHas(
                'payrollTransaction',
                fn (Builder $query) => $query->where('payroll_calendar_id', $calendarId),
            )
            ->orderBy('payroll_deduction_id')
            ->get();

        return $this->persistUploadedDeductionRows($detail, $rows);
    }

    /**
     * Apply raw uploaded income rows for this employee's calendar onto a batch detail.
     */
    public function applyUploadedIncomesToDetail(PayrollBatchDetail $detail): int
    {
        $batch = $detail->payrollBatch ?? $detail->loadMissing('payrollBatch')->payrollBatch;
        $calendarId = $batch?->payroll_calendar_id;

        if ($calendarId === null) {
            return 0;
        }

        $rows = RawPayrollIncome::query()
            ->where('employee_id', $detail->employee_id)
            ->whereHas(
                'payrollTransaction',
                fn (Builder $query) => $query->where('payroll_calendar_id', $calendarId),
            )
            ->orderBy('payroll_income_id')
            ->get();

        return $this->persistUploadedIncomeRows($detail, $rows);
    }

    /**
     * Recompute income lines from uploaded hours worked for an already-processed batch detail.
     */
    public function applyUploadedHoursWorkedToDetail(PayrollBatchDetail $detail): int
    {
        if (! $this->detailHasPayrollData($detail)) {
            return 0;
        }

        $batch = $detail->payrollBatch ?? $detail->loadMissing('payrollBatch')->payrollBatch;
        $payTypeId = $batch?->payrollCalendar?->pay_type_id;

        if ($payTypeId === null) {
            return 0;
        }

        $salary = EmployeeSalary::query()
            ->where('pay_type_id', $payTypeId)
            ->whereHas('employmentInformation', fn ($query) => $query->where('employee_id', $detail->employee_id))
            ->with(['incomes.incomeType'])
            ->orderByDesc('date_effective_from')
            ->orderByDesc('employee_salary_id')
            ->first();

        if ($salary === null) {
            return 0;
        }

        $hoursWorkedIncomes = $this->hoursWorkedPayroll->computeIncomeTotalsForDetail($detail, $salary);

        if ($hoursWorkedIncomes !== null && $salary->is_fixed_rate) {
            foreach ($this->basicIncomeTypeIds() as $basicIncomeTypeId) {
                unset($hoursWorkedIncomes['by_income_type'][$basicIncomeTypeId]);
            }
        }

        if ($hoursWorkedIncomes !== null) {
            $hoursWorkedIncomes = app(HolidayPayService::class)->stripHolidayPayIncomeFromTotals($salary, $hoursWorkedIncomes);
        }

        if ($hoursWorkedIncomes === null) {
            return 0;
        }

        $incomeTypeIds = array_map('intval', array_keys($hoursWorkedIncomes['by_income_type']));

        if ($incomeTypeIds === []) {
            return 0;
        }

        DB::transaction(function () use ($detail, $salary, $hoursWorkedIncomes, $incomeTypeIds, $batch): void {
            PayrollIncome::query()
                ->where('payroll_batch_detail_id', $detail->payroll_batch_detail_id)
                ->whereIn('income_type_id', $incomeTypeIds)
                ->where(function (Builder $query) {
                    $query->where('is_manual', false)->orWhereNull('is_manual');
                })
                ->delete();

            $applied = $this->persistHoursWorkedIncomeTotals($detail, $salary, $hoursWorkedIncomes);

            if ($applied > 0) {
                $detail->load('incomes');
                $batch->loadMissing('payrollCalendar.deductions.deductionType');
                $this->governmentDeductionPayroll->persistLines(
                    $detail,
                    $this->governmentDeductionPayroll->computeForDetail($detail, $batch),
                );
            }
        });

        return count($hoursWorkedIncomes['by_income_type']);
    }

    /**
     * Immediately merge a newly committed upload into PROCESSED (or editable) batches
     * for the same payroll calendar.
     */
    public function applyRawUploadToOpenBatches(RawPayrollTransaction $transaction): int
    {
        $transaction->loadMissing(['deductionRecords', 'incomeRecords', 'hoursWorkedRecords']);
        $calendarId = (int) $transaction->payroll_calendar_id;

        if ($calendarId <= 0) {
            return 0;
        }

        $employeeIds = $transaction->deductionRecords
            ->pluck('employee_id')
            ->merge($transaction->incomeRecords->pluck('employee_id'))
            ->merge($transaction->hoursWorkedRecords->pluck('employee_id'))
            ->unique()
            ->filter()
            ->values()
            ->all();

        if ($employeeIds === []) {
            return 0;
        }

        $batches = PayrollBatch::query()
            ->where('payroll_calendar_id', $calendarId)
            ->whereIn('payroll_batch_status_id', [
                PayrollBatchStatus::PENDING,
                PayrollBatchStatus::PROCESSED,
            ])
            ->with(['details' => fn ($query) => $query->whereIn('employee_id', $employeeIds)])
            ->get();

        $applied = 0;

        foreach ($batches as $batch) {
            foreach ($batch->details as $detail) {
                if (! $this->detailHasPayrollData($detail)) {
                    continue;
                }

                $deductionRows = $transaction->deductionRecords
                    ->where('employee_id', $detail->employee_id)
                    ->values();

                $incomeRows = $transaction->incomeRecords
                    ->where('employee_id', $detail->employee_id)
                    ->values();

                $hoursWorkedRows = $transaction->hoursWorkedRecords
                    ->where('employee_id', $detail->employee_id)
                    ->values();

                $applied += $this->persistUploadedDeductionRows($detail, $deductionRows);
                $applied += $this->persistUploadedIncomeRows($detail, $incomeRows);

                if ($hoursWorkedRows->isNotEmpty()) {
                    $applied += $this->applyUploadedHoursWorkedToDetail($detail);
                }
            }
        }

        return $applied;
    }

    /**
     * @param  Collection<int, RawPayrollDeduction>  $rows
     */
    private function persistUploadedDeductionRows(PayrollBatchDetail $detail, Collection $rows): int
    {
        $applied = 0;
        $skipAttendanceDeductions = $this->detailUsesFixedRate($detail);
        $attendanceDeductionTypeIds = $skipAttendanceDeductions ? $this->attendanceDeductionTypeIds() : [];

        foreach ($rows as $row) {
            if ($skipAttendanceDeductions && in_array((int) $row->deduction_type_id, $attendanceDeductionTypeIds, true)) {
                continue;
            }

            $employeeAmount = $row->employee_amount !== null ? (float) $row->employee_amount : 0.0;
            $employerAmount = $row->employer_amount !== null ? (float) $row->employer_amount : 0.0;

            if ($employeeAmount <= 0 && $employerAmount <= 0 && $row->amount !== null) {
                $employeeAmount = (float) $row->amount;
            }

            if ($employeeAmount <= 0 && $employerAmount <= 0) {
                continue;
            }

            PayrollDeduction::query()->create([
                'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                'deduction_type_id' => $row->deduction_type_id,
                'hours' => $row->hours !== null ? (float) $row->hours : null,
                'days' => $row->days !== null ? (float) $row->days : null,
                'employee_amount' => round($employeeAmount, 2),
                'employer_amount' => round($employerAmount, 2),
                'reference_number' => $row->reference_number,
                'dt_reference' => $row->dt_reference,
                'time_in' => $row->time_in,
                'time_out' => $row->time_out,
                'is_manual' => false,
                'is_editable' => true,
                'is_deletable' => true,
            ]);

            $applied++;
        }

        return $applied;
    }

    /**
     * @param  Collection<int, RawPayrollIncome>  $rows
     */
    private function persistUploadedIncomeRows(PayrollBatchDetail $detail, Collection $rows): int
    {
        $applied = 0;

        foreach ($rows as $row) {
            $taxable = $row->taxable !== null ? (float) $row->taxable : 0.0;
            $nonTaxable = $row->non_taxable !== null ? (float) $row->non_taxable : 0.0;

            if ($taxable <= 0 && $nonTaxable <= 0 && $row->amount !== null) {
                $taxable = (float) $row->amount;
            }

            if ($taxable <= 0 && $nonTaxable <= 0) {
                continue;
            }

            PayrollIncome::query()->create([
                'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                'income_type_id' => $row->income_type_id,
                'hours' => $row->hours !== null ? (float) $row->hours : null,
                'days' => $row->days !== null ? (float) $row->days : null,
                'taxable' => round($taxable, 2),
                'non_taxable' => round($nonTaxable, 2),
                'orig_taxable' => round($taxable, 2),
                'orig_non_taxable' => round($nonTaxable, 2),
                'is_manual' => false,
                'is_editable' => true,
                'is_deletable' => true,
            ]);

            $applied++;
        }

        return $applied;
    }

    /**
     * @return list<int>
     */
    private function basicIncomeTypeIds(): array
    {
        return IncomeType::query()
            ->where(function (Builder $query) {
                $query->where('income_type_code', 'BASC')
                    ->orWhere('is_default_basic', true);
            })
            ->pluck('income_type_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return list<int>
     */
    private function attendanceDeductionTypeIds(): array
    {
        return DeductionType::query()
            ->whereIn('deduction_type_code', ['LTDE', 'UTDE'])
            ->pluck('deduction_type_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function detailUsesFixedRate(PayrollBatchDetail $detail): bool
    {
        $detail->loadMissing('payrollBatch.payrollCalendar');
        $payTypeId = $detail->payrollBatch?->payrollCalendar?->pay_type_id;

        if ($payTypeId === null) {
            return false;
        }

        $periodFrom = $detail->payrollBatch?->payrollCalendar?->dt_from?->toDateString();
        $periodTo = $detail->payrollBatch?->payrollCalendar?->dt_to?->toDateString();

        return EmployeeSalary::query()
            ->where('pay_type_id', $payTypeId)
            ->where('is_fixed_rate', true)
            ->when($periodTo !== null, fn (Builder $query) => $query->where('date_effective_from', '<=', $periodTo))
            ->where(function (Builder $query) use ($periodFrom) {
                $query->whereNull('date_effective_to');

                if ($periodFrom !== null) {
                    $query->orWhere('date_effective_to', '>=', $periodFrom);
                }
            })
            ->whereHas('employmentInformation', fn (Builder $query) => $query->where('employee_id', $detail->employee_id))
            ->exists();
    }

    /**
     * @param  array{
     *     by_income_type: array<int, array{taxable: float, non_taxable: float, hours?: float}>,
     *     has_overtime: bool
     * }  $hoursWorkedIncomes
     */
    private function persistHoursWorkedIncomeTotals(
        PayrollBatchDetail $detail,
        EmployeeSalary $salary,
        array $hoursWorkedIncomes,
    ): int {
        $applied = 0;
        $salaryIncomeTypeIds = $salary->incomes->pluck('income_type_id')->all();

        foreach ($hoursWorkedIncomes['by_income_type'] as $incomeTypeId => $amounts) {
            if (($amounts['taxable'] ?? 0) <= 0 && ($amounts['non_taxable'] ?? 0) <= 0) {
                continue;
            }

            if (in_array($incomeTypeId, $salaryIncomeTypeIds, true)) {
                PayrollIncome::query()->create([
                    'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                    'income_type_id' => $incomeTypeId,
                    'hours' => $this->incomeHoursFromAmounts($amounts),
                    'days' => $this->incomeDaysFromAmounts($amounts),
                    'taxable' => $amounts['taxable'],
                    'non_taxable' => $amounts['non_taxable'],
                    'orig_taxable' => $amounts['taxable'],
                    'orig_non_taxable' => $amounts['non_taxable'],
                    'is_manual' => false,
                    'is_editable' => true,
                    'is_deletable' => true,
                ]);
                $applied++;

                continue;
            }

            PayrollIncome::query()->create([
                'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                'income_type_id' => $incomeTypeId,
                'hours' => $this->incomeHoursFromAmounts($amounts),
                'days' => $this->incomeDaysFromAmounts($amounts),
                'taxable' => $amounts['taxable'],
                'non_taxable' => $amounts['non_taxable'],
                'orig_taxable' => $amounts['taxable'],
                'orig_non_taxable' => $amounts['non_taxable'],
                'is_manual' => false,
                'is_editable' => true,
                'is_deletable' => true,
            ]);
            $applied++;
        }

        return $applied;
    }

    /**
     * @return array{
     *     worked_days: int,
     *     basic_taxable: float,
     *     basic_non_taxable: float,
     *     late_minutes: int,
     *     late_deduction: float,
     *     undertime_minutes: int,
     *     undertime_deduction: float,
     *     overtime_minutes: int,
     *     overtime_pay: float,
     *     break_late_minutes: int,
     *     break_late_deduction: float,
     *     absent_sessions: int
     * }|null
     */
    private function resolveAttendancePayroll(
        Collection $salaries,
        ?Employee $employee,
        int $employeeId,
        ?string $employeeNumber,
        CarbonInterface $from,
        CarbonInterface $to,
        ?TimekeepingPolicy $policy,
        ?string $scheduleStart,
        ?string $scheduleEnd,
        ?ShiftCode $shiftCode = null,
        bool $useFacultyPath = true,
        bool $autoComputeExcessAsOt = false,
    ): ?array {
        $salary = $salaries->last();

        if ($salary === null) {
            return null;
        }

        $result = null;
        $overtimeMinutes = 0;
        $breakLateMinutes = 0;

        if ($useFacultyPath && $employee !== null && $this->facultyLoadPayroll->shouldUseFacultyLoadPath($employee, $salary, $from, $to)) {
            // Always apply faculty result (including zeros) so Leaves/fixed BASC is never paid
            // when there are no teaching loads / no logs for load days.
            $result = $this->facultyLoadPayroll->computeForPeriod(
                $salary,
                $employee,
                $from,
                $to,
                $policy,
                $shiftCode,
            );
        } elseif ($this->timeLogsPayroll->hasPunchesInPeriod($employeeId, $from, $to)) {
            $otMinutesByDate = $this->overtimeApprovals->billableMinutesByDate(
                $employeeId,
                $from,
                $to,
                $shiftCode,
            );
            $overtimeMinutes = array_sum($otMinutesByDate);

            $excludeExcessFromBasicHours = $overtimeMinutes > 0;

            $result = $salaries->count() > 1
                ? $this->timeLogsPayroll->computeForPeriodWithSalaries(
                    $salaries,
                    $this->salaryResolver,
                    $employeeId,
                    $from,
                    $to,
                    $policy,
                    $scheduleStart,
                    $scheduleEnd,
                    $shiftCode,
                    excludeExcessFromBasicHours: $excludeExcessFromBasicHours,
                    otMinutesByDate: $otMinutesByDate,
                )
                : $this->timeLogsPayroll->computeForPeriod(
                    $salary,
                    $employeeId,
                    $from,
                    $to,
                    $policy,
                    $scheduleStart,
                    $scheduleEnd,
                    $shiftCode,
                    excludeExcessFromBasicHours: $excludeExcessFromBasicHours,
                    otMinutesByDate: $otMinutesByDate,
                );

            $otOffset = (int) ($result['ot_offset_minutes'] ?? 0);
            if ($otOffset > 0) {
                $overtimeMinutes = max(0, $overtimeMinutes - $otOffset);
            }

            $breakLateMinutes = $this->timeLogsPayroll->totalBreakLateMinutes(
                $employeeId,
                $from,
                $to,
                $policy,
                $shiftCode,
            );
        } else {
            $loadPayroll = $salaries->count() > 1
                ? $this->employeeLoadPayroll->computeForPeriodWithSalaries(
                    $salaries,
                    $this->salaryResolver,
                    $employeeId,
                    $employeeNumber,
                    $from,
                    $to,
                    $policy,
                )
                : $this->employeeLoadPayroll->computeForPeriod(
                    $salary,
                    $employeeId,
                    $employeeNumber,
                    $from,
                    $to,
                    $policy,
                );

            if (
                $loadPayroll['worked_days'] > 0
                || $loadPayroll['late_minutes'] > 0
                || $loadPayroll['undertime_minutes'] > 0
            ) {
                $result = $loadPayroll;

                // Faculty/load path still uses auto OT until load-entry approvals are supported.
                if ($autoComputeExcessAsOt) {
                    $overtimeMinutes = $this->overtimePayroll->totalBillableMinutesFromEntries(
                        $this->employeeLoadPayroll->entriesForEmployeeInPeriod($employeeId, $employeeNumber, $from, $to),
                        $policy,
                    );
                }
            }
        }

        if ($result === null) {
            return null;
        }

        $result['overtime_minutes'] = $overtimeMinutes;
        $rateDays = PayrollCalendarWorkingDays::forEmployeeSalary($salary, $employeeId, $from, $to);
        $result['overtime_pay'] = $this->overtimePayroll->overtimePay($salary, $overtimeMinutes, $rateDays);
        $result['break_late_minutes'] = $breakLateMinutes;
        $hourlyRate = $salary->hourlyRate($rateDays);
        $result['break_late_deduction'] = ($breakLateMinutes > 0 && $hourlyRate !== null)
            ? round(($breakLateMinutes / 60) * $hourlyRate, 2)
            : 0.0;

        return $result;
    }

    /**
     * @param  array{hours?: float}  $amounts
     */
    private function incomeHoursFromAmounts(array $amounts): ?float
    {
        $hours = (float) ($amounts['hours'] ?? 0);

        return $hours > 0 ? round($hours, 4) : null;
    }

    /**
     * @param  array{days?: float}  $amounts
     */
    private function incomeDaysFromAmounts(array $amounts): ?float
    {
        $days = (float) ($amounts['days'] ?? 0);

        return $days > 0 ? round($days, 4) : null;
    }

    private function incomeDaysFromCount(int|float $days): ?float
    {
        return $days > 0 ? round((float) $days, 4) : null;
    }

    private function persistOvertimeIncome(PayrollBatchDetail $detail, float $overtimePay, ?float $hours = null): void
    {
        $overtimeIncomeTypeId = IncomeType::query()
            ->where('income_type_code', 'OVRT')
            ->value('income_type_id');

        if ($overtimeIncomeTypeId === null) {
            return;
        }

        $existing = PayrollIncome::query()
            ->where('payroll_batch_detail_id', $detail->payroll_batch_detail_id)
            ->where('income_type_id', $overtimeIncomeTypeId)
            ->first();

        $payload = [
            'hours' => $hours,
            'taxable' => round($overtimePay, 2),
            'non_taxable' => 0.0,
            'orig_taxable' => round($overtimePay, 2),
            'orig_non_taxable' => 0.0,
            'is_manual' => false,
            'is_editable' => true,
            'is_deletable' => true,
        ];

        if ($existing !== null) {
            $existing->update($payload);

            return;
        }

        PayrollIncome::query()->create([
            'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
            'income_type_id' => $overtimeIncomeTypeId,
            ...$payload,
        ]);
    }

    /**
     * @return list<array{
     *     leave_type_id: int,
     *     dt_from: CarbonInterface,
     *     dt_to: CarbonInterface,
     *     leave_hours: float,
     *     reason: string|null
     * }>
     */
    private function resolveAttendanceLeaveRecords(
        EmployeeSalary $salary,
        int $employeeId,
        ?string $employeeNumber,
        CarbonInterface $from,
        CarbonInterface $to,
        ?TimekeepingPolicy $policy,
        ?string $scheduleStart,
        ?string $scheduleEnd,
        ?ShiftCode $shiftCode = null,
    ): array {
        if ($policy === null) {
            return [];
        }

        if ($this->timeLogsPayroll->hasPunchesInPeriod($employeeId, $from, $to)) {
            $sessions = $this->timeLogsPayroll->daySessionsForPeriod($employeeId, $from, $to);

            return array_merge(
                $this->attendanceLeavePayroll->buildFromTimeLogSessions(
                    $sessions,
                    $employeeId,
                    $policy,
                    $shiftCode,
                    $salary,
                ),
                $this->attendanceLeavePayroll->buildBreakTardinessFromTimeLogPunches(
                    $employeeId,
                    $from,
                    $to,
                    $policy,
                    $shiftCode,
                ),
            );
        }

        $entries = $this->employeeLoadPayroll->entriesForEmployeeInPeriod($employeeId, $employeeNumber, $from, $to);

        if ($entries->isEmpty()) {
            return [];
        }

        return $this->attendanceLeavePayroll->buildFromEmployeeLoadEntries($entries, $policy, $salary);
    }

    /**
     * @param  list<array{
     *     leave_type_id: int,
     *     dt_from: CarbonInterface,
     *     dt_to: CarbonInterface,
     *     leave_hours: float,
     *     reason: string|null
     * }>  $leaveRecords
     */
    private function persistAttendanceLeaveRecords(PayrollBatchDetail $detail, array $leaveRecords): void
    {
        $detail->leaves()
            ->where(function (Builder $query) {
                $query->where('is_manual', false)->orWhereNull('is_manual');
            })
            ->withTrashed()
            ->each(fn (PayrollLeave $leave) => $leave->forceDelete());

        foreach ($leaveRecords as $record) {
            if (($record['leave_hours'] ?? 0) <= 0) {
                continue;
            }

            PayrollLeave::query()->create([
                'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                'leave_type_id' => $record['leave_type_id'],
                'dt_from' => $record['dt_from'],
                'dt_to' => $record['dt_to'],
                'leave_hours' => $record['leave_hours'],
                'reason' => $record['reason'] ?? null,
                'is_manual' => false,
                'is_editable' => true,
                'is_deletable' => true,
            ]);
        }
    }

    public function applyUploadedLeavesToDetail(PayrollBatchDetail $detail): int
    {
        $batch = $detail->payrollBatch ?? $detail->loadMissing('payrollBatch')->payrollBatch;
        $calendarId = $batch?->payroll_calendar_id;

        if ($calendarId === null) {
            return 0;
        }

        $rows = RawPayrollLeave::query()
            ->where('employee_id', $detail->employee_id)
            ->whereHas(
                'payrollTransaction',
                fn (Builder $query) => $query->where('payroll_calendar_id', $calendarId),
            )
            ->orderBy('payroll_leave_id')
            ->get();

        $applied = 0;

        foreach ($rows as $row) {
            PayrollLeave::query()->create([
                'payroll_batch_detail_id' => $detail->payroll_batch_detail_id,
                'leave_type_id' => $row->leave_type_id,
                'dt_from' => $row->dt_from,
                'dt_to' => $row->dt_to,
                'leave_hours' => $row->leave_hours,
                'reason' => $row->reason,
                'is_manual' => false,
                'is_editable' => true,
                'is_deletable' => true,
            ]);

            $applied++;
        }

        return $applied;
    }

    public function clearDetailTransactions(PayrollBatchDetail $detail, bool $preserveManualLines = false): void
    {
        if ($preserveManualLines) {
            $detail->incomes()
                ->where(function (Builder $query) {
                    $query->where('is_manual', false)->orWhereNull('is_manual');
                })
                ->withTrashed()
                ->each(fn (PayrollIncome $income) => $income->forceDelete());

            $detail->deductions()
                ->where(function (Builder $query) {
                    $query->where('is_manual', false)->orWhereNull('is_manual');
                })
                ->withTrashed()
                ->each(fn (PayrollDeduction $deduction) => $deduction->forceDelete());

            $detail->leaves()
                ->where(function (Builder $query) {
                    $query->where('is_manual', false)->orWhereNull('is_manual');
                })
                ->withTrashed()
                ->each(fn (PayrollLeave $leave) => $leave->forceDelete());

            $this->loanPayroll->clearAutoPayments($detail);
            $this->attendanceDayPersistence->clearForDetail($detail);
        } else {
            $detail->incomes()->withTrashed()->each(fn (PayrollIncome $income) => $income->forceDelete());
            $detail->deductions()->withTrashed()->each(fn (PayrollDeduction $deduction) => $deduction->forceDelete());
            $detail->leaves()->withTrashed()->each(fn (PayrollLeave $leave) => $leave->forceDelete());
            $detail->loanPayments()->withTrashed()->each(fn (PayrollLoanPayment $payment) => $payment->forceDelete());
            $this->attendanceDayPersistence->clearForDetail($detail);
        }
    }

    /**
     * @return Builder<PayrollBatchDetail>
     */
    public function batchEmployeesQuery(PayrollBatch $batch, ?string $search = null): Builder
    {
        return PayrollBatchDetail::query()
            ->with([
                'employee.employmentInformations.salary',
                'employee.employmentInformations.salaries',
                'employee.timekeepingRestDays',
                'incomes.incomeType',
                'deductions',
                'loanPayments',
                'attendanceDays',
            ])
            ->where('trn_payroll_batch_details.payroll_batch_id', $batch->payroll_batch_id)
            ->join('tbl_employees', 'tbl_employees.employee_id', '=', 'trn_payroll_batch_details.employee_id')
            ->when($search !== null && $search !== '', function (Builder $query) use ($search) {
                $term = '%'.$search.'%';

                $query->where(function (Builder $employeeQuery) use ($term) {
                    $employeeQuery
                        ->where('tbl_employees.employee_number', 'like', $term)
                        ->orWhere('tbl_employees.first_name', 'like', $term)
                        ->orWhere('tbl_employees.middle_name', 'like', $term)
                        ->orWhere('tbl_employees.last_name', 'like', $term);
                });
            })
            ->orderBy('tbl_employees.last_name')
            ->orderBy('tbl_employees.first_name')
            ->select('trn_payroll_batch_details.*');
    }

    /**
     * @return Builder<Employee>
     */
    public function employeesWithPayTypeQuery(PayrollBatch $batch): Builder
    {
        $calendar = $batch->payrollCalendar;

        if (! $calendar) {
            return Employee::query()->whereRaw('1 = 0');
        }

        if ((int) $calendar->pay_type_id === PayType::THIRTEENTH_MONTH) {
            return $this->thirteenthMonthEmployeesQuery($batch);
        }

        if ((int) $calendar->pay_type_id === PayType::SPECIAL) {
            return $this->specialLeaveEmployeesQuery($calendar);
        }

        return $this->constrainToCalendarEligibility(
            Employee::query()
                ->where('is_active', true)
                ->where('employment_status', Employee::STATUS_ACTIVE),
            $calendar,
        );
    }

    public function addEmployeesEmptyMessage(PayrollBatch $batch, bool $hasSearch): string
    {
        if ($hasSearch) {
            return 'No eligible employees match your search.';
        }

        $calendar = $batch->payrollCalendar;

        if (! $calendar) {
            return 'Payroll calendar not found for this batch.';
        }

        $payTypeLabel = $calendar->payType?->pay_type ?? 'this pay type';
        $categoryPhrase = $this->calendarCategoryPhrase($calendar);

        if ((int) $calendar->pay_type_id === PayType::THIRTEENTH_MONTH) {
            if ($this->thirteenthMonthEmployeesQuery($batch)->count() === 0) {
                return 'No active employees are on the selected posted batches.';
            }

            return 'All employees from the selected posted batches are already assigned to a batch for this pay period.';
        }

        if ((int) $calendar->pay_type_id === PayType::SPECIAL) {
            if ($this->specialLeaveEmployeesQuery($calendar)->count() === 0) {
                return 'No active employees'.$categoryPhrase
                    .' have at least 1 year of service as of '.$calendar->dt_to->format('M j, Y')
                    .' and a current Employee Salary.';
            }

            return 'All eligible employees are already assigned to a batch for this pay period.';
        }

        if ($this->employeesWithPayTypeQuery($batch)->count() === 0) {
            return 'No active employees have an employee salary with pay type '.$payTypeLabel
                .$categoryPhrase
                .'. Check Employee → Employment → Employee Salary.';
        }

        return 'All eligible employees with pay type '.$payTypeLabel
            .$categoryPhrase
            .' are already assigned to a batch for this pay period.';
    }

    /**
     * @return Builder<Employee>
     */
    public function eligibleEmployeesQuery(PayrollBatch $batch, ?string $search = null): Builder
    {
        $calendar = $batch->payrollCalendar;

        if (! $calendar) {
            return Employee::query()->whereRaw('1 = 0');
        }

        $alreadyAssigned = PayrollBatchDetail::query()
            ->whereHas('payrollBatch', fn ($query) => $query->where('payroll_calendar_id', $calendar->payroll_calendar_id))
            ->pluck('employee_id');

        if ((int) $calendar->pay_type_id === PayType::THIRTEENTH_MONTH) {
            return $this->thirteenthMonthEmployeesQuery($batch)
                ->when($alreadyAssigned->isNotEmpty(), fn ($query) => $query->whereNotIn('employee_id', $alreadyAssigned))
                ->when($search !== null && $search !== '', fn ($query) => $query->search($search))
                ->orderBy('last_name')
                ->orderBy('first_name');
        }

        if ((int) $calendar->pay_type_id === PayType::SPECIAL) {
            return $this->specialLeaveEmployeesQuery($calendar)
                ->when($alreadyAssigned->isNotEmpty(), fn ($query) => $query->whereNotIn('employee_id', $alreadyAssigned))
                ->when($search !== null && $search !== '', fn ($query) => $query->search($search))
                ->orderBy('last_name')
                ->orderBy('first_name');
        }

        return $this->constrainToCalendarEligibility(
            Employee::query()
                ->where('is_active', true)
                ->where('employment_status', Employee::STATUS_ACTIVE),
            $calendar,
        )
            ->when($alreadyAssigned->isNotEmpty(), fn ($query) => $query->whereNotIn('employee_id', $alreadyAssigned))
            ->when($search !== null && $search !== '', fn ($query) => $query->search($search))
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    /**
     * @param  list<int>  $employeeIds
     */
    public function addEmployees(PayrollBatch $batch, array $employeeIds, bool $includeAll = false): int
    {
        if (! $this->isBatchEditable($batch)) {
            throw ValidationException::withMessages([
                'employee_ids' => 'This payroll batch can no longer be modified.',
            ]);
        }

        $calendar = $batch->payrollCalendar;

        if (! $calendar) {
            throw ValidationException::withMessages([
                'employee_ids' => 'Payroll calendar not found for this batch.',
            ]);
        }

        if ($includeAll) {
            $employeeIds = $this->eligibleEmployeesQuery($batch)->pluck('employee_id')->all();
        }

        $employeeIds = array_values(array_unique(array_map('intval', $employeeIds)));

        if ($employeeIds === []) {
            throw ValidationException::withMessages([
                'employee_ids' => 'Please select at least one employee.',
            ]);
        }

        $eligibleIds = $this->eligibleEmployeesQuery($batch)
            ->whereIn('employee_id', $employeeIds)
            ->pluck('employee_id')
            ->all();

        if (count($eligibleIds) !== count($employeeIds)) {
            throw ValidationException::withMessages([
                'employee_ids' => 'One or more selected employees are not eligible for this batch.',
            ]);
        }

        $added = 0;

        DB::transaction(function () use ($batch, $eligibleIds, &$added) {
            foreach ($eligibleIds as $employeeId) {
                if ($this->assignEmployeeToBatch($batch, (int) $employeeId)) {
                    $added++;
                }
            }

            if ($added > 0 && (int) $batch->payroll_batch_status_id !== PayrollBatchStatus::PENDING) {
                $batch->update(['payroll_batch_status_id' => PayrollBatchStatus::PENDING]);
            }
        });

        return $added;
    }

    /**
     * @param  list<int>  $detailIds
     */
    public function removeEmployees(PayrollBatch $batch, array $detailIds): int
    {
        if (! $this->isBatchEditable($batch)) {
            throw ValidationException::withMessages([
                'detail_ids' => 'This payroll batch can no longer be modified.',
            ]);
        }

        $detailIds = array_values(array_unique(array_map('intval', $detailIds)));

        if ($detailIds === []) {
            throw ValidationException::withMessages([
                'detail_ids' => 'Please select at least one employee to remove.',
            ]);
        }

        $details = PayrollBatchDetail::query()
            ->where('payroll_batch_id', $batch->payroll_batch_id)
            ->whereIn('payroll_batch_detail_id', $detailIds)
            ->with('employee')
            ->get();

        if ($details->isEmpty()) {
            throw ValidationException::withMessages([
                'detail_ids' => 'The selected employees may have already been removed.',
            ]);
        }

        $removed = 0;

        DB::transaction(function () use ($details, &$removed) {
            foreach ($details as $detail) {
                $detail->delete();
                $removed++;
            }
        });

        return $removed;
    }

    /**
     * Employee numbers assigned to any payroll batch for the given pay period.
     *
     * @return list<string>
     */
    public function employeeNumbersForCalendar(int $calendarId): array
    {
        return Employee::query()
            ->whereIn('employee_id', PayrollBatchDetail::query()
                ->whereHas('payrollBatch', fn (Builder $query) => $query->where('payroll_calendar_id', $calendarId))
                ->select('employee_id'))
            ->orderBy('employee_number')
            ->pluck('employee_number')
            ->map(fn ($number) => (string) $number)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Active employees who were paid on the posted batches selected for this 13th month batch.
     *
     * @return Builder<Employee>
     */
    private function thirteenthMonthEmployeesQuery(PayrollBatch $batch): Builder
    {
        $sourceIds = $batch->sourceLinks()->pluck('source_payroll_batch_id')->all();

        if ($sourceIds === []) {
            return Employee::query()->whereRaw('1 = 0');
        }

        $employeeIds = PayrollBatchDetail::query()
            ->whereIn('payroll_batch_id', $sourceIds)
            ->distinct()
            ->pluck('employee_id');

        if ($employeeIds->isEmpty()) {
            return Employee::query()->whereRaw('1 = 0');
        }

        return Employee::query()
            ->where('is_active', true)
            ->where('employment_status', Employee::STATUS_ACTIVE)
            ->whereIn('employee_id', $employeeIds);
    }

    /**
     * Active employees in the pay period's categories, hired at least 1 year before Date To,
     * with an Employee Salary in effect on Date To.
     *
     * @return Builder<Employee>
     */
    private function specialLeaveEmployeesQuery(PayrollCalendar $calendar): Builder
    {
        $userTypes = $this->calendarUserTypes($calendar);
        $hiredOnOrBefore = $calendar->dt_to->copy()->startOfDay()->subYear()->toDateString();

        return Employee::query()
            ->where('is_active', true)
            ->where('employment_status', Employee::STATUS_ACTIVE)
            ->whereHas('employmentInformations', function (Builder $employment) use ($calendar, $userTypes, $hiredOnOrBefore) {
                if ($userTypes !== []) {
                    $employment->whereIn('user_type', $userTypes);
                }

                $employment->whereNotNull('hire_date')
                    ->whereDate('hire_date', '<=', $hiredOnOrBefore)
                    ->where(function (Builder $active) use ($calendar) {
                        $active->whereNull('separation_date')
                            ->orWhereDate('separation_date', '>=', $calendar->dt_to->toDateString());
                    })
                    ->whereHas('salaries', function (Builder $salary) use ($calendar) {
                        $salary->whereNotIn('pay_type_id', PayType::NON_SALARY_PAY_TYPES)
                            ->where('date_effective_from', '<=', $calendar->dt_to)
                            ->where(function (Builder $overlap) use ($calendar) {
                                $overlap->whereNull('date_effective_to')
                                    ->orWhere('date_effective_to', '>=', $calendar->dt_to);
                            });
                    });
            });
    }

    /**
     * Active employees whose employment category matches the pay period, with a salary of the same pay type.
     *
     * @param  Builder<Employee>  $query
     * @return Builder<Employee>
     */
    private function constrainToCalendarEligibility(Builder $query, PayrollCalendar $calendar): Builder
    {
        $userTypes = $this->calendarUserTypes($calendar);

        return $query->whereHas('employmentInformations', function (Builder $employment) use ($calendar, $userTypes) {
            if ($userTypes !== []) {
                $employment->whereIn('user_type', $userTypes);
            }

            $employment->whereHas('salaries', function (Builder $salary) use ($calendar) {
                $salary->where('pay_type_id', $calendar->pay_type_id)
                    ->where('date_effective_from', '<=', $calendar->dt_to)
                    ->where(function (Builder $overlap) use ($calendar) {
                        $overlap->whereNull('date_effective_to')
                            ->orWhere('date_effective_to', '>=', $calendar->dt_from);
                    });
            });
        });
    }

    /**
     * @return list<string>
     */
    private function calendarUserTypes(PayrollCalendar $calendar): array
    {
        $calendar->loadMissing('userTypes');

        return $calendar->userTypes
            ->pluck('user_type')
            ->filter(fn ($type) => is_string($type) && $type !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function calendarCategoryPhrase(PayrollCalendar $calendar): string
    {
        $labels = collect($this->calendarUserTypes($calendar))
            ->map(fn (string $code) => EmployeeCategory::labelFor($code))
            ->filter()
            ->values();

        if ($labels->isEmpty()) {
            return '';
        }

        if ($labels->count() === 1) {
            return ' and category '.$labels->first();
        }

        $last = $labels->pop();

        return ' and categories '.$labels->implode(', ').' or '.$last;
    }

    private function attachEligibleEmployees(PayrollBatch $batch): void
    {
        $employeeIds = $this->eligibleEmployeesQuery($batch)->pluck('employee_id');

        foreach ($employeeIds as $employeeId) {
            $this->assignEmployeeToBatch($batch, (int) $employeeId);
        }
    }

    private function assignEmployeeToBatch(PayrollBatch $batch, int $employeeId): bool
    {
        $detail = PayrollBatchDetail::query()->firstOrCreate([
            'payroll_batch_id' => $batch->payroll_batch_id,
            'employee_id' => $employeeId,
        ]);

        return $detail->wasRecentlyCreated;
    }

    /**
     * @param  Collection<int, EmployeeSalary>  $salaries
     * @return list<array{income_type_id: int, taxable: float, non_taxable: float, incomeType: mixed}>
     */
    private function proratedIncomeLines(Collection $salaries, CarbonInterface $from, CarbonInterface $to): array
    {
        $lines = [];

        foreach ($salaries as $salaryRecord) {
            foreach ($salaryRecord->incomes as $income) {
                $incomeTypeId = (int) $income->income_type_id;

                if (! isset($lines[$incomeTypeId])) {
                    $lines[$incomeTypeId] = [
                        'income_type_id' => $incomeTypeId,
                        'taxable' => 0.0,
                        'non_taxable' => 0.0,
                        'incomeType' => $income->incomeType,
                    ];
                }

                $lines[$incomeTypeId]['taxable'] += $this->salaryResolver->prorateAmount(
                    (float) $income->taxable,
                    $salaryRecord,
                    $from,
                    $to,
                );
                $lines[$incomeTypeId]['non_taxable'] += $this->salaryResolver->prorateAmount(
                    (float) $income->non_taxable,
                    $salaryRecord,
                    $from,
                    $to,
                );
            }
        }

        return array_values($lines);
    }

    /**
     * Hybrid employees on calendars scoped to both Faculty and Staff get separate payroll passes.
     *
     * @return list<array{user_type: ?string, salaries: Collection<int, EmployeeSalary>, use_faculty_path: bool}>
     */
    private function payrollComputationSlices(
        Employee $employee,
        PayrollCalendar $calendar,
        int $payTypeId,
    ): array {
        $calendarUserTypes = $calendar->userTypes
            ->pluck('user_type')
            ->filter()
            ->unique()
            ->values();

        $includesFaculty = $calendarUserTypes->isEmpty()
            || $calendarUserTypes->contains(EmployeeEmploymentInformation::TYPE_FACULTY);
        $includesStaff = $calendarUserTypes->isEmpty()
            || $calendarUserTypes->contains(EmployeeEmploymentInformation::TYPE_STAFF);

        if ($employee->is_hybrid && $includesFaculty && $includesStaff) {
            $slices = [];

            foreach ([EmployeeEmploymentInformation::TYPE_FACULTY, EmployeeEmploymentInformation::TYPE_STAFF] as $userType) {
                $roleSalaries = $this->salaryResolver->salariesForPeriodByUserType(
                    (int) $employee->employee_id,
                    $payTypeId,
                    $calendar->dt_from,
                    $calendar->dt_to,
                    $userType,
                );

                if ($roleSalaries->isEmpty()) {
                    continue;
                }

                $slices[] = [
                    'user_type' => $userType,
                    'salaries' => $roleSalaries,
                    'use_faculty_path' => EmployeeCategory::usesTeachingLoads($userType),
                ];
            }

            return $slices;
        }

        $salaries = $this->salaryResolver->salariesForPeriod(
            (int) $employee->employee_id,
            $payTypeId,
            $calendar->dt_from,
            $calendar->dt_to,
        );

        if ($salaries->isEmpty()) {
            return [];
        }

        if ($calendarUserTypes->isNotEmpty()) {
            $salaries = $salaries
                ->filter(function (EmployeeSalary $salary) use ($calendarUserTypes) {
                    $userType = $salary->employmentInformation?->user_type;

                    return $userType !== null && $calendarUserTypes->contains($userType);
                })
                ->values();

            if ($salaries->isEmpty()) {
                return [];
            }
        }

        $userType = $salaries->first()?->employmentInformation?->user_type ?? $employee->user_type;
        $useFacultyPath = EmployeeCategory::usesTeachingLoads($userType)
            && ($calendarUserTypes->isEmpty() || ($userType !== null && $calendarUserTypes->contains($userType)));

        return [[
            'user_type' => null,
            'salaries' => $salaries,
            'use_faculty_path' => $useFacultyPath,
        ]];
    }

    /**
     * @param  Collection<int, EmployeeSalary>  $salaries
     * @return list<array{deduction_type_id: int, employee_amount: float, employer_amount: float, deductionType: mixed}>
     */
    private function proratedDeductionLines(Collection $salaries, CarbonInterface $from, CarbonInterface $to): array
    {
        $lines = [];

        foreach ($salaries as $salaryRecord) {
            foreach ($salaryRecord->deductions as $deduction) {
                $deductionTypeId = (int) $deduction->deduction_type_id;

                if (! isset($lines[$deductionTypeId])) {
                    $lines[$deductionTypeId] = [
                        'deduction_type_id' => $deductionTypeId,
                        'employee_amount' => 0.0,
                        'employer_amount' => 0.0,
                        'deductionType' => $deduction->deductionType,
                    ];
                }

                $lines[$deductionTypeId]['employee_amount'] += $this->salaryResolver->prorateAmount(
                    (float) $deduction->employee_amount,
                    $salaryRecord,
                    $from,
                    $to,
                );
                $lines[$deductionTypeId]['employer_amount'] += $this->salaryResolver->prorateAmount(
                    (float) $deduction->employer_amount,
                    $salaryRecord,
                    $from,
                    $to,
                );
            }
        }

        return array_values($lines);
    }
}
