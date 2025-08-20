<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$action = $_GET['action'] ?? 'history';
$zone   = $_GET['zone']   ?? DEFAULT_ZONE;

if (!preg_match('~^[A-Z]{2}(?:-[A-Z0-9]+)*$~', $zone)) {
  http_response_code(400);
  echo json_encode(['error' => 'Parâmetro zone inválido']);
  exit;
}


function call_emaps($endpoint, $query = [], $zone = null) {
  $url = EMAPS_BASE . $endpoint;
  if (!empty($query)) {
    $url .= '?' . http_build_query($query);
  }

  // Escolhe API key conforme a zona
  $key = EMAPS_KEYS['default'];
  if ($zone === 'US-NY-NYIS' && isset(EMAPS_KEYS['US-NY-NYIS'])) {
    $key = EMAPS_KEYS['US-NY-NYIS'];
  }

  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
      'auth-token: ' . $key,
      'Accept: application/json'
    ],
    CURLOPT_TIMEOUT => 25
  ]);
  $res  = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err  = curl_error($ch);
  curl_close($ch);

  if ($res === false || $code >= 400) {
    http_response_code($code ?: 500);
    echo json_encode([
      'error' => 'Falha ao consultar Electricity Maps',
      'http_code' => $code,
      'details' => APP_DEBUG ? $err : null,
      'endpoint' => $url
    ]);
    exit;
  }
  return $res;
}

try {
  switch ($action) {
  case 'history':
    echo call_emaps('/carbon-intensity/history', ['zone' => $zone], $zone);
    break;
  case 'live':
    echo call_emaps('/carbon-intensity/latest', ['zone' => $zone], $zone);
    break;
  case 'mix':
    echo call_emaps('/power-breakdown/latest', ['zone' => $zone], $zone);
    break;
}

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode([
    'error' => 'Erro interno',
    'details' => APP_DEBUG ? $e->getMessage() : null
  ]);
}