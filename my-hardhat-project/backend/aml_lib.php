<?php

const REQUIRE_KYC_CHARITY = true;
const REQUIRE_KYC_DONOR   = false;


const DONOR_KYC_TX_THRESHOLD_WEI   = '1000000000000000000';  // 1 ETH
const DONOR_KYC_24H_THRESHOLD_WEI  = '50000000000000000000';  // 5 ETH


const HIGH_SINGLE_TX_WEI            = '50000000000000000000'; // 50 ETH
const MEDIUM_SINGLE_TX_WEI          = '10000000000000000000';  // 10 ETH
const HIGH_24H_CUMULATIVE_WEI       = DONOR_KYC_24H_THRESHOLD_WEI; 
const STRUCTURING_COUNT_THRESHOLD   = 20;  
const STRUCTURING_WINDOW_MINUTES    = 5; 


function ethToWeiString(string $amountEth): string {
  $parts = explode('.', $amountEth, 2);
  $int = preg_replace('/\D/','', $parts[0] ?? '0');
  $dec = rtrim(preg_replace('/\D/','', $parts[1] ?? ''), '0');
  if (strlen($dec) > 18) $dec = substr($dec, 0, 18);
  $wei = ltrim(($int === '' ? '0' : $int) . str_pad($dec, 18, '0', STR_PAD_RIGHT), '0');
  return $wei === '' ? '0' : $wei;
}


function usdToWei(PDO $pdo, string $amountUsd): string {

  $amountUsd = preg_replace('/[^\d.]/', '', $amountUsd);
  if ($amountUsd === '' || bccomp($amountUsd, '0', 8) <= 0) {
    return '0';
  }

  $stmt = $pdo->prepare("
    SELECT rate
    FROM exchange_rates
    WHERE base='ETH' AND quote='USD'
    ORDER BY updated_at DESC
    LIMIT 1
  ");
  $stmt->execute();
  $rate = (string)$stmt->fetchColumn();


  if ($rate === '' || bccomp($rate, '0', 10) <= 0) {
    $rate = '4000';
  }


  $eth = bcdiv($amountUsd, $rate, 18);
  return ethToWeiString($eth);
}

function donor24hCumulativeWei(PDO $pdo, int $userId): string {

  $q1 = $pdo->prepare("
    SELECT COALESCE(SUM(amount_eth),0)
    FROM donations
    WHERE donor_id=? AND method='ETH' AND status='COMPLETED'
      AND created_at >= NOW() - INTERVAL 1 DAY
  ");
  $q1->execute([$userId]);
  $sumEth = (string)$q1->fetchColumn();
  $sumWeiEth = ethToWeiString($sumEth);


  $q2 = $pdo->prepare("
    SELECT COALESCE(SUM(amount_usd),0)
    FROM donations
    WHERE donor_id=? AND method='USD' AND status='COMPLETED'
      AND created_at >= NOW() - INTERVAL 1 DAY
  ");
  $q2->execute([$userId]);
  $sumUsd = (string)$q2->fetchColumn();
  $sumWeiUsd = usdToWei($pdo, $sumUsd);

  return bcadd($sumWeiEth, $sumWeiUsd, 0);
}

function donorRecentCount(PDO $pdo, int $userId): int {
  
  $mins = (int)STRUCTURING_WINDOW_MINUTES;

  $sql = "
    SELECT COUNT(*)
    FROM donations
    WHERE donor_id = :uid
      AND status   = 'COMPLETED'
      AND created_at >= NOW() - INTERVAL $mins MINUTE
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
  $stmt->execute();
  return (int)$stmt->fetchColumn();
}

function donorKycRequired(PDO $pdo, int $userId, string $amountWei): bool {
  if (REQUIRE_KYC_DONOR) return true;


  if (bccomp($amountWei, DONOR_KYC_TX_THRESHOLD_WEI) >= 0) return true;


  $cumWei = donor24hCumulativeWei($pdo, $userId);
  return bccomp($cumWei, DONOR_KYC_24H_THRESHOLD_WEI) >= 0;
}

function kycApproved(PDO $pdo, int $userId): bool {
  $stmt = $pdo->prepare("SELECT status FROM kyc_status WHERE user_id=?");
  $stmt->execute([$userId]);
  $s = $stmt->fetchColumn();
  return $s === 'approved';
}

function logAml(PDO $pdo, int $userId, string $action, string $amountWei, ?int $projectId, string $risk, string $reason): void {
  $stmt = $pdo->prepare("INSERT INTO aml_checks (user_id, action, amount_wei, project_id, risk_level, reason) VALUES (?,?,?,?,?,?)");
  $stmt->execute([$userId, $action, $amountWei, $projectId, $risk, $reason]);
}


function isBlacklistedWallet(string $addr): bool {
  $addr = strtolower(trim($addr));

  $blk = [
    '0x1111111111111111111111111111111111111111',
    '0x2222222222222222222222222222222222222222',
  ];
  return in_array($addr, $blk, true);
}


function riskCheck(PDO $pdo, int $userId, string $action, string $amountWei, ?int $projectId, ?string $fromWallet): array {
  $risk='low'; $reason='ok';
  $isKyc = kycApproved($pdo, $userId);

  if ($fromWallet && isBlacklistedWallet($fromWallet)) {
    return ['high','blacklisted_wallet'];
  }


  if (bccomp($amountWei, HIGH_SINGLE_TX_WEI) >= 0) {
    return ['high','over_50_eth_single'];
  } elseif (bccomp($amountWei, MEDIUM_SINGLE_TX_WEI) >= 0) {
    $risk='medium'; $reason='over_10_eth_single';
  }


  $cumWei = donor24hCumulativeWei($pdo, $userId);
  if (bccomp($cumWei, HIGH_24H_CUMULATIVE_WEI) >= 0) {
    if (!$isKyc) {
      return ['high','cumulative_24h_over_threshold'];
    }
   
  }

  $cnt = donorRecentCount($pdo, $userId);
  if ($cnt >= STRUCTURING_COUNT_THRESHOLD) {
    
    if (bccomp($cumWei, ethToWeiString('1')) >= 0 && !$isKyc) {
      $risk='high'; $reason='structuring_suspected';
    } else {
      if ($risk === 'low') { $risk='medium'; $reason='structuring_suspected'; }
    }
  }

  if (donorKycRequired($pdo, $userId, $amountWei) && !$isKyc) {
    return ['high','kyc_required_not_approved'];
  }


  return [$risk, $reason];
}
