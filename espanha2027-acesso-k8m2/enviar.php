<?php
// Recebe os dados do currículo (Kit Espanha 2027), guarda uma cópia (pasta protegida) e manda um e-mail para a Loja.
header('Cache-Control: no-store');
$PARA = 'alojadoimigrante.pt@gmail.com';
$DE_SITE = 'contato@alojadoimigrante.com';
$VOLTA = './';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . $VOLTA, true, 303); exit; }
function campo($k, $max, $linhas = false) {
  $v = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
  $v = $linhas ? preg_replace('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', $v) : preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v);
  return mb_substr($v, 0, $max, 'UTF-8');
}
$ok = $VOLTA . '?ok=1';
$t = (int)campo('t', 15);
if (campo('site', 50) !== '' || ($t > 0 && (microtime(true) * 1000 - $t) < 3000)) { header('Location: ' . $ok, true, 303); exit; }

$c = array(
  'quando' => gmdate('Y-m-d H:i', time() + 3600),
  'nome' => campo('nome', 80),
  'email' => campo('email', 100),
  'whatsapp' => campo('whatsapp', 25),
  'area' => campo('area', 40),
  'profissao' => campo('profissao', 80),
  'cidade' => campo('cidade', 80),
  'nascimento' => campo('nascimento', 80),
  'situacao' => campo('situacao', 60),
  'experiencia' => campo('experiencia', 2500, true),
  'escolaridade' => campo('escolaridade', 150),
  'cursos' => campo('cursos', 800, true),
  'idiomas' => campo('idiomas', 150),
  'cnh' => campo('cnh', 40),
  'sobre' => campo('sobre', 800, true),
  'compra' => preg_match('/^cs_(live|test)_[A-Za-z0-9]{20,200}$/', campo('s', 210)) ? substr(campo('s', 210), -10) : '',
);
if (mb_strlen($c['nome'], 'UTF-8') < 2 || !filter_var($c['email'], FILTER_VALIDATE_EMAIL) || $c['experiencia'] === '' || campo('aceito', 2) !== '1') {
  header('Location: ' . $VOLTA . '#form-card', true, 303); exit;
}
$dir = dirname(__DIR__) . '/contador/dados';
if (!is_dir($dir)) @mkdir($dir, 0755, true);
$arq = $dir . '/curriculos_espanha.jsonl';
$hoje = substr($c['quando'], 0, 10); $n = 0;
if (is_file($arq)) { foreach (file($arq, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ln) { if (strpos($ln, '"quando":"' . $hoje) !== false) $n++; } }
if ($n >= 60) { header('Location: ' . $ok, true, 303); exit; }
@file_put_contents($arq, json_encode($c, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);

$assunto = '[CURRÍCULO ESPANHA] ' . $c['nome'] . ' · ' . $c['area'];
$corpo = "Novo pedido de currículo EM ESPANHOL (Kit Espanha 2027)\n"
  . "Prazo prometido: até 2 dias úteis, por e-mail.\n\n"
  . "Nome: " . $c['nome'] . "\nE-mail: " . $c['email'] . "\nWhatsApp: " . ($c['whatsapp'] !== '' ? $c['whatsapp'] : '–') . "\n"
  . "Área: " . $c['area'] . "\nProfissão/vaga: " . $c['profissao'] . "\nMora em: " . $c['cidade'] . "\n"
  . "Nascimento/nacionalidade: " . ($c['nascimento'] !== '' ? $c['nascimento'] : '–') . "\nOnde está / documentos: " . ($c['situacao'] !== '' ? $c['situacao'] : '–') . "\n\n"
  . "EXPERIÊNCIA:\n" . $c['experiencia'] . "\n\n"
  . "Escolaridade: " . ($c['escolaridade'] !== '' ? $c['escolaridade'] : '–') . "\n"
  . "Cursos/certificados:\n" . ($c['cursos'] !== '' ? $c['cursos'] : '–') . "\n"
  . "Idiomas: " . ($c['idiomas'] !== '' ? $c['idiomas'] : '–') . "\nCarteira de motorista: " . $c['cnh'] . "\n\n"
  . "Sobre:\n" . ($c['sobre'] !== '' ? $c['sobre'] : '–') . "\n\n"
  . "Compra Stripe (final): " . ($c['compra'] !== '' ? $c['compra'] : '– (abriu sem o link do pagamento)') . "\n"
  . "Data: " . $c['quando'] . " (hora de Portugal)\n"
  . "Para enviar o currículo, é só clicar em Responder: vai direto para " . $c['email'] . ".\n";
$enc = function ($s) { return '=?UTF-8?B?' . base64_encode($s) . '?='; };
$cab = "From: " . $enc('Site Loja do Imigrante') . " <" . $DE_SITE . ">\r\n"
  . "Reply-To: " . $enc($c['nome']) . " <" . $c['email'] . ">\r\n"
  . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
@mail($PARA, $enc($assunto), $corpo, $cab, '-f' . $DE_SITE);
header('Location: ' . $ok, true, 303);
