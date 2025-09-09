window.web3 = window.web3 || undefined;
window.accounts = window.accounts || [];
window.charityContract = window.charityContract || undefined;
window.appWeb3 = window.appWeb3 || null;

window.contractAddress = window.contractAddress || "0xEcD13C3968c78A63eF9c1adF44f053CFA9Ac30A1";


function getExplorerBase(chainIdHexOrNum) {
  const id = String(chainIdHexOrNum).startsWith('0x')
    ? parseInt(chainIdHexOrNum, 16)
    : Number(chainIdHexOrNum);
  if (id === 1) return 'https://etherscan.io';
  if (id === 11155111 || id === 0xaa36a7) return 'https://sepolia.etherscan.io';
  return ''; 
}
function isAddress(a){ return /^0x[a-fA-F0-9]{40}$/.test(a||''); }
function isTxHash(h){ return /^0x[a-fA-F0-9]{64}$/.test(h||''); }


window.EXPECTED_CHAIN_ID = window.EXPECTED_CHAIN_ID ?? 1337; 

async function connectWallet() {
  if (!window.ethereum) {
    alert("Please install MetaMask");
    throw new Error("No Ethereum provider");
  }
  if (!window.appWeb3) window.appWeb3 = new Web3(window.ethereum);
  const w3 = window.appWeb3;

  const accs = await window.ethereum.request({ method: "eth_requestAccounts" });
  window.accounts = accs;

  const ABI = window.charityABI || window.contractABI || window.ABI;
  const ADDRESS = window.contractAddress || (typeof CONTRACT_ADDRESS !== 'undefined' ? CONTRACT_ADDRESS : undefined);
  if (!Array.isArray(ABI) || !ABI.length) throw new Error("ABI not loaded");
  if (!ADDRESS || !/^0x[a-fA-F0-9]{40}$/.test(ADDRESS)) throw new Error("Bad contract address");

  if (!window.charityContract) {
    window.charityContract = new w3.eth.Contract(ABI, ADDRESS);
  }

  const code    = await w3.eth.getCode(window.charityContract.options.address);
  const chainId = await w3.eth.getChainId();


  if (typeof window.EXPECTED_CHAIN_ID === 'number' && chainId !== window.EXPECTED_CHAIN_ID) {
    throw new Error(`Wrong network: got ${chainId}, expected ${window.EXPECTED_CHAIN_ID}`);
  }

  console.log('✅ account:', accs[0], 'chainId:', chainId, 'contract:', window.charityContract.options.address, 'bytecodeLen:', code?.length);
  if (code === '0x') throw new Error(`No bytecode at ${window.charityContract.options.address}. Wrong network or address.`);

  
  if (!window.__walletEventsBound) {
    window.ethereum.on?.('accountsChanged', () => {
      window.accounts = [];
      window.appWeb3 = null;
      window.charityContract = undefined;
      console.warn('[wallet] accountsChanged → reset web3/contract cache');
    });
    window.ethereum.on?.('chainChanged', () => {
      window.accounts = [];
      window.appWeb3 = null;
      window.charityContract = undefined;
      console.warn('[wallet] chainChanged → reset web3/contract cache');
     
    });
    window.__walletEventsBound = true;
  }

  return { account: accs[0], contract: window.charityContract, web3: w3, chainId };
}


