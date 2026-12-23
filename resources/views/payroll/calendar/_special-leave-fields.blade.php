<div class="rounded-lg border border-[#00A3E6]/30 bg-[#00A3E6]/5 p-4">
    <p class="text-sm font-semibold text-gray-900">Leave Credits</p>
    <p class="mt-1 text-xs text-gray-500">
        Every employee in a batch for this pay period is paid this many days of leave at their daily rate from Employee Salary, as Basic Income.
        Only employees with at least 1 year of service as of Date To are eligible.
    </p>

    <div class="mt-3 sm:max-w-xs">
        <label class="form-label" for="{{ $fieldIdPrefix }}leave_days">Leave Days <span class="text-red-500">*</span></label>
        <input
            id="{{ $fieldIdPrefix }}leave_days"
            type="number"
            name="leave_days"
            class="form-input"
            min="0.5"
            max="365"
            step="0.5"
            required
            value="{{ old('leave_days', $period?->leave_days !== null ? rtrim(rtrim((string) $period->leave_days, '0'), '.') : '') }}"
        >
        @error('leave_days')<p class="form-error">{{ $message }}</p>@enderror
    </div>
</div>
