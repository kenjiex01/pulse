@php
    $categories = collect($employeeCategories ?? []);
    $selectedCodes = collect(old('employee_category_codes', $categories->pluck('code')->all()))
        ->map(fn ($code) => strtolower((string) $code));
    $yearNow = (int) now()->year;
    $years = range($yearNow - 5, $yearNow + 1);
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];
@endphp

<div class="space-y-4" data-payroll-report-options="perfect-attendance">
    <h3 class="text-base font-semibold text-gray-900">Perfect Attendance Options</h3>
    <p class="text-sm text-gray-600">
        Choose the month and year range, then the categories to include. Each month is 1 for perfect attendance and 0 when it is not.
    </p>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label for="perfect-attendance-month-from" class="form-label">Month From <span class="text-red-500">*</span></label>
            <select id="perfect-attendance-month-from" name="month_from" class="form-input" required>
                @foreach ($months as $number => $label)
                    <option value="{{ $number }}" @selected((int) old('month_from', now()->month) === $number)>{{ $label }}</option>
                @endforeach
            </select>
            @error('month_from')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="perfect-attendance-year-from" class="form-label">Year From <span class="text-red-500">*</span></label>
            <select id="perfect-attendance-year-from" name="year_from" class="form-input" required>
                @foreach ($years as $year)
                    <option value="{{ $year }}" @selected((int) old('year_from', $yearNow) === $year)>{{ $year }}</option>
                @endforeach
            </select>
            @error('year_from')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="perfect-attendance-month-to" class="form-label">Month To <span class="text-red-500">*</span></label>
            <select id="perfect-attendance-month-to" name="month_to" class="form-input" required>
                @foreach ($months as $number => $label)
                    <option value="{{ $number }}" @selected((int) old('month_to', now()->month) === $number)>{{ $label }}</option>
                @endforeach
            </select>
            @error('month_to')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="perfect-attendance-year-to" class="form-label">Year To <span class="text-red-500">*</span></label>
            <select id="perfect-attendance-year-to" name="year_to" class="form-input" required>
                @foreach ($years as $year)
                    <option value="{{ $year }}" @selected((int) old('year_to', $yearNow) === $year)>{{ $year }}</option>
                @endforeach
            </select>
            @error('year_to')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="perfect-attendance-output-format" class="form-label">Output</label>
            <select id="perfect-attendance-output-format" name="output_format" class="form-input" required>
                @foreach ($report->fileTypes as $fileType)
                    <option value="{{ $fileType->code }}" @selected(old('output_format', 'excel') === $fileType->code)>
                        {{ $fileType->label }}
                    </option>
                @endforeach
            </select>
            @error('output_format')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <p class="form-label">Categories <span class="text-red-500">*</span></p>
        <div class="mt-2 flex flex-wrap gap-3">
            @forelse ($categories as $category)
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800">
                    <input
                        type="checkbox"
                        name="employee_category_codes[]"
                        value="{{ $category->code }}"
                        class="rounded border-gray-300 text-[#00A3E6] focus:ring-[#00A3E6]"
                        @checked($selectedCodes->contains(strtolower((string) $category->code)))
                    >
                    {{ $category->name }}
                </label>
            @empty
                <p class="text-sm text-gray-500">No employee categories are set up.</p>
            @endforelse
        </div>
        @error('employee_category_codes')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        @error('employee_category_codes.*')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>

    <p class="text-xs text-gray-500">
        A month is 1 when the employee had scheduled work and no absence, late, or undertime. It is 0 when they did not, or when that month has no scheduled work. Excel is that monthly grid. PDF downloads the list of employees with perfect attendance, one month per page, with name, department, and starting date. The range can cover up to 24 months.
    </p>
</div>
