<?php
declare(strict_types=1);

require __DIR__.'/auth.php';
require_role('charity');  

$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$csrf = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES);

$charity_id = (int)($_SESSION['user_id'] ?? 0);

require __DIR__.'/db.php';

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
  <meta name="csrf" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
  <link rel="icon" href="/BC_Charity/my-hardhat-project/frontend/Doc/img/logo2.png" type="image/x-icon">
  <title>Charity Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background-color: #f8f9fa; }
    .sidebar {
      min-height: 100vh;
      background-color: #343a40;
      color: white;
    }
    .sidebar a {
      color: white;
      display: block;
      padding: 12px 20px;
      text-decoration: none;
    }
    .sidebar a:hover {
      background-color: #495057;
    }
    footer.app-footer{
    background:#1f2430;
    color:#cfd6e6;
    }
    .app-footer a{
      color:#cfd6e6;
      text-decoration:none;
      opacity:.9;
    }
    .app-footer a:hover{
      opacity:1;
      text-decoration:underline;
    }
  </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Charity System - Charity</a>
    <span class="navbar-text text-white">
      How's it going? <span id="userName">Charity</span>
      <button class="btn btn-outline-light btn-sm" onclick="logout()">Logout</button>
    </span>
  </div>
  <div class="d-flex gap-2 align-items-center mb-3">

  <span id="addrBadge" class="badge text-bg-secondary">Account: -</span>
  <span id="contractBadge" class="badge text-bg-secondary">Contract: -</span>
  <span id="rateBadge" class="badge text-bg-info">Loading rate…</span>
  <span id="kycBadge" class="badge text-bg-secondary">KYC Status: -</span>
    
</div>

</nav>

<div class="container-fluid">
  <div class="row">
    <div class="col-md-3 col-lg-2 sidebar p-0">
      <div class="p-3">
        <h5>Menu</h5>
        <a href="#">🏠 Dashboard</a>
        <a href="#createProject">📝 Create Project</a>
        <a href="#myProjects">📦 My Projects</a>
        <a href="#editProfile">⚙️ Edit Profile</a>
        <a href="#changePwCard">🔒 Change Password</a>
      </div>
    </div>

    <div class="col-md-9 col-lg-10 p-4">
      <h3 class="mb-4">Welcome Charity!</h3>

      <div class="row mb-4">
        <div class="col-md-6">
          <div class="card border-primary">
            <div class="card-body">
              <h5>Total Projects: <span id="projectCount" class="text-primary">0</span></h5>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <canvas id="projectChart"></canvas>
        </div>
      </div>

      <div id="createProject" class="card mb-5">
        <div class="card-header bg-success text-white">📝 Create New Project</div>
        <div class="card-body">
          <form id="projectForm" class="row g-3" onsubmit="createProject(event)">
  <div class="col-md-6">
    <label class="form-label">Title</label>
    <input id="title" class="form-control" maxlength="80" required>
    <div class="form-text"><span id="tLeft">80</span> chars left</div>
  </div>
  <div class="col-md-6">
    <label class="form-label">Goal (ETH)</label>
    <input id="goal" type="number" step="0.01" min="0.01" class="form-control" required>
  </div>

      <div class="col-md-6">
    <label class="form-label">Category</label>
    <select id="category" class="form-select" required>
      <option value="Animal welfare">Animal welfare</option>
      <option value="Hospitals and healthcare">Hospitals & healthcare</option>
      <option value="Education">Education</option>
      <option value="Disaster relief">Disaster relief</option>
      <option value="Environment & conservation">Environment & conservation</option>
      <option value="Poverty & hunger">Poverty & hunger</option>
      <option value="Arts & culture">Arts & culture</option>
      <option value="Human rights">Human rights</option>
      <option value="Children & youth">Children & youth</option>
      <option value="Elderly care">Elderly care</option>
      <option value="Community development">Community development</option>
      <option value="International aid">International aid</option>
      <option value="Mental health">Mental health</option>
      <option value="Disability support">Disability support</option>
      <option value="Science & research">Science & research</option>
      <option value="Sports & recreation">Sports & recreation</option>
      <option value="Other" selected>Other</option>
    </select>
  </div>

  <div class="col-12">
    <label class="form-label">Description</label>
    <textarea id="description" class="form-control" rows="3" maxlength="1000" required></textarea>
    <div class="form-text"><span id="dLeft">1000</span> chars left</div>
  </div>
  <div class="col-12">
    <button id="btnCreate" class="btn btn-success">Create</button>
  </div>
