<?php
session_set_cookie_params(['path'=>'/']);
session_start();

$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$csrf = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES);

$projectId = (int)($_GET['id'] ?? 0);
if ($projectId <= 0) {
  header('Location: /BC_Charity/my-hardhat-project/backend/');
  exit;
}

$role = $_SESSION['role'] ?? '';
$backUrl = '/BC_Charity/my-hardhat-project/backend/';
switch ($role) {
  case 'charity':
    $backUrl .= 'charity_dashboard.php';
    break;
  case 'admin':
    $backUrl .= 'admin_dashboard.php';
    break;
  default:
    $backUrl .= 'donor_dashboard.php';
    break;
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
  <meta name="csrf" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
  <link rel="icon" href="/BC_Charity/my-hardhat-project/frontend/Doc/img/logo2.png" type="image/x-icon">
  <title>Project Details</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
  .mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace}
  .kv-grid{
    display:grid;
    grid-template-columns: 180px 1fr; 
    row-gap: .5rem;
    column-gap: .75rem;
  }
  .kv-grid .k{ color:#6c757d; }
  .truncate{
    max-width:100%;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
  }
  .kv-actions{ display:inline-flex; gap:.5rem; align-items:center; }
  
  .reply-wrap { margin-left: .75rem; border-left: 3px solid #eef2ff; padding-left: .75rem; }
  .reply-item { background:#fafbff; border-radius:.5rem; padding:.5rem .75rem; }
  .cmt-actions .btn { font-size: .875rem; }
</style>
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="m-0">Project Details</h3>
  <button type="button" class="btn btn-outline-secondary" onclick="smartBack()">← Back</button>
</div>

  <div id="alert" class="alert d-none" role="alert"></div>

  <div class="card mb-4">
    <div class="card-body">
      <h4 id="p_title" class="mb-2">Loading...</h4>
      <p id="p_desc" class="text-muted"></p>
      <div class="kv-grid">
        <div class="k">Owner</div>
        <div id="p_owner">-</div>

        <div class="k">Owner Wallet</div>
        <div class="kv-actions">
            <span id="p_owner_wallet" class="mono truncate">-</span>
            <button type="button" class="btn btn-sm btn-outline-secondary"
                    onclick="copyText(document.getElementById('p_owner_wallet').textContent)">Copy</button>
        </div>

        <div class="k">Category</div>
        <div><span id="p_category" class="badge text-bg-light">-</span></div>

        <div class="k">Goal</div>
        <div><span id="p_goal">0</span> ETH</div>

        <div class="k">Total Raised (ETH)</div>
        <div><span id="p_total_eth">0</span> ETH</div>

        <div class="k">Available (ETH)</div>
        <div><span id="p_avail_eth">0</span> ETH</div>

        <div class="k">Raised (USD)</div>
        <div>$<span id="p_raised_usd">0</span></div>

        <div class="k">Status</div>
        <div id="p_status">-</div>

        <div class="k">On-chain ID</div>
        <div class="mono" id="p_onchain">-</div>
        </div>
        <div class="progress mt-3" style="height:10px">
        <div id="p_bar" class="progress-bar" style="width:0%"></div>
      </div>
    </div>
<div class="card mt-3">
  <div class="card-header">Funds Usage Details</div>
  <div class="card-body">
    
    <?php if (($_SESSION['role'] ?? '') === 'charity'): ?>
<div class="card mt-3" id="payVendorCard">
  <div class="card-header">Pay Vendor (On-Chain)</div>
  <div class="card-body">
    <div class="row g-2">
      <div class="col-md-3">
        <label class="form-label">Amount (ETH)</label>
        <input id="pv_amount" class="form-control" type="text" inputmode="decimal" pattern="^\d+(\.\d{1,18})?$" placeholder="0.00">
      </div>
      <div class="col-md-5">
        <label class="form-label">Usage Instructions</label>
        <input id="pv_memo" class="form-control" maxlength="255" placeholder="EX: invoice #A123 medical kits">
      </div>
      <div class="col-md-4">
        <label class="form-label">Certificate link</label>
        <input id="pv_proof" class="form-control" placeholder="Image/IPFS/Cloud Storage Link">
      </div>
    </div>

    <div class="row g-2 mt-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label">Vendor Wallet</label>
        <input id="pv_vendor" class="form-control" placeholder="0x...">
      </div>
      <div class="col-md-3 d-grid">
        <button class="btn btn-primary" id="btnPayVendor">Pay Vendor (On-Chain)</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>


    <ul id="expenseList" class="list-group"></ul>
  </div>
</div>

  <?php if (($_SESSION['role'] ?? '') !== 'charity'): ?>
  <div class="card" id="donateCard">
    <div class="card-body">
      <h5 class="mb-3">Donate</h5>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Donate in ETH</label>
          <div class="input-group">
            <span class="input-group-text">ETH</span>
            <input type="number" step="0.01" min="0" class="form-control" id="eth_amount" placeholder="0.00">
            
            <button class="btn btn-success" id="btnDonateEth">Donate</button>
          </div>
          <small class="text-muted">Your connected MetaMask account must match your profile wallet.</small>
        </div>
        <div class="col-md-6">
          <label class="form-label">Donate in USD (OFF-CHAIN)</label>
          <div class="input-group">
            <span class="input-group-text">USD</span>
            <input type="number" step="0.01" min="0" class="form-control" id="usd_amount" placeholder="0.00">
            <button class="btn btn-outline-primary" id="btnDonateUsd">Donate</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>


<div class="card mt-4" id="commentsCard">
  <div class="card-header">💬 Comments</div>
  <div class="card-body">
    <div id="commentList" class="vstack gap-3"></div>

    <?php if (!empty($_SESSION['user_id'])): ?>
    <form id="commentForm" class="mt-3">
      <textarea id="cmt_content" class="form-control" rows="3" maxlength="1000"
        placeholder="Write a comment…" required></textarea>
      <input type="hidden" id="csrf" value="<?= $csrf ?>">
      <button class="btn btn-primary mt-2">Post</button>
    </form>
    <?php else: ?>
    <div class="alert alert-warning mt-3">require <a href="/BC_Charity/my-hardhat-project/frontend/login.html">login</a> then command</div>
    <?php endif; ?>
  </div>
</div>
</div>



<script>const API = '/BC_Charity/my-hardhat-project/backend'; const DB_PROJECT_ID = <?= $projectId ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
<script src="/BC_Charity/my-hardhat-project/frontend/abi/abi.js?v=<?=time()?>"></script>
<script src="/BC_Charity/my-hardhat-project/frontend/js/web3.js?v=<?=time()?>"></script>
<script>
const csrf = document.querySelector('meta[name="csrf"]')?.getAttribute('content') || '';
let DB_WALLET = '';
let ONCHAIN_ID = null;

function showAlert(msg, type='info'){
  const el = document.getElementById('alert');
  el.className = `alert alert-${type}`;
  el.textContent = msg;
  el.classList.remove('d-none');
}

function shorten(s){ return s ? s.slice(0,10)+'…'+s.slice(-6) : s; }

async function loadProfile(){
  const r = await fetch(`${API}/get_profile.php`, { cache:'no-store' });
  if (!r.ok){ if (r.status===401) location.href='login.html'; return; }
  const d = await r.json();
  DB_WALLET = (d.wallet_address || '').toLowerCase();
}

const $id = (id) => document.getElementById(id);
const setText = (id, v) => { const el = $id(id); if (el) el.textContent = v; };
const setHTML = (id, v) => { const el = $id(id); if (el) el.innerHTML   = v; };

(async () => {
  try {
    const meRes = await fetch(`${API}/get_profile.php`, { cache:'no-store', credentials:'include' });
    const me = await meRes.json().catch(() => ({}));
    if (me?.role === 'charity' && me.kyc_status !== 'approved') {
      
      document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('btnPayVendor');
        if (btn) {
          btn.disabled = true;
          btn.title = 'KYC Not approved.';
        }
      });
    }
  } catch (e) {
    console.warn(e);
  }
})();


async function loadProject(){
  const r = await fetch(`${API}/get_projects.php?id=${DB_PROJECT_ID}`, { cache:'no-store' });
  const p = await r.json();
  if (!p || !p.id){ showAlert('Project not found','danger'); return; }

 
  setText('p_title',        p.title || '');
setText('p_desc',         p.description || '');
setText('p_owner',        p.owner_username || '-');
setText('p_owner_wallet', (p.owner_wallet || p.wallet_address || '-') || '-');
setText('p_category',     p.category || 'Other');
setText('p_goal',         Number(p.goal_amount||0).toFixed(4));
setText('p_raised_usd',   Number(p.amount_raised||0).toFixed(2));
setHTML('p_status',       (+p.is_active===1)
  ? '<span class="badge text-bg-success">Active</span>'
  : '<span class="badge text-bg-secondary">Closed</span>');
setText('p_total_eth',    Number(p.amount_raised_eth||0).toFixed(6));

updateProgress(p.goal_amount, p.amount_raised_eth);

ONCHAIN_ID = Number(p.contract_id || 0) || null;
setText('p_onchain', ONCHAIN_ID ?? '-');


try{
  await connectWallet();
  if (ONCHAIN_ID){
  const balWei = await window.charityContract.methods.getAvailableBalance(ONCHAIN_ID).call();
  const availEth = window.appWeb3.utils.fromWei(String(balWei), 'ether');
  setText('p_avail_eth', Number(availEth).toFixed(6));
  }
}catch(e){ console.warn(e); }
}

function updateProgress(goalEth, totalEth){
  const bar = document.getElementById('p_bar');
  if (!bar) return;
  const g = Number(goalEth || 0);
  const t = Number(totalEth || 0);
  const pct = g > 0 ? Math.max(0, Math.min(100, Math.round((t / g) * 100))) : 0;

  bar.style.width = pct + '%';
  bar.setAttribute('aria-valuenow', String(pct));

  bar.classList.toggle('bg-success', pct >= 100);
}

async function donateEthHere(){
  

  try{
    await connectWallet();
    const w3 = window.appWeb3;
    const account = (window.accounts?.[0]||'').toLowerCase();

    if (!DB_WALLET){ showAlert('Please set your wallet in Profile first.','warning'); return; }
    if (account !== DB_WALLET){ showAlert('Connected wallet does not match your profile wallet.','danger'); return; }
    if (!ONCHAIN_ID){ showAlert('Missing on-chain project ID.','danger'); return; }

    const amount = (document.getElementById('eth_amount')?.value||'').trim();
    if (!amount || isNaN(amount) || Number(amount)<=0){ showAlert('Enter a valid ETH amount.','warning'); return; }

    const contract = window.charityContract;
    const count = Number(await contract.methods.projectCount().call());
    if (ONCHAIN_ID<=0 || ONCHAIN_ID>count){ showAlert('Project does not exist on current contract.','danger'); return; }

    
    const pre = await fetch(`${API}/donate.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({
        precheck: true,
        method: 'ETH',
        project_id: DB_PROJECT_ID,
        amount_eth: String(amount),
        from_wallet: account,
        csrf_token: csrf 
      })
    });
    const pj = await pre.json().catch(()=>({}));
    if (!pre.ok || !pj.ok){
      showAlert(pj.error || 'Precheck failed', 'danger');
      return;
    }

   
    const can = await contract.methods.canDonate(ONCHAIN_ID).call({ from: account });
    if (!can[0]){ showAlert(`Cannot donate: ${can[1]||'blocked'}`,'danger'); return; }

   
    const valueWei = w3.utils.toWei(String(amount), 'ether');
    const gas = await contract.methods.donate(ONCHAIN_ID).estimateGas({ from: account, value: valueWei });
    const receipt = await contract.methods.donate(ONCHAIN_ID).send({ from: account, value: valueWei, gas });
    const txHash = receipt?.transactionHash || '';

    
    const res = await fetch(`${API}/donate.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({
        method: 'ETH',
        project_id: DB_PROJECT_ID,
        amount_eth: String(amount),
        tx_hash: txHash,
        from_wallet: account,
        csrf_token: csrf 
      })
    });

    const j = await res.json().catch(()=>({}));
    if (!res.ok || !j.ok){ showAlert(j.error || 'DB record failed','danger'); return; }

    showAlert('Donation sent & recorded!','success');
    await loadProject();
  }catch(e){
    const msg = e?.reason || e?.data?.message || e?.message || 'Unknown error';
    showAlert(`Donation failed: ${msg}`,'danger');
    console.error(e);
  }
}


