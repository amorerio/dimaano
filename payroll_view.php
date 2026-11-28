<?php
// payroll_view.php (NEW FILE) - computed payroll for one period, printable; "Close payroll" posts loan deductions.
require_once __DIR__ . '/helpers.php';
require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$rows = db_all($conn, "SELECT * FROM payroll_periods WHERE id = ?", 'i', [$id]);
if (!$rows) { flash('err', 'Payroll period not found.'); redirect('payroll_period.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'close') {
    csrf_check();
    try {
        $conn->begin_transaction();
        $p = db_all($conn, "SELECT status FROM payroll_periods WHERE id = ? FOR UPDATE", 'i', [$id]);
        $cnt = (int)db_all($conn, "SELECT COUNT(*) c FROM attendance WHERE period_id = ?", 'i', [$id])[0]['c'];
        if (!$p || $p[0]['status'] !== 'Open') {
            $conn->rollback(); flash('err', 'This payroll is already closed.');
        } elseif ($cnt === 0) {
            $conn->rollback(); flash('err', 'Add attendance records before closing the payroll.');
        } else {
            // Cap loan deductions at gross minus non-loan deductions so net pay never goes negative.
            $att = db_all($conn,
                "SELECT a.emp_id, a.days_present, a.tardiness_min, a.undertime_min, a.overtime_hrs,
                        e.daily_pay, e.hourly_pay
                   FROM attendance a JOIN employees e ON e.id = a.emp_id
                  WHERE a.period_id = ?", 'i', [$id]);
            $sumBy = function ($sql) use ($conn, $id) {
                $m = [];
                foreach (db_all($conn, $sql, 'i', [$id]) as $r) { $m[(int)$r['emp_id']] = (float)$r['s']; }
                return $m;
            };
            $inc = $sumBy("SELECT emp_id, SUM(amount) s FROM other_income WHERE period_id = ? GROUP BY emp_id");
            $ded = $sumBy("SELECT emp_id, SUM(amount) s FROM other_deductions WHERE period_id = ? GROUP BY emp_id");
            $capacity = [];
            foreach ($att as $a) {
                $eid = (int)$a['emp_id'];
                $hourly = (float)$a['hourly_pay'];
                $basic  = round((float)$a['daily_pay'] * (float)$a['days_present'], 2);
                $ot     = round($hourly * OT_RATE * (float)$a['overtime_hrs'], 2);
                $tard   = round($hourly / 60 * (int)$a['tardiness_min'], 2);
                $under  = round($hourly / 60 * (int)$a['undertime_min'], 2);
                $gross  = round($basic + $ot + ($inc[$eid] ?? 0), 2);
                $nonLoanDed = round($tard + $under + ($ded[$eid] ?? 0), 2);
                $capacity[$eid] = max(0, round($gross - $nonLoanDed, 2));
            }

            $loans = db_all($conn,
                "SELECT id, emp_id, deduction_per_payroll, balance FROM employee_loans
                  WHERE balance > 0 AND emp_id IN (SELECT emp_id FROM attendance WHERE period_id = ?)
                  ORDER BY id FOR UPDATE", 'i', [$id]);
            foreach ($loans as $l) {
                $eid = (int)$l['emp_id'];
                $cap = $capacity[$eid] ?? 0;
                $pay = round(min((float)$l['deduction_per_payroll'], (float)$l['balance'], $cap), 2);
                if ($pay <= 0) { continue; }
                $capacity[$eid] = round($cap - $pay, 2);
                db_exec($conn, "INSERT INTO loan_payments (loan_id, period_id, amount) VALUES (?,?,?)", 'iid', [(int)$l['id'], $id, $pay]);
                db_exec($conn, "UPDATE employee_loans SET balance = ROUND(balance - ?, 2) WHERE id = ?", 'di', [$pay, (int)$l['id']]);
            }
            db_exec($conn, "UPDATE payroll_periods SET status = 'Closed', closed_at = NOW() WHERE id = ?", 'i', [$id]);
            $conn->commit();
            flash('ok', 'Payroll closed. Loan balances were updated.');
        }
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('[payroll] ' . $e->getMessage());
        flash('err', 'Could not close the payroll. Nothing was changed.');
    }
    redirect('payroll_view.php?id=' . $id);
}

$period = $rows[0];
$closed = $period['status'] === 'Closed';
$calc = compute_payroll($conn, $id, $closed);
$tot = ['gross' => 0, 'total_ded' => 0, 'net' => 0];
foreach ($calc as $c) { foreach ($tot as $k => $_) { $tot[$k] += $c[$k]; } }

page_start('Payroll Details', 'Payroll: ' . fmt_date($period['start_date']) . ' - ' . fmt_date($period['end_date']));
?>
<div class="actions-bar">
    <a href="payroll_period.php" class="tool-btn">⬅ Back</a>
    <a href="attendance.php" class="tool-btn">📅 Attendance</a>
    <a href="inc_dec.php" class="tool-btn">💰 Other Income & Deduction</a>
    <button type="button" class="tool-btn" onclick="window.print()">🖨️ Print</button>
    <?php if (!$closed) { ?>
        <form method="POST" style="display:inline" onsubmit="return confirm('Close this payroll? Loan balances will be reduced and attendance/income/deductions can no longer be changed.')">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="close">
            <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <button type="submit" class="btn-yellow">🔒 Close Payroll</button>
        </form>
    <?php } ?>
</div>
<div class="content-card" id="printArea"><div class="card-body">
    <p>Pay Date: <b><?php echo h(fmt_date($period['pay_date'])); ?></b> &nbsp;|&nbsp; Status:
        <span class="badge <?php echo $closed ? 'badge-closed' : 'badge-open'; ?>"><?php echo h($period['status']); ?></span>
        <?php if (!$closed) { echo ' <small style="color:#856404">(preview - loan deductions are posted when the payroll is closed)</small>'; } ?></p>
    <div style="overflow-x:auto">
    <table>
        <thead><tr>
            <th>EMP NO</th><th>EMPLOYEE</th><th class="right">DAYS</th><th class="right">BASIC</th><th class="right">OVERTIME</th>
            <th class="right">OTHER INCOME</th><th class="right">GROSS</th><th class="right">TARDINESS</th><th class="right">UNDER TIME</th>
            <th class="right">OTHER DED.</th><th class="right">LOAN</th><th class="right">TOTAL DED.</th><th class="right">NET PAY</th>
        </tr></thead>
        <tbody>
        <?php if (!$calc) { echo '<tr><td colspan="13" style="text-align:center">No attendance recorded for this payroll yet.</td></tr>'; } ?>
        <?php foreach ($calc as $c) { ?>
            <tr>
                <td><?php echo h($c['emp_no']); ?></td>
                <td><?php echo h($c['name']); ?><?php if ($c['daily_pay'] <= 0) { echo ' <small style="color:#b91c1c">(no salary set)</small>'; } ?></td>
                <td class="right"><?php echo h(rtrim(rtrim(number_format($c['days'], 2), '0'), '.')); ?></td>
                <td class="right"><?php echo money($c['basic']); ?></td>
                <td class="right"><?php echo money($c['ot']); ?></td>
                <td class="right"><?php echo money($c['other_income']); ?></td>
                <td class="right"><b><?php echo money($c['gross']); ?></b></td>
                <td class="right"><?php echo money($c['tardiness']); ?></td>
                <td class="right"><?php echo money($c['undertime']); ?></td>
                <td class="right"><?php echo money($c['other_ded']); ?></td>
                <td class="right"><?php echo money($c['loan']); ?></td>
                <td class="right"><b><?php echo money($c['total_ded']); ?></b></td>
                <td class="right"><b><?php echo money($c['net']); ?></b></td>
            </tr>
        <?php } ?>
        </tbody>
        <?php if ($calc) { ?>
        <tfoot><tr><th colspan="6" class="right">TOTAL</th><th class="right"><?php echo money($tot['gross']); ?></th><th colspan="4"></th>
            <th class="right"><?php echo money($tot['total_ded']); ?></th><th class="right"><?php echo money($tot['net']); ?></th></tr></tfoot>
        <?php } ?>
    </table>
    </div>
    <p style="color:#555;font-size:12px;margin-top:15px">Basic = daily rate × days present. Tardiness / under time = hourly rate ÷ 60 × minutes. Overtime = hourly rate × <?php echo h(OT_RATE); ?> × hours. Net = gross − total deductions.</p>
</div></div>
<?php page_end(); ?>