</form>
          <div id="statusBox" class="alert alert-dismissible d-none mt-2"></div>
        </div>
      </div>
      <div class="d-flex gap-2 align-items-end mb-3">
  <div>
    <label class="form-label">Keyword</label>
    <input id="q" class="form-control" placeholder="title / owner">
  </div>
  <div>
    <label class="form-label">Status</label>
    <select id="filterStatus" class="form-select">
      <option value="">All</option>
      <option value="1">Active</option>
      <option value="0">Inactive</option>
    </select>
  </div>
    <div>
    <label class="form-label">Category</label>
    <select id="filterCategory" class="form-select">
      <option value="">All</option>
      <option value="Animal welfare">Animal welfare</option>
      <option value="Hospitals and healthcare">Hospitals & healthcare</option>
      <option value="Education">Education</option>
      <option value="Disaster relief">Disaster relief</option>
      <option value="Environment & conservation">Environment & conservation</option>
      <option value="Poverty & hunger">Poverty & hunger</option>
      <option value="Arts & culture">Arts & culture</option>
      <option value="Human rights">Human rights</option>
      <option value="Children & youth">Children & youth</option>
      <option value="Elderly care">Elderly care</option>
      <option value="Community development">Community development</option>
      <option value="International aid">International aid</option>
      <option value="Mental health">Mental health</option>
      <option value="Disability support">Disability support</option>
      <option value="Science & research">Science & research</option>
      <option value="Sports & recreation">Sports & recreation</option>
      <option value="Other">Other</option>
    </select>
  </div>

  <button class="btn btn-outline-primary" onclick="reloadProjects()">Search</button>
  <button class="btn btn-outline-secondary" onclick="exportCSV()">Export CSV</button>
</div>

      <div id="myProjects" class="card mb-5">
        <div class="card-header bg-info text-white">📦 My Projects</div>
        <div class="card-body p-0">
          <table class="table table-bordered mb-0">
            <thead class="table-light">
            <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Category</th>
            <th>Goal</th>
            <th>Raised (ETH)</th>
            <th>Raised (USD)</th>
           <th>Project Status</th>
            <th>Action</th>
            </tr>
          </thead>
            <tbody id="projectTable"></tbody>
          </table>
        </div>
      </div>

      <div id="editProfile" class="card">
        <div class="card-header bg-warning">⚙️ Edit Profile</div>
        <div class="card-body">
          <form onsubmit="updateProfile(event)">
            <input id="editName" class="form-control mb-2" placeholder="Charity Name" required />
            <input id="editEmail" class="form-control mb-2" placeholder="Email" required />
            <div class="mb-2">
            <label class="form-label">MetaMask Address</label>
            <div class="input-group">
              <input id="editWallet" class="form-control mono" readonly disabled>
              <button type="button" class="btn btn-outline-secondary" onclick="copyWallet()">Copy</button>
            </div>
  <div class="form-text text-danger">
    Wallet is locked and cannot be changed.
  </div>
</div>

            <button class="btn btn-primary">Save Changes</button>
          </form>
        </div>
      </div>

    
<div id="changePwCard" class="card mt-4">
  <div class="card-header bg-danger text-white">🔒 Change Password</div>
  <div class="card-body">
    <form id="pwForm" class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Current password</label>
        <input type="password" id="pw_old" class="form-control" required autocomplete="current-password">
      </div>
      <div class="col-md-4">
        <label class="form-label">New password</label>
        <input type="password" id="pw_new" class="form-control" minlength="8" required autocomplete="new-password">
      </div>
      <div class="col-md-4">
        <label class="form-label">Confirm new password</label>
        <input type="password" id="pw_new2" class="form-control" minlength="8" required autocomplete="new-password">
      </div>
      
      <input type="hidden" id="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      <div class="col-12">
        <button class="btn btn-danger" type="submit">Update Password</button>
      </div>
    </form>
  </div>