async function donateUsdHere(){
  const amount = (document.getElementById('usd_amount')?.value||'').trim();
  if (!amount || isNaN(amount) || Number(amount) <= 0){
    showAlert('Enter a valid USD amount.','warning');
    return;
  }

  const url = new URL(`/BC_Charity/my-hardhat-project/backend/donate_usd.php`, location.origin);
  url.searchParams.set('project_id', DB_PROJECT_ID);
  url.searchParams.set('amount', amount);
  url.searchParams.set('csrf_token', document.querySelector('meta[name="csrf"]')?.getAttribute('content') || '');

 
  const win = window.open(url.toString(), '_blank', 'noopener,noreferrer');
  if (!win) {
   
    showAlert('Popup blocked. Please allow popups for this site.','warning');
  }
}

window.addEventListener('DOMContentLoaded', async () => {
  await Promise.all([loadProfile(), loadProject()]);
  document.getElementById('btnDonateEth')?.addEventListener('click', donateEthHere);
  document.getElementById('btnDonateUsd')?.addEventListener('click', donateUsdHere);
});

function copyText(text){
    if(!text) return;
    navigator.clipboard?.writeText(text).then(
      ()=>showAlert('Copied to clipboard','success'),
      ()=>alert('Copy failed')
    );
  }
  
  function smartBack() {
    
    try {
      if (document.referrer) {
        const from = new URL(document.referrer);
        if (from.origin === location.origin) {
          history.back();
          return;
        }
      }
    } catch (e) { }

    location.href = "<?= htmlspecialchars($backUrl, ENT_QUOTES) ?>";
  }

