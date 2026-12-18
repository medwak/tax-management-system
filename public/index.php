<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/Returns.php';

csrf_check();
$r = $_GET['r'] ?? 'home';
$u = user();

try {
    switch ($r) {
        // ---------------- Public / auth ----------------
        case 'home':
            if ($u) redirect('dashboard');
            redirect('login');

        case 'register':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $role = post('role') === 'business' ? 'business' : 'individual';
                $email = strtolower(post('email'));
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen(post('password')) < 8 || post('name') === '') {
                    flash('Enter a name, valid email and a password of at least 8 characters.', 'err');
                } elseif (one('SELECT 1 FROM users WHERE email=?', [$email])) {
                    flash('That email is already registered.', 'err');
                } else {
                    $id = (int)q('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?) RETURNING id',
                        [post('name'), $email, password_hash(post('password'), PASSWORD_DEFAULT), $role])->fetchColumn();
                    session_regenerate_id(true);
                    $_SESSION['uid'] = $id;
                    $u = null;
                    log_action('register', 'user', $id);
                    redirect('profile');
                }
            }
            render('register');

        case 'login':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $row = one('SELECT * FROM users WHERE email=?', [strtolower(post('email'))]);
                if ($row && password_verify(post('password'), $row['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['uid'] = $row['id'];
                    $u = null;
                    log_action('login', 'user', (int)$row['id']);
                    redirect('dashboard');
                }
                flash('Invalid email or password.', 'err');
            }
            render('login');

        case 'logout':
            session_destroy();
            session_start();
            redirect('login');

        // ---------------- Taxpayer profile ----------------
        case 'profile':
            $u = require_role('individual', 'business');
            $t = my_taxpayer();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $pin = strtoupper(post('kra_pin'));
                if (!TaxEngine::validPin($pin)) {
                    flash('KRA PIN must look like A123456789Z (A or P, 9 digits, a letter).', 'err');
                } else {
                    $type = $u['role'] === 'business' ? (post('type') === 'sole_proprietor' ? 'sole_proprietor' : 'company') : 'individual';
                    try {
                        if ($t) {
                            q('UPDATE taxpayers SET name=?, county=?, vat_registered=?, turnover_tax=? WHERE id=?',
                                [post('name'), post('county'), isset($_POST['vat_registered']) ? 't' : 'f', isset($_POST['turnover_tax']) ? 't' : 'f', $t['id']]);
                        } else {
                            q('INSERT INTO taxpayers (user_id,kra_pin,name,type,county,vat_registered,turnover_tax) VALUES (?,?,?,?,?,?,?)',
                                [$u['id'], $pin, post('name'), $type, post('county'), isset($_POST['vat_registered']) ? 't' : 'f', isset($_POST['turnover_tax']) ? 't' : 'f']);
                        }
                        log_action('profile_saved', 'taxpayer');
                        flash('Profile saved.');
                        redirect('dashboard');
                    } catch (PDOException $ex) {
                        if ($ex->getCode() === '23505') flash('That KRA PIN is already registered.', 'err'); else throw $ex;
                    }
                }
            }
            render('profile', ['t' => $t]);

        // ---------------- Dashboard ----------------
        case 'dashboard':
            $u = require_login();
            if (is_staff($u)) redirect('officer');
            $t = current_taxpayer();
            $returns = all('SELECT * FROM returns WHERE taxpayer_id=? ORDER BY due_date DESC LIMIT 10', [$t['id']]);
            $outstanding = 0.0; $overdue = 0;
            foreach (all("SELECT * FROM returns WHERE taxpayer_id=? AND status IN ('filed','assessed')", [$t['id']]) as $x) {
                $outstanding += Returns::totalDue($x) - Returns::paid((int)$x['id']);
            }
            $overdue = (int)q("SELECT COUNT(*) FROM returns WHERE taxpayer_id=? AND status='draft' AND due_date < CURRENT_DATE", [$t['id']])->fetchColumn();
            render('dashboard', compact('t', 'returns', 'outstanding', 'overdue'));

        // ---------------- Ledger ----------------
        case 'transactions':
            $t = current_taxpayer();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $kind = in_array(post('kind'), ['sale', 'purchase', 'expense'], true) ? post('kind') : 'sale';
                $rate = in_array(post('vat_rate'), ['standard', 'zero', 'exempt'], true) ? post('vat_rate') : 'standard';
                $net = num('net_amount');
                $date = post('txn_date');
                if (!DateTime::createFromFormat('Y-m-d', $date) || $net <= 0) {
                    flash('Enter a valid date and a positive amount.', 'err');
                } else {
                    $vat = ($kind === 'expense' || !$t['vat_registered']) ? 0.0 : engine($date)->vatOn($net, $rate);
                    q('INSERT INTO transactions (taxpayer_id,kind,txn_date,reference,counterparty,description,net_amount,vat_rate,vat_amount)
                       VALUES (?,?,?,?,?,?,?,?,?)', [$t['id'], $kind, $date, post('reference'), post('counterparty'), post('description'), $net, $rate, $vat]);
                    log_action('txn_added', 'transaction');
                    flash('Transaction recorded.');
                    redirect('transactions');
                }
            }
            $rows = all('SELECT * FROM transactions WHERE taxpayer_id=? ORDER BY txn_date DESC, id DESC LIMIT 200', [$t['id']]);
            render('transactions', compact('t', 'rows'));

        case 'txn_delete':
            $t = current_taxpayer();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                q('DELETE FROM transactions WHERE id=? AND taxpayer_id=?', [(int)post('id'), $t['id']]);
                log_action('txn_deleted', 'transaction', (int)post('id'));
            }
            redirect('transactions');

        // ---------------- Payroll ----------------
        case 'payroll':
            $u = require_role('business');
            $t = current_taxpayer();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (post('action') === 'add_employee') {
                    if (post('name') === '' || num('gross_salary') <= 0) flash('Name and gross salary are required.', 'err');
                    else {
                        q('INSERT INTO employees (taxpayer_id,name,kra_pin,gross_salary,insurance_premium) VALUES (?,?,?,?,?)',
                            [$t['id'], post('name'), strtoupper(post('kra_pin')), num('gross_salary'), num('insurance_premium')]);
                        flash('Employee added.');
                    }
                } elseif (post('action') === 'run') {
                    $period = post('period');
                    if (!Returns::periodValid('PAYE', $period)) { flash('Period must be YYYY-MM.', 'err'); }
                    else {
                        $eng = engine($period . '-28');
                        db()->beginTransaction();
                        $n = 0;
                        foreach (all('SELECT * FROM employees WHERE taxpayer_id=? AND active', [$t['id']]) as $emp) {
                            $c = $eng->payroll((float)$emp['gross_salary'], (float)$emp['insurance_premium']);
                            q('INSERT INTO payroll_lines (taxpayer_id,employee_id,period,gross,nssf,shif,housing_levy,taxable_pay,paye,net_pay,employer_nssf,employer_housing)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
                               ON CONFLICT (employee_id,period) DO UPDATE SET gross=EXCLUDED.gross, nssf=EXCLUDED.nssf, shif=EXCLUDED.shif,
                                 housing_levy=EXCLUDED.housing_levy, taxable_pay=EXCLUDED.taxable_pay, paye=EXCLUDED.paye, net_pay=EXCLUDED.net_pay,
                                 employer_nssf=EXCLUDED.employer_nssf, employer_housing=EXCLUDED.employer_housing',
                                [$t['id'], $emp['id'], $period, $c['gross'], $c['nssf'], $c['shif'], $c['housing_levy'], $c['taxable_pay'], $c['paye'], $c['net_pay'], $c['employer_nssf'], $c['employer_housing']]);
                            $n++;
                        }
                        db()->commit();
                        log_action('payroll_run', 'payroll', null, $period);
                        flash("Payroll for $period computed for $n employee(s).");
                    }
                } elseif (post('action') === 'deactivate') {
                    q('UPDATE employees SET active=FALSE WHERE id=? AND taxpayer_id=?', [(int)post('id'), $t['id']]);
                }
                redirect('payroll');
            }
            $employees = all('SELECT * FROM employees WHERE taxpayer_id=? AND active ORDER BY name', [$t['id']]);
            $lines = all('SELECT p.*, e.name FROM payroll_lines p JOIN employees e ON e.id=p.employee_id WHERE p.taxpayer_id=? ORDER BY period DESC, e.name LIMIT 100', [$t['id']]);
            render('payroll', compact('t', 'employees', 'lines'));

        // ---------------- Returns ----------------
        case 'returns':
            $t = current_taxpayer();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $type = post('tax_type'); $period = post('period');
                if (!in_array($type, Returns::allowedTypes($t), true) || !Returns::periodValid($type, $period)) {
                    flash('Choose a valid return type and period (YYYY-MM for monthly, YYYY for annual).', 'err');
                } else {
                    $id = Returns::prepare($t, $type, $period);
                    redirect('return', ['id' => $id]);
                }
            }
            $rows = all('SELECT * FROM returns WHERE taxpayer_id=? ORDER BY due_date DESC', [$t['id']]);
            render('returns', compact('t', 'rows'));

        case 'return':
            $u = require_login();
            $ret = one('SELECT * FROM returns WHERE id=?', [(int)($_GET['id'] ?? 0)]);
            if (!$ret) { http_response_code(404); exit('Not found'); }
            $t = taxpayer_for((int)$ret['taxpayer_id']);
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !is_staff($u)) {
                if (post('action') === 'refresh') { Returns::prepare($t, $ret['tax_type'], $ret['period']); flash('Figures refreshed from your records.'); }
                if (post('action') === 'file') { Returns::file($t, $ret); log_action('return_filed', 'return', (int)$ret['id']); flash('Return filed.'); }
                if (post('action') === 'pay') {
                    $method = in_array(post('method'), ['mpesa', 'bank', 'cash', 'card'], true) ? post('method') : 'mpesa';
                    if (post('reference') === '') throw new RuntimeException('Payment reference (e.g. M-Pesa code) is required.');
                    Returns::pay($ret, num('amount'), $method, strtoupper(post('reference')));
                    log_action('payment', 'return', (int)$ret['id'], post('reference'));
                    flash('Payment recorded.');
                }
                redirect('return', ['id' => $ret['id']]);
            }
            $payments = all('SELECT * FROM payments WHERE return_id=? ORDER BY paid_at', [$ret['id']]);
            $paid = Returns::paid((int)$ret['id']);
            render('return', compact('t', 'ret', 'payments', 'paid'));

        // ---------------- Calculator (all logged-in users) ----------------
        case 'calculator':
            $u = require_login();
            $res = null;
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $res = engine()->payroll(num('gross'), num('insurance'));
            }
            render('calculator', compact('res'));

        // ---------------- Officer portal ----------------
        case 'officer':
            $u = require_role('officer', 'admin');
            $stats = [
                'taxpayers' => (int)q('SELECT COUNT(*) FROM taxpayers')->fetchColumn(),
                'collected' => (float)q('SELECT COALESCE(SUM(amount),0) FROM payments')->fetchColumn(),
                'overdue' => (int)q("SELECT COUNT(*) FROM returns WHERE status IN ('draft') AND due_date < CURRENT_DATE")->fetchColumn(),
                'open_cases' => (int)q("SELECT COUNT(*) FROM cases WHERE status IN ('open','in_progress')")->fetchColumn(),
            ];
            $byType = all("SELECT tax_type, COUNT(*) n, COALESCE(SUM(tax_due),0) due FROM returns WHERE status<>'draft' GROUP BY tax_type ORDER BY tax_type");
            $late = all("SELECT r.*, t.name, t.kra_pin FROM returns r JOIN taxpayers t ON t.id=r.taxpayer_id
                         WHERE r.status='draft' AND r.due_date < CURRENT_DATE ORDER BY r.due_date LIMIT 25");
            render('officer', compact('stats', 'byType', 'late'));

        case 'taxpayers':
            $u = require_role('officer', 'admin');
            $s = '%' . post('s', $_GET['s'] ?? '') . '%';
            $rows = all('SELECT * FROM taxpayers WHERE name ILIKE ? OR kra_pin ILIKE ? ORDER BY name LIMIT 100', [$s, $s]);
            render('taxpayers', compact('rows'));

        case 'taxpayer':
            $u = require_role('officer', 'admin');
            $t = taxpayer_for((int)($_GET['id'] ?? 0));
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (post('action') === 'status' && in_array(post('status'), ['active', 'suspended', 'deregistered'], true)) {
                    q('UPDATE taxpayers SET status=? WHERE id=?', [post('status'), $t['id']]);
                    log_action('taxpayer_status', 'taxpayer', (int)$t['id'], post('status'));
                } elseif (post('action') === 'case' && in_array(post('kind'), ['audit', 'assessment', 'objection', 'compliance_check'], true)) {
                    q('INSERT INTO cases (taxpayer_id,kind,opened_by,notes,additional_tax) VALUES (?,?,?,?,?)',
                        [$t['id'], post('kind'), $u['id'], post('notes'), num('additional_tax')]);
                    log_action('case_opened', 'taxpayer', (int)$t['id'], post('kind'));
                } elseif (post('action') === 'assess') {
                    $ret = one("SELECT * FROM returns WHERE id=? AND taxpayer_id=? AND status='filed'", [(int)post('return_id'), $t['id']]);
                    if ($ret) {
                        q("UPDATE returns SET tax_due=tax_due+?, status='assessed' WHERE id=?", [num('additional_tax'), $ret['id']]);
                        q("INSERT INTO cases (taxpayer_id,return_id,kind,opened_by,notes,additional_tax,status) VALUES (?,?,?,?,?,?,'resolved')",
                            [$t['id'], $ret['id'], 'assessment', $u['id'], post('notes'), num('additional_tax')]);
                        log_action('assessment', 'return', (int)$ret['id'], (string)num('additional_tax'));
                    }
                }
                flash('Saved.');
                redirect('taxpayer', ['id' => $t['id']]);
            }
            $returns = all('SELECT * FROM returns WHERE taxpayer_id=? ORDER BY due_date DESC', [$t['id']]);
            $cases = all('SELECT * FROM cases WHERE taxpayer_id=? ORDER BY opened_at DESC', [$t['id']]);
            render('taxpayer', compact('t', 'returns', 'cases'));

        case 'cases':
            $u = require_role('officer', 'admin');
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(post('status'), ['open', 'in_progress', 'resolved', 'closed'], true)) {
                q("UPDATE cases SET status=?, closed_at=CASE WHEN ? IN ('resolved','closed') THEN now() ELSE NULL END WHERE id=?",
                    [post('status'), post('status'), (int)post('id')]);
                log_action('case_status', 'case', (int)post('id'), post('status'));
                redirect('cases');
            }
            $rows = all('SELECT c.*, t.name, t.kra_pin FROM cases c JOIN taxpayers t ON t.id=c.taxpayer_id ORDER BY c.opened_at DESC LIMIT 100');
            render('cases', compact('rows'));

        // ---------------- Admin ----------------
        case 'admin':
            $u = require_role('admin');
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (post('action') === 'param') {
                    json_decode(post('value'));
                    if (json_last_error() !== JSON_ERROR_NONE || !preg_match('/^[a-z_]+$/', post('key')) || !DateTime::createFromFormat('Y-m-d', post('effective_from'))) {
                        flash('Key, effective date and valid JSON value are required.', 'err');
                    } else {
                        q('INSERT INTO tax_parameters (key,value,effective_from,note) VALUES (?,?::jsonb,?,?)
                           ON CONFLICT (key,effective_from) DO UPDATE SET value=EXCLUDED.value, note=EXCLUDED.note',
                            [post('key'), post('value'), post('effective_from'), post('note')]);
                        log_action('param_set', 'tax_parameters', null, post('key') . '@' . post('effective_from'));
                        flash('Parameter saved. It applies to periods on or after the effective date.');
                    }
                } elseif (post('action') === 'role' && in_array(post('role'), ['individual', 'business', 'officer', 'admin'], true)) {
                    q('UPDATE users SET role=? WHERE id=? AND id<>?', [post('role'), (int)post('id'), $u['id']]);
                    log_action('role_changed', 'user', (int)post('id'), post('role'));
                    flash('Role updated.');
                }
                redirect('admin');
            }
            $params = all('SELECT * FROM tax_parameters ORDER BY key, effective_from DESC');
            $users = all('SELECT id,name,email,role,created_at FROM users ORDER BY id');
            $log = all('SELECT l.*, u.email FROM audit_log l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 50');
            render('admin', compact('params', 'users', 'log'));

        default:
            http_response_code(404);
            exit('Not found');
    }
} catch (RuntimeException $ex) {
    flash($ex->getMessage(), 'err');
    redirect($u ? 'dashboard' : 'login');
}
