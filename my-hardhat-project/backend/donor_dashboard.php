<?php
declare(strict_types=1);

require __DIR__.'/auth.php';
require_role('donor');   

$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$csrf = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES);

$donorId = (int)($_SESSION['user_id'] ?? 0);

require __DIR__.'/db.php';


?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
  <meta name="csrf" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
  <link rel="icon" href="/BC_Charity/my-hardhat-project/frontend/Doc/img/logo2.png" type="image/x-icon">
  <title>Donor Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .card { border-radius: 16px; }
    .section-title { font-weight: 700; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
    .progress { background: rgba(0,0,0,.06); }
    .table-hover tbody tr:hover { background-color: #f9fbff; }
    .badge { letter-spacing:.2px }
    body{ padding-top: 64px; }
    .app-navbar .navbar-brand{ font-weight:700; letter-spacing:.2px; }
    .app-navbar .nav-link{ opacity:.85 }
    .app-navbar .nav-link:hover{ opacity:1 }
    footer.app-footer{
      background: #1f2430;
      color:#cfd6e6;
    }
    .app-footer a{ color:#cfd6e6; text-decoration:none; opacity:.9 }
    .app-footer a:hover{ opacity:1; text-decoration:underline; }
  </style>
</head>
<body class="bg-light">
<div class="container py-4">
  
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top app-navbar">
  <div class="container">
    <a class="navbar-brand" href="/BC_Charity/my-hardhat-project/frontend/index.html">DonorLink</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="/BC_Charity/my-hardhat-project/frontend/index.html">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="/BC_Charity/my-hardhat-project/frontend/help.html">Help Center</a></li>
        <li class="nav-item"><a class="nav-link" href="#browse">Browse</a></li>
        <li class="nav-item"><a class="nav-link" href="#donations">My Donations</a></li>
      </ul>

      <span id="kycBadge" class="badge text-bg-secondary">KYC Status: -</span>
      <span id="rateBadge" class="badge rounded-pill text-bg-secondary me-3" title="Auto-updates every 5 min">
        Loading rate…
      </span>
      
      
      <div id="walletChip" class="badge rounded-pill bg-dark-subtle text-dark-emphasis px-3 py-2 me-2" style="font-weight:600;">
        <span class="me-2">🔌 Not connected</span>
        <button id="btnConnect" class="btn btn-sm btn-dark">Connect</button>
      </div>

      <button class="btn btn-outline-light btn-sm" onclick="logout()">Logout</button>
    </div>
  </div>
</nav>



<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1080">
  <div id="appToast" class="toast align-items-center text-bg-primary border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="appToastMsg">Hello</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>

  <!-- My Profile -->
<div class="card mb-4">
  <div class="card-body">
    <h5 class="section-title mb-3">My Profile</h5>

    
    <form id="profileForm" class="row g-3" onsubmit="return updateProfile(event)">
      <div class="col-md-4">
        <label class="form-label">Name</label>
        <input type="text" id="name" class="form-control" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Email</label>
        <input type="email" id="email" class="form-control" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Wallet Address</label>
        <input type="text" id="wallet" class="form-control mono" readonly disabled
               title="Wallet is bound to your MetaMask and cannot be changed here">
      </div>
      <div class="col-12">
        <button class="btn btn-primary" type="submit">Save Profile</button>
      </div>
    </form>
  </div>
</div>


<div class="card mb-4" id="changePwCard">
  <div class="card-body">
    <h5 class="section-title mb-3">Change Password</h5>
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
        <button class="btn btn-warning" type="submit">Update Password</button>
      </div>
    </form>
  </div>
</div>


  
  <div id="browse" class="card mb-4">
    <div class="card-body">
      <h5 class="section-title mb-3">Browse Projects</h5>
      <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
  <div class="input-group" style="max-width:320px">
    <span class="input-group-text">Search</span>
    <input id="projectSearch" class="form-control" placeholder="Search by title or owner.." />
  </div>

  <div>
    <select id="catFilter" class="form-select">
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


  <div class="form-check">
    <input class="form-check-input" type="checkbox" id="onlyActive">
    <label class="form-check-label" for="onlyActive">Only Active</label>
  </div>

    

</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Title</th>
              <th>Category</th>
              <th>Owner (Username)</th>
              <th>Goal (ETH)</th>
              <th>Raised (ETH)</th>
              <th>Status</th>
              <th>Details</th>
            </tr>
          </thead>
          <tbody id="projectRows"></tbody>
        </table>
      </div>
    </div>
  </div>


  <div id="donations" class="card">
    <div class="card-body">
      <h5 class="section-title mb-3">My Donations</h5>
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Project</th>
              <th>Method</th>
              <th>Amount</th>
              <th>Tx Hash</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody id="donationRows"></tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<footer class="app-footer mt-5 py-4">
  <div class="container">
    <div class="row gy-3 align-items-center">
      <div class="col-md-4">
        <strong>DonorLink</strong><br>
        <small class="text-white">Transparent donations on blockchain</small>
      </div>
      <div class="col-md-4">
        <div class="d-flex gap-3">
          <a href="/BC_Charity/my-hardhat-project/frontend/index.html">Home</a>
          <a href="#browse">Browse</a>
          <a href="#donations">My Donations</a>
        </div>
      </div>
      <div class="col-md-4 text-md-end">
        <small>&copy; <?=date('Y')?> DonorLink · <a href="mailto:donorlink@gmail.com">donorlink@gmail.com</a></small>
      </div>
    </div>
  </div>
</footer>


<script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
<script src="/BC_Charity/my-hardhat-project/frontend/abi/abi.js?v=<?=time()?>"></script>
<script src="/BC_Charity/my-hardhat-project/frontend/js/web3.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const API = '/BC_Charity/my-hardhat-project/backend';
let DB_WALLET = '';

async function ensureWeb3() {
  await connectWallet(); 
}

function shorten(addr){ return addr ? addr.slice(0,10)+'...' : ''; }
function escapeHtml(s){return (s||'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}


async function renderWalletChip() {
  const chip = document.getElementById('walletChip');
  const a = window.accounts?.[0];
  if (!chip) return;
  if (!a) {
    chip.innerHTML = `<span class="me-2">🔌 Not connected</span>
                      <button id="btnConnect" class="btn btn-sm btn-dark">Connect</button>`;
    document.getElementById('btnConnect')?.addEventListener('click', connectWalletUI);
    return;
  }
  
  let balEth = '';
  try {
    const wei = await window.appWeb3.eth.getBalance(a);
    balEth = Number(window.appWeb3.utils.fromWei(wei,'ether')).toFixed(4);
  } catch {}
  chip.innerHTML = `
    <span class="me-2">🟢 ${a.slice(0,10)}…${a.slice(-4)}</span>
    <span class="me-2"> ${balEth} ETH</span>
    <button id="btnConnect" class="btn btn-sm btn-outline-dark" title="Refresh">Refresh</button>
  `;
  document.getElementById('btnConnect')?.addEventListener('click', connectWalletUI);
}

async function connectWalletUI() {
  try { await ensureWeb3(); await renderWalletChip(); }
  catch (e) { console.error(e); showToast('Wallet connection failed','danger'); }
}

window.addEventListener('DOMContentLoaded', async () => {
  try {
    await ensureWeb3();

    const a = window.accounts?.[0] || '';
    const el = document.getElementById('wallet') || document.getElementById('walletAddress'); if (el) el.value = a;
    const badge = document.getElementById('walletAddr'); if (badge) badge.innerText = shorten(a);

    await loadProfile();
    await loadProjects();
    await loadDonations();

    document.getElementById('btnConnect')?.addEventListener('click', connectWalletUI);

    refreshRateBadge();
    setInterval(refreshRateBadge, 5 * 60 * 1000);
  } catch (e) {
    console.error(e);
    alert('⚠️ Contract/ABI/network not ready. See console.');
  }
  await renderWalletChip();
});

function showToast(message, variant='primary') {
  const el = document.getElementById('appToast');
  const msg = document.getElementById('appToastMsg');
  msg.textContent = message;
  el.className = `toast align-items-center text-bg-${variant} border-0`;
  new bootstrap.Toast(el, { delay: 2500 }).show();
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

async function loadProfile() {
  const res = await fetch(`${API}/get_profile.php`, { cache: 'no-store' });
  if (!res.ok) { if (res.status === 401) location.href='login.html'; return; }
  const data = await res.json();
  document.getElementById('name').value   = data.name || '';
  document.getElementById('email').value  = data.email || '';
  document.getElementById('wallet').value = data.wallet_address || '';
  DB_WALLET = (data.wallet_address || '').toLowerCase();
}

async function updateProfile(e){
  e.preventDefault();
  const csrf = (document.getElementById('csrf')?.value || '').trim();

  const payload = {
    name:  document.getElementById('name').value.trim(),
    email: document.getElementById('email').value.trim(),
    csrf_token: csrf               
  };

  const res  = await fetch(`${API}/update_profile.php`, {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify(payload)
  });

  const text = await res.text();
  let data={}; try{ data=JSON.parse(text);}catch{}
  if (!res.ok || data.error){ alert(data.error || `Update failed (${res.status})`); return; }
  alert('Profile updated');
}



async function donateETH(onchainProjectId, dbProjectId) {
  try {
    await ensureWeb3();

    const w3        = window.appWeb3;
    const account   = window.accounts?.[0] || '';            
    const accountLc = account.toLowerCase();                 
    const contract  = window.charityContract;
    const CSRF = document.querySelector('meta[name="csrf"]')?.getAttribute('content')
          || document.getElementById('csrf')?.value
          || '';

    if (!w3 || !account || !contract) {
      throw new Error('Web3/account/contract not ready');
    }

    if (!DB_WALLET) { alert('Please set your wallet in the Profile first.'); return; }
    if (accountLc !== DB_WALLET) {
      alert(`Connected wallet does not match your profile wallet.\nConnected: ${accountLc}\nProfile:   ${DB_WALLET}`);
      return;
    }

    const amountEth = (document.getElementById(`eth_${dbProjectId}`)?.value 
                    ?? document.getElementById('eth_amount')?.value 
                    ?? '').trim();
    if (!amountEth || isNaN(amountEth) || Number(amountEth) <= 0) {
      alert('Please enter a valid ETH amount.');
      return;
    }

    const idStr = String(onchainProjectId ?? '').trim();
    if (!/^\d+$/.test(idStr)) { alert(`Bad on-chain project id: "${idStr}"`); return; }
    const id = Number(idStr);

    const count = Number(await contract.methods.projectCount().call());
    if (id <= 0 || id > count) {
      alert(`Project #${id} does not exist (max=${count}).`);
      return;
    }

    const can = await contract.methods.canDonate(id).call({ from: account });
    if (!can[0]) { alert(`Cannot donate: ${can[1] || 'blocked'}`); return; }

    const valueWei = w3.utils.toWei(String(amountEth), 'ether');
    const gas      = await contract.methods.donate(id).estimateGas({ from: account, value: valueWei });
    const receipt  = await contract.methods.donate(id).send({ from: account, value: valueWei, gas });
    const txHash   = receipt?.transactionHash || '';

    const body = new FormData();
    body.append('method', 'ETH');
    body.append('project_id', dbProjectId);
    body.append('amount_eth', amountEth);
    body.append('tx_hash', txHash);
    body.append('csrf_token', CSRF);

    const res  = await fetch(`${API}/donate.php`, { 
      method:'POST', 
      body,
      credentials: 'include'
    });
    const text = await res.text();
    let data={}; try{ data = JSON.parse(text); }catch(e){}
    if (!res.ok || !data.ok) {
      console.error('donate.php failed:', text);
      alert(data.error || `Failed to record donation. (${res.status})`);
      return;
    }

    alert('Donation sent & recorded!');
    await loadProjects?.();
    await loadDonations?.();
  } catch (err) {
    const reason = err?.reason || err?.data?.message || (err?.error && err.error?.message) || err?.message || 'Unknown error';
    console.error('donateETH error:', err);
    alert(`Donation failed or rejected.\n${reason}`);
  }
}



async function donateUSD(projectId) {
  const amountUsd = (document.getElementById(`usd_${projectId}`)?.value || '').trim();
  const CSRF = document.querySelector('meta[name="csrf"]')?.getAttribute('content')
          || document.getElementById('csrf')?.value
          || '';
  
  if (!amountUsd || isNaN(amountUsd) || Number(amountUsd) <= 0) {
    alert('Please enter a valid USD amount.');
    return;
  }

  try {
    const body = new FormData();
    body.append('method', 'USD');
    body.append('project_id', projectId);     
    body.append('amount_usd', amountUsd);
    body.append('csrf_token', CSRF);

    const res  = await fetch(`${API}/donate.php`, { 
      method:'POST', 
      body, 
      credentials: 'include'
    });
    const text = await res.text();
    let data={}; try{ data = JSON.parse(text);}catch(e){}
    if (!res.ok || !data.ok) {
      console.error('donate.php failed:', text);
      alert(data.error || `USD donation save failed (${res.status})`);
      return;
    }

    alert('USD donation saved!');
    await loadProjects();
    await loadDonations();
  } catch (e) {
    console.error(e);
    alert('USD donation failed.');
  }
}


async function loadDonations() {
  const res = await fetch(`${API}/get_donations_by_donor.php`, { cache: 'no-store' });
  const list = await res.json().catch(()=>[]);
  const tbody = document.getElementById('donationRows');
  tbody.innerHTML = '';
  (list || []).forEach((d, idx) => {
    const amount = d.method === 'ETH'
      ? `${Number(d.amount_eth).toFixed(6)} ETH`
      : `$${Number(d.amount_usd).toFixed(2)}`;
    const tx = d.tx_hash ? `<span class="mono">${shorten(d.tx_hash)}</span>` : '-';
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${idx + 1}</td>
      <td>${escapeHtml(d.project_title || '')} (#${d.project_id})</td>
      <td>${d.method}</td>
      <td>${amount}</td>
      <td>${tx}</td>
      <td>${d.created_at}</td>`;
    tbody.appendChild(tr);
  });
}


async function refreshRateBadge() {
  const el = document.getElementById('rateBadge');
  try {
    const res = await fetch(`${API}/get_rate.php`, { cache: 'no-store' });
    const data = await res.json().catch(()=>({}));
    if (!res.ok || !data.ok || !data.rate_usd_per_eth) {
      el.textContent = 'Rate unavailable';
      el.classList.remove('text-bg-secondary'); el.classList.add('bg-danger'); 
      return;
    }
    const pretty = Number(data.rate_usd_per_eth).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
    el.textContent = `Current rate: $${pretty}/ETH`;
    el.classList.remove('bg-danger');
    if (!el.classList.contains('text-bg-secondary')) el.classList.add('text-bg-secondary');
    el.title = `Last updated: ${new Date().toLocaleString()}`;
  } catch (e) {
    el.textContent = 'Rate unavailable';
    el.classList.remove('text-bg-secondary'); el.classList.add('bg-danger');
    console.error(e);
  }
}


async function getProjectSafe(id) {
  await connectWallet();
  const w3 = window.appWeb3;
  const to = window.contractAddress || window.charityContract?.options?.address;

 
  const abi = window.charityABI || window.charityContract?.options?.jsonInterface || [];
  const sig = abi.find(x => x && x.type === 'function' && x.name === 'getProject');
  if (!sig) throw new Error('getProject not found in ABI');

  
  const data = w3.eth.abi.encodeFunctionCall(
    { name: sig.name, type: sig.type, inputs: sig.inputs || [{ name:'id', type:'uint256' }] },
    [id.toString()]
  );

  
  const raw = await w3.eth.call({ to, data });

 
  const outputs = (sig.outputs && sig.outputs.length)
    ? sig.outputs
    : [{
        type: 'tuple',
        components: [
          { type: 'uint256', name: 'id' },
          { type: 'address', name: 'owner' },
          { type: 'string',  name: 'title' },
          { type: 'string',  name: 'description' },
          { type: 'uint256', name: 'goalAmount' },
          { type: 'uint256', name: 'amountRaised' },
          { type: 'bool',    name: 'isActive' },
          { type: 'bool',    name: 'isCompleted' },
          { type: 'bool',    name: 'isWithdrawn' },
        ]
      }];

  const dec = w3.eth.abi.decodeParameters(outputs, raw);

  
  const v = outputs.length === 1 && outputs[0].type === 'tuple' ? dec[0] : dec;

  
  const idStr     = (v[0] ?? v.id)?.toString();
  const owner     = (v[1] ?? v.owner);
  const title     = (v[2] ?? v.title);
  const desc      = (v[3] ?? v.description);
  const goalWei   = (v[4] ?? v.goalAmount)?.toString();
  const raisedWei = (v[5] ?? v.amountRaised)?.toString();
  const active    = Boolean(v[6] ?? v.isActive);
  const completed = Boolean(v[7] ?? v.isCompleted);
  const withdrawn = Boolean(v[8] ?? v.isWithdrawn);

  return {
    id: idStr,
    owner,
    title,
    description: desc,
    goalWei,
    raisedWei,
    goalEth:   w3.utils.fromWei(goalWei, 'ether'),
    raisedEth: w3.utils.fromWei(raisedWei, 'ether'),
    isActive: active,
    isCompleted: completed,
    isWithdrawn: withdrawn,
  };
}


let ALL_PROJECTS = [];

function matchesFilter(p, kw, onlyActive){
  const t = (p.title||'') + ' ' + (p.owner_username||'') + ' ' + (p.category||''); 
  const cat = document.getElementById('catFilter')?.value || '';
  if (onlyActive && +p.is_active !== 1) return false;
  if (kw && !t.toLowerCase().includes(kw.toLowerCase())) return false;
  if (cat && (p.category||'') !== cat) return false;
  return true;
}

function applyFiltersAndRender(){
  const kw = document.getElementById('projectSearch')?.value?.trim() || '';
  const onlyActive = document.getElementById('onlyActive')?.checked || false;
  const list = ALL_PROJECTS.filter(p => matchesFilter(p, kw, onlyActive));
  renderProjects(list);
}

function bindFilterEventsOnce(){
  const s = document.getElementById('projectSearch');
  const a = document.getElementById('onlyActive');
  const c = document.getElementById('catFilter');
  if (s && !s._bound){ s.addEventListener('input', applyFiltersAndRender); s._bound = true; }
  if (a && !a._bound){ a.addEventListener('change', applyFiltersAndRender); a._bound = true; }
  if (c && !c._bound){ c.addEventListener('change', applyFiltersAndRender); c._bound = true; }
}

function renderProjects(list){
  const tbody = document.getElementById('projectRows');
  tbody.innerHTML = '';
  if (!Array.isArray(list) || list.length === 0){
    tbody.innerHTML = `<tr><td colspan="8">No projects match.</td></tr>`;
    return;
  }

  list.forEach(p => {
    const catBadge = `<span class="badge text-bg-light">${escapeHtml(p.category || 'Other')}</span>`;
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${p.id}</td>
      <td>${escapeHtml(p.title || '')}</td>
      <td>${catBadge}</td>
      <td>${escapeHtml(p.owner_username || '-')}</td>
      <td>${Number(p.goal_amount || 0).toFixed(4)}</td>
      <td>${Number(p.amount_raised_eth || 0).toFixed(6)}</td>
      <td>
        <span class="badge ${+p.is_active === 1 ? 'text-bg-success' : 'text-bg-secondary'}">
          ${+p.is_active === 1 ? 'Active' : 'Closed'}
        </span>
      </td>
      <td>
        <a class="btn btn-outline-secondary"
           href="/BC_Charity/my-hardhat-project/backend/project_detail.php?id=${p.id}">
          Show details
        </a>
      </td>`;
    tbody.appendChild(tr);
  });
}

async function loadProjects() {
  try {
    const res = await fetch(`${API}/get_projects.php`, { cache: 'no-store' });
    const txt = await res.text();
    let list;
    try { list = JSON.parse(txt); }
    catch { console.error('Invalid JSON:', txt); renderProjects([]); return; }

    ALL_PROJECTS = Array.isArray(list) ? list : [];
    bindFilterEventsOnce();
    applyFiltersAndRender();
  } catch (err) {
    console.error(err);
    renderProjects([]);
  }
}


let DM_ONCHAIN_ID = null, DM_DB_ID = null;
function setDmEth(v){ const i = document.getElementById('dm_eth'); if (i) i.value = (Number(i.value||0)+Number(v)).toFixed(4); }

function openDonateModal(onchainId, dbId, title){
  DM_ONCHAIN_ID = onchainId;
  DM_DB_ID = dbId;
  document.getElementById('dm_title').textContent = title || 'Project';
  document.getElementById('dm_eth').value = '';
  const m = new bootstrap.Modal('#donateModal');
  m.show();
  const btn = document.getElementById('dm_submit');
  btn.onclick = async () => {
    const amount = (document.getElementById('dm_eth')?.value || '').trim();
    if (!amount || isNaN(amount) || Number(amount) <= 0) {
      alert('Enter a valid ETH amount'); return;
    }
    await donateETH(DM_ONCHAIN_ID, DM_DB_ID, amount); 
    m.hide();
  };
}


const _donateETH_orig = donateETH; 
donateETH = async function(onchainProjectId, dbProjectId, amountOverride){
  if (amountOverride !== undefined) {
    
    try {
      await ensureWeb3();
      const w3       = window.appWeb3;
      const account  = window.accounts?.[0];
      const contract = window.charityContract;
      if (!w3 || !account || !contract) throw new Error('Web3/account/contract not ready');

      const idStr = String(onchainProjectId ?? '').trim();
      if (!/^\d+$/.test(idStr)) { alert(`Bad on-chain project id: "${idStr}"`); return; }
      const id = Number(idStr);

      const count = Number(await contract.methods.projectCount().call());
      if (id <= 0 || id > count) { alert(`Project #${id} does not exist (max=${count}).`); return; }

      const can = await contract.methods.canDonate(id).call({ from: account });
      if (!can[0]) { alert(`Cannot donate: ${can[1] || 'blocked'}`); return; }

      const valueWei = w3.utils.toWei(String(amountOverride), 'ether');
      const gas      = await contract.methods.donate(id).estimateGas({ from: account, value: valueWei });
      const receipt  = await contract.methods.donate(id).send({ from: account, value: valueWei, gas });
      const txHash   = receipt?.transactionHash || '';

      const body = new FormData();
      body.append('method', 'ETH');
      body.append('project_id', dbProjectId);
      body.append('amount_eth', String(amountOverride));
      body.append('tx_hash', txHash);

      const res  = await fetch(`${API}/donate.php`, { method:'POST', body });
      const text = await res.text();
      let data={}; try{ data = JSON.parse(text);}catch(e){}
      if (!res.ok || !data.ok) {
        console.error('donate.php failed:', text);
        alert(data.error || `Failed to record donation. (${res.status})`);
        return;
      }

      alert('Donation sent & recorded!');
      await loadProjects();
      await loadDonations();
    } catch (err) {
      const reason = err?.reason || err?.data?.message || (err?.error && err.error?.message) || err?.message || 'Unknown error';
      console.error('donateETH error:', err);
      alert(`Donation failed or rejected.\n${reason}`);
    }
  } else {
    
    return _donateETH_orig(onchainProjectId, dbProjectId);
  }
};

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
      const csrf = document.getElementById('csrf')?.value || '';

        const res = await fetch('/BC_Charity/my-hardhat-project/backend/change_password.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrf          
          },
          credentials: 'same-origin',     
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
      ['pw_old','pw_new','pw_new2'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    } catch (err) {
      console.error(err);
      alert('Network error');
    }
  });
})();

</script>

</body>
</html>