</div>
</div>
</div>
</div>
<footer class="app-footer py-4">
  <div class="container">
    <div class="row gy-3 align-items-center">
      <div class="col-md-5">
        <strong>DonorLink</strong><br>
        <small class="text-white">Charity Dashboard</small>
      </div>

      <div class="col-md-4">
        <div class="d-flex gap-3 flex-wrap">
          <a href="/BC_Charity/my-hardhat-project/frontend/index.html">Home</a>
          <a href="/BC_Charity/my-hardhat-project/frontend/help.html">Help Center</a>
          <a href="#">Dashboard</a>
          <a href="#createProject">Create</a>
          <a href="#myProjects">My Projects</a>
          <a href="#editProfile">Edit Profile</a>
        </div>
      </div>

      <div class="col-md-3 text-md-end">
        <small>&copy; <?=date('Y')?> DonorLink ·
          <a href="mailto:donorlink@gmail.com">donorlink@gmail.com</a>
        </small>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
<script src="/BC_Charity/my-hardhat-project/frontend/abi/abi.js?v=<?=time()?>"></script>
<script src="/BC_Charity/my-hardhat-project/frontend/js/web3.js?v=<?=time()?>"></script>

<script>

const API = '/BC_Charity/my-hardhat-project/backend';

window.addEventListener('DOMContentLoaded', async () => {
  try {
    await connectWallet();
    
    const addrBadge     = document.getElementById('addrBadge');
    const contractBadge = document.getElementById('contractBadge');

    
    addrBadge.textContent     = `Account: ${(window.accounts?.[0]||'').slice(0,10)}…`;
    contractBadge.textContent = `Contract: ${String(window.contractAddress||'-').slice(0,10)}…`;

    await loadProfile();

    const acc   = (window.accounts?.[0] || '').toLowerCase();
    const bound = (localStorage.getItem('wallet_address') || '').toLowerCase();
    const ok = acc && bound && acc === bound;
    addrBadge.classList.toggle('text-bg-success', ok);
    addrBadge.classList.toggle('text-bg-danger', !ok);
    addrBadge.textContent = ok
      ? `Account: ${acc.slice(0,10)}… ✓`
      : `Account: ${acc ? acc.slice(0,10)+'…' : '-' } (!≠ profile)`;

    await reloadProjects();
  } catch (e) {
    console.error(e);
  }
});

</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  
async function logout(){
  const API = '/BC_Charity/my-hardhat-project/backend';
  try {
    await fetch(`${API}/logout.php`, {
      method: 'POST',
      credentials: 'include',
      headers: {
        'Content-Type': 'application/json',
        'Cache-Control': 'no-store',
        'X-Requested-With': 'XMLHttpRequest'
      },
      cache: 'no-store'
    }).catch(()=>{});

   
    try { localStorage.clear(); } catch {}
    try { sessionStorage.clear(); } catch {}

    
    const erase = (name) => {
      document.cookie = `${name}=; Max-Age=0; path=/;`;
    };
    erase('remember_token');     
    erase('csrf_token');         
    
  } finally {
    
    window.location.replace('/BC_Charity/my-hardhat-project/frontend/login.html');
  }
}

if (!localStorage.getItem("user_id")) {
  window.location.href = "/BC_Charity/my-hardhat-project/frontend/login.html";
}

const charityId = localStorage.getItem("user_id");
document.getElementById("userName").innerText = localStorage.getItem("user_name");
async function loadProfile() {
  const r = await fetch(`${API}/get_profile.php`, { cache: 'no-store' });
  if (!r.ok) {
    if (r.status === 401) location.href = "/BC_Charity/my-hardhat-project/frontend/login.html";
    return;
  }
  const d = await r.json(); 
  document.getElementById("userName").textContent  = d.name || 'Charity';
  document.getElementById("editName").value        = d.name || '';
  document.getElementById("editEmail").value       = d.email || '';
  document.getElementById("editWallet").value      = d.wallet_address || '-';

  localStorage.setItem('user_name', d.name || '');
  localStorage.setItem('user_email', d.email || '');
  localStorage.setItem('wallet_address', d.wallet_address || '');
}

