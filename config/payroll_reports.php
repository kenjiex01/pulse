<?php

use App\Services\Reports\AlphalistReportService;
use App\Services\Reports\AttendanceReportService;
use App\Services\Reports\AttendanceViewReportService;
use App\Services\Reports\Bir1601cReportService;
use App\Services\Reports\Bir2316ReportService;
use App\Services\Reports\BirTaxWithheldReportService;
use App\Services\Reports\EmployeeCredentialsReportService;
use App\Services\Reports\HistoricalDataReportService;
use App\Services\Reports\MemoReportService;
use App\Services\Reports\PagibigContributionReportService;
use App\Services\Reports\PayrollRegisterReportService;
use App\Services\Reports\PayslipReportService;
use App\Services\Reports\PerfectAttendanceReportService;
use App\Services\Reports\PhilhealthContributionReportService;
use App\Services\Reports\SssContributionReportService;
use Illuminate\Validation\Rule;

return [
    'detail_columns' => [
        'employee_number' => 'Employee No.',
        'employee_name' => 'Employee Name',
        'department' => 'Department',
        'college' => 'College',
        'program' => 'Program',
        'tax_status' => 'Tax Status',
        'employment_status' => 'Employment Status',
    ],

    'sort_columns' => [
        'employee_number' => 'Employee No.',
        'employee_name' => 'Employee Name',
        'department' => 'Department',
        'college' => 'College',
        'program' => 'Program',
        'tax_status' => 'Tax Status',
        'employment_status' => 'Employment Status',
    ],

    'group_columns' => [
        'department' => 'Department',
        'college' => 'College',
        'program' => 'Program',
        'tax_status' => 'Tax Status',
        'employment_status' => 'Employment Status',
    ],

    'options' => [
        'payreg' => [
            'label' => 'Payroll Register',
            'view' => 'payroll.reports.options.payreg',
            'rules' => [
                'employee_type' => ['required', 'string', 'in:staff,admin'],
                'payroll_batch_ids' => ['required', 'array', 'min:1'],
                'payroll_batch_ids.*' => ['integer', 'exists:trn_payroll_batches,payroll_batch_id'],
                'detail_columns' => ['nullable', 'array'],
                'detail_columns.*' => ['string'],
                'group_by' => ['nullable', 'string'],
                'sort_by' => ['nullable', 'string'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'sss' => [
            'label' => 'SSS Monthly Contribution',
            'view' => 'payroll.reports.options.sss',
            'rules' => [
                'payroll_batch_ids' => ['required', 'array', 'min:1'],
                'payroll_batch_ids.*' => ['integer', 'exists:trn_payroll_batches,payroll_batch_id'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'phil' => [
            'label' => 'PhilHealth Contribution',
            'view' => 'payroll.reports.options.phil',
            'rules' => [
                'payroll_batch_ids' => ['required', 'array', 'min:1'],
                'payroll_batch_ids.*' => ['integer', 'exists:trn_payroll_batches,payroll_batch_id'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'pagibig' => [
            'label' => 'Pag-IBIG Contribution',
            'view' => 'payroll.reports.options.pagibig',
            'rules' => [
                'payroll_batch_ids' => ['required', 'array', 'min:1'],
                'payroll_batch_ids.*' => ['integer', 'exists:trn_payroll_batches,payroll_batch_id'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'bir-tax' => [
            'label' => "BIR Employees' Tax Withheld",
            'view' => 'payroll.reports.options.bir-tax',
            'rules' => [
                'payroll_batch_ids' => ['required', 'array', 'min:1'],
                'payroll_batch_ids.*' => ['integer', 'exists:trn_payroll_batches,payroll_batch_id'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'payslip' => [
            'label' => 'Payslip',
            'view' => 'payroll.reports.options.payslip',
            'rules' => [
                'payroll_batch_id' => ['required', 'integer', 'exists:trn_payroll_batches,payroll_batch_id'],
                'employee_ids' => ['required', 'array', 'min:1'],
                'employee_ids.*' => ['integer', 'exists:tbl_employees,employee_id'],
                'output_format' => ['required', 'in:html,excel,pdf'],
                'payslip_pdf_mode' => ['nullable', 'in:combined,individual_zip'],
            ],
        ],
        'bir-1601c' => [
            'label' => 'BIR Form 1601-C',
            'view' => 'payroll.reports.options.bir-1601c',
            'rules' => [
                'payroll_batch_ids' => ['required', 'array', 'min:1'],
                'payroll_batch_ids.*' => ['integer', 'exists:trn_payroll_batches,payroll_batch_id'],
                'employee_ids' => ['required', 'array', 'min:1'],
                'employee_ids.*' => ['integer', 'exists:tbl_employees,employee_id'],
                'include_annual_13th_month' => ['sometimes', 'boolean'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'bir-2316' => [
            'label' => 'BIR Form 2316',
            'view' => 'payroll.reports.options.bir-2316',
            'rules' => [
                'pay_year' => ['required', 'integer', 'min:1000', 'max:9999'],
                'employee_ids' => ['required', 'array', 'min:1'],
                'employee_ids.*' => ['integer', 'exists:tbl_employees,employee_id'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'alphalist' => [
            'label' => 'Alphalist',
            'view' => 'payroll.reports.options.alphalist',
            'rules' => [
                'pay_year' => ['required', 'integer', 'min:1000', 'max:9999'],
                'schedules' => ['required', 'array', 'min:1'],
                'schedules.*' => ['string', 'in:7.1,7.3,7.4,7.5'],
                'day_factor' => ['nullable', 'numeric', 'min:1', 'max:366'],
                'output_format' => ['required', 'in:excel'],
            ],
        ],
        'historical-data' => [
            'label' => 'Historical Data',
            'view' => 'payroll.reports.options.historical-data',
            'rules' => [
                'employee_ids' => ['nullable', 'array'],
                'employee_ids.*' => ['integer', 'exists:tbl_employees,employee_id'],
                'actions' => ['nullable', 'array'],
                'actions.*' => ['string', 'in:create,update,delete'],
                'date_from' => ['nullable', 'date'],
                'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'employee-credentials' => [
            'label' => 'Employee',
            'view' => 'payroll.reports.options.employee-credentials',
            'rules' => [
                'employee_ids' => ['nullable', 'array'],
                'employee_ids.*' => ['integer', 'exists:tbl_employees,employee_id'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'attendance-view' => [
            'label' => 'Attendance View',
            'view' => 'payroll.reports.options.attendance-view',
            'rules' => [
                'date_from' => ['required', 'date'],
                'date_to' => ['required', 'date', 'after_or_equal:date_from'],
                'employee_ids' => ['required', 'array', 'min:1'],
                'employee_ids.*' => ['integer', 'exists:tbl_employees,employee_id'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'attendance-report' => [
            'label' => 'Attendance Report',
            'view' => 'payroll.reports.options.attendance-report',
            'rules' => [
                'date_from' => ['required', 'date'],
                'date_to' => ['required', 'date', 'after_or_equal:date_from'],
                'employee_ids' => ['required', 'array', 'min:1'],
                'employee_ids.*' => ['integer', 'exists:tbl_employees,employee_id'],
                'output_format' => ['required', 'in:excel'],
            ],
        ],
        'perfect-attendance' => [
            'label' => 'Perfect Attendance',
            'view' => 'payroll.reports.options.perfect-attendance',
            'rules' => [
                'month_from' => ['required', 'integer', 'min:1', 'max:12'],
                'year_from' => ['required', 'integer', 'min:2000', 'max:2100'],
                'month_to' => ['required', 'integer', 'min:1', 'max:12'],
                'year_to' => ['required', 'integer', 'min:2000', 'max:2100'],
                'employee_category_codes' => ['required', 'array', 'min:1'],
                'employee_category_codes.*' => ['string', Rule::exists('tbl_employee_categories', 'code')->whereNull('deleted_at')],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
        'memo' => [
            'label' => 'Memo',
            'view' => 'payroll.reports.options.memo',
            'rules' => [
                'date_from' => ['required', 'date'],
                'date_to' => ['required', 'date', 'after_or_equal:date_from'],
                'company_document_form_ids' => ['required', 'array', 'min:1'],
                'company_document_form_ids.*' => ['integer', 'exists:tbl_company_document_forms,company_document_form_id'],
                'output_format' => ['required', 'in:html,excel,pdf'],
            ],
        ],
    ],

    'generators' => [
        'payreg' => PayrollRegisterReportService::class,
        'sss' => SssContributionReportService::class,
        'phil' => PhilhealthContributionReportService::class,
        'pagibig' => PagibigContributionReportService::class,
        'bir-tax' => BirTaxWithheldReportService::class,
        'payslip' => PayslipReportService::class,
        'bir-1601c' => Bir1601cReportService::class,
        'bir-2316' => Bir2316ReportService::class,
        'alphalist' => AlphalistReportService::class,
        'historical-data' => HistoricalDataReportService::class,
        'employee-credentials' => EmployeeCredentialsReportService::class,
        'attendance-view' => AttendanceViewReportService::class,
        'attendance-report' => AttendanceReportService::class,
        'perfect-attendance' => PerfectAttendanceReportService::class,
        'memo' => MemoReportService::class,
    ],
];
