# 🪙 DonorLink – A Transparent Charity Donation System Using Blockchain

## 📌 Project Overview
DonorLink is a **Final Year Project (FYP)** developed at Universiti Tunku Abdul Rahman (UTAR).  
It is a **transparent charity donation platform** that leverages **blockchain technology (Ethereum + Smart Contracts)** to ensure **end-to-end traceability** and **trust in fund utilization**.

Charities can create fundraising projects, donors can donate using **ETH (on-chain)** or **USD (off-chain, via PayPal)**, and all transactions are recorded for transparency.  

---

## 🚀 Features
- **Multi-role Access**
  - 👤 Donor – browse projects, make donations (ETH/USD), track history  
  - 🏢 Charity – register, create fundraising projects, pay vendors on-chain  
  - 🛡️ Admin – manage users, approve KYC, oversee transparency portal  
- **Blockchain Integration**
  - Smart contract (`Charity.sol`) for project creation, donations, and vendor payments  
  - MetaMask + Web3.js integration for secure on-chain interactions  
- **Transparency**
  - Public Transparency Portal: browse projects, donations, and expenses  
  - On-chain + off-chain hybrid model (ETH fully traceable, USD database-backed)  
- **Security & Compliance**
  - KYC (Know Your Customer) verification for donors/charities  
  - AML (Anti-Money Laundering) risk checks (e.g., high-value donations flagged)  
  - CSRF protection & role-based session management  

---

## 🛠️ Tech Stack
- **Frontend:** HTML5, CSS3, Bootstrap, JavaScript  
- **Backend:** PHP 8.2, MySQL (MariaDB)  
- **Blockchain:** Solidity (Smart Contracts), Ganache (Local Blockchain), MetaMask, Web3.js  
- **Tools:** Hardhat, Node.js, XAMPP  

---

## 📂 Project Structure