async function mountKycBadge() {
  try {
    const r = await fetch(`${API}/get_profile.php?_=${Date.now()}`, { cache:'no-store' });
    if (!r.ok) return;
    const p = await r.json();

    const s = String(p.kyc_status || 'pending').toLowerCase();
    const badge = document.getElementById('kycBadge');
    if (!badge) return;

    let cls = 'badge text-bg-secondary', text = 'KYC: unknown';
    if (s === 'approved') { cls = 'badge text-bg-success'; text = 'KYC Status: approved'; }
    else if (s === 'pending') { cls = 'badge text-bg-warning text-dark'; text = 'KYC Status: pending'; }
    else if (s === 'rejected') { cls = 'badge text-bg-danger'; text = 'KYC Status: rejected'; }

    badge.className = cls;
    badge.textContent = text;

    if (s !== 'approved') {
      document.getElementById('kycAction')?.classList.remove('d-none');
    }
  } catch (e) {
    console.warn('KYC badge error:', e);
  }
}


window.addEventListener('DOMContentLoaded', () => {
  mountKycBadge();
});

function copyWallet() {
  const v = document.getElementById("editWallet").value || "";
  if (!v || v === "-") return;
  navigator.clipboard?.writeText(v);
  alert("Copied!");
}

function updateProfile(e) {
  e.preventDefault();

  const payload = {
    id: localStorage.getItem("user_id"),
    name: document.getElementById("editName").value.trim(),
    email: document.getElementById("editEmail").value.trim()
  };

  fetch('/BC_Charity/my-hardhat-project/backend/update_profile.php', {
    method: 'POST',
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload)
  })
  .then(res => res.json())
  .then(d => alert(d.success || d.error || 'Saved'))
  .catch(() => alert('Save failed'));
}

async function createProject(e) {
  e.preventDefault();

  const title = document.getElementById("title").value.trim();
  const description = document.getElementById("description").value.trim();
  const goal = document.getElementById("goal").value.trim();
  const category = document.getElementById("category").value;
  const charityId = localStorage.getItem("user_id");

  if (!title || !description || !goal || isNaN(goal)) {
    alert("❌ Please fill in all fields correctly.");
    return;
  }

  await connectWallet();
  const w3       = window.appWeb3;
  const account  = (window.accounts?.[0] || "").toLowerCase();
  const contract = window.charityContract;
  const bound    = (localStorage.getItem("wallet_address") || "").toLowerCase();

  if (!w3 || !account || !contract) {
    alert("Web3/account/contract not ready");
    return;
  }

  if (!bound) {
    alert("Please set your MetaMask address in Profile first.");
    return;
  }
  if (account !== bound) {
    alert(`Please switch to your account wallet:\n${bound}`);
    return;
  }

  const goalWei = w3.utils.toWei(String(goal), "ether");

  try {
    
    const tx = await contract.methods.createProject(title, description, goalWei)
      .send({ from: account });

    let contractProjectId = tx?.events?.ProjectCreated?.returnValues?.projectId;
    if (!contractProjectId) {
      contractProjectId = await contract.methods.projectCount().call();
    }

    
    const formData = new FormData();
    formData.append("title", title);
    formData.append("description", description);
    formData.append("goal_amount", goal);
    formData.append("category", category);
    formData.append("charity_id", charityId);
    formData.append("contract_id", String(contractProjectId));
    formData.append("from_wallet", account);                 

    const res = await fetch("/BC_Charity/my-hardhat-project/backend/create_project.php", {
      method: "POST",
      body: formData,
    });
    const j = await res.json().catch(()=>({}));
    if (!res.ok || j.error) {
      alert(j.error || `Create failed (${res.status})`);
      return;
    }
    alert("✅ Project created!");
    reloadProjects();
  } catch (err) {
    console.error("❌ Error creating project:", err);
    alert("Error creating project. See console for details.");
  }
}