</script>

<script>
const PROJECT_ID = <?= (int)($_GET['id'] ?? 0) ?>;
const CSRF = document.getElementById('csrf')?.value || '';

function escapeHtml(s){
  return (s||'').replace(/[&<>"']/g, c => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[c]));
}

async function loadComments(page=1){
  const r = await fetch(`${API}/get_comments.php?project_id=${PROJECT_ID}&page=${page}&page_size=20`, {cache:'no-store'});
  const j = await r.json().catch(() => ({data:[]}));
  renderComments(j.data || []);
}

function renderComments(list){
  const box = document.getElementById('commentList');
  box.innerHTML = '';
  (list||[]).forEach(c => {
    const div = document.createElement('div');
    div.className = 'border rounded p-2';
    div.dataset.cid = c.id;

    const replyBtn = `<button type="button" class="btn btn-link p-0 me-3" data-action="reply" data-id="${c.id}">Reply</button>`;
    const showBtn  = (c.reply_count>0)
      ? `<button type="button" class="btn btn-link p-0 me-3" data-action="toggle" data-id="${c.id}" data-open="0">Show replies (${c.reply_count})</button>`
      : `<button type="button" class="btn btn-link p-0 me-3 d-none" data-action="toggle" data-id="${c.id}" data-open="0">Show replies (0)</button>`;
    const delBtn   = c.can_delete ? `<button type="button" class="btn btn-link text-danger p-0" data-action="delete" data-id="${c.id}">Delete</button>` : '';

    div.innerHTML = `
      <div class="d-flex justify-content-between">
        <div><strong>${escapeHtml(c.user_name||'User')}</strong> ${c.user_role?`<span class="badge text-bg-secondary ms-1">${escapeHtml(c.user_role)}</span>`:''}</div>
        <small class="text-muted">${c.created_at}</small>
      </div>
      <div class="mt-1">${escapeHtml(c.content).replace(/\n/g,'<br>')}</div>
      <div class="mt-1 cmt-actions">${replyBtn}${showBtn}${delBtn}</div>

      <div class="mt-2 d-none" id="replyForm-${c.id}">
        <textarea class="form-control form-control-sm" id="replyContent-${c.id}" rows="2" maxlength="600" placeholder="Write a reply…"></textarea>
        <div class="mt-1">
          <button type="button" class="btn btn-sm btn-primary" data-action="send-reply" data-id="${c.id}">Send</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" data-action="cancel-reply" data-id="${c.id}">Cancel</button>
        </div>
      </div>

      <div class="reply-wrap mt-2 d-none" id="replies-${c.id}"></div>
    `;
    box.appendChild(div);
  });
}


async function loadReplies(parentId, page=1, force=false){
  const wrap = document.getElementById(`replies-${parentId}`);
  if (!wrap) return;

  if (wrap.dataset.loaded === '1' && !force){
    wrap.classList.toggle('d-none');
    return;
  }

  const r = await fetch(`${API}/get_replies.php?project_id=${PROJECT_ID}&parent_id=${parentId}&page=${page}&page_size=50`, {cache:'no-store'});
  const j = await r.json().catch(()=>({data:[]}));
  const list = j.data || [];

  wrap.innerHTML = (list.length 
    ? list.map(oneReplyHtml).join('')
    : `<div class="text-muted small">No replies yet.</div>`);
  wrap.dataset.loaded = '1';
  wrap.classList.remove('d-none');
}

function oneReplyHtml(r){
  const del = r.can_delete ? `<button type="button" class="btn btn-link text-danger p-0" data-action="delete" data-id="${r.id}">Delete</button>` : '';
  return `
    <div class="reply-item mb-2" data-rid="${r.id}">
      <div class="d-flex justify-content-between">
        <div><strong>${escapeHtml(r.user_name||'User')}</strong> ${r.user_role?`<span class="badge text-bg-secondary ms-1">${escapeHtml(r.user_role)}</span>`:''}</div>
        <small class="text-muted">${r.created_at}</small>
      </div>
      <div class="mt-1">${escapeHtml(r.content).replace(/\n/g,'<br>')}</div>
      <div class="mt-1">${del}</div>
    </div>
  `;
}


document.getElementById('commentList')?.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-action]');
  if (!btn) return;

  const act = btn.dataset.action;
  const id = parseInt(btn.dataset.id || '0', 10);
  if (!id) return;

  if (act === 'reply'){
    document.getElementById(`replyForm-${id}`)?.classList.toggle('d-none');
    document.getElementById(`replyContent-${id}`)?.focus();
    return;
  }
  if (act === 'cancel-reply'){
    document.getElementById(`replyForm-${id}`)?.classList.add('d-none');
    return;
  }
  if (act === 'send-reply'){
    const ta = document.getElementById(`replyContent-${id}`);
    if (!ta) return;
    const content = ta.value.trim();
    if (!content) return alert('Please write something');

    const res = await fetch(`${API}/create_comment.php`, {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ project_id: PROJECT_ID, content, parent_id: id, csrf_token: CSRF })
    });
    const text = await res.text();
    let data={}; try{ data=JSON.parse(text); }catch{}

    if (!res.ok || !data.ok){
      alert(data.error || `Reply failed (${res.status})`);
      return;
    }
    ta.value='';
    document.getElementById(`replyForm-${id}`)?.classList.add('d-none');

    await loadReplies(id, 1, true);
    const toggleBtn = document.querySelector(`[data-action="toggle"][data-id="${id}"]`);
    if (toggleBtn){
      const m = toggleBtn.textContent.match(/\((\d+)\)/);
      const n = m ? (parseInt(m[1],10)||0)+1 : 1;
      toggleBtn.textContent = `Show replies (${n})`;
      toggleBtn.classList.remove('d-none');
    }
    return;
  }
  if (act === 'toggle'){
    const opened = btn.getAttribute('data-open') === '1';
    if (!opened){
      await loadReplies(id, 1, false);
      btn.textContent = btn.textContent.replace(/^Show replies/,'Hide replies');
      btn.setAttribute('data-open','1');
    }else{
      const wrap = document.getElementById(`replies-${id}`);
      wrap?.classList.add('d-none');
      btn.textContent = btn.textContent.replace(/^Hide replies/,'Show replies');
      btn.setAttribute('data-open','0');
    }
    return;
  }
  if (act === 'delete'){
    if (!confirm('Delete this comment?')) return;
    const r = await fetch(`${API}/delete_comment.php`, {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ id, csrf_token: CSRF })
    });
    const j = await r.json().catch(()=>({}));
    if (!r.ok || !j.ok) return alert(j.error||'Delete failed');
    loadComments();
    return;
  }
});


