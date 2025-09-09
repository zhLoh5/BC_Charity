// navbar.js (include this in your HTML via <script src="js/navbar.js"></script>)
document.addEventListener("DOMContentLoaded", () => {
  const userName = localStorage.getItem("user_name") || "Guest";
  const navbar = `
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container-fluid">
      <a class="navbar-brand" href="/frontend/index.html">Charity System</a>
      <div class="d-flex">
        <span class="navbar-text text-white me-3">Hello, ${userName}</span>
        <button class="btn btn-outline-light btn-sm" onclick="logout()">Logout</button>
      </div>
    </div>
  </nav>`;

  document.body.insertAdjacentHTML("afterbegin", navbar);
});

function logout() {
  localStorage.clear();
  alert("You have been logged out.");
  window.location.href = "/BC_Charity/my-hardhat-project/frontend/login.html";
}
