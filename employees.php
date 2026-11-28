<?php
require_once __DIR__ . '/helpers.php';
require_login();

$deps     = db_all($conn, "SELECT id, name FROM departments ORDER BY name");
$pos_list = db_all($conn, "SELECT id, name FROM positions ORDER BY name");
$all_emps = db_all($conn,
    "SELECT e.id, e.photo, e.emp_no, e.lname, e.fname, d.name AS dept, p.name AS pos
       FROM employees e
       LEFT JOIN departments d ON e.dept_id = d.id
       LEFT JOIN positions p ON e.pos_id = p.id
      ORDER BY e.lname, e.fname");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Employee Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <strong>EMPLOYEE MANAGEMENT</strong>
            <?php nav_icons(); ?>
        </div>
        <div class="container">
            <?php flash_show(); ?>
            <h2 style="text-align:center; color:#003366;">EMPLOYEE INFORMATION</h2>
            <div class="toolbar no-print">
                <button class="tool-btn" onclick="resetForm()">➕ New</button>
                <button class="tool-btn" onclick="openM('pM')">🖨️ Print</button>
                <button class="tool-btn" onclick="openM('vM')">👁️ View</button>
            </div>
            <div class="content-card" id="printArea">
                <div class="tabs no-print">
                    <button class="tab-btn active" onclick="openT(event, 'p')">PERSONAL INFO</button>
                    <button class="tab-btn" onclick="openT(event, 'em')">EMERGENCY</button>
                    <button class="tab-btn" onclick="openT(event, 'd')">DEPENDENT</button>
                    <button class="tab-btn" onclick="openT(event, 'ed')">EDUCATION</button>
                    <button class="tab-btn" onclick="openT(event, 'r')">REFERENCE</button>
                    <button class="tab-btn" onclick="openT(event, 'pos')">POSITION</button>
                </div>
                <form id="empForm" action="manage_employees.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" id="empId" name="emp_id" value="">
                    <input type="hidden" id="subRecords" name="subrecords" value="[]">
                    <div id="p" class="tab-content active">
                        <div class="personal-container">
                            <div class="profile-pic-area">
                                <img src="images/default.png" id="imgP" class="profile-circle" alt="Photo">
                                <input type="file" name="photo" id="phi" accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp" onchange="prev(this)" style="display:none;">
                                <button type="button" class="btn-yellow" onclick="document.getElementById('phi').click()">UPLOAD</button>
                                <small style="display:block;color:#777">JPG, PNG, GIF or WEBP (max 2 MB)</small>
                            </div>
                            <div class="form-grid" style="flex:1;">
                                <div><label>Emp No.</label><input type="text" name="emp_no" required></div>
                                <div><label>Password</label><input type="password" name="pass" id="pass" autocomplete="new-password"><small id="passHint" style="color:#777">Required for a new employee. Leave blank to keep the current password.</small></div>
                                <div><label>Last Name</label><input type="text" name="lname" required></div>
                                <div><label>First Name</label><input type="text" name="fname" required></div>
                                <div><label>Middle Name</label><input type="text" name="mname"></div>
                                <div><label>Gender</label><select name="gender" required><option value="">-- Select --</option><option>Male</option><option>Female</option></select></div>
                                <div><label>Email</label><input type="email" name="email" required></div>
                                <div><label>Civil Status</label><input type="text" name="status" required></div>
                            </div>
                        </div>
                        <div class="form-grid" style="margin-top:20px;">
                            <div><label>Nationality</label><input type="text" name="nat"></div>
                            <div><label>Religion</label><input type="text" name="rel"></div>
                            <div><label>Birth Date</label><input type="date" name="bdate"></div>
                            <div><label>Perm. Address</label><input type="text" name="p_addr"></div>
                            <div><label>Pres. Address</label><input type="text" name="curr_addr"></div>
                            <div><label>Contact</label><input type="text" name="cont"></div>
                            <div><label>SSS</label><input type="text" name="sss"></div>
                            <div><label>Philhealth</label><input type="text" name="phil"></div>
                            <div><label>Pag-ibig</label><input type="text" name="pag"></div>
                            <div><label>ATM</label><input type="text" name="atm"></div>
                            <div><label>TIN</label><input type="text" name="tin"></div>
                        </div>
                    </div>
                    <div id="em" class="tab-content">
                        <div class="form-grid">
                            <div><label>Name</label><input type="text" id="en" maxlength="100"></div>
                            <div><label>Rel.</label><input type="text" id="er" maxlength="50"></div>
                            <div><label>Addr.</label><input type="text" id="ea" maxlength="255"></div>
                            <div><label>Cont.</label><input type="text" id="ec" maxlength="20"></div>
                            <button type="button" class="btn-yellow" onclick="addB('eB','emergency',['en','er','ea','ec'])">Add</button>
                        </div>
                        <div class="data-box" id="eB"></div>
                    </div>
                    <div id="d" class="tab-content">
                        <div class="form-grid">
                            <div><label>Name</label><input type="text" id="dn" maxlength="100"></div>
                            <div><label>B-Date</label><input type="date" id="db"></div>
                            <div><label>Rel.</label><input type="text" id="dr" maxlength="50"></div>
                            <button type="button" class="btn-yellow" onclick="addB('dB','dependent',['dn','db','dr'])">Add</button>
                        </div>
                        <div class="data-box" id="dB"></div>
                    </div>
                    <div id="ed" class="tab-content">
                        <div class="form-grid">
                            <div><label>School</label><input type="text" id="sn" maxlength="150"></div>
                            <div><label>Addr.</label><input type="text" id="sa" maxlength="255"></div>
                            <div><label>S.Y.</label><input type="text" id="sy" maxlength="20"></div>
                            <div><label>Level</label><input type="text" id="sl" maxlength="50" placeholder="Primary / Secondary / College"></div>
                            <button type="button" class="btn-yellow" onclick="addB('eduB','education',['sn','sa','sy','sl'])">Add</button>
                        </div>
                        <div class="data-box" id="eduB"></div>
                    </div>
                    <div id="r" class="tab-content">
                        <div class="form-grid">
                            <div><label>Name</label><input type="text" id="rn" maxlength="100"></div>
                            <div><label>Occ.</label><input type="text" id="ro" maxlength="100"></div>
                            <div><label>Addr.</label><input type="text" id="ra" maxlength="255"></div>
                            <div><label>Cont.</label><input type="text" id="rc" maxlength="20"></div>
                            <button type="button" class="btn-yellow" onclick="addB('rB','reference',['rn','ro','ra','rc'])">Add</button>
                        </div>
                        <div class="data-box" id="rB"></div>
                    </div>
                    <div id="pos" class="tab-content">
                        <p style="color:#555;font-size:13px">These fields are saved with the employee record; no separate “Add” step is needed.</p>
                        <div class="form-grid">
                            <div><label>Dept</label><select name="dept" id="pd" required><option value="">-- Select --</option><?php foreach ($deps as $d) echo '<option value="' . h($d['id']) . '">' . h($d['name']) . '</option>'; ?></select></div>
                            <div><label>Pos</label><select name="pos" id="pp" required><option value="">-- Select --</option><?php foreach ($pos_list as $p) echo '<option value="' . h($p['id']) . '">' . h($p['name']) . '</option>'; ?></select></div>
                            <div><label>Start</label><input type="date" name="s_date" id="ps" required></div>
                            <div><label>End</label><input type="date" name="e_date" id="pe" required></div>
                            <div><label>Monthly</label><input type="text" name="m_pay" id="mp" required inputmode="decimal" oninput="calculatePay()"></div>
                            <div><label>Daily</label><input type="text" name="d_pay" id="dp" readonly></div>
                            <div><label>Hourly</label><input type="text" name="h_pay" id="hp" readonly></div>
                        </div>
                    </div>
                    <div style="padding:20px; text-align:right; gap:10px; display:flex; justify-content:flex-end;" class="no-print">
                        <button type="button" id="editBtn" class="tool-btn" style="display:none; background-color:#FFA500; color:white;" onclick="editMode()">✏️ EDITING — NEW</button>
                        <button type="submit" name="save_employee" id="saveBtn" class="tool-btn" style="background-color:#28a745; color:white; opacity:0.5; cursor:not-allowed;" disabled>💾 SAVE</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="pM" class="modal"><div class="modal-content" style="width:400px; text-align:center;"><h3>Print Preview</h3><button type="button" class="btn-yellow" onclick="window.print()">PROCEED</button> <button type="button" onclick="closeM('pM')">CLOSE</button></div></div>
    <div id="vM" class="modal"><div class="modal-content wide"><span class="close-btn" onclick="closeM('vM')">&times;</span><h3>Employee Records</h3><div class="records-wrap"><input type="text" placeholder="Search..." onkeyup="sE(this.value)"><table id="eT"><thead><tr><th>Photo</th><th>ID</th><th>Name</th><th>Dept</th><th>Pos</th></tr></thead><tbody>
        <?php if (!$all_emps) { echo '<tr><td colspan="5" style="text-align:center">No employees yet.</td></tr>'; } ?>
        <?php foreach ($all_emps as $r) { ?>
            <tr style="cursor:pointer;" onclick="loadEmployeeData(<?php echo (int)$r['id']; ?>)">
                <td><img src="images/<?php echo h($r['photo']); ?>" width="40" height="40" style="border-radius:50%" alt=""></td>
                <td><?php echo h($r['emp_no']); ?></td>
                <td><?php echo h($r['fname'] . ' ' . $r['lname']); ?></td>
                <td><?php echo h($r['dept']); ?></td>
                <td><?php echo h($r['pos']); ?></td>
            </tr>
        <?php } ?>
    </tbody></table></div><br><button type="button" onclick="closeM('vM')">Close</button></div></div>
    <script>
        const form = document.getElementById('empForm');
        const saveBtn = document.getElementById('saveBtn');
        const editBtn = document.getElementById('editBtn');
        const empIdInput = document.getElementById('empId');
        const subInput = document.getElementById('subRecords');
        const passInput = document.getElementById('pass');
        const passHint = document.getElementById('passHint');
        let uid = 0;
        let items = [];

        const fieldMap = {
            emergency: ['en','er','ea','ec'],
            dependent: ['dn','db','dr'],
            education: ['sn','sa','sy','sl'],
            reference: ['rn','ro','ra','rc']
        };
        const boxMap = { emergency:'eB', dependent:'dB', education:'eduB', reference:'rB' };

        function syncSub(){
            const grouped = {emergency:[], dependent:[], education:[], reference:[]};
            items.forEach(i => { if (grouped[i.type]) grouped[i.type].push(i.values); });
            subInput.value = JSON.stringify(grouped);
        }
        function renderItem(it){
            const box = document.getElementById(it.boxId);
            const div = document.createElement('div');
            div.id = 'item_' + it.uid;
            div.style.cssText = 'padding:8px;border-bottom:1px solid #eee;display:flex;justify-content:space-between;align-items:center';
            const content = document.createElement('span');
            content.textContent = '• ' + it.values.filter(v => v !== '').join(' | ');
            const actions = document.createElement('div');
            actions.style.cssText = 'display:flex;gap:5px';
            const edit = document.createElement('button');
            edit.type = 'button'; edit.textContent = '✏️';
            edit.style.cssText = 'padding:2px 6px;cursor:pointer;border:none;background:#FFA500;color:white;border-radius:3px';
            edit.onclick = () => editItem(it.uid);
            const del = document.createElement('button');
            del.type = 'button'; del.textContent = '🗑️';
            del.style.cssText = 'padding:2px 6px;cursor:pointer;border:none;background:#dc3545;color:white;border-radius:3px';
            del.onclick = () => deleteItem(it.uid);
            actions.append(edit, del); div.append(content, actions); box.appendChild(div);
        }
        function createDataItem(boxId, type, values){
            const it = {uid: ++uid, boxId, type, values: values.slice()};
            items.push(it); renderItem(it); syncSub();
        }
        function deleteItem(u){
            items = items.filter(i => i.uid !== u);
            const el = document.getElementById('item_' + u); if (el) el.remove();
            syncSub();
        }
        function editItem(u){
            const it = items.find(i => i.uid === u); if (!it) return;
            (fieldMap[it.type] || []).forEach((id, idx) => {
                const el = document.getElementById(id); if (el) el.value = it.values[idx] || '';
            });
            deleteItem(u);
        }
        function addB(boxId, type, fieldIds){
            const values = fieldIds.map(id => {
                const el = document.getElementById(id);
                const v = el.value;
                el.value = '';
                return v || '';
            });
            if (values.some(v => v !== '')) createDataItem(boxId, type, values);
        }
        function resetForm(){
            form.reset();
            empIdInput.value = '';
            editBtn.style.display = 'none';
            document.getElementById('imgP').src = 'images/default.png';
            items = []; subInput.value = '[]';
            ['eB','dB','eduB','rB'].forEach(id => document.getElementById(id).innerHTML = '');
            passHint.textContent = 'Required for a new employee. Leave blank to keep the current password.';
            validateForm();
        }
        function editMode(){
            // The form is already bound to the loaded employee; this button just confirms that state.
            alert('You are editing the selected employee. Save to apply changes, or click New to add someone else.');
        }
        function validateForm(){
            let ok = true;
            form.querySelectorAll('[required]').forEach(f => { if (!f.value || !f.value.trim()) ok = false; });
            if (!empIdInput.value && !passInput.value) ok = false;
            saveBtn.disabled = !ok;
            saveBtn.style.opacity = ok ? '1' : '0.5';
            saveBtn.style.cursor = ok ? 'pointer' : 'not-allowed';
        }
        form.querySelectorAll('input, select').forEach(el => {
            el.addEventListener('change', validateForm);
            el.addEventListener('input', validateForm);
        });
        window.addEventListener('load', validateForm);

        function loadEmployeeData(empId){
            fetch('fetch_employee.php?id=' + encodeURIComponent(empId))
                .then(r => r.json())
                .then(data => {
                    if (!data.success) throw new Error(data.message || 'Error loading employee data');
                    const emp = data.employee;
                    empIdInput.value = empId;
                    editBtn.style.display = 'inline-block';
                    passInput.value = '';
                    passHint.textContent = 'Leave blank to keep the current password.';
                    [['emp_no',emp.emp_no],['lname',emp.lname],['fname',emp.fname],['mname',emp.mname],
                     ['gender',emp.gender],['email',emp.email],['status',emp.civil_status],['nat',emp.nationality],
                     ['rel',emp.religion],['bdate',emp.bdate],['p_addr',emp.perm_address],['curr_addr',emp.pres_address],
                     ['cont',emp.contact],['sss',emp.sss],['phil',emp.philhealth],['pag',emp.pagibig],
                     ['atm',emp.atm],['tin',emp.tin],['dept',emp.dept_id],['pos',emp.pos_id],
                     ['s_date',emp.start_date],['e_date',emp.end_date],['m_pay',emp.monthly_pay],
                     ['d_pay',emp.daily_pay],['h_pay',emp.hourly_pay]].forEach(([name,val]) => {
                        const el = form.elements[name]; if (el) el.value = val == null ? '' : val;
                    });
                    document.getElementById('imgP').src = emp.photo && emp.photo !== 'default.png' ? 'images/' + encodeURIComponent(emp.photo) : 'images/default.png';

                    items = [];
                    ['eB','dB','eduB','rB'].forEach(id => document.getElementById(id).innerHTML = '');
                    (data.emergency  || []).forEach(r => createDataItem('eB','emergency',[r.name,r.relation,r.address,r.contact]));
                    (data.dependents || []).forEach(r => createDataItem('dB','dependent',[r.name,r.birthdate,r.relation]));
                    (data.education  || []).forEach(r => createDataItem('eduB','education',[r.school_name,r.address,r.school_year,r.level]));
                    (data.references || []).forEach(r => createDataItem('rB','reference',[r.name,r.occupation,r.address,r.contact]));
                    closeM('vM'); validateForm();
                })
                .catch(e => { console.error(e); alert(e.message || 'Error loading employee data'); });
        }
        function calculatePay(){
            const monthly = parseFloat(document.getElementById('mp').value) || 0;
            const daily = monthly / 22;
            const hourly = daily / 8;
            document.getElementById('dp').value = daily.toFixed(2);
            document.getElementById('hp').value = hourly.toFixed(2);
            validateForm();
        }
        function openM(id){document.getElementById(id).style.display='flex';}
        function closeM(id){document.getElementById(id).style.display='none';}
        function openT(e,t){
            document.querySelectorAll('.tab-content').forEach(c => c.style.display='none');
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(t).style.display='block'; e.currentTarget.classList.add('active');
        }
        function prev(i){
            if(i.files && i.files[0]){ const r=new FileReader(); r.onload=e=>document.getElementById('imgP').src=e.target.result; r.readAsDataURL(i.files[0]); }
        }
        function sE(v){
            const f=v.toLowerCase();
            document.querySelectorAll('#eT tbody tr').forEach(r=>r.style.display=r.innerText.toLowerCase().includes(f)?'':'none');
        }
    </script>
</body>
</html>