['title','description'].forEach(id=>{
  const el = document.getElementById(id);
  const max = +el.getAttribute('maxlength');
  const out = document.getElementById(id[0]+'Left');
  el.addEventListener('input', ()=> out.textContent = max - el.value.length);
});

function rowHtml(p){
  const goal   = +p.goal_amount || 0;
  const raised = +p.amount_raised_eth || 0;   
  const usd    = +p.amount_raised || 0;       
  const pct    = goal > 0 ? Math.min(100, Math.round(raised/goal*100)) : 0;

  const onchainId = Number(p.contract_id)||0;

  const actions = `
    <div class="btn-group">
      <a class="btn btn-sm btn-outline-info"
         href="/BC_Charity/my-hardhat-project/backend/project_detail.php?id=${p.id}">
        Details
      </a>
    </div>`;

  const catBadge = `<span class="badge text-bg-light">${(p.category||'Other')}</span>`;

  return `
  <tr>
    <td class="text-muted">#${p.id}</td>
    <td>${p.title}</td>
    <td>${catBadge}</td>
    <td>${goal.toFixed(2)}</td>

    <td style="min-width:220px">
      <div class="small mb-1">${raised.toFixed(2)} / ${goal.toFixed(2)} ETH</div>
      <div class="progress" style="height:8px">
        <div class="progress-bar ${pct>=100?'bg-success':''}" style="width:${pct}%"></div>
      </div>
    </td>

    <td>${usd.toFixed(2)}</td>           

    <td>${(+p.is_active ? '✅' : '❌')}</td>
    <td>${actions}</td>
  </tr>`;
}

let doughnut; 

async function reloadProjects(){
  const q   = (document.getElementById('q').value || '').trim().toLowerCase();
  const st  = document.getElementById('filterStatus').value;
  const cat = document.getElementById('filterCategory')?.value || '';

  const res  = await fetch(`/BC_Charity/my-hardhat-project/backend/projects_by_charity.php?id=${charityId}&_=${Date.now()}`, { cache:'no-store' });
  const list = await res.json();

  const filtered = (list||[]).filter(p=>{
    const textHit =
      !q ||
      (p.title||'').toLowerCase().includes(q) ||
      (p.description||'').toLowerCase().includes(q) ||
      (p.charity_name||'').toLowerCase().includes(q);

    let statusHit = true;
    if (st==='1')  statusHit = +p.is_active===1;
    if (st==='0')  statusHit = +p.is_active===0;

    let catHit = true;
    if (cat) catHit = String(p.category || 'Other') === cat;

    return textHit && statusHit && catHit;
  });

  projectTable.innerHTML = filtered.map(rowHtml).join('');
  document.getElementById('projectCount').innerText = filtered.length;

  let success = 0, fail = 0;
  filtered.forEach(p=>{
    const goal   = +p.goal_amount || 0;
    const raised = +p.amount_raised_eth || 0;
    if (goal>0 && raised >= goal) success++; else fail++;
  });
  renderDoughnut(success, fail);
}



document.getElementById('q')?.addEventListener('keydown', e=>{
  if(e.key==='Enter'){ e.preventDefault(); reloadProjects(); }
});
document.getElementById('filterStatus')?.addEventListener('change', reloadProjects);
document.getElementById('filterCategory')?.addEventListener('change', reloadProjects);


function renderDoughnut(success, fail){
  const ctx = document.getElementById('projectChart');
  if (!doughnut){
    doughnut = new Chart(ctx, {
      type: 'doughnut',
      data: { labels: ['Goal Met','Not Met'], datasets: [{ data: [success, fail] }] }
    });
  } else {
    doughnut.data.datasets[0].data = [success, fail];
    doughnut.update();
  }
}

