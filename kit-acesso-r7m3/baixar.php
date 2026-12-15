<?php
// Entrega UMA lista por compra. A compra é identificada pelo código que o Stripe põe no endereço (?s=cs_...).
// A primeira área confirmada fica guardada; depois disso só essa lista pode ser baixada.
header('Cache-Control: no-store');
$AREAS = array(
  'cozinha'   => array('Lista_Empresas_Cozinha_Restauracao.pdf', 'Cozinha / Restauração'),
  'construcao'=> array('Lista_Empresas_Construcao.pdf', 'Construção'),
  'limpeza'   => array('Lista_Empresas_Limpeza.pdf', 'Limpeza'),
  'cuidador'  => array('Lista_Empresas_Cuidador_Lares.pdf', 'Cuidador(a) / Lares'),
  'hotelaria' => array('Lista_Empresas_Hotelaria.pdf', 'Hotelaria'),
  'armazem'   => array('Lista_Empresas_Armazem_Logistica.pdf', 'Armazém / Logística'),
  'oficios'   => array('Lista_Empresas_Oficios_Tecnicos.pdf', 'Ofícios técnicos'),
  'motorista' => array('Lista_Empresas_Motorista_Pesados.pdf', 'Motorista de pesados'),
  'ti'        => array('Lista_Empresas_TI_Tecnologia.pdf', 'TI / Tecnologia'),
);
function sai($code, $arr) { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; }
$s = isset($_REQUEST['s']) ? (string)$_REQUEST['s'] : '';
if (!preg_match('/^cs_(live|test)_[A-Za-z0-9]{20,200}$/', $s)) sai(403, array('erro' => 'sem_compra'));
$dir = dirname(__DIR__) . '/contador/dados';
if (!is_dir($dir)) @mkdir($dir, 0755, true);
$arq = $dir . '/escolhas_listas.json';
$fp = fopen($arq, 'c+'); if (!$fp) sai(500, array('erro' => 'servidor'));
flock($fp, LOCK_EX);
$raw = stream_get_contents($fp); $db = $raw ? json_decode($raw, true) : array(); if (!is_array($db)) $db = array();
$k = hash('sha256', $s);
$tem = isset($db[$k]) ? $db[$k]['a'] : '';
if (isset($_GET['info'])) { flock($fp, LOCK_UN); fclose($fp); sai(200, array('area' => $tem, 'nome' => $tem ? $AREAS[$tem][1] : '')); }
$a = isset($_REQUEST['a']) ? (string)$_REQUEST['a'] : '';
if (!isset($AREAS[$a])) { flock($fp, LOCK_UN); fclose($fp); sai(400, array('erro' => 'area')); }
if ($tem === '') {
  if (!isset($_REQUEST['ok'])) { flock($fp, LOCK_UN); fclose($fp); sai(409, array('erro' => 'confirmar')); }
  $db[$k] = array('a' => $a, 'q' => gmdate('Y-m-d H:i', time() + 3600), 'p' => substr(preg_replace('/[^a-z0-9-]/', '', isset($_REQUEST['p']) ? $_REQUEST['p'] : ''), 0, 20));
  ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($db)); fflush($fp); $tem = $a;
}
flock($fp, LOCK_UN); fclose($fp);
if ($tem !== $a) sai(403, array('erro' => 'outra', 'area' => $tem, 'nome' => $AREAS[$tem][1]));
$pdf = dirname(__DIR__) . '/listas-protegidas/' . $AREAS[$a][0];
if (!is_file($pdf)) sai(404, array('erro' => 'arquivo'));
header('Content-Type: application/pdf');
header('Content-Disposition: ' . (isset($_GET['ver']) ? 'inline' : 'attachment') . '; filename="' . $AREAS[$a][0] . '"');
header('Content-Length: ' . filesize($pdf));
readfile($pdf);
