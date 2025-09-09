<?php
// donate_usd.php
declare(strict_types=1);
session_set_cookie_params(['path' => '/']);
session_start();
require __DIR__ . '/db.php';
require __DIR__ . '/paypal_config.php';

if (!isset($_SESSION['user_id'])) { http_response_code(401); echo "Please login first."; exit; }

$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
if ($project_id <= 0) { echo "Invalid project."; exit; }


if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_token'];

$stmt = $pdo->prepare("SELECT id, title FROM projects WHERE id=? LIMIT 1");
$stmt->execute([$project_id]);
$proj = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$proj) { echo "Project not found."; exit; }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <title>Donate (USD) - <?= htmlspecialchars($proj['title']) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <link rel="icon" href="/BC_Charity/my-hardhat-project/frontend/Doc/img/logo2.png" type="image/x-icon">
  <script src="https://www.paypal.com/sdk/js?client-id=<?= rawurlencode($PAYPAL_CLIENT_ID) ?>&currency=USD"></script>

  <style>
    body{font-family:system-ui,Arial,sans-serif;max-width:720px;margin:40px auto;padding:0 16px}
    .card{border:1px solid #ddd;border-radius:12px;padding:20px}
    label{display:block;margin-bottom:6px}
    input{padding:10px;border:1px solid #ccc;border-radius:8px;width:100%;margin-bottom:12px}
    .muted{color:#666}
  </style>
</head>
<body>

  <h2>Donate in USD</h2>
  <div class="card">
    <div class="muted">Project:</div>
    <h3><?= htmlspecialchars($proj['title']) ?></h3>

    <label for="amount">Amount (USD)</label>
    <input id="amount" type="number" min="1" step="0.01"
       value="<?= isset($_GET['amount']) ? htmlspecialchars((string)$_GET['amount'], ENT_QUOTES) : '' ?>"
       placeholder="e.g. 5.00" />

    <div id="paypal-button-container"></div>
    <p id="msg" class="muted"></p>
  </div>

  <script>
  const projectId = <?= (int)$project_id ?>;
  const csrf = "<?= $csrf ?>";
  const msg = document.getElementById('msg');

  if (!window.paypal) {
    msg.textContent = '❌ PayPal SDK not loaded，[=Pls check PAYPAL_CLIENT_ID。';
  }

  function postJSON(url, data) {
    return fetch(url, {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(data)
    }).then(async r => {
      const text = await r.text();
      try { return JSON.parse(text); } catch { throw new Error('Bad JSON: ' + text); }
    });
  }

  if (window.paypal) {
    paypal.Buttons({
      onInit: (data, actions) => {
        const $amt = document.getElementById('amount');
        const enableIfValid = () => {
          const v = parseFloat($amt.value);
          if (Number.isFinite(v) && v > 0) actions.enable(); else actions.disable();
        };
        actions.disable();
        $amt.addEventListener('input', enableIfValid);
        enableIfValid();
      },
      createOrder: () => {
        const amount = (document.getElementById('amount').value || '').trim();
        if (!amount || Number(amount) <= 0) {
          alert('Please enter a valid amount in USD.');
          throw new Error('Invalid amount');
        }
        msg.textContent = 'Creating PayPal order...';
        return postJSON('paypal_create_order.php', { amount, project_id: projectId, csrf_token: csrf })
          .then(res => {
            if (!res.ok || !res.orderID) throw new Error(res.error || 'Create order failed');
            return res.orderID;
          });
      },
      onApprove: (data) => {
        msg.textContent = 'Capturing payment...';
        return postJSON('paypal_capture_order.php', { orderID: data.orderID, project_id: projectId, csrf_token: csrf })
          .then(res => {
            if (!res.ok) throw new Error(res.error || 'Capture failed');
            msg.textContent = `✅ Donation completed, Now you can close this page. Capture ID: ${res.capture_id}`;
          })
          .catch(e => { msg.textContent = '❌ ' + e.message; });
      },
      onError: (err) => { msg.textContent = '❌ PayPal error: ' + err; }
    }).render('#paypal-button-container');
  }
</script>

</body>
</html>
