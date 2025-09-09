<?php
// backend/fx.php

function getEthUsdRate(PDO $pdo, int $maxAgeSeconds = 300): float {
  
  $row = $pdo->query("SELECT rate, UNIX_TIMESTAMP(updated_at) AS ts
                      FROM exchange_rates
                      WHERE base='ETH' AND quote='USD'
                      LIMIT 1")->fetch(PDO::FETCH_ASSOC);
  if ($row) {
    $age = time() - (int)$row['ts'];
    if ($age <= $maxAgeSeconds && (float)$row['rate'] > 0) {
      return (float)$row['rate'];
    }
  }

  
  $rate = fetchFromCoinGecko();
  if (!$rate) $rate = fetchFromCoinbase();
  if (!$rate) throw new RuntimeException('Failed to fetch ETH-USD rate');

  
  $stmt = $pdo->prepare(
    "INSERT INTO exchange_rates (base, quote, rate)
     VALUES ('ETH','USD',?)
     ON DUPLICATE KEY UPDATE rate=VALUES(rate)"
  );
  $stmt->execute([$rate]);

  return (float)$rate;
}

function httpGetJson(string $url, int $timeout = 6) {
  $ctx = stream_context_create([
    'http' => [
      'method'  => 'GET',
      'timeout' => $timeout,
      'header'  => "User-Agent: Charity-FYP/1.0\r\nAccept: application/json\r\n",
    ],
    'ssl' => ['verify_peer'=>true, 'verify_peer_name'=>true],
  ]);
  $raw = @file_get_contents($url, false, $ctx);
  if ($raw === false) return null;
  $json = json_decode($raw, true);
  return is_array($json) ? $json : null;
}

function fetchFromCoinGecko(): ?float {
  // https://api.coingecko.com/api/v3/simple/price?ids=ethereum&vs_currencies=usd
  $url = "https://api.coingecko.com/api/v3/simple/price?ids=ethereum&vs_currencies=usd";
  $j = httpGetJson($url);
  $v = $j['ethereum']['usd'] ?? null;
  return (is_numeric($v) && $v > 0) ? (float)$v : null;
}

function fetchFromCoinbase(): ?float {
  // https://api.coinbase.com/v2/prices/ETH-USD/spot
  $url = "https://api.coinbase.com/v2/prices/ETH-USD/spot";
  $j = httpGetJson($url);
  $v = $j['data']['amount'] ?? null;
  return (is_numeric($v) && $v > 0) ? (float)$v : null;
}
