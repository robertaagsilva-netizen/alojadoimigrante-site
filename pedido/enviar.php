<?php
// Recebe o formulário de pedido, guarda as respostas (pasta protegida) e abre o pagamento no Stripe.
header('Cache-Control: no-store');
$PAG = array(
  'rp'    => 'https://buy.stripe.com/bJe14pgEq4ab5Zpd0d0VO04',  // residência permanente 125 €
  'nie'   => 'https://buy.stripe.com/dRmcN787UeOPevV1hv0VO05',  // NIE 115 €
  'indef' => 'https://buy.stripe.com/28E28tcoa7mn3Rh0dr0VO06',  // indeferido 195 €
  'casam' => 'https://wa.me/351935149920?text=' . rawurlencode('Olá! Acabei de fazer o meu pedido no site: quero registrar o meu casamento no Brasil.'),
  'reag'  => 'https://buy.stripe.com/28E6oJ73QeOPcnNbW90VO0b',  // consultoria 35 €
  'outro' => 'https://buy.stripe.com/28E6oJ73QeOPcnNbW90VO0b',  // consultoria 35 €
);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./', true, 303); exit; }
function campo($k, $max) { $v = isset($_POST[$k]) ? trim((string)$_POST[$k]) : ''; $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v); return mb_substr($v, 0, $max, 'UTF-8'); }
$s = campo('servico', 10);
if (!isset($PAG[$s])) { header('Location: ./', true, 303); exit; }
if (campo('site', 50) !== '') { header('Location: ' . $PAG[$s], true, 303); exit; } // robô
$p = array(
  'quando' => gmdate('Y-m-d H:i', time() + 3600),
  'servico' => $s,
  'nome' => campo('nome', 80),
  'whatsapp' => campo('whatsapp', 25),
  'email' => campo('email', 100),
  'primeiro_titulo' => campo('primeiro_titulo', 7),
  'sem_buraco' => campo('sem_buraco', 8),
  'em_dia' => campo('em_dia', 8),
  'portugues' => campo('portugues', 8),
  'cidade' => campo('cidade', 60),
  'caso' => campo('caso', 800),
);
if (strlen($p['nome']) >= 2 && strlen(preg_replace('/\D/', '', $p['whatsapp'])) >= 8 && campo('aceito', 2) === '1') {
  $dir = dirname(__DIR__) . '/contador/dados';
  if (!is_dir($dir)) @mkdir($dir, 0755, true);
  @file_put_contents($dir . '/pedidos.jsonl', json_encode($p, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
  // aviso por e-mail para a Roberta (para nenhum pedido ficar sem resposta)
  $NOMES = array('rp' => 'Residência permanente 125 €', 'nie' => 'NIE 115 €', 'indef' => 'Indeferido/parado 195 €', 'casam' => 'Registo de casamento', 'reag' => 'Reagrupamento (consultoria 35 €)', 'outro' => 'Outro assunto (consultoria 35 €)');
  $enc = function ($x) { return '=?UTF-8?B?' . base64_encode($x) . '?='; };
  $corpo = "Novo pedido pelo site (antes do pagamento)\n\n"
    . "Serviço: " . $NOMES[$s] . "\nNome: " . $p['nome'] . "\nWhatsApp: " . $p['whatsapp'] . "\nE-mail: " . ($p['email'] !== '' ? $p['email'] : '–')
    . "\nCidade: " . ($p['cidade'] !== '' ? $p['cidade'] : '–') . "\n1.º título: " . ($p['primeiro_titulo'] !== '' ? $p['primeiro_titulo'] : '–')
    . " · sem buraco: " . ($p['sem_buraco'] ?: '–') . " · em dia: " . ($p['em_dia'] ?: '–') . " · português: " . ($p['portugues'] ?: '–')
    . "\n\nO caso:\n" . ($p['caso'] !== '' ? $p['caso'] : '–') . "\n\nData: " . $p['quando'] . " (hora de Portugal)\nA pessoa foi enviada para o pagamento; confirme no Stripe se pagou.\n";
  $cab = "From: " . $enc('Site Loja do Imigrante') . " <contato@alojadoimigrante.com>\r\n"
    . (filter_var($p['email'], FILTER_VALIDATE_EMAIL) ? "Reply-To: " . $enc($p['nome']) . " <" . $p['email'] . ">\r\n" : '')
    . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
  @mail('alojadoimigrante.pt@gmail.com', $enc('[PEDIDO] ' . $p['nome'] . ' · ' . $NOMES[$s]), $corpo, $cab, '-fcontato@alojadoimigrante.com');
}
header('Location: ' . $PAG[$s], true, 303);
