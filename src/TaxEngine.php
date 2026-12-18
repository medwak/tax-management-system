<?php
declare(strict_types=1);

/**
 * Pure Kenyan tax calculations. All rates are injected as an array of parameters
 * (loaded from the tax_parameters table), so the engine has no database dependency.
 */
final class TaxEngine
{
    public function __construct(private array $p) {}

    public static function round(float $n): float
    {
        return round($n, 2);
    }

    /** Progressive tax over bands: [['upto'=>24000,'rate'=>0.1], ..., ['upto'=>null,'rate'=>0.35]] */
    public function bandedTax(float $amount, array $bands, float $scale = 1.0): float
    {
        $tax = 0.0;
        $prev = 0.0;
        foreach ($bands as $b) {
            $upper = $b['upto'] === null ? INF : $b['upto'] * $scale;
            if ($amount > $prev) {
                $tax += (min($amount, $upper) - $prev) * $b['rate'];
            }
            $prev = $upper;
            if ($amount <= $upper) break;
        }
        return $tax;
    }

    public function nssf(float $gross): array
    {
        $c = $this->p['nssf'];
        $pensionable = min($gross, $c['upper_limit']);
        $employee = self::round($pensionable * $c['rate']);
        return ['employee' => $employee, 'employer' => $employee];
    }

    public function shif(float $gross): float
    {
        $c = $this->p['shif'];
        return self::round(max($c['minimum'], $gross * $c['rate']));
    }

    public function housingLevy(float $gross): array
    {
        $c = $this->p['housing_levy'];
        return [
            'employee' => self::round($gross * $c['employee']),
            'employer' => self::round($gross * $c['employer']),
        ];
    }

    /** Full monthly payroll computation for one employee. */
    public function payroll(float $gross, float $insurancePremium = 0.0): array
    {
        $nssf = $this->nssf($gross);
        $shif = $this->shif($gross);
        $housing = $this->housingLevy($gross);

        $deductions = $nssf['employee'] + $housing['employee'];
        if ($this->p['shif']['deductible'] ?? true) {
            $deductions += $shif;
        }
        $taxable = max(0.0, $gross - $deductions);

        $grossTax = $this->bandedTax($taxable, $this->p['paye_bands_monthly']);
        $personalRelief = (float)$this->p['personal_relief_monthly'];
        $ins = $this->p['insurance_relief'];
        $insuranceRelief = min($insurancePremium * $ins['rate'], $ins['max_monthly']);

        $paye = max(0.0, $grossTax - $personalRelief - $insuranceRelief);
        $net = $gross - $nssf['employee'] - $shif - $housing['employee'] - $paye;

        return [
            'gross'            => self::round($gross),
            'nssf'             => $nssf['employee'],
            'shif'             => $shif,
            'housing_levy'     => $housing['employee'],
            'taxable_pay'      => self::round($taxable),
            'gross_tax'        => self::round($grossTax),
            'personal_relief'  => self::round($personalRelief),
            'insurance_relief' => self::round($insuranceRelief),
            'paye'             => self::round($paye),
            'net_pay'          => self::round($net),
            'employer_nssf'    => $nssf['employer'],
            'employer_housing' => $housing['employer'],
        ];
    }

    /** VAT on a net amount. rateKey: standard | zero | exempt */
    public function vatOn(float $net, string $rateKey): float
    {
        if ($rateKey === 'exempt') return 0.0;
        return self::round($net * ($this->p['vat'][$rateKey] ?? 0.0));
    }

    /**
     * VAT return from ledger totals.
     * Exempt supplies carry no input credit in practice; only standard/zero-rated purchases passed in.
     */
    public function vatReturn(float $outputVat, float $inputVat, float $creditBroughtForward = 0.0): array
    {
        $net = $outputVat - $inputVat - $creditBroughtForward;
        return [
            'output_vat' => self::round($outputVat),
            'input_vat'  => self::round($inputVat),
            'payable'    => self::round(max(0.0, $net)),
            'credit_carried_forward' => self::round(max(0.0, -$net)),
        ];
    }

    public function turnoverTax(float $grossTurnover): array
    {
        $c = $this->p['turnover_tax'];
        $eligible = $grossTurnover <= $c['max_turnover'];
        return [
            'eligible' => $eligible,
            'tax'      => self::round($grossTurnover * $c['rate']),
            'note'     => $eligible ? '' : 'Turnover above the TOT ceiling - use income tax/VAT regime.',
        ];
    }

    /** Annual resident individual income tax from annual taxable income (bands scaled x12). */
    public function individualAnnualTax(float $annualTaxable, float $insurancePremiumsAnnual = 0.0): array
    {
        $gross = $this->bandedTax($annualTaxable, $this->p['paye_bands_monthly'], 12.0);
        $personal = (float)$this->p['personal_relief_monthly'] * 12;
        $ins = $this->p['insurance_relief'];
        $insRelief = min($insurancePremiumsAnnual * $ins['rate'], $ins['max_monthly'] * 12);
        return [
            'gross_tax' => self::round($gross),
            'reliefs'   => self::round($personal + $insRelief),
            'tax'       => self::round(max(0.0, $gross - $personal - $insRelief)),
        ];
    }

    public function corporateTax(float $profit, bool $resident = true): float
    {
        $rate = $resident ? $this->p['corporate_tax']['resident'] : $this->p['corporate_tax']['non_resident'];
        return self::round(max(0.0, $profit) * $rate);
    }

    /** Due date for a monthly period (YYYY-MM): day $dueDay of the following month. */
    public static function monthlyDueDate(string $period, int $dueDay): string
    {
        $next = (new DateTimeImmutable($period . '-01'))->modify('first day of next month');
        return $next->setDate((int)$next->format('Y'), (int)$next->format('n'), $dueDay)->format('Y-m-d');
    }

    /** Annual return due date for a tax year (YYYY): 30 June of the following year. */
    public function annualDueDate(string $year): string
    {
        $c = $this->p['annual_return_due'];
        return sprintf('%04d-%02d-%02d', (int)$year + 1, $c['month'], $c['day']);
    }

    /**
     * Simplified penalties and interest.
     * $filedOn: date return was filed (or today if still outstanding); $paidOn same for payment.
     */
    public function penalties(float $taxDue, string $dueDate, string $filedOn, string $paidOn, bool $isCompany, string $taxType): array
    {
        $c = $this->p['penalties'];
        $due = new DateTimeImmutable($dueDate);
        $penalty = 0.0;
        $interest = 0.0;

        if (new DateTimeImmutable($filedOn) > $due) {
            $min = $taxType === 'VAT' ? $c['vat_late_filing']
                 : ($isCompany ? $c['late_filing_min_company'] : $c['late_filing_min_individual']);
            $penalty += max($min, $taxDue * $c['late_filing_pct']);
        }
        $paid = new DateTimeImmutable($paidOn);
        if ($paid > $due && $taxDue > 0) {
            $penalty += $taxDue * $c['late_payment_pct'];
            $months = max(1, (int)ceil($due->diff($paid)->days / 30));
            $interest = $taxDue * $c['monthly_interest'] * $months;
        }
        return ['penalty' => self::round($penalty), 'interest' => self::round($interest)];
    }

    /** Validate a KRA PIN format: A/P + 9 digits + letter. */
    public static function validPin(string $pin): bool
    {
        return (bool)preg_match('/^[AP][0-9]{9}[A-Z]$/', $pin);
    }
}
