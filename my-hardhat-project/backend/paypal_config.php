<?php
// paypal_config.php
declare(strict_types=1);

$PAYPAL_CLIENT_ID = 'AZUM4WSPc468DLvUIW3-0C4gOF0RompGxYzvYqTdf4kBcNIoTM_MGFqXPps-xQnr_1dZxHnEN9K8T2WT';
$PAYPAL_SECRET    = 'EEGBP7U4qtl7g0mdDaFeRtwbFSql3SiqVvx86s2WEEI6p12mZHsKRR0FQQwQm6Xicy6VpETnLcfowz18';
$PAYPAL_API_BASE  = 'https://api-m.sandbox.paypal.com';

function paypal_get_access_token(string $clientId, string $secret, string $apiBase): string {
  $ch = curl_init();
  curl_setopt_array($ch, [
    CURLOPT_URL => $apiBase . '/v1/oauth2/token',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERPWD => $clientId . ':' . $secret,
    CURLOPT_POSTFIELDS => 'grant_type=client_credentials'
  ]);
  $resp = curl_exec($ch);
  if ($resp === false) {
    throw new Exception('PayPal token curl error: ' . curl_error($ch));
  }
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  $json = json_decode($resp, true);
  if ($code !== 200 || empty($json['access_token'])) {
    throw new Exception('PayPal token error: ' . $resp);
  }
  return $json['access_token'];
}