window.addEventListener('DOMContentLoaded', () => loadComments());


document.getElementById('commentForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const ta = document.getElementById('cmt_content');
  const content = (ta?.value || '').trim();
  if (!content) return;

  const res = await fetch(`${API}/create_comment.php`, {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ project_id: PROJECT_ID, content, csrf_token: CSRF })
  });
  const j = await res.json().catch(()=>({}));

  if (!res.ok || !j.ok){
    showAlert(j.error || 'Post failed','danger');
    return;
  }
  ta.value = '';
  showAlert('Comment posted','success');
  loadComments();
});
</script>

<script>
async function txLink(tx){
  const cid = (await window.ethereum?.request({ method:'eth_chainId' })) || '';
  if (!/^0x/.test(tx)) return '';
  if (cid === '0x1')        return `https://etherscan.io/tx/${tx}`;
  if (cid === '0xaa36a7')   return `https://sepolia.etherscan.io/tx/${tx}`;
  return ''; 
}

function normalizeProofURL(u){
  if (!u) return '';
  try {
    
    const url = new URL(u, location.origin);

    let path = (url.origin === location.origin)
      ? (url.pathname + url.search + url.hash)
      : u; 

    path = path.replace(/^\/BC_Charity\/my-hardhat-project\/backend\//, '/');

    
    if (!/^https?:/i.test(path) && !path.startsWith('/')) path = '/' + path;
    return path;
  } catch {
    
    return u;
  }
}

async function loadExpenses(projectId) {
  const res = await fetch(`/BC_Charity/my-hardhat-project/backend/get_expenses_by_project.php?project_id=${projectId}`, {cache:'no-store'});
  const data = await res.json().catch(()=>({items:[]}));
  const box  = document.getElementById('expenseList');
  box.innerHTML = '';

  const list = data.items || [];
  if (!list.length) {
    box.innerHTML = '<li class="list-group-item small text-muted">No usage records yet.</li>';
    return;
  }

  const esc = s => (s||'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

  for (const row of list) {
    const li = document.createElement('li');
    li.className = 'list-group-item small';

    const payTxHref = row.pay_tx_hash ? await txLink(row.pay_tx_hash) : '';
    const recTxHref = row.tx_hash     ? await txLink(row.tx_hash)     : '';
    const proofHref = normalizeProofURL(row.proof_uri);
    const srcBadge =
      row.source === 'onchain_vendor_payment' ? '<span class="badge text-bg-primary ms-2">On-Chain Pay</span>' :
      row.source === 'withdrawal_payout'      ? '<span class="badge text-bg-warning text-dark ms-2">Withdrawal</span>' :
                                                '<span class="badge text-bg-secondary ms-2">Manual</span>';

    li.innerHTML = `
      <div><b>Amount</b>: ${Number(row.amount_eth||0).toFixed(6)} ETH ${srcBadge}</div>
      <div><b>Purpose</b>: ${esc(row.memo)}</div>
      <div><b>Certificate</b>：${row.proof_uri ? `<a href="${proofHref}" target="_blank" rel="noopener">View</a>` : '-'}</div>
      <div><b>Vendor</b>: ${row.vendor_wallet ? `<span class="mono">${row.vendor_wallet}</span>` : '-'}</div>
      <div><b>Payment Tx</b>: ${
        row.pay_tx_hash
          ? (payTxHref ? `<a class="mono" href="${payTxHref}" target="_blank">${row.pay_tx_hash.slice(0,12)}...</a>` : `<span class="mono">${row.pay_tx_hash}</span>`)
          : '-'
      }</div>
      <div class="text-muted">${row.created_at || ''}</div>
    `;

    box.appendChild(li);
  }
}

async function recordExpenseSubmit(e, projectId) {
  e.preventDefault();
  try {
    const { account, contract, web3 } = await connectWallet();
    const acc = (account || '').toLowerCase();

    if (!DB_WALLET){ alert('Please set your wallet in Profile first.'); return; }
    if (acc !== DB_WALLET){ alert('Connected wallet does not match your profile wallet.'); return; }
    if (!ONCHAIN_ID){ alert('Missing on-chain project ID.'); return; }

    const core = await window.charityContract.methods.getProjectCore(ONCHAIN_ID).call();
    if ((core.owner || '').toLowerCase() !== acc) { alert('Only the project owner can record usage.'); return; }

    const amountEth    = document.getElementById('exp_amount_eth').value.trim();
    const memo         = document.getElementById('exp_memo').value.trim();
    const proofURI     = document.getElementById('exp_proof_uri').value.trim();
    const vendorIn     = (document.getElementById('exp_vendor').value || '').trim().toLowerCase();
    const payHashIn    = (document.getElementById('exp_paytx').value  || '').trim();

    if (!amountEth || isNaN(amountEth) || Number(amountEth) <= 0 || !memo) {
      alert('Please fill Amount (ETH) and Usage Instructions.'); return;
    }

    const validVendor = /^0x[a-fA-F0-9]{40}$/.test(vendorIn);
    const validPayTx  = /^0x[a-fA-F0-9]{64}$/.test(payHashIn);

    const vendorForChain = validVendor ? vendorIn  : '0x0000000000000000000000000000000000000000';
    const payTxForChain  = validPayTx  ? payHashIn : '0x' + '0'.repeat(64);

    
    const amountWei = web3.utils.toWei(String(amountEth), 'ether');
    const receipt = await contract.methods
      .recordExpense(ONCHAIN_ID, amountWei, memo, proofURI, vendorForChain, payTxForChain)
      .send({ from: account });
    const txHash = receipt?.transactionHash || '';

    
    const csrf = document.querySelector('meta[name="csrf"]').getAttribute('content');
    const res  = await fetch('/BC_Charity/my-hardhat-project/backend/record_expense.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf_token: csrf,
        project_id: projectId,
        amount_wei: amountWei,
        memo, proof_uri: proofURI,
        tx_hash: txHash,                                
        vendor_wallet: validVendor ? vendorIn : '',
        pay_tx_hash:  validPayTx  ? payHashIn : '',     
        source: 'manual'
      })
    });
    const j = await res.json().catch(()=>({}));
    if (!res.ok || !j.ok) { alert(j.error || 'Save failed'); return; }

    alert('✅ Recorded on-chain & saved');
    document.getElementById('expenseForm').reset();
    await loadExpenses(projectId);
  } catch (err) {
    console.error(err);
    alert(err?.message || err || 'Record failed');
  }
}



