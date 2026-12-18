<?php
declare(strict_types=1);

/** Builds return figures from the ledger/payroll, files returns and records payments. */
final class Returns
{
    public const TYPES = ['PAYE', 'VAT', 'TOT', 'INCOME', 'CORPORATE'];

    public static function periodValid(string $type, string $period): bool
    {
        $monthly = in_array($type, ['PAYE', 'VAT', 'TOT'], true);
        return (bool)preg_match($monthly ? '/^\d{4}-(0[1-9]|1[0-2])$/' : '/^\d{4}$/', $period);
    }

    /** Which return types a taxpayer may file. */
    public static function allowedTypes(array $t): array
    {
        $types = ['PAYE'];
        if ($t['vat_registered']) $types[] = 'VAT';
        if ($t['turnover_tax']) $types[] = 'TOT';
        $types[] = $t['type'] === 'company' ? 'CORPORATE' : 'INCOME';
        return $types;
    }

    private static function range(string $period): array
    {
        if (strlen($period) === 4) return ["$period-01-01", "$period-12-31"];
        $start = new DateTimeImmutable("$period-01");
        return [$start->format('Y-m-d'), $start->modify('last day of this month')->format('Y-m-d')];
    }

    /** Compute base, tax and supporting detail for a return. */
    public static function compute(array $t, string $type, string $period): array
    {
        [$from, $to] = self::range($period);
        $eng = engine($to);
        $p = tax_params($to);
        $id = (int)$t['id'];

        switch ($type) {
            case 'PAYE':
                $r = one('SELECT COALESCE(SUM(gross),0) g, COALESCE(SUM(paye),0) paye, COUNT(*) n,
                                 COALESCE(SUM(nssf+employer_nssf),0) nssf, COALESCE(SUM(shif),0) shif,
                                 COALESCE(SUM(housing_levy+employer_housing),0) housing
                          FROM payroll_lines WHERE taxpayer_id=? AND period=?', [$id, $period]);
                $due = TaxEngine::monthlyDueDate($period, (int)$p['paye_due_day']);
                return ['base' => (float)$r['g'], 'tax' => (float)$r['paye'], 'due' => $due,
                        'details' => ['employees' => (int)$r['n'], 'nssf_total' => (float)$r['nssf'],
                                      'shif_total' => (float)$r['shif'], 'housing_levy_total' => (float)$r['housing']]];

            case 'VAT':
                $out = one("SELECT COALESCE(SUM(net_amount),0) net, COALESCE(SUM(vat_amount),0) vat FROM transactions
                            WHERE taxpayer_id=? AND kind='sale' AND txn_date BETWEEN ? AND ?", [$id, $from, $to]);
                $in = one("SELECT COALESCE(SUM(vat_amount),0) vat FROM transactions
                           WHERE taxpayer_id=? AND kind='purchase' AND vat_rate<>'exempt' AND txn_date BETWEEN ? AND ?", [$id, $from, $to]);
                $v = $eng->vatReturn((float)$out['vat'], (float)$in['vat']);
                return ['base' => (float)$out['net'], 'tax' => $v['payable'],
                        'due' => TaxEngine::monthlyDueDate($period, (int)$p['vat']['due_day']), 'details' => $v];

            case 'TOT':
                $s = one("SELECT COALESCE(SUM(net_amount),0) net FROM transactions
                          WHERE taxpayer_id=? AND kind='sale' AND txn_date BETWEEN ? AND ?", [$id, $from, $to]);
                $tot = $eng->turnoverTax((float)$s['net']);
                return ['base' => (float)$s['net'], 'tax' => $tot['tax'],
                        'due' => TaxEngine::monthlyDueDate($period, (int)$p['turnover_tax']['due_day']),
                        'details' => ['note' => $tot['note']]];

            case 'INCOME':
            case 'CORPORATE':
                $s = one("SELECT COALESCE(SUM(net_amount) FILTER (WHERE kind='sale'),0) sales,
                                 COALESCE(SUM(net_amount) FILTER (WHERE kind IN ('purchase','expense')),0) costs
                          FROM transactions WHERE taxpayer_id=? AND txn_date BETWEEN ? AND ?", [$id, $from, $to]);
                $profit = max(0.0, (float)$s['sales'] - (float)$s['costs']);
                $tax = $type === 'CORPORATE' ? $eng->corporateTax($profit) : $eng->individualAnnualTax($profit)['tax'];
                return ['base' => $profit, 'tax' => $tax, 'due' => $eng->annualDueDate($period),
                        'details' => ['sales' => (float)$s['sales'], 'allowable_costs' => (float)$s['costs']]];
        }
        throw new InvalidArgumentException('Unknown tax type');
    }

    /** Create or refresh a draft return. Filed returns are never silently recomputed. */
    public static function prepare(array $t, string $type, string $period): int
    {
        $c = self::compute($t, $type, $period);
        $existing = one('SELECT id,status FROM returns WHERE taxpayer_id=? AND tax_type=? AND period=?', [$t['id'], $type, $period]);
        if ($existing && $existing['status'] !== 'draft') return (int)$existing['id'];
        if ($existing) {
            q('UPDATE returns SET base_amount=?, tax_due=?, due_date=?, details=? WHERE id=?',
                [$c['base'], $c['tax'], $c['due'], json_encode($c['details']), $existing['id']]);
            return (int)$existing['id'];
        }
        return (int)q('INSERT INTO returns (taxpayer_id,tax_type,period,due_date,base_amount,tax_due,details)
                       VALUES (?,?,?,?,?,?,?) RETURNING id',
            [$t['id'], $type, $period, $c['due'], $c['base'], $c['tax'], json_encode($c['details'])])->fetchColumn();
    }

    public static function file(array $t, array $ret): void
    {
        if ($ret['status'] !== 'draft') throw new RuntimeException('Return already filed.');
        $c = self::compute($t, $ret['tax_type'], $ret['period']);
        $today = date('Y-m-d');
        $pen = engine()->penalties($c['tax'], $c['due'], $today, $today, $t['type'] === 'company', $ret['tax_type']);
        $receipt = 'KRA' . date('Ymd') . '-' . str_pad((string)$ret['id'], 6, '0', STR_PAD_LEFT);
        q("UPDATE returns SET base_amount=?, tax_due=?, due_date=?, details=?, penalty=?, interest=?, status='filed',
                filed_at=now(), receipt_no=? WHERE id=?",
            [$c['base'], $c['tax'], $c['due'], json_encode($c['details']), $pen['penalty'], $pen['interest'], $receipt, $ret['id']]);
    }

    public static function totalDue(array $ret): float
    {
        return (float)$ret['tax_due'] + (float)$ret['penalty'] + (float)$ret['interest'];
    }

    public static function paid(int $returnId): float
    {
        return (float)q('SELECT COALESCE(SUM(amount),0) FROM payments WHERE return_id=?', [$returnId])->fetchColumn();
    }

    public static function pay(array $ret, float $amount, string $method, string $reference): void
    {
        if (!in_array($ret['status'], ['filed', 'assessed'], true)) throw new RuntimeException('File the return before paying.');
        $balance = self::totalDue($ret) - self::paid((int)$ret['id']);
        if ($amount <= 0 || $amount > $balance + 0.005) throw new RuntimeException('Amount must be between 0 and the outstanding balance.');
        db()->beginTransaction();
        try {
            q('INSERT INTO payments (return_id,amount,method,reference) VALUES (?,?,?,?)', [$ret['id'], $amount, $method, $reference]);
            if (self::paid((int)$ret['id']) + 0.005 >= self::totalDue($ret)) {
                q("UPDATE returns SET status='paid' WHERE id=?", [$ret['id']]);
            }
            db()->commit();
        } catch (Throwable $e) {
            db()->rollBack();
            throw $e;
        }
    }
}
