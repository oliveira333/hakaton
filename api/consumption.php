<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  // Lista sites e/ou logs
  $type = $_GET['type'] ?? 'logs';
  if ($type === 'sites') {
    $stmt = db()->prepare("SELECT s.id, s.name, s.zone FROM sites s ORDER BY s.name");
    $stmt->execute();
    echo json_encode($stmt->fetchAll());
    exit;
  }

  // filtros simples
  $siteId = isset($_GET['site_id']) ? (int)$_GET['site_id'] : null;
  $sql = "SELECT l.*, s.name AS site_name, s.zone 
          FROM consumption_logs l 
          JOIN sites s ON s.id = l.site_id";
  $where = [];
  $params = [];
  if ($siteId) { $where[] = "l.site_id = :sid"; $params[':sid'] = $siteId; }
  if (!empty($where)) $sql .= " WHERE " . implode(" AND ", $where);
  $sql .= " ORDER BY l.occurred_at DESC LIMIT 200";
  $stmt = db()->prepare($sql);
  $stmt->execute($params);
  echo json_encode($stmt->fetchAll());
  exit;
}

if ($method === 'POST') {
  // Cria um log de consumo e calcula emissões com base na CI informada (gCO2/kWh)
  $payload = json_decode(file_get_contents('php://input'), true);
  $siteId = (int)($payload['site_id'] ?? 0);
  $occAt  = $payload['occurred_at'] ?? null;
  $kwh    = (float)($payload['kwh'] ?? 0);
  $ci     = (int)($payload['ci_g_per_kwh'] ?? 0);
  $note   = trim($payload['note'] ?? '');

  if (!$siteId || !$occAt || $kwh <= 0 || $ci <= 0) {
    http_response_code(422);
    echo json_encode(['error' => 'Campos inválidos']);
    exit;
  }

  // emissões em kgCO2e: (g/kWh * kWh) / 1000
  $emissionsKg = ($ci * $kwh) / 1000.0;

  $stmt = db()->prepare("INSERT INTO consumption_logs (site_id, occurred_at, kwh, ci_g_per_kwh, emissions_kg, note)
                         VALUES (:site, :occ, :kwh, :ci, :kg, :note)");
  $stmt->execute([
    ':site' => $siteId,
    ':occ'  => $occAt,
    ':kwh'  => $kwh,
    ':ci'   => $ci,
    ':kg'   => $emissionsKg,
    ':note' => $note ?: null
  ]);

  echo json_encode(['ok' => true, 'emissions_kg' => $emissionsKg]);
  exit;
}

if ($method === 'DELETE') {
  // Exclui um registro
  $payload = json_decode(file_get_contents('php://input'), true);
  $id = isset($payload['id']) ? (int)$payload['id'] : 0;

  if (!$id) {
    http_response_code(422);
    echo json_encode(['error' => 'ID obrigatório para excluir']);
    exit;
  }

  $stmt = db()->prepare("DELETE FROM consumption_logs WHERE id = :id");
  $stmt->execute([':id' => $id]);

  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(405);
echo json_encode(['error' => 'Método não permitido']);
