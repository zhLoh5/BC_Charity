<?php $base='/BC_Charity/my-hardhat-project'; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<link rel="icon" href="/BC_Charity/my-hardhat-project/frontend/Doc/img/logo2.png" type="image/x-icon">
<title>Transparency Portal</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  .mono{font-family:ui-monospace, SFMono-Regular, Menlo, monospace}
  .muted{color:#6c757d}
  .table thead th{ white-space:nowrap; }
  .badge.bg-secondary{ background-color:#6c757d!important; }
  #expList, #donList { margin-bottom: 3rem; }
  footer.app-footer{ margin-top: 2rem; background:#333C44; color:#cfd6e6; }
    .app-footer a{color:#cfd6e6; text-decoration:none; opacity:.9 }
    .app-footer a:hover{ opacity:1; text-decoration:underline; }
    .table thead th{ white-space:nowrap; }
</style>
</head>
<body class="d-flex flex-column min-vh-100">

 
  <nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color:#333C44;">
    <div class="container">
      <a class="navbar-brand brand-badge" href="<?php echo $base; ?>/frontend/index.html">DonorLink</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="topNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a class="nav-link" id="navHome" href="<?php echo $base; ?>/frontend/index.html">Home</a></li>
          <li class="nav-item"><a class="nav-link" id="navHelp" href="<?php echo $base; ?>/frontend/help.html">Help</a></li>
        </ul>
      </div>
    </div>
  </nav>


  <main class="container" style="padding-top:88px;">
    <h3 class="mb-3">Transparency Portal</h3>


    <div class="card mb-3">
      <div class="card-body row g-3 align-items-end">
        <div class="col-md-6">
          <label class="form-label">Keyword</label>
          <input id="kw" type="text" class="form-control" placeholder="Search title / description / category">
        </div>
        <div class="col-md-4">
          <label class="form-label">Category</label>
          <select id="cat" class="form-select">
            <option value="">All</option>
          </select>
        </div>
        <div class="col-md-2 text-md-end">
          <button id="btnReset" class="btn btn-outline-secondary w-100">Reset</button>
        </div>
      </div>
    </div>


    <div class="table-responsive">
      <table class="table table-striped table-hover align-middle" id="projTable">
        <thead>
          <tr>
            <th style="width:80px;">ID</th>
            <th>Title</th>
            <th style="width:160px;">Category</th>
            <th class="text-end" style="width:140px;">Goal (ETH)</th>
            <th class="text-end" style="width:140px;">Raised (ETH)</th>
            <th style="width:160px;">Progress</th>
            <th style="width:160px;">Created</th>
            <th style="width:130px;">Action</th>
          </tr>
        </thead>
        <tbody id="projTbody"></tbody>
      </table>
    </div>
    <div id="emptyTip" class="text-muted" style="display:none;">No projects.</div>

    
    <hr class="my-4">
    <div id="detailBox" class="d-none">
      <div class="d-flex align-items-center mb-2">
        <h5 class="me-auto mb-0">Project Details</h5>
        <button class="btn btn-sm btn-outline-secondary" id="btnHideDetail">Hide</button>
      </div>

      <div id="projectBox" class="mb-4"></div>

      <div class="d-flex align-items-center mb-2">
        <h6 class="me-auto mb-0">Donations</h6>
        <a class="btn btn-sm btn-outline-secondary" id="dlDonCsv" href="#" target="_blank" rel="noopener">Download CSV</a>
      </div>
      <ul id="donList" class="list-group mb-4"></ul>

      <div class="d-flex align-items-center mb-2">
        <h6 class="me-auto mb-0">Expenses / Fund Use</h6>
        <a class="btn btn-sm btn-outline-secondary" id="dlExpCsv" href="#" target="_blank" rel="noopener">Download CSV</a>
      </div>
      <ul id="expList" class="list-group"></ul>
    </div>
  </main>

  
  <footer class=" app-footer mt-auto py-4">
    <div class="container">
      <div class="row gy-3 align-items-center">
        <div class="col-md-4">
          <strong>DonorLink</strong><br>
          <small class="text-white-50">Transparent donations on blockchain</small>
        </div>
        <div class="col-md-4">
          <div class="d-flex gap-3">
            <a href="<?php echo $base; ?>/frontend/index.html">Home</a>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<script src="<?php echo $base; ?>/frontend/js/web3.js"></script>
<script>

function weiToEthString(wei) {
  let s = String(wei ?? '0').replace(/^0+$/, '0');
  if (!/^\d+$/.test(s)) { try { s = String(BigInt(s)); } catch { s = '0'; } }
  const pad = s.padStart(19, '0');
  const intPart = pad.slice(0, -18).replace(/^0+(?=\d)/, '') || '0';
  const frac18  = pad.slice(-18);
  const frac6 = frac18.slice(0, 6);
  return `${intPart}.${frac6}`;
}
const fmtEth = (x)=> Number(x||0).toLocaleString(undefined,{minimumFractionDigits:3, maximumFractionDigits:6});
const esc = s => (s||'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const $ = sel => document.querySelector(sel);


const BASE = "<?php echo $base; ?>";
const API  = BASE + "/backend/api/public";
const DEFAULT_CHAIN = 1337; 
const explorerBase = (typeof getExplorerBase === 'function') ? getExplorerBase(DEFAULT_CHAIN) : '';


async function fetchJSON(u){ const r=await fetch(u,{cache:'no-store'}); if(!r.ok) throw new Error(u+':'+r.status); return r.json(); }


let ALL_PROJECTS = [];

function buildCategoryOptions(list){
  const catSet = new Set();
  list.forEach(p => { if (p.category) catSet.add(p.category); });
  const sel = $("#cat");
  sel.innerHTML = '<option value="">All</option>' + [...catSet].sort().map(c=>`<option value="${esc(c)}">${esc(c)}</option>`).join('');
}

function pct(goal, raised){
  const g = Number(goal||0), r = Number(raised||0);
  if (g <= 0) return 0;
  return Math.max(0, Math.min(100, Math.round(r/g*100)));
}

function rowHTML(p){
  const percent = pct(p.goal_amount, p.amount_raised_eth);
  const created = p.created_at ? p.created_at : '-';
  return `
    <tr data-id="${p.id}">
      <td class="mono">#${p.id}</td>
      <td>${esc(p.title||'-')}</td>
      <td><span class="badge bg-secondary">${esc(p.category||'Other')}</span></td>

      <td class="text-end">${fmtEth(p.goal_amount||0)} ETH</td>
      <td class="text-end">${fmtEth(p.amount_raised_eth||0)} ETH</td>

      <td>
        <div class="d-flex align-items-center gap-2" style="min-width:160px;">
          <div class="progress flex-grow-1" style="height:6px;">
            <div class="progress-bar" role="progressbar" style="width:${percent}%"></div>
          </div>
          <span class="text-muted small" style="width:42px; text-align:right;">${percent}%</span>
        </div>
      </td>

      <td>${esc(created)}</td>
      <td>
        <button class="btn btn-sm btn-primary btn-show" data-id="${p.id}">Show details</button>
      </td>
    </tr>`;
}


function applyFilter(){
  const kw = $("#kw").value.trim().toLowerCase();
  const cat = $("#cat").value.trim();
  const list = ALL_PROJECTS.filter(p=>{
    const inCat = !cat || (p.category===cat);
    const txt = `${p.title||''} ${p.category||''}`.toLowerCase();
    const inKw = !kw || txt.includes(kw);
    return inCat && inKw;
  });

  const tbody = $("#projTbody");
  tbody.innerHTML = list.map(rowHTML).join('');
  $("#emptyTip").style.display = list.length ? 'none' : 'block';

 
  tbody.querySelectorAll('.btn-show').forEach(btn=>{
    btn.addEventListener('click', async (e)=>{
      const id = e.currentTarget.getAttribute('data-id');
      await showDetails(id);
      document.getElementById('detailBox').scrollIntoView({behavior:'smooth'});
    });
  });
}

async function loadProjectsTable(){
  const data = await fetchJSON(API + "/projects_list.php");
  const list = Array.isArray(data) ? data : (data.items || data.data || []);
  ALL_PROJECTS = list;
  buildCategoryOptions(list);
  applyFilter();
}


const shortHash = h => (h && h.startsWith('0x')) ? (h.slice(0,12)+'…'+h.slice(-6)) : (h||'-');

async function showDetails(id){
  
  const box = $("#detailBox");
  box.classList.remove('d-none');


  const pj = await fetchJSON(`${API}/project.php?id=${id}`);
  const d  = pj.data || {};
  $("#projectBox").innerHTML = `
    <div class="card mb-3"><div class="card-body">
      <div class="mb-1"><b>Title:</b> ${esc(d.title||'')}</div>
      <div class="mb-1"><b>Contract Project ID:</b> ${d.contract_id ?? '-'}</div>
      <div class="mb-1"><b>Goal:</b> ${fmtEth(d.goal_amount||0)} ETH</div>
      <div class="mb-1"><b>Raised:</b> ${fmtEth(d.amount_raised_eth||0)} ETH</div>
      <div class="mb-1"><b>Category:</b> ${esc(d.category||'')}</div>
      <div class="muted">${d.created_at||''}</div>
    </div></div>`;


  const donRes = await fetchJSON(`${API}/project_donations.php?project_id=${id}&limit=2000`);
  const donUl  = $("#donList"); donUl.innerHTML='';
  (donRes.items||[]).forEach(x=>{
    const link = x.tx_hash && explorerBase
      ? `<a class="mono" href="${explorerBase}/tx/${x.tx_hash}" target="_blank" rel="noopener">${shortHash(x.tx_hash)}</a>`
      : (x.tx_hash? `<span class="mono">${x.tx_hash}</span>`:'-');
    const li = document.createElement('li'); li.className='list-group-item small';
    li.innerHTML = `
      <div><b>Amount:</b> ${x.amount_eth ?? (x.amount_usd? (x.amount_usd+' USD') : '—')}</div>
      <div><b>Method:</b> ${esc(x.method||'-')}</div>
      <div><b>Tx:</b> ${link}</div>
      <div class="muted">${x.created_at||''}</div>`;
    donUl.appendChild(li);
  });
  $("#dlDonCsv").href = `${API}/project_donations.php?project_id=${id}&format=csv`;


  const expRes = await fetchJSON(`${API}/project_expenses.php?project_id=${id}&limit=2000`);
  const expUl  = $("#expList"); expUl.innerHTML='';
  (expRes.items||[]).forEach(x=>{
    const rec = x.tx_hash && explorerBase
      ? `<a class="mono" href="${explorerBase}/tx/${x.tx_hash}" target="_blank" rel="noopener">${shortHash(x.tx_hash)}</a>`
      : (x.tx_hash? `<span class="mono">${x.tx_hash}</span>`:'-');
    const pay = x.pay_tx_hash && explorerBase
      ? `<a class="mono" href="${explorerBase}/tx/${x.pay_tx_hash}" target="_blank" rel="noopener">${shortHash(x.pay_tx_hash)}</a>`
      : (x.pay_tx_hash? `<span class="mono">${x.pay_tx_hash}</span>`:'-');
    const proof = x.proof_uri ? `<a href="${esc(x.proof_uri)}" target="_blank" rel="noopener">View</a>` : '-';

    const li=document.createElement('li'); li.className='list-group-item small';
    li.innerHTML = `
      <div><b>Amount</b>: <span title="${x.amount_wei} wei">${weiToEthString(x.amount_wei)} ETH</span></div>
      <div><b>Memo</b>: ${esc(x.memo||'')}</div>
      <div><b>Proof</b>: ${proof}</div>
      <div><b>Vendor</b>: ${x.vendor_wallet ? `<span class="mono">${x.vendor_wallet}</span>` : '-'}</div>
      <div><b>Payment Tx</b>: ${pay}</div>
      <div><b>Record Tx</b>: ${rec}</div>
      <div class="muted">${x.created_at||''}</div>`;
    expUl.appendChild(li);
  });
  $("#dlExpCsv").href = `${API}/project_expenses.php?project_id=${id}&format=csv`;
}


document.addEventListener('DOMContentLoaded', async ()=>{
  await loadProjectsTable();

  $("#kw").addEventListener('input', applyFilter);
  $("#cat").addEventListener('change', applyFilter);

  $("#btnReset").addEventListener('click', ()=>{
    $("#kw").value=''; $("#cat").value='';
    applyFilter();
  });

  $("#btnHideDetail").addEventListener('click', ()=>{
    $("#detailBox").classList.add('d-none');
    $("#projectBox").innerHTML=''; $("#donList").innerHTML=''; $("#expList").innerHTML='';
  });
});
</script>
</body>
</html>