async function payVendorOnChain(e) {
  e?.preventDefault?.();

  try {
    
    await connectWallet();
    const web3    = window.appWeb3;
    const account = (window.accounts?.[0] || '').toLowerCase();

    
    const meRes = await fetch('/BC_Charity/my-hardhat-project/backend/get_profile.php', {
      cache: 'no-store',
      credentials: 'include'
    });
    const me = await meRes.json().catch(() => ({}));
    if (!meRes.ok || !me || !me.id) {
      showAlert('Login session required. Please sign in again.','danger'); 
      return;
    }
    if ((me.role || '') !== 'charity') {
      showAlert('Only charity accounts can pay vendors.','danger'); 
      return;
    }
    const dbWallet = (me.wallet_address || '').toLowerCase();
    if (!dbWallet) {
      showAlert('Please set your wallet in Profile first.','warning'); 
      return;
    }
    if (account !== dbWallet) {
      showAlert('Connected wallet does not match your profile wallet.','danger'); 
      return;
    }
    const kyc = (me.kyc_status || '').toLowerCase();
    if (kyc !== 'approved') {
      showAlert('KYC required: please complete KYC before paying vendors.','warning');
      return;
    }

    
    if (!ONCHAIN_ID) { showAlert('Missing on-chain project ID.','danger'); return; }

    const core = await window.charityContract.methods.getProjectCore(ONCHAIN_ID).call();
    if ((core.owner || '').toLowerCase() !== account) {
      showAlert('Only the project owner can pay vendor.','danger'); 
      return;
    }

    const amountEth = ($id('pv_amount')?.value || '').trim();
    const memo      = ($id('pv_memo')?.value   || '').trim();
    const proofURI  = ($id('pv_proof')?.value  || '').trim();
    const vendorRaw = ($id('pv_vendor')?.value || '').trim().toLowerCase();

    if (!amountEth || isNaN(amountEth) || Number(amountEth) <= 0) { 
      showAlert('Enter a valid ETH amount.','warning'); return; 
    }
    if (!memo) { showAlert('Please fill Usage Instructions.','warning'); return; }
    if (!/^0x[a-fA-F0-9]{40}$/.test(vendorRaw)) { 
      showAlert('Invalid vendor wallet.','warning'); return; 
    }

   
    const balWei  = await window.charityContract.methods.getAvailableBalance(ONCHAIN_ID).call();
    const needWei = web3.utils.toWei(String(amountEth), 'ether');
    if (web3.utils.toBN(balWei).lt(web3.utils.toBN(needWei))) {
      showAlert('Insufficient project balance.','danger'); 
      return;
    }

    
    const receipt = await window.charityContract.methods
      .payVendor(ONCHAIN_ID, vendorRaw, needWei, memo, proofURI)
      .send({ from: account });

    const payTxHash = receipt?.transactionHash || '';

   
    const csrf = document.querySelector('meta[name="csrf"]')?.getAttribute('content') || '';
    const resp = await fetch('/BC_Charity/my-hardhat-project/backend/record_expense.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({
        csrf_token: csrf,
        project_id: DB_PROJECT_ID,
        amount_wei: needWei,
        memo: memo,
        proof_uri: proofURI,
        vendor_wallet: vendorRaw,
        pay_tx_hash: payTxHash,
        tx_hash: "", 
        source: 'onchain_vendor_payment'
      })
    });
    const j = await resp.json().catch(()=>({}));
    if (!resp.ok || !j.ok) { 
      
      showAlert(j.error || 'DB record failed','danger'); 
      return; 
    }

    showAlert('✅ Paid on-chain & recorded', 'success');
    $id('pv_amount').value = ''; 
    $id('pv_memo').value   = ''; 
    $id('pv_proof').value  = ''; 
    $id('pv_vendor').value = '';
    await loadProject();
    await loadExpenses(DB_PROJECT_ID);

  } catch (err) {
    const msg = err?.reason || err?.data?.message || err?.message || String(err);
    showAlert(`Pay vendor failed: ${msg}`, 'danger');
    console.error(err);
  }
}


</script>
<script>
  
  window.addEventListener('DOMContentLoaded', () => {
    loadExpenses(<?= (int)$projectId ?>);
    document.getElementById('btnPayVendor')?.addEventListener('click', payVendorOnChain);
  });
</script>

<script>
  const USER_ROLE = '<?= htmlspecialchars($_SESSION['role'] ?? '', ENT_QUOTES) ?>';
  if (USER_ROLE === 'charity') {
    document.getElementById('donateCard')?.remove();
  }
</script>


</body>
</html>