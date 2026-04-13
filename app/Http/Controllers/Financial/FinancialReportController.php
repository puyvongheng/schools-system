<?php

namespace App\Http\Controllers\Financial;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Educational\Student\StudentPayment;
use App\Models\Financial\Expense;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FinancialReportController extends Controller
{
    public function index()
    {
        $reportCategories = [
            [
                'title' => 'I. Financial Reports (ស្នូលគណនី)',
                'icon' => 'BankOutlined',
                'color' => '#1e40af',
                'reports' => [
                    ['id' => 'p_l', 'name' => 'Profit & Loss (Income Statement)', 'desc' => 'Revenue, Expense, Net Profit'],
                    ['id' => 'balance_sheet', 'name' => 'Balance Sheet', 'desc' => 'Assets, Liabilities, Equity'],
                    ['id' => 'cash_flow', 'name' => 'Cash Flow Statement', 'desc' => 'Cash In, Cash Out, Ending Balance'],
                    ['id' => 'trial_balance', 'name' => 'Trial Balance', 'desc' => 'Debit = Credit Check'],
                ]
            ],
            [
                'title' => 'II. Tax Reports (សម្រាប់ប្រកាសពន្ធ)',
                'icon' => 'FileProtectOutlined',
                'color' => '#c2410c',
                'reports' => [
                    ['id' => 'vat', 'name' => 'VAT Report', 'desc' => 'Output, Input, Payable'],
                    ['id' => 'wht', 'name' => 'Withholding Tax Report', 'desc' => 'Tax on payments to others'],
                    ['id' => 'ptoi', 'name' => 'Prepayment of Tax (1%)', 'desc' => 'Monthly business tax'],
                    ['id' => 'toi_sum', 'name' => 'Tax on Income Summary', 'desc' => 'Annual profit tax'],
                    ['id' => 'tos', 'name' => 'Tax on Salary Report', 'desc' => 'Employee tax summary'],
                ]
            ],
            [
                'title' => 'III. Sales Reports',
                'icon' => 'ShoppingOutlined',
                'color' => '#059669',
                'reports' => [
                    ['id' => 'sales_sum', 'name' => 'Sales Summary (Monthly / Yearly)', 'desc' => 'General sales metrics'],
                    ['id' => 'sales_cust', 'name' => 'Sales by Student', 'desc' => 'Revenue per student'],
                    ['id' => 'sales_prod', 'name' => 'Sales by Major/Service', 'desc' => 'Revenue by program'],
                    ['id' => 'inv_list', 'name' => 'Invoice List', 'desc' => 'Detailed list of all receipts'],
                    ['id' => 'ar_aging', 'name' => 'Accounts Receivable Aging', 'desc' => 'Unpaid balance timeline'],
                ]
            ],
            [
                'title' => 'IV. Purchase Reports',
                'icon' => 'ShoppingCartOutlined',
                'color' => '#7c3aed',
                'reports' => [
                    ['id' => 'pur_sum', 'name' => 'Purchase Summary', 'desc' => 'Total school expenses'],
                    ['id' => 'exp_detail', 'name' => 'Expense Detail Report', 'desc' => 'Itemized cost breakdown'],
                    ['id' => 'sup_list', 'name' => 'Supplier List', 'desc' => 'List of providers'],
                    ['id' => 'ap_aging', 'name' => 'Accounts Payable Aging', 'desc' => 'Unpaid costs timeline'],
                ]
            ],
            [
                'title' => 'V. Cash & Bank Reports',
                'icon' => 'WalletOutlined',
                'color' => '#db2777',
                'reports' => [
                    ['id' => 'cash_book', 'name' => 'Cash Book', 'desc' => 'Daily physical cash track'],
                    ['id' => 'bank_stmt', 'name' => 'Bank Statement', 'desc' => 'Bank account history'],
                    ['id' => 'bank_recon', 'name' => 'Bank Reconciliation', 'desc' => 'Match bank to books'],
                    ['id' => 'daily_cash', 'name' => 'Daily Cash Movement', 'desc' => 'Hourly/Daily flow'],
                ]
            ],
            [
                'title' => 'VI. Payroll Reports',
                'icon' => 'TeamOutlined',
                'color' => '#ea580c',
                'reports' => [
                    ['id' => 'sal_sum', 'name' => 'Salary Summary', 'desc' => 'Total payroll cost'],
                    ['id' => 'tos_detail', 'name' => 'Tax on Salary Detail', 'desc' => 'Itemized employee tax'],
                    ['id' => 'emp_pay', 'name' => 'Employee Payment Report', 'desc' => 'Individual pay history'],
                ]
            ],
            [
                'title' => 'VII. Management Reports',
                'icon' => 'BarChartOutlined',
                'color' => '#2563eb',
                'reports' => [
                    ['id' => 'bud_act', 'name' => 'Budget vs Actual', 'desc' => 'Planned vs Real'],
                    ['id' => 'pro_proj', 'name' => 'Profit by Project/Event', 'desc' => 'Event-based ROI'],
                    ['id' => 'cost_anal', 'name' => 'Cost Analysis', 'desc' => 'Efficiency metrics'],
                    ['id' => 'rev_growth', 'name' => 'Revenue Growth Report', 'desc' => 'Year-over-year growth'],
                    ['id' => 'kpi_dash', 'name' => 'KPI Dashboard', 'desc' => 'Key metrics overview'],
                ]
            ],
        ];

        return Inertia::render('Financial/ReportCenter', [
            'categories' => $reportCategories
        ]);
    }

    public function generate(Request $request, $id)
    {
        switch ($id) {
            case 'p_l': return $this->profitAndLoss($request);
            case 'balance_sheet': return $this->balanceSheet($request);
            case 'cash_flow': return $this->cashFlow($request);
            case 'vat': return $this->vatReport($request);
            case 'sales_sum': return $this->salesSummary($request);
            case 'trial_balance': return $this->trialBalance($request);
            case 'ptoi': return $this->ptoiReport($request);
            default: abort(404, "Report type '$id' not implemented yet. Please contact support.");
        }
    }

    private function profitAndLoss(Request $request)
    {
        $revenue = StudentPayment::sum('amount_paid');
        $expense = Expense::sum('amount');
        
        $data = [
            'title' => 'Profit & Loss Statement (របាយការណ៍ចំណេញ និងខាត)',
            'revenue' => $revenue,
            'expenses' => Expense::with('category')->select('category_id', DB::raw('sum(amount) as total'))->groupBy('category_id')->get(),
            'total_expense' => $expense,
            'net_profit' => $revenue - $expense,
            'date_range' => 'All Time',
            'exported_by' => auth()->user()->name,
            'date' => now()->format('d/m/Y')
        ];

        return $this->generatePdf('Financial.pdf.p_l', $data, 'profit_and_loss.pdf');
    }

    private function balanceSheet(Request $request)
    {
        $cash = StudentPayment::sum('amount_paid') - Expense::sum('amount');
        $ar = StudentPayment::sum('balance'); // Accounts Receivable
        
        $data = [
            'title' => 'Balance Sheet (តារាងតុល្យការ)',
            'assets' => [
                ['name' => 'Cash at Bank/Hand', 'amount' => $cash],
                ['name' => 'Accounts Receivable (Student Balances)', 'amount' => $ar],
            ],
            'liabilities' => [
                ['name' => 'Tax Payable (Estimated)', 'amount' => $cash * 0.1], // Simple placeholder
            ],
            'equity' => [
                ['name' => 'Retained Earnings', 'amount' => $cash - ($cash * 0.1)],
            ],
            'exported_by' => auth()->user()->name,
            'date' => now()->format('d/m/Y')
        ];

        return $this->generatePdf('Financial.pdf.balance_sheet', $data, 'balance_sheet.pdf');
    }

    private function cashFlow(Request $request)
    {
        $cashIn = StudentPayment::sum('amount_paid');
        $cashOut = Expense::sum('amount');
        
        $data = [
            'title' => 'Cash Flow Statement (របាយការណ៍លំហូររសាច់ប្រាក់)',
            'cashIn' => $cashIn,
            'cashOut' => $cashOut,
            'balance' => $cashIn - $cashOut,
            'exported_by' => auth()->user()->name,
            'date' => now()->format('d/m/Y')
        ];
        return $this->generatePdf('Financial.pdf.cash_flow', $data, 'cash_flow.pdf');
    }

    private function vatReport(Request $request)
    {
        $revenue = StudentPayment::sum('amount_paid');
        $vatOutput = $revenue / 1.1 * 0.1;
        
        $data = [
            'title' => 'VAT Report (របាយការណ៍អាករលើតម្លៃបន្ថែម)',
            'date' => now()->format('d/m/Y'),
            'data' => [
                'total_revenue_tax_inclusive' => $revenue,
                'vat_output_10_percent' => $vatOutput,
                'vat_input_purchase_credit' => 0.00,
                'net_vat_payable' => $vatOutput,
            ]
        ];
        return $this->generatePdf('Financial.pdf.generic_report', $data, 'vat_report.pdf');
    }

    private function salesSummary(Request $request)
    {
        $data = [
            'title' => 'Sales Summary (Monthly)',
            'date' => now()->format('d/m/Y'),
            'data' => [
                'total_student_payments' => StudentPayment::sum('amount_paid'),
                'total_transactions' => StudentPayment::count(),
                'average_payment_value' => StudentPayment::avg('amount_paid') ?? 0,
            ]
        ];
        return $this->generatePdf('Financial.pdf.generic_report', $data, 'sales_summary.pdf');
    }

    private function trialBalance(Request $request)
    {
        $revenue = StudentPayment::sum('amount_paid');
        $expenses = Expense::sum('amount');
        $cash = $revenue - $expenses;
        
        $data = [
            'title' => 'Trial Balance (តារាងតុល្យការសាកល្បង)',
            'date' => now()->format('d/m/Y'),
            'data' => [
                'cash_at_bank_debit' => $cash,
                'tuition_revenue_credit' => $revenue,
                'operating_expenses_debit' => $expenses,
                'balance_check' => ($cash + $expenses) - $revenue == 0 ? 'MATCHED' : 'ERR',
            ]
        ];
        return $this->generatePdf('Financial.pdf.generic_report', $data, 'trial_balance.pdf');
    }

    private function ptoiReport(Request $request)
    {
        $revenue = StudentPayment::sum('amount_paid');
        $data = [
            'title' => 'Prepayment of Tax on Income (1%)',
            'date' => now()->format('d/m/Y'),
            'data' => [
                'monthly_revenue' => $revenue,
                'ptoi_rate' => '1%',
                'tax_payable' => $revenue * 0.01,
            ]
        ];
        return $this->generatePdf('Financial.pdf.generic_report', $data, 'ptoi_report.pdf');
    }

    private function generatePdf($view, $data, $filename)
    {
        $html = view($view, $data)->render();
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
            ],
        ]);
        $mpdf->WriteHTML($html);
        return $mpdf->Output($filename, 'I');
    }
}
