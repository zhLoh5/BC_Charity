<?php
session_set_cookie_params(['path'=>'/']);
session_start();

function redirect_to_role_dashboard(string $role): void {
  $base = '/BC_Charity/my-hardhat-project/backend/';
  switch ($role) {
    case 'charity': header('Location: '.$base.'charity_dashboard.php'); break;
    case 'donor'  : header('Location: '.$base.'donor_dashboard.php');   break;
    default       : header('Location: /BC_Charity/my-hardhat-project/frontend/login.html'); 
  }
  exit;
}

if (!isset($_SESSION['user_id'])) {
  
  redirect_to_role_dashboard('');
}

$role = $_SESSION['role'] ?? '';
if ($role !== 'admin') {

  redirect_to_role_dashboard($role);
}

$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$csrf = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES);
require 'db.php';
$users = $pdo->query("
  SELECT u.id,u.name,u.email,u.role,u.metamask_address,u.created_at,
         COALESCE(k.status,'pending') AS kyc_status,
         k.updated_at AS kyc_updated_at
  FROM users u
  LEFT JOIN kyc_status k ON k.user_id=u.id
  ORDER BY u.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
$projects = $pdo->query("SELECT p.*,u.name AS charity_name FROM projects p JOIN users u ON p.charity_id=u.id ORDER BY p.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);


$totalUsers = count($users);
$donors     = 0; $charities=0;
foreach($users as $u){ if($u['role']==='donor') $donors++; if($u['role']==='charity') $charities++; }
$activeProj = 0; $inactiveProj=0; $sumEth = 0.0; $sumUsd = 0.0;
foreach($projects as $p){
  $p['is_active'] ? $activeProj++ : $inactiveProj++;
  $sumEth += (float)($p['amount_raised_eth'] ?? 0);
  $sumUsd += (float)($p['amount_raised'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<meta name="csrf" content="<?= htmlspecialchars($csrf, ENT_QUOTES) ?>">
<link rel="icon" href="/BC_Charity/my-hardhat-project/frontend/Doc/img/logo2.png" type="image/x-icon">
<title>Admin Dashboard - Charity System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body{background:#f8f9fa}
  .sticky-th thead th{position:sticky;top:0;background:#fff;z-index:1}
  .mono{font-family:ui-monospace,Menlo,monospace}
  .kpi .card{border-radius:14px}
  .table-sm td,.table-sm th{padding:.45rem .6rem}
  .raised-cell .meta{display:flex;justify-content:space-between;gap:.5rem}
  .raised-cell .progress{height:8px}
  html,body{height:100%;}
  body{
    min-height:100vh;
    display:flex;
    flex-direction:column;
    background:#f8f9fa;
  }
 
  main.app-main{flex:1 0 auto;}

  
  .sticky-th thead th{position:sticky;top:0;background:#fff;z-index:1}
  .mono{font-family:ui-monospace,Menlo,monospace}
  .kpi .card{border-radius:14px}
  .table-sm td,.table-sm th{padding:.45rem .6rem}
  .raised-cell .meta{display:flex;justify-content:space-between;gap:.5rem}
  .raised-cell .progress{height:8px}

  
  .app-navbar .badge{font-weight:600}
  .app-navbar .nav-link{color:#adb5bd}
  .app-navbar .nav-link:hover,.app-navbar .nav-link.active{color:#fff}

  
  footer.app-footer{
    flex-shrink:0;
    background:#212529;
    color:#adb5bd;
  }
  footer.app-footer a{color:#adb5bd;text-decoration:none}
  footer.app-footer a:hover{color:#fff}
  footer.app-footer .brand{color:#fff;font-weight:600}
</style>
</head>
<body class="d-flex flex-column min-vh-100">

<header class="navbar navbar-dark bg-dark app-navbar sticky-top shadow-sm">
  <div class="container d-flex align-items-center justify-content-between">
    <a class="navbar-brand fw-semibold" href="#">DonorLink Admin</a>

    <ul class="navbar-nav flex-row d-none d-md-flex gap-3">
      <li class="nav-item"><a class="nav-link" href="/BC_Charity/my-hardhat-project/frontend/index.html">Home</a></li>
      <li class="nav-item"><a class="nav-link" href="/BC_Charity/my-hardhat-project/frontend/help.html">HelpCenter</a></li>
      <li class="nav-item"><a class="nav-link" href="#" onclick="gotoTab('tabUsers', this)">Users</a></li>
      <li class="nav-item"><a class="nav-link" href="#" onclick="gotoTab('tabProjects', this)">Projects</a></li>
       <li class="nav-item"><a class="nav-link" href="#" onclick="gotoTab('tabDonations', this)">Donations</a></li>
      <li class="nav-item"><a class="nav-link" href="#" onclick="gotoTab('tabInspector', this)">Inspector</a></li>
      <li class="nav-item"><a class="nav-link" href="#" onclick="gotoTab('tabHelp', this)">HelpEdit</a></li>
    </ul>

    <div class="d-flex gap-2 align-items-center">
      <span id="accountBadge"  class="badge text-bg-secondary">Account: -</span>
      <span id="contractBadge" class="badge text-bg-secondary">Contract: -</span>
      <span id="rateBadge"     class="badge text-bg-info">Loading rate…</span>
      <button class="btn btn-outline-light btn-sm" onclick="logout()">Logout</button>
    </div>
  </div>
</header>


  <main class="flex-grow-1">
<div class="container py-4">

  

  
  <div class="row g-3 kpi mb-4">
    <div class="col-6 col-md-3">
      <div class="card"><div class="card-body">
        <div class="text-muted small">Users</div>
        <div class="fs-4 fw-bold"><?=$totalUsers?></div>
        <div class="small text-muted"><?=$charities?> charities · <?=$donors?> donors</div>
      </div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card"><div class="card-body">
        <div class="text-muted small">Projects</div>
        <div class="fs-4 fw-bold"><?=$activeProj+$inactiveProj?></div>
        <div class="small">
          <span class="badge text-bg-success">Active <?=$activeProj?></span>
          <span class="badge text-bg-secondary ms-1">Inactive <?=$inactiveProj?></span>
        </div>
      </div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card"><div class="card-body">
        <div class="text-muted small">Raised (ETH)</div>
        <div class="fs-4 fw-bold"><?=number_format($sumEth,4)?></div>
        <div class="small text-muted">on-chain</div>
      </div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card"><div class="card-body">
        <div class="text-muted small">Raised (USD)</div>
        <div class="fs-4 fw-bold">$<?=number_format($sumUsd,2)?></div>
        <div class="small text-muted">off-chain</div>
      </div></div>
    </div>
  </div>


  <ul class="nav nav-pills mb-3" id="admTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabUsers" type="button">Users</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabProjects" type="button">Projects</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabDonations" type="button">Donations</button></li>

    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabInspector" type="button">Inspector</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabHelp" type="button">HelpEdit</button></li>
  </ul>

  <div class="tab-content">
    
    <div class="tab-pane fade show active" id="tabUsers">
      <div class="card mb-4">
        <div class="card-header bg-primary text-white">Registered Users</div>
        <div class="card-body">
          <div class="row g-2 align-items-end mb-2">
            <div class="col-md-4">
              <label class="form-label">Keyword</label>
              <input id="userQ" class="form-control" placeholder="name / email / wallet">
            </div>
            <div class="col-md-3">
              <label class="form-label">Role</label>
              <select id="userRole" class="form-select">
                <option value="">All</option>
                <option value="donor">Donor</option>
                <option value="charity">Charity</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">KYC</label>
              <select id="userKyc" class="form-select">
                <option value="">All</option>
                <option value="approved">approved</option>
                <option value="pending">pending</option>
                <option value="rejected">rejected</option>
              </select>
            </div>
            <div class="col-md-2">
              <button class="btn btn-outline-primary" onclick="filterUsers()">Search</button>
              <button class="btn btn-outline-secondary" onclick="exportCSV('usersTable','users.csv')">Export CSV</button>
            </div>
          </div>
          <div class="table-responsive sticky-th">
            <table class="table table-striped table-sm" id="usersTable">
              <thead class="table-light">
              <tr>
                <th onclick="sortTable('usersTable',0,true)">ID</th>
                <th onclick="sortTable('usersTable',1)">Name</th>
                <th onclick="sortTable('usersTable',2)">Email</th>
                <th onclick="sortTable('usersTable',3)">Role</th>
                <th>Wallet</th>
                <th onclick="sortTable('usersTable',5)">Created</th>
                <th>KYC</th>
                <th>Action</th>
              </tr>
              </thead>
              <tbody id="usersTBody">
              <?php foreach ($users as $u):
                $kyc = $u['kyc_status'] ?? 'pending';
                $badge = $kyc==='approved' ? 'success' : ($kyc==='rejected' ? 'danger' : 'secondary');
              ?>
              <tr data-uid="<?=$u['id']?>" data-role="<?=$u['role']?>" data-kyc="<?=$kyc?>">
                <td><?=$u['id']?></td>
                <td><?=htmlspecialchars($u['name'])?></td>
                <td><?=htmlspecialchars($u['email'])?></td>
                <td><?=$u['role']?></td>
                <td class="mono"><?=htmlspecialchars($u['metamask_address'] ?? '-')?></td>
                <td><?=$u['created_at']?></td>

                
                <td class="kycCell"><span class="badge text-bg-<?=$badge?>"><?= $kyc ?></span></td>

                
                <td class="actCell">
                  <div class="btn-group btn-group-sm" role="group" aria-label="kyc actions">
                    <?php if (in_array($u['role'], ['charity','donor'], true)): ?>
                      <button class="btn btn-outline-success" onclick="setKyc(<?=$u['id']?>,'approved',this)">Approve</button>
                      <button class="btn btn-outline-danger"  onclick="setKyc(<?=$u['id']?>,'rejected',this)">Reject</button>
                      <button class="btn btn-outline-secondary" onclick="setKyc(<?=$u['id']?>,'pending',this)">Reset</button>
                    <?php else: ?>
                      <button class="btn btn-outline-secondary" disabled>n/a</button>
                    <?php endif; ?>
                    <button class="btn btn-outline-secondary" onclick="copy(this)">Copy wallet</button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="tab-pane fade" id="tabProjects">
      <div class="card mb-4">
        <div class="card-header bg-success text-white">Project Listings</div>
        <div class="card-body">
          <div class="row g-2 align-items-end mb-2">
            <div class="col-md-4">
              <label class="form-label">Keyword</label>
              <input id="projQ" class="form-control" placeholder="title / charity">
            </div>
            <div class="col-md-3">
              <label class="form-label">Status</label>
              <select id="projStatus" class="form-select">
                <option value="">All</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Category</label>
              <select id="projCategory" class="form-select">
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
            <div class="col-md-2 text-md-end">
              <button class="btn btn-outline-primary w-100" onclick="filterProjects()">Search</button>
              <button class="btn btn-outline-secondary w-100 mt-2" onclick="exportCSV('projectsTable','projects.csv')">Export CSV</button>
            </div>
          </div>

          <div class="table-responsive sticky-th">
            <table class="table table-bordered table-sm align-middle" id="projectsTable">
              <thead class="table-light">
              <tr>
                <th onclick="sortTable('projectsTable',0,true)">ID</th>
                <th onclick="sortTable('projectsTable',1)">Title</th>
                <th onclick="sortTable('projectsTable',2)">Category</th>
                <th onclick="sortTable('projectsTable',2)">Charity</th>
                <th onclick="sortTable('projectsTable',3,true)">Goal (ETH)</th>
                <th onclick="sortTable('projectsTable',4,true)" style="min-width:240px;">Raised (ETH)</th>
                <th onclick="sortTable('projectsTable',5,true)">Raised (USD)</th>
                <th>Available (ETH)</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>

              <tbody id="projectsTBody">
              <?php foreach ($projects as $p): 
                $goal   = (float)($p['goal_amount'] ?? 0);
                $raised = (float)($p['amount_raised_eth'] ?? 0);
                $usd    = (float)($p['amount_raised'] ?? 0);  
                $pct    = $goal > 0 ? min(100, (int)round($raised / max($goal, 1e-18) * 100)) : 0;
                $barClass = $pct >= 100 ? 'bg-success' : ($pct >= 66 ? 'bg-info' : ($pct >= 33 ? 'bg-warning' : 'bg-secondary'));
              ?>
              <tr data-id="<?= $p['id'] ?>" data-active="<?= (int)$p['is_active'] ?>" data-contract="<?= (int)$p['contract_id'] ?>">
                <td><?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['title']) ?></td>
                <td><span class="badge text-bg-light"><?= htmlspecialchars($p['category'] ?? 'Other') ?></span></td>
                <td><?= htmlspecialchars($p['charity_name']) ?></td>
                <td><?= number_format($goal, 2) ?></td>

                <td class="raised-cell" title="<?= number_format($raised,4) ?> / <?= number_format($goal,2) ?> ETH">
                  <div class="meta small text-muted mb-1">
                    <span><?= number_format($raised, 4) ?> ETH</span>
                    <span><?= $pct ?>%</span>
                  </div>
                  <div class="progress"><div class="progress-bar <?= $barClass ?>" style="width: <?= $pct ?>%"></div></div>
                </td>

                <td class="text-end">$<?= number_format($usd, 2) ?></td>

                <td class="availCell mono"><span class="text-muted">loading…</span></td>

                <td class="statusCell">
                  <?= $p['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?>
                </td>
                <td>
                  <button class="btn btn-sm btn-outline-<?= $p['is_active'] ? 'danger' : 'success' ?>"
                          onclick="toggleProjectFast(this, <?= $p['id'] ?>, <?= (int)$p['is_active'] ?>)">
                    <?= $p['is_active'] ? 'Deactivate' : 'Activate' ?>
                  </button>
                  <a class="btn btn-sm btn-outline-info"
                    href="/BC_Charity/my-hardhat-project/backend/project_detail.php?id=<?= $p['id'] ?>&from=admin">
                    Details
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

           <div class="tab-pane fade" id="tabDonations">
  <div class="card mb-4">
    <div class="card-header bg-warning text-light d-flex justify-content-between align-items-center">
      <span>Donations</span>
      <div class="d-flex gap-2">
        <input id="donQ" class="form-control form-control-sm" placeholder="project/donor/email/">
        <select id="donMethod" class="form-select form-select-sm" style="max-width:130px">
          <option value="">All methods</option>
          <option value="ETH">ETH</option>
          <option value="USD">USD</option>
        </select>
        <select id="donStatus" class="form-select form-select-sm" style="max-width:170px">
          <option value="">All status</option>
          <option value="COMPLETED">COMPLETED</option>
          <option value="PENDING_REVIEW">PENDING_REVIEW</option>
          <option value="REJECTED">REJECTED</option>
        </select>
        <button class="btn btn-sm btn-outline-dark" onclick="loadDonationsAdmin(1)">Search</button>
        <button class="btn btn-sm btn-outline-secondary" onclick="exportCSV('donationsTable','donations.csv')">Export CSV</button>
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive sticky-th">
        <table class="table table-striped table-sm align-middle" id="donationsTable">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Project</th>
              <th>Donor</th>
              <th>Method</th>
              <th class="text-end">Amount</th>
              <th>Tx Hash</th>
              <th>Status</th>
              <th>Created</th>
              <th>AML Risk</th>
              <th>Reason</th>
              <th>AML Time</th>
            </tr>
          </thead>
          <tbody id="donationsTBody"><tr><td colspan="11">Loading…</td></tr></tbody>
        </table>
      </div>

      <div class="d-flex justify-content-between align-items-center mt-2">
        <div id="donationsMeta" class="small text-muted"></div>
        <div class="btn-group btn-group-sm" role="group" id="donationsPager"></div>
      </div>
    </div>
  </div>
</div>
     




    <div class="tab-pane fade" id="tabInspector">
      <div class="card" id="onchainInspector">
        <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
          <span>🔎 On-chain Inspector</span>
          <div>
            <button class="btn btn-sm btn-light" id="btnInspect">Refresh</button>
            <span class="ms-2 small mono" id="inspectMeta"></span>
          </div>
        </div>
        <div class="card-body">
          <div class="mb-2 small">
            <strong>Contract:</strong> <span id="inspectContract" class="mono"></span> ·
            <strong>Balance:</strong> <span id="inspectBalance"></span> ETH ·
            <strong>Projects:</strong> <span id="inspectCount"></span>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
              <thead class="table-light">
                <tr>
                  <th>ID</th>
                  <th>Owner</th>
                  <th>Goal</th>
                  <th>Raised</th>
                  <th>Available</th>
                  <th>Active</th>
                  <th>Note</th>
                </tr>
              </thead>
              <tbody id="inspectRows"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

  <div class="tab-pane fade" id="tabHelp">
  <div class="card">
    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
      <span>Help Center</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-lg-5">
          <div class="mb-2">
            <label class="form-label">Search</label>
            <input id="helpQ" class="form-control" placeholder="title/keywords/content">
          </div>
          <div class="mb-2">
            <label class="form-label">Category</label>
            <select id="helpCat" class="form-select">
              <option value="">All</option>
              <option value="getting-started">getting-started</option>
              <option value="roles">roles</option>
              <option value="projects">projects</option>
              <option value="wallet">wallet</option>
              <option value="comments">comments</option>
              <option value="security">security</option>
              <option value="troubleshoot">troubleshoot</option>
              <option value="admin">admin</option>
              <option value="contact">contact</option>
            </select>
          </div>
          <div class="mb-3 d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="loadHelps()">Search</button>
            <button class="btn btn-outline-success" onclick="newHelp()">+ New</button>
          </div>
          <div class="table-responsive" style="max-height:420px;overflow:auto">
            <table class="table table-sm table-hover align-middle">
              <thead class="table-light">
                <tr><th>Title</th><th>Category</th><th>Status</th><th>Updated</th><th></th></tr>
              </thead>
              <tbody id="helpRows"><tr><td colspan="5">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>

        <div class="col-lg-7">
          <form id="helpForm" class="vstack gap-2" onsubmit="return saveHelp(event)">
            <input type="hidden" id="helpId">
            <div class="row g-2">
              <div class="col-md-7">
                <label class="form-label">Title</label>
                <input id="helpTitle" class="form-control" maxlength="200" required>
              </div>
              <div class="col-md-5">
                <label class="form-label">Slug</label>
                <input id="helpSlug" class="form-control" maxlength="200" placeholder="unique-url-slug" required>
              </div>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label">Category</label>
                <select id="helpCategory" class="form-select" required>
                  <option value="getting-started">getting-started</option>
                  <option value="roles">roles</option>
                  <option value="projects">projects</option>
                  <option value="wallet">wallet</option>
                  <option value="comments">comments</option>
                  <option value="security">security</option>
                  <option value="troubleshoot">troubleshoot</option>
                  <option value="admin">admin</option>
                  <option value="contact">contact</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Keywords</label>
                <input id="helpKeywords" class="form-control" placeholder="comma, separated, words">
              </div>
            </div>
            <div>
              <label class="form-label">Content</label>
              <textarea id="helpContent" class="form-control" rows="10" placeholder="" required></textarea>
            </div>
            <div class="d-flex align-items-center gap-2">
              <select id="helpStatus" class="form-select" style="max-width:180px">
                <option value="draft">draft</option>
                <option value="published">published</option>
              </select>
              <button class="btn btn-primary">Save</button>
              <button type="button" class="btn btn-outline-secondary" onclick="resetHelp()">Reset</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>


  </div> 
</div>
</main>

<footer class="app-footer mt-auto py-4">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
    <div class="brand">DonorLink</div>

    <ul class="nav small">
      <li class="nav-item"><a class="nav-link" href="/BC_Charity/my-hardhat-project/frontend/index.html">Home</a></li>
      <li class="nav-item"><a class="nav-link" href="/BC_Charity/my-hardhat-project/frontend/help.html">HelpCenter</a></li>
      <li class="nav-item"><a class="nav-link px-2" href="#" onclick="gotoTab('tabUsers', this)">Users</a></li>
      <li class="nav-item"><a class="nav-link px-2" href="#" onclick="gotoTab('tabProjects', this)">Projects</a></li>
      <li class="nav-item"><a class="nav-link" href="#" onclick="gotoTab('tabDonations', this)">Donations</a></li>
      <li class="nav-item"><a class="nav-link px-2" href="#" onclick="gotoTab('tabInspector', this)">Inspector</a></li>
      <li class="nav-item"><a class="nav-link" href="#" onclick="gotoTab('tabHelp', this)">HelpEdit</a></li>
    </ul>

    <div class="small">&copy; 2025 DonorLink · donorlink@gmail.com</div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
<script src="/BC_Charity/my-hardhat-project/frontend/abi/abi.js?v=<?=time()?>"></script>
<script src="/BC_Charity/my-hardhat-project/frontend/js/web3.js?v=<?=time()?>"></script>
<script>
const API='/BC_Charity/my-hardhat-project/backend';


window.addEventListener('DOMContentLoaded', async()=>{
  try{
    await connectWallet();
    const a=(window.accounts?.[0]||''); const c=(window.contractAddress||'-');
    const acc=document.getElementById('accountBadge'); const con=document.getElementById('contractBadge');
    acc.textContent='Account: '+(a?a.slice(0,10)+'…':'-'); con.textContent='Contract: '+String(c).slice(0,10)+'…';
    acc.classList.add('text-bg-success');

    refreshRate(); setInterval(refreshRate, 5*60*1000);
  }catch(e){console.warn(e);}
});


async function refreshRate(){
  const el=document.getElementById('rateBadge'); if(!el) return;
  try{
    const r=await fetch(`${API}/get_rate.php`,{cache:'no-store'}); const j=await r.json().catch(()=>({}));
    if(r.ok && j.ok && j.rate_usd_per_eth){
      const v=Number(j.rate_usd_per_eth).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
      el.textContent=`Rate: $${v}/ETH`; el.classList.remove('text-bg-secondary'); el.classList.add('text-bg-info');
    }else{ el.textContent='Rate unavailable'; el.classList.add('text-bg-secondary'); }
  }catch{ el.textContent='Rate unavailable'; el.classList.add('text-bg-secondary'); }
}


async function fillAvailableForProjects(){
  try{
    await connectWallet();
    const w3 = window.appWeb3;
    const c  = window.charityContract;

    
    const trs = document.querySelectorAll('#projectsTBody tr[data-contract]');
    for (const tr of trs){
      const contractId = Number(tr.dataset.contract||0);
      const cell = tr.querySelector('.availCell');
      if (!contractId || !cell) continue;
      try{
        const wei = await c.methods.getAvailableBalance(contractId).call();
        const eth = w3.utils.fromWei(wei,'ether');
        cell.textContent = Number(eth).toFixed(4);
      }catch(e){
        console.warn('getAvailableBalance fail', contractId, e);
        cell.textContent = '-';
      }
    }
  }catch(e){
    console.warn('fillAvailableForProjects error', e);
  }
}


window.addEventListener('DOMContentLoaded', async()=>{
  try{
    await connectWallet();
    
    refreshRate();
    setInterval(refreshRate, 5*60*1000);

    
    fillAvailableForProjects();
  }catch(e){ console.warn(e); }
});



function filterProjects(){
  const q   = (document.getElementById('projQ').value || '').toLowerCase();
  const st  = document.getElementById('projStatus').value;
  const cat = document.getElementById('projCategory').value;   

  document.querySelectorAll('#projectsTBody tr').forEach(tr=>{
    
    const title = tr.children[1]?.innerText || '';
    const cate  = tr.children[2]?.innerText || '';
    const chari = tr.children[3]?.innerText || '';
    const text  = (title + ' ' + cate + ' ' + chari).toLowerCase();

    let ok = text.includes(q);
    if (st !== '')  ok = ok && (tr.dataset.active === st);
    if (cat !== '') ok = ok && (cate === cat);   

    tr.style.display = ok ? '' : 'none';
  });
}
function sortTable(id,col,numeric=false){
  const tb=document.querySelector(`#${id} tbody`);
  const rows=[...tb.querySelectorAll('tr')];
  const dir=tb.getAttribute('data-sortdir')==='asc'?'desc':'asc';
  rows.sort((a,b)=>{
    const A=a.children[col].innerText.trim(); const B=b.children[col].innerText.trim();
    if(numeric){ return (dir==='asc'?1:-1)*(parseFloat(A.replace(/[^0-9.\-]/g,'')) - parseFloat(B.replace(/[^0-9.\-]/g,''))); }
    return (dir==='asc'?1:-1)*A.localeCompare(B);
  });
  tb.innerHTML=''; rows.forEach(r=>tb.appendChild(r)); tb.setAttribute('data-sortdir',dir);
}
async function toggleProjectFast(btn,id,isActive){
  const now = +(!isActive);
  btn.disabled=true;
  try{
    const r=await fetch('toggle_project.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({project_id:id,is_active:now})});
    const j=await r.json(); if(!r.ok||j.error) throw new Error(j.error||'toggle failed');
    
    const tr=btn.closest('tr'); tr.dataset.active=String(now);
    const st=tr.querySelector('.statusCell');
    st.innerHTML = now?'<span class="badge bg-success">Active</span>':'<span class="badge bg-secondary">Inactive</span>';
    btn.className='btn btn-sm btn-outline-'+(now?'danger':'success');
    btn.textContent = now?'Deactivate':'Activate';
  }catch(e){ alert(e.message||e); }
  finally{ btn.disabled=false; }
}




(function () {
  if (window.__inspectorInit) return; 
  window.__inspectorInit = true;

  const API = '/BC_Charity/my-hardhat-project/backend';
  const fmt = (x, d = 4) =>
    Number(x).toLocaleString(undefined, { minimumFractionDigits: d, maximumFractionDigits: d });

  async function refreshInspector() {
    try {
      await connectWallet();

      const w3 = window.appWeb3;
      const c  = window.charityContract;

      const addr = window.contractAddress || c?.options?.address || '';
      document.getElementById('inspectContract').textContent = addr;

      const balWei = await w3.eth.getBalance(addr);
      document.getElementById('inspectBalance').textContent =
        fmt(w3.utils.fromWei(balWei, 'ether'), 4);

      const n = Number(await c.methods.projectCount().call());
      document.getElementById('inspectCount').textContent = n;

      const tb = document.getElementById('inspectRows');
      const rows = [];

      for (let i = 1; i <= n; i++) {
        const core     = await c.methods.getProjectCore(i).call();
        const availWei = await c.methods.getAvailableBalance(i).call();

        const goalE   = w3.utils.fromWei(core.goalAmount,   'ether');
        const raisedE = w3.utils.fromWei(core.amountRaised, 'ether');
        const availE  = w3.utils.fromWei(availWei,          'ether');
        const hasFunds = w3.utils.toBN(availWei).gt(w3.utils.toBN(0));
        let noteHTML='';
        
            if (!core.isActive) {
              noteHTML = '<span class="badge bg-dark">contract closed</span>';
            } else if (hasFunds) {
              noteHTML = '<span class="badge bg-warning text-dark">has funds</span>';
            } else {
              
              noteHTML = '<span class="badge bg-secondary">empty</span>';
            }

        rows.push(`
          <tr>
            <td>${i}</td>
            <td class="mono">${core.owner}</td>
            <td>${fmt(goalE, 2)}</td>
            <td>${fmt(raisedE, 4)}</td>
            <td>${fmt(availE, 4)}</td>
            <td>${core.isActive ? '✅' : '❌'}</td>
            <td>${noteHTML}</td>
          </tr>
        `);
      }

      tb.innerHTML = rows.join('');
      document.getElementById('inspectMeta').textContent =
        'Updated: ' + new Date().toLocaleTimeString();

    } catch (e) {
      console.error(e);
      alert('Inspector error: ' + (e?.message || e));
    }
  }

  document.getElementById('btnInspect')?.addEventListener('click', refreshInspector);
  setTimeout(() => { refreshInspector(); }, 0);
  fillAvailableForProjects();
})();



function exportCSV(tableId, filename){
  const table = document.getElementById(tableId);
  if (!table) return;

  
  let header = [...table.querySelectorAll('thead th')].map(th => th.innerText.trim());
  if (tableId === 'projectsTable') header = header.slice(0, -1); 

  const bodyRows = [...table.querySelectorAll('tbody tr')].filter(tr => tr.style.display !== 'none');
  const rows = [header];

    if (tableId === 'projectsTable') {
    bodyRows.forEach(tr => {
      const td = tr.children;

      const id       = (td[0]?.innerText || '').trim();
      const title    = (td[1]?.innerText || '').trim();
      const category = (td[2]?.innerText || '').trim();          
      const charity  = (td[3]?.innerText || '').trim();
      const goal     = (td[4]?.innerText || '').trim();

      
      const small    = td[5]?.querySelector('.meta')?.innerText || td[5]?.innerText || '';
      const m        = small.match(/([\d.,]+)\s*ETH/i);
      const raisedE  = m ? (m[1] + ' ETH') : small.replace(/\s+/g,' ').trim();
      const raisedU  = (td[6]?.innerText || '').trim();
      const avail = (td[7]?.innerText || '').trim();   
      const psRaw = (td[8]?.innerText || '').trim();   
      const pStatus  = /✅|Active|✔/i.test(psRaw) ? 'Active' : 'Inactive';

      rows.push([id, title, category, charity, goal, raisedE, raisedU, avail, pStatus]);

    });
  } else {
      
    bodyRows.forEach(tr => {
      const tds = [...tr.children];
      rows.push(tds.map(td => (td.innerText || '').replace(/\s+/g,' ').trim()));
    });
  }

  
  const csv = '\uFEFF' + rows.map(r => r.map(s => {
    s = String(s ?? '');
    return /[",\n]/.test(s) ? '"' + s.replace(/"/g,'""') + '"' : s;
  }).join(',')).join('\n');

  const blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href = url; a.download = filename || 'export.csv'; a.click();
  URL.revokeObjectURL(url);
}

  function gotoTab(tabId, linkEl){
    const trigger = document.querySelector(`[data-bs-target="#${tabId}"]`);
    if (trigger) {
      new bootstrap.Tab(trigger).show();
      
      document.querySelectorAll('.app-navbar .nav-link, footer.app-footer .nav-link')
        .forEach(a => a.classList.remove('active'));
      if (linkEl) {
       
        const text = linkEl.innerText.trim().toLowerCase();
        document.querySelectorAll('.nav-link').forEach(a => {
          if (a.innerText.trim().toLowerCase() === text) a.classList.add('active');
        });
      }
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

async function loadHelps(page=1){
  const q   = (document.getElementById('helpQ').value||'').trim();
  const cat = (document.getElementById('helpCat').value||'').trim();
  const url = new URL(`${API}/help_list.php`, location.origin);
  if(q)   url.searchParams.set('q', q);
  if(cat) url.searchParams.set('category', cat);
  url.searchParams.set('status','');  
  url.searchParams.set('page', page);
  url.searchParams.set('page_size','50');

  const res = await fetch(url, {cache:'no-store'});
  const j   = await res.json().catch(()=>({}));
  const tb  = document.getElementById('helpRows');
  if(!res.ok || !j.ok){ tb.innerHTML='<tr><td colspan="5">Load failed</td></tr>'; return; }

  tb.innerHTML = (j.data||[]).map(r=>`
    <tr>
      <td>${escapeHtml(r.title)}</td>
      <td><span class="badge text-bg-light">${escapeHtml(r.category)}</span></td>
      <td>${r.status==='published'?'<span class="badge text-bg-success">published</span>':'<span class="badge text-bg-secondary">draft</span>'}</td>
      <td class="small text-muted">${r.updated_at}</td>
      <td><button class="btn btn-sm btn-outline-primary" onclick='editHelp(${r.id})'>Edit</button></td>
    </tr>
  `).join('') || '<tr><td colspan="5">No data</td></tr>';
}
function escapeHtml(s){return (s||'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));}

function newHelp(){
  document.getElementById('helpId').value='';
  document.getElementById('helpTitle').value='';
  document.getElementById('helpSlug').value='';
  document.getElementById('helpCategory').value='getting-started';
  document.getElementById('helpKeywords').value='';
  document.getElementById('helpContent').value='';
  document.getElementById('helpStatus').value='draft';
}
function resetHelp(){ newHelp(); }

async function editHelp(id){
  const res = await fetch(`${API}/help_get.php?id=${id}`, {cache:'no-store'});
  const j = await res.json().catch(()=>({}));
  if(!res.ok || !j.ok){ alert(j.error||'Load failed'); return; }
  const r = j.data;
  document.getElementById('helpId').value = r.id;
  document.getElementById('helpTitle').value = r.title||'';
  document.getElementById('helpSlug').value = r.slug||'';
  document.getElementById('helpCategory').value = r.category||'getting-started';
  document.getElementById('helpKeywords').value = r.keywords||'';
  document.getElementById('helpContent').value = r.content_html||'';
  document.getElementById('helpStatus').value = r.status||'draft';
}

async function saveHelp(e){
  e.preventDefault();

  const csrf =
    document.querySelector('meta[name="csrf"]')?.getAttribute('content') || '';

  const payload = {
    id: Number(document.getElementById('helpId').value||0),
    title: (document.getElementById('helpTitle').value||'').trim(),
    slug: (document.getElementById('helpSlug').value||'').trim(),
    category: document.getElementById('helpCategory').value,
    keywords: (document.getElementById('helpKeywords').value||'').trim(),
    content_html: document.getElementById('helpContent').value,
    status: document.getElementById('helpStatus').value,
    csrf_token: csrf
  };

  if(!payload.title || !payload.slug){ alert('Title/Slug is required'); return false; }

  const res = await fetch(`${API}/help_save.php`, {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify(payload)
  });
  const j = await res.json().catch(()=>({}));
  if(!res.ok || !j.ok){ alert(j.error||'Save failed'); return false; }

  alert('Saved!');
  loadHelps();
  if(!payload.id) newHelp();
  return false;
}



document.querySelector('[data-bs-target="#tabHelp"]')?.addEventListener('shown.bs.tab', ()=>loadHelps());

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
</script>

<script>
const CSRF_TOKEN = "<?= $csrf ?>";

function kycBadgeHtml(status){
  const map = { approved:'success', rejected:'danger', pending:'secondary' };
  const cls = map[status] || 'secondary';
  return `<span class="badge text-bg-${cls}">${status}</span>`;
}

async function setKyc(userId, status, btn){
  try{
    btn && (btn.disabled = true);
    const res = await fetch('/BC_Charity/my-hardhat-project/backend/admin_update_kyc.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ user_id: userId, status, csrf_token: CSRF_TOKEN })
    });
    const j = await res.json().catch(()=>({}));
    if(!res.ok || !j.ok) throw new Error(j.error || 'Update failed');

    const tr = document.querySelector(`#usersTable tr[data-uid="${userId}"]`);
    if (tr){
      tr.dataset.kyc = status;
      const cell = tr.querySelector('.kycCell');
      if (cell) cell.innerHTML = kycBadgeHtml(status);
    }
    alert('KYC updated: ' + status);
  }catch(e){
    alert(e.message || e);
  }finally{
    btn && (btn.disabled = false);
  }
}

function filterUsers(){
  const q=(document.getElementById('userQ').value||'').toLowerCase();
  const role=document.getElementById('userRole').value;
  const kyc=(document.getElementById('userKyc')?.value||'').toLowerCase();

  document.querySelectorAll('#usersTBody tr').forEach(tr=>{
    const t=[...tr.children].map(td=>td.innerText.toLowerCase()).join(' ');
    const roleOK = !role || (tr.children[3].innerText===role);
    const kycOK  = !kyc  || (tr.dataset.kyc===kyc);
    const hit = t.includes(q) && roleOK && kycOK;
    tr.style.display = hit ? '' : 'none';
  });
}
</script>
<script>
function riskBadge(risk){
  const m = String(risk||'').toLowerCase();
  if (m === 'high')   return '<span class="badge text-bg-danger">high</span>';
  if (m === 'medium') return '<span class="badge text-bg-warning text-dark">medium</span>';
  if (m === 'low')    return '<span class="badge text-bg-success">low</span>';
  return '<span class="badge text-bg-secondary">-</span>';
}
function mono(s){ return `<span class="mono">${s||''}</span>`; }
function shortHash(h){ return h ? (h.slice(0,10)+'…'+h.slice(-6)) : '-'; }

async function loadDonationsAdmin(page=1){
  const API = '/BC_Charity/my-hardhat-project/backend';
  const q   = (document.getElementById('donQ').value||'').trim();
  const m   = (document.getElementById('donMethod').value||'').trim();
  const s   = (document.getElementById('donStatus').value||'').trim();

  const url = new URL(`${API}/get_admin_donations.php`, location.origin);
  if (q) url.searchParams.set('q', q);
  if (m) url.searchParams.set('method', m);
  if (s) url.searchParams.set('status', s);
  url.searchParams.set('page', page);
  url.searchParams.set('page_size', '50');

  const tb   = document.getElementById('donationsTBody');
  const meta = document.getElementById('donationsMeta');
  const pager= document.getElementById('donationsPager');
  tb.innerHTML = '<tr><td colspan="11">Loading…</td></tr>';
  meta.textContent = ''; pager.innerHTML='';

  try{
    const r = await fetch(url, { cache:'no-store' });
    const j = await r.json().catch(()=>({}));
    if (!r.ok || !j.ok) throw new Error(j.error || 'Load failed');

    const list = j.data || [];
    if (!list.length) {
      tb.innerHTML = '<tr><td colspan="11">No data</td></tr>';
    } else {
      tb.innerHTML = list.map((d, idx) => {
        const amt = d.method === 'ETH'
          ? `${Number(d.amount_eth||0).toFixed(6)} ETH`
          : `$${Number(d.amount_usd||0).toFixed(2)}`;

        const risk = riskBadge(d.risk_level);
        const rsn  = d.aml_reason ? d.aml_reason.replace(/_/g,' ') : '-';

        return `
          <tr>
            <td>${d.id}</td>
            <td>${escapeHtml(d.project_title||'')} (#${d.project_id})</td>
            <td>${escapeHtml(d.donor_name||'User')}<div class="small text-muted">${escapeHtml(d.donor_email||'')}</div></td>
            <td>${d.method}</td>
            <td class="text-end">${amt}</td>
            <td>${d.tx_hash ? mono(shortHash(d.tx_hash)) : '-'}</td>
            <td>${escapeHtml(d.status||'-')}</td>
            <td class="small text-muted">${d.created_at||''}</td>
            <td>${risk}</td>
            <td>${escapeHtml(rsn)}</td>
            <td class="small text-muted">${d.aml_at||'-'}</td>
          </tr>
        `;
      }).join('');
    }

    const total = Number(j.total||0);
    const page  = Number(j.page||1);
    const size  = Number(j.page_size||50);
    const pages = Math.max(1, Math.ceil(total/size));
    meta.textContent = `Total: ${total} · Page ${page}/${pages}`;

    let html = '';
    const prevDis = page<=1 ? 'disabled' : '';
    const nextDis = page>=pages ? 'disabled' : '';
    html += `<button class="btn btn-outline-secondary ${prevDis}" onclick="loadDonationsAdmin(${page-1})">&laquo;</button>`;
    html += `<button class="btn btn-outline-secondary disabled"> ${page} / ${pages} </button>`;
    html += `<button class="btn btn-outline-secondary ${nextDis}" onclick="loadDonationsAdmin(${page+1})">&raquo;</button>`;
    pager.innerHTML = html;

  } catch(e){
    tb.innerHTML = `<tr><td colspan="11">Error: ${escapeHtml(e.message||String(e))}</td></tr>`;
  }
}

document.querySelector('[data-bs-target="#tabDonations"]')
  ?.addEventListener('shown.bs.tab', () => loadDonationsAdmin(1));
</script>

</body>
</html>
