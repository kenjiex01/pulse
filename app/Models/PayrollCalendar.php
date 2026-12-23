<?php

namespace App\Models;

use App\Support\PayrollPeriodComputation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollCalendar extends Model
{
    protected $table = 'tbl_payroll_calendar';

    protected $primaryKey = 'payroll_calendar_id';

    protected $fillable = [
        'pay_type_id',
        'pay_year',
        'pay_period',
        'dt_from',
        'dt_to',
        'calendar_month',
        'is_regular_period',
        'is_allowance_period',
        'leave_days',
    ];

    protected function casts(): array
    {
        return [
            'leave_days' => 'decimal:2',
            'pay_year' => 'integer',
            'pay_period' => 'integer',
            'calendar_month' => 'integer',
            'dt_from' => 'datetime',
            'dt_to' => 'datetime',
            'is_regular_period' => 'boolean',
            'is_allowance_period' => 'boolean',
        ];
    }

    public function computesBasic(): bool
    {
        return PayrollPeriodComputation::computesBasic($this);
    }

    public function computesAllowance(): bool
    {
        return PayrollPeriodComputation::computesAllowance($this);
    }

    public function payType(): BelongsTo
    {
        return $this->belongsTo(PayType::class, 'pay_type_id', 'pay_type_id');
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(PayrollCalendarDeduction::class, 'payroll_calendar_id', 'payroll_calendar_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(PayrollCalendarLoan::class, 'payroll_calendar_id', 'payroll_calendar_id');
    }

    public function colleges(): HasMany
    {
        return $this->hasMany(PayrollCalendarCollege::class, 'payroll_calendar_id', 'payroll_calendar_id');
    }

    public function userTypes(): HasMany
    {
        return $this->hasMany(PayrollCalendarUserType::class, 'payroll_calendar_id', 'payroll_calendar_id');
    }

    public function formattedPayPeriod(): string
    {
        return str_pad((string) $this->pay_period, 3, '0', STR_PAD_LEFT);
    }

    /**
     * 1st cut off ends on or before the 15th. 2nd cut off ends after the 15th.
     */
    public function cutoffNumber(): int
    {
        $endDay = (int) ($this->dt_to?->day ?? 0);

        return $endDay <= 15 ? EmployeeLoan::CUTOFF_FIRST : EmployeeLoan::CUTOFF_SECOND;
    }
}
