<?php
define('APP_DEBUG', true);

define('EMAPS_KEYS', [
  'default'     => 'pRt4LIXImjYadUBMArcN',   // Brasil e outras zonas
  'US-NY-NYIS'  => 'acSnkDi5eK1AwhJBOJUZ'    // Zona específica NY
]);

define('EMAPS_BASE', 'https://api.electricitymaps.com/v3');
define('DEFAULT_ZONE', 'BR'); // Brasil

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'carbono_zero');
define('DB_USER', 'root');
define('DB_PASS', '');

function db() {
  static $pdo = null;
  if ($pdo === null) {
    $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
  }
  return $pdo;
}