function exportCSV() {
  const tbody = document.getElementById('projectTable');
  const out = [
    ['ID','Title','Category','Goal (ETH)','Raised (ETH)','Raised (USD)','Project Status']
  ];

  [...tbody.querySelectorAll('tr')].forEach(tr => {
    if (tr.style.display === 'none') return;
    const td = tr.children;

    const id        = (td[0]?.innerText || '').trim();
    const title     = (td[1]?.innerText || '').trim();
    const category  = (td[2]?.innerText || '').trim();
    const goal      = (td[3]?.innerText || '').trim();

    const raisedCellText = td[4]?.querySelector('.small')?.innerText
                        || td[4]?.innerText || '';
    let raisedEth = raisedCellText.replace(/\s+/g,' ').trim();
    const m = raisedEth.match(/([\d.,]+)\s*\/\s*[\d.,]+\s*ETH/i);
    raisedEth = m ? (m[1] + ' ETH') : raisedEth;

    const raisedUsd = (td[5]?.innerText || '').trim();

    const psRaw  = (td[6]?.innerText || '').trim();
    const pStatus = /✅|Active|✔/i.test(psRaw) ? 'Active' : 'Inactive';

    out.push([id, title, category, goal, raisedEth, raisedUsd, pStatus]);
  });

  const csv = '\uFEFF' + out.map(r => r.map(s => {
    s = String(s ?? '');
    return /[",\n]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s;
  }).join(',')).join('\n');

  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const url  = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url; a.download = 'projects.csv'; a.click();
  URL.revokeObjectURL(url);
}




  async function refreshRateChip() {
    
    const chip = document.getElementById('rateChip') || document.getElementById('rateBadge');
    if (!chip) return;

    try {
      const res = await fetch(`${API}/get_rate.php`, { cache: 'no-store' });
      const data = await res.json().catch(() => ({}));

      if (res.ok && data.ok && data.rate_usd_per_eth) {
        const v = Number(data.rate_usd_per_eth);
        chip.textContent = `Rate: $${v.toLocaleString(undefined, {
          minimumFractionDigits: 2, maximumFractionDigits: 2
        })}/ETH`;
        chip.title = `Last updated: ${new Date().toLocaleString()}`;
        chip.classList.remove('text-bg-secondary');
        chip.classList.add('text-bg-info');
      } else {
        chip.textContent = 'Rate unavailable';
        chip.title = data.error || 'Fetch failed';
        chip.classList.remove('text-bg-info');
        chip.classList.add('text-bg-secondary');
      }
    } catch (e) {
      chip.textContent = 'Rate unavailable';
      chip.title = e?.message || 'Network error';
      chip.classList.remove('text-bg-info');
      chip.classList.add('text-bg-secondary');
    }
  }

  window.addEventListener('DOMContentLoaded', () => {
    refreshRateChip();
    setInterval(refreshRateChip, 5 * 60 * 1000);
  });
</script>

<script>
(function () {
  const form = document.getElementById('pwForm');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const oldPwd = document.getElementById('pw_old')?.value?.trim() || '';
    const newPwd = document.getElementById('pw_new')?.value?.trim() || '';
    const newPwd2 = document.getElementById('pw_new2')?.value?.trim() || '';
    const csrf = document.getElementById('csrf')?.value || '';

    if (newPwd !== newPwd2) return alert('New passwords do not match');
    if (newPwd.length < 8)  return alert('Password too short');
    if (newPwd === oldPwd)  return alert('New password cannot equal current');

    try {
      const res = await fetch('/BC_Charity/my-hardhat-project/backend/change_password.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          current_password: oldPwd,
          new_password: newPwd,
          csrf_token: csrf
        })
      });

      const text = await res.text();
      let data = {};
      try { data = JSON.parse(text); } catch {}

      if (!res.ok || !data.ok) {
        console.error('change_password.php ->', res.status, text);
        return alert(data.error || `Change failed (${res.status})`);
      }

      alert('✅ Password updated.');
      ['pw_old','pw_new','pw_new2'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
      });
    } catch (err) {
      console.error(err);
      alert('Network error');
    }
  });
})();
</script>


</body>
</html>

