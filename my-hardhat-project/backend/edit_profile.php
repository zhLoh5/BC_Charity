<?php
require 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5" style="max-width: 600px;">
    <h3 class="mb-4 text-center">⚙️ Edit Your Profile</h3>

    <div class="card shadow">
      <div class="card-body">
        <form onsubmit="updateProfile(event)">
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input id="editName" class="form-control" required />
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input id="editEmail" type="email" class="form-control" required />
          </div>
          <div class="mb-3">
            <label class="form-label">MetaMask Address</label>
            <input id="editWallet" class="form-control" required />
          </div>
          <button class="btn btn-primary w-100">Save Changes</button>
        </form>
      </div>
    </div>

    <div class="text-center mt-3">
      <a href="donor_dashboard.php?id=" id="backLink">← Back to Dashboard</a>
    </div>
  </div>

<script>
if (!localStorage.getItem("user_id")) {
  window.location.href = "/frontend/login.html";
}

const id = localStorage.getItem("user_id");
document.getElementById("editName").value = localStorage.getItem("user_name");
document.getElementById("editEmail").value = localStorage.getItem("user_email");
document.getElementById("editWallet").value = localStorage.getItem("wallet_address");
document.getElementById("backLink").href += id;

function updateProfile(e) {
  e.preventDefault();
  fetch('/backend/update_profile.php', {
    method: 'POST',
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      id: id,
      name: document.getElementById("editName").value,
      email: document.getElementById("editEmail").value,
      metamask_address: document.getElementById("editWallet").value
    })
  }).then(res => res.json()).then(d => {
    alert(d.success || d.error);
    
    localStorage.setItem("user_name", document.getElementById("editName").value);
    localStorage.setItem("user_email", document.getElementById("editEmail").value);
    localStorage.setItem("wallet_address", document.getElementById("editWallet").value);
    window.location.href = "donor_dashboard.php?id=" + id;
  });
}
</script>
</body>
</html>
