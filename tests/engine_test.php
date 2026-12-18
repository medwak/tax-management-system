<?php
declare(strict_types=1);
require __DIR__ . '/../src/TaxEngine.php';

$params = [
    'paye_bands_monthly' => [
        ['upto' => 24000, 'rate' => 0.10], ['upto' => 32333, 'rate' => 0.25],
        ['upto' => 500000, 'rate' => 0.30], ['upto' => 800000, 'rate' => 0.325],
        ['upto' => null, 'rate' => 0.35],
    ],
    'personal_relief_monthly' => 2400,
    'insurance_relief' => ['rate' => 0.15, 'max_monthly' => 5000],
    'nssf' => ['rate' => 0.06, 'lower_limit' => 9000, 'upper_limit' => 108000],
    'shif' => ['rate' => 0.0275, 'minimum' => 300, 'deductible' => true],
    'housing_levy' => ['employee' => 0.015, 'employer' => 0.015],
    'vat' => ['standard' => 0.16, 'zero' => 0.0, 'due_day' => 20],
    'turnover_tax' => ['rate' => 0.03, 'min_turnover' => 1000000, 'max_turnover' => 25000000, 'due_day' => 20],
    'corporate_tax' => ['resident' => 0.30, 'non_resident' => 0.375],
    'annual_return_due' => ['month' => 6, 'day' => 30],
    'penalties' => ['late_filing_pct' => 0.05, 'late_filing_min_individual' => 2000, 'late_filing_min_company' => 20000,
                    'late_payment_pct' => 0.20, 'monthly_interest' => 0.01, 'vat_late_filing' => 10000],
];
$e = new TaxEngine($params);
$fail = 0;
function check(string $name, $got, $want): void {
    global $fail;
    $ok = is_float($want) ? abs($got - $want) < 0.01 : $got === $want;
    echo ($ok ? "PASS " : "FAIL ") . $name . ($ok ? '' : " got=" . json_encode($got) . " want=" . json_encode($want)) . "\n";
    if (!$ok) $fail++;
}

// Banded tax on 24,000 taxable = 2,400
check('band1', $e->bandedTax(24000, $params['paye_bands_monthly']), 2400.0);
// 32,333: 2,400 + 8,333*25% = 4,483.25
check('band2', $e->bandedTax(32333, $params['paye_bands_monthly']), 4483.25);
// 100,000 taxable: 4,483.25 + 67,667*30% = 24,783.35
check('band3', $e->bandedTax(100000, $params['paye_bands_monthly']), 24783.35);

// Low salary: 20,000 gross -> PAYE 0 after relief
$p = $e->payroll(20000);
check('low paye', $p['paye'], 0.0);
check('low nssf', $p['nssf'], 1200.0);
check('low shif', $p['shif'], 550.0);
check('low housing', $p['housing_levy'], 300.0);

// 100,000 gross: nssf 6,000; shif 2,750; housing 1,500; taxable 89,750
$p = $e->payroll(100000);
check('100k taxable', $p['taxable_pay'], 89750.0);
// tax = 4483.25 + (89750-32333)*0.30 = 4483.25 + 17225.10 = 21708.35 ; minus 2400 = 19308.35
check('100k paye', $p['paye'], 19308.35);
check('100k net', $p['net_pay'], 100000 - 6000 - 2750 - 1500 - 19308.35);

// NSSF cap
check('nssf cap', $e->nssf(500000)['employee'], 6480.0);
// SHIF minimum
check('shif min', $e->shif(5000), 300.0);
// Insurance relief capped
check('ins relief cap', $e->payroll(300000, 200000)['insurance_relief'], 5000.0);

// VAT
check('vat std', $e->vatOn(1000, 'standard'), 160.0);
check('vat exempt', $e->vatOn(1000, 'exempt'), 0.0);
$v = $e->vatReturn(1600, 2000);
check('vat payable', $v['payable'], 0.0);
check('vat credit', $v['credit_carried_forward'], 400.0);

// TOT
check('tot', $e->turnoverTax(2000000)['tax'], 60000.0);
check('tot ineligible', $e->turnoverTax(30000000)['eligible'], false);

// Corporate
check('corp', $e->corporateTax(1000000), 300000.0);

// Dates
check('paye due', TaxEngine::monthlyDueDate('2026-12', 9), '2027-01-09');
check('vat due dec->jan', TaxEngine::monthlyDueDate('2026-11', 20), '2026-12-20');
check('annual due', $e->annualDueDate('2026'), '2027-06-30');

// Penalties: on time
$pen = $e->penalties(10000, '2026-11-20', '2026-11-19', '2026-11-19', false, 'VAT');
check('on time', $pen['penalty'], 0.0);
// Late filing+payment, VAT, 10,000 tax, 45 days late -> 10,000 filing min + 2,000 pay penalty
$pen = $e->penalties(10000, '2026-11-20', '2027-01-04', '2027-01-04', false, 'VAT');
check('late penalty', $pen['penalty'], 12000.0);
check('late interest', $pen['interest'], 200.0);

check('pin ok', TaxEngine::validPin('A012345678Z'), true);
check('pin bad', TaxEngine::validPin('12345'), false);

echo $fail === 0 ? "\nAll tests passed\n" : "\n$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