async function payVendorOnChain({ onchainProjectId, dbProjectId, amountEth, memo, proofURI, vendorWallet }) {
  const { account, contract, web3 } = await connectWallet();

  if (!onchainProjectId) throw new Error('Missing on-chain project ID');
  if (!amountEth || isNaN(amountEth) || Number(amountEth) <= 0) throw new Error('Bad amount');
  if (!memo) throw new Error('Memo required');
  if (!isAddress(vendorWallet)) throw new Error('Invalid vendor address');

  
  const balWei = await contract.methods.getAvailableBalance(onchainProjectId).call();
  const needWei = web3.utils.toWei(String(amountEth), 'ether');
  if (web3.utils.toBN(balWei).lt(web3.utils.toBN(needWei))) {
    throw new Error('Insufficient project balance');
  }

  
  const receipt = await contract.methods
    .payVendor(onchainProjectId, vendorWallet, needWei, memo, proofURI)
    .send({ from: account });

  const payTxHash = receipt?.transactionHash || '';
  
  const csrf = document.querySelector('meta[name="csrf"]')?.getAttribute('content') || '';
  const resp = await fetch('/BC_Charity/my-hardhat-project/backend/record_expense.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    credentials: 'include',
    body: JSON.stringify({
      csrf_token: csrf,
      project_id: dbProjectId,
      amount_wei: needWei,
      memo,
      proof_uri: proofURI,
      vendor_wallet: vendorWallet,
      pay_tx_hash: payTxHash,
      tx_hash: "", 
      source: 'onchain_vendor_payment'
    })
  });
  const j = await resp.json().catch(()=>({}));
  if (!resp.ok || !j.ok) throw new Error(j.error || 'DB record failed');

  return { receipt, payTxHash };
}
window.payVendorOnChain = payVendorOnChain; 


async function loadExpenses(projectId) {
  const res = await fetch(`/BC_Charity/my-hardhat-project/backend/get_expenses_by_project.php?project_id=${projectId}`, { cache:'no-store' });
  const data = await res.json().catch(()=>({items:[]}));
  const box  = document.getElementById('expenseList');
  if (!box) return;
  box.innerHTML = '';

  const list = data.items || [];
  if (!list.length) {
    box.innerHTML = '<li class="list-group-item small text-muted">No usage records yet.</li>';
    return;
  }

  const chainId = await (window.appWeb3?.eth.getChainId() ?? window.ethereum?.request?.({method:'eth_chainId'}));
  const base = getExplorerBase(chainId);

  const esc = s => (s||'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  for (const row of list) {
    const li = document.createElement('li');
    li.className = 'list-group-item small';

    const payHref = (base && isTxHash(row.pay_tx_hash)) ? `${base}/tx/${row.pay_tx_hash}` : '';
    const recHref = (base && isTxHash(row.tx_hash))     ? `${base}/tx/${row.tx_hash}`     : '';
    const srcBadge = row.source === 'onchain_vendor_payment'
      ? '<span class="badge text-bg-primary ms-2">On-Chain Pay</span>'
      : '<span class="badge text-bg-secondary ms-2">Manual</span>';

    li.innerHTML = `
      <div><b>Amount</b>: ${Number(row.amount_eth||0).toFixed(6)} ETH ${srcBadge}</div>
      <div><b>Purpose</b>: ${esc(row.memo)}</div>
      <div><b>Certificate</b>: ${row.proof_uri ? `<a href="${esc(row.proof_uri)}" target="_blank" rel="noopener">View</a>` : '-'}</div>
      <div><b>Vendor</b>: ${row.vendor_wallet ? `<span class="mono">${row.vendor_wallet}</span>` : '-'}</div>
      <div><b>Payment Tx</b>: ${
        row.pay_tx_hash
          ? (payHref ? `<a class="mono" href="${payHref}" target="_blank">${row.pay_tx_hash.slice(0,12)}...</a>` : `<span class="mono">${row.pay_tx_hash}</span>`)
          : '-'
      }</div>
      <div><b>Record Tx</b>: ${
        row.tx_hash
          ? (recHref ? `<a class="mono" href="${recHref}" target="_blank">${row.tx_hash.slice(0,12)}...</a>` : `<span class="mono">${row.tx_hash}</span>`)
          : '-'
      }</div>
      <div class="text-muted">${row.created_at || ''}</div>
    `;
    box.appendChild(li);
  }
}

window.connectWallet = connectWallet;
window.loadExpenses = loadExpenses;

