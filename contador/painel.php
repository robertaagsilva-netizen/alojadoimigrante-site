<?php
// Painel do contador. Abre só com a chave certa: painel.php?k=CHAVE
$HASH = 'c0e88a5fd98a0067b1fbd9d8f27310be35b213e8a33866a16f2b7562d4daf04e';
$k = isset($_GET['k']) ? $_GET['k'] : '';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if (!hash_equals($HASH, hash('sha256', $k))) { http_response_code(404); echo 'Página não encontrada.'; exit; }

$file = __DIR__ . '/dados/contagens.json';
$data = is_file($file) ? json_decode(file_get_contents($file), true) : array();
if (!is_array($data)) $data = array();
krsort($data);

$hoje = gmdate('Y-m-d', time() + 3600);
function soma($data, $dias, $hoje) {
  $lim = date('Y-m-d', strtotime($hoje . ' -' . ($dias - 1) . ' days'));
  $t = array();
  foreach ($data as $d => $ev) { if ($d >= $lim && $d <= $hoje) foreach ($ev as $e => $n) $t[$e] = (isset($t[$e]) ? $t[$e] : 0) + $n; }
  return $t;
}
$per = isset($_GET['p']) ? max(1, min(400, intval($_GET['p']))) : 7;
$T = soma($data, $per, $hoje);
function v($T, $e) { return isset($T[$e]) ? $T[$e] : 0; }
function pref($T, $p) { $s = 0; foreach ($T as $e => $n) if (strpos($e, $p) === 0) $s += $n; return $s; }

$L = array(
  'kitbr_abriu' => 'Abriram a página do Kit Brasil',
  'kitbr_cta_topo' => 'Clicaram no botão de compra (topo)',
  'kitbr_cta_fixo' => 'Clicaram no botão de compra (barra fixa)',
  'kitbr_pagar' => 'Clicaram para pagar (R$ 47)',
  'kit_acesso_abriu' => 'Abriram a página depois do pagamento',
  'site_abriu' => 'Abriram a página de links (bio)',
  'calc_abriu' => 'Abriram a calculadora',
  'calc_vindo_bio' => '… pelo link curto /calculadora',
  'calc_pais_pt' => 'Escolheram Portugal',
  'calc_pais_es' => 'Escolheram Espanha',
  'calc_pais_fora' => 'Escolheram "ainda não moro"',
  'calc_resultado_pt_perm' => 'Viram a data: residência permanente PT',
  'calc_resultado_es_arr' => 'Viram a data: arraigo ES',
  'calc_resultado_es_nac' => 'Viram a data: nacionalidade ES',
  'calc_mudou_data' => 'Digitaram a própria data',
  'calc_quero_checklist' => 'Foram para a página do Kit (9,90 €)',
  'calc_pagar_checklist' => 'Foram para o pagamento do checklist (9,90 €)',
  'calc_pagar_consultoria' => 'Foram para o pagamento da consultoria (35 €)',
  'calc_whatsapp' => 'Clicaram no WhatsApp',
  'site_calculadora' => 'Clicaram no botão da calculadora',
  'site_ferramentas' => 'Clicaram no botão das ferramentas de PDF',
  'site_pagar_consultoria' => 'Clicaram em Agendar consultoria (35 €)',
  'site_pagar_checklist' => 'Clicaram no checklist (9,90 €)',
  'site_whatsapp' => 'Clicaram no WhatsApp',
  'ferr_whatsapp' => 'Clicaram no WhatsApp (ferramentas)',
  'link_checklist' => 'Link curto /checklist (foi para o pagamento)',
  'link_consultoria' => 'Link curto /consultoria (foi para o pagamento)',
  'pedido_abriu' => 'Abriram o formulário de pedido',
  'pedido_pagar_outro' => 'Foram para o pagamento (pedido)',
  'site_pedido' => 'Clicaram em Fazer o meu pedido',
  'ferr_abriu' => 'Abriram as ferramentas de PDF',
  'ferr_fotos_pdf' => 'Geraram PDF de fotos',
  'ferr_juntar' => 'Juntaram PDFs',
  'ferr_assinar' => 'Assinaram um PDF',
  'ferr_assinatura_foto' => 'Usaram foto da assinatura',
  'ferr_compartilhar' => 'Tocaram em Compartilhar o PDF',
  'ferr_instalar_clique' => 'Tocaram em Instalar o app',
  'ferr_instalado' => 'Instalaram o app',
  'ferr_app_aberto' => 'Abriram pelo app instalado',
  'ferr_comprimir' => 'Comprimiram um PDF',
  'ferr_download' => 'Baixaram um PDF (pessoas)',
  'ferr_ver_proximo' => 'Tocaram em "Veja o próximo passo"',
  'ferr_kit' => 'Foram para a página do Kit (9,90 €)',
  'ferr_orientacao' => 'Foram para a página da Orientação (35 €)',
  'ferr_calculadora' => 'Foram para a calculadora',
  'calc_quero_orientacao' => 'Foram para a página da Orientação (35 €)',
  'ckpag_abriu' => 'Abriram a página do Kit',
  'ckpag_comprar' => 'Clicaram em Comprar o Kit (foram ao Stripe)',
  'orient_abriu' => 'Abriram a página da Orientação',
  'orient_comprar' => 'Clicaram em Contratar orientação (foram ao Stripe)',
  'serv_abriu' => 'Abriram a página de Serviços',
  'serv_analise' => 'Pediram a análise grátis (botão de cima)',
  'serv_analise2' => 'Pediram a análise grátis (botão de baixo)',
  'serv_passaporte' => 'Serviço: passaporte',
  'serv_certidao' => 'Serviço: certidões',
  'serv_apostila' => 'Serviço: apostila',
  'serv_agendamento' => 'Serviço: agendamentos',
  'serv_reclamacao' => 'Serviço: reclamação',
  'serv_diploma' => 'Serviço: diploma',
  'serv_casamento' => 'Serviço: casamento na França',
  'serv_outro' => 'Serviço: outro documento',
  'curr_abriu' => 'Abriram a página do Currículo',
  'curr_1' => 'Currículo: escolheram 1 modelo',
  'curr_2' => 'Currículo: escolheram 2 modelos',
  'curr_pag1' => 'Currículo: foram ao pagamento (1 modelo)',
  'curr_pag2' => 'Currículo: foram ao pagamento (2 modelos)',
  'cont_abriu' => 'Abriram a página Fale conosco',
  'cont_envio_servico' => 'Contato enviado: serviço',
  'cont_envio_parceria' => 'Contato enviado: parceria',
  'cont_envio_divulgacao' => 'Contato enviado: divulgação',
  'cont_envio_imprensa' => 'Contato enviado: imprensa',
  'cont_envio_outro' => 'Contato enviado: outro assunto',
  'cont_dica_analise' => 'Contato: foram para a análise grátis (dica)',
  'cont_ok_analise' => 'Contato: depois de enviar, foram para a análise grátis',
);
?><!doctype html>
<html lang="pt"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Contador · Loja do Imigrante</title>
<style>
:root{--bg:#12110f;--card:#1d1b18;--tx:#f4eedf;--mut:#a9a192;--gold:#ffd34d}
body{margin:0;background:var(--bg);color:var(--tx);font-family:system-ui,sans-serif;padding:16px}
main{max-width:640px;margin:0 auto}
h1{font-size:20px;margin:4px 0 12px}h2{font-size:15px;color:var(--gold);margin:22px 0 8px;text-transform:uppercase;letter-spacing:.04em}
.tabs a{display:inline-block;padding:7px 12px;border-radius:99px;background:var(--card);color:var(--tx);text-decoration:none;margin:0 6px 6px 0;font-size:14px}
.tabs a.on{background:var(--gold);color:#1a1500;font-weight:700}
table{width:100%;border-collapse:collapse;background:var(--card);border-radius:12px;overflow:hidden}
td{padding:10px 12px;border-bottom:1px solid #2b2824;font-size:14px}td.n{text-align:right;font-weight:700;font-size:16px;white-space:nowrap}
.big{display:grid;grid-template-columns:repeat(2,1fr);gap:8px}.big div{background:var(--card);border-radius:12px;padding:12px}.big b{display:block;font-size:26px;color:var(--gold)}.big span{font-size:13px;color:var(--mut)}
.ped{background:var(--card);border-radius:12px;padding:12px;margin:0 0 8px;font-size:14px;line-height:1.5}.ped a.wa{display:inline-block;margin-top:6px;background:#25d366;color:#04210f;font-weight:700;padding:6px 12px;border-radius:99px;text-decoration:none}
p.note{color:var(--mut);font-size:13px}
</style></head><body><main>
<h1>Contador da Loja do Imigrante</h1>
<div class="tabs">
<?php foreach (array(1 => 'Hoje', 7 => '7 dias', 30 => '30 dias', 400 => 'Tudo') as $d => $t) echo '<a class="' . ($d == $per ? 'on' : '') . '" href="?k=' . htmlspecialchars($k) . '&p=' . $d . '">' . $t . '</a>'; ?>
</div>
<h2>Kit Trabalhar em Portugal (R$ 47)</h2>
<div class="big">
  <div><b><?= v($T, 'kitbr_abriu') ?></b><span>abriram a página do Kit</span></div>
  <div><b><?= v($T, 'kitbr_cta_topo') + v($T, 'kitbr_cta_fixo') ?></b><span>clicaram em comprar</span></div>
  <div><b><?= v($T, 'kitbr_pagar') ?></b><span>foram para o pagamento (Stripe)</span></div>
  <div><b><?= v($T, 'kit_acesso_abriu') ?></b><span>pagaram e abriram a página do Kit</span></div>
  <div><b><?= pref($T, 'lista_') ?></b><span>baixaram uma lista</span></div>
  <div><b><?= v($T, 'orient_comprar') ?></b><span>foram pagar a consultoria 35 €</span></div>
</div>
<p class="note">Quem pagou de verdade está no Stripe. "Pagaram e abriram" pode contar a mesma pessoa duas vezes se ela abrir a página de novo.</p>
<?php
$pf = __DIR__ . '/dados/pedidos.jsonl'; $ped = array();
if (is_file($pf)) { foreach (array_reverse(file($pf, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)) as $ln) { $x = json_decode($ln, true); if (is_array($x)) $ped[] = $x; if (count($ped) >= 60) break; } }
usort($ped, function ($a, $b) { return strcmp(isset($b['quando']) ? $b['quando'] : '', isset($a['quando']) ? $a['quando'] : ''); });
$SN = array('rp' => 'Residência permanente 125 €', 'nie' => 'NIE 115 €', 'indef' => 'Indeferido 195 €', 'casam' => 'Registro de casamento no Brasil (WhatsApp)', 'reag' => 'Reagrupamento (consultoria 35 €)', 'outro' => 'Consultoria 35 €');
$RS = array('sim' => 'sim', 'nao' => 'não', 'nao_sei' => 'não sabe', '' => '–');
echo '<h2>Pedidos recebidos (' . count($ped) . ')</h2>';
if (!$ped) echo '<p class="note">Nenhum pedido ainda. Quem preenche o formulário aparece aqui, mesmo que não termine o pagamento: confira no Stripe quem pagou.</p>';
foreach ($ped as $x) {
  $h = function ($k) use ($x) { return htmlspecialchars(isset($x[$k]) ? $x[$k] : ''); };
  $num = preg_replace('/\D/', '', isset($x['whatsapp']) ? $x['whatsapp'] : '');
  $msg = rawurlencode('Olá, ' . (isset($x['nome']) ? $x['nome'] : '') . '! Aqui é a Loja do Imigrante. Recebemos o seu pedido e já vamos tratar do seu caso 😊');
  echo '<div class="ped"><b>' . $h('nome') . '</b> · ' . htmlspecialchars(isset($SN[$x['servico']]) ? $SN[$x['servico']] : $x['servico']) . '<br><span class="note">' . $h('quando') . ' · ' . $h('cidade') . '</span>';
  if ($x['servico'] === 'rp') echo '<br>1.º título: <b>' . $h('primeiro_titulo') . '</b> · sem buraco: ' . $RS[$x['sem_buraco']] . ' · em dia: ' . $RS[$x['em_dia']] . ' · português: ' . $RS[$x['portugues']];
  if (!empty($x['caso'])) echo '<br><i>' . $h('caso') . '</i>';
  if (!empty($x['email'])) echo '<br>' . $h('email');
  echo '<br><a class="wa" target="_blank" rel="noopener" href="https://wa.me/' . $num . '?text=' . $msg . '">WhatsApp ' . $h('whatsapp') . '</a></div>';
}
?>
<?php
$cf = __DIR__ . '/dados/contatos.jsonl'; $cts = array();
if (is_file($cf)) { foreach (array_reverse(file($cf, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)) as $ln) { $x = json_decode($ln, true); if (is_array($x)) $cts[] = $x; if (count($cts) >= 60) break; } }
$TN = array('servico' => 'Serviço', 'parceria' => 'Parceria', 'divulgacao' => 'Divulgação', 'imprensa' => 'Imprensa', 'outro' => 'Outro');
echo '<h2>Mensagens do Fale conosco (' . count($cts) . ')</h2>';
if (!$cts) echo '<p class="note">Nenhuma mensagem ainda. Cada mensagem também chega no Gmail da Loja.</p>';
foreach ($cts as $x) {
  $h = function ($k) use ($x) { return htmlspecialchars(isset($x[$k]) ? $x[$k] : ''); };
  echo '<div class="ped"><b>' . $h('nome') . '</b> · ' . htmlspecialchars(isset($TN[$x['tipo']]) ? $TN[$x['tipo']] : $x['tipo']) . '<br><span class="note">' . $h('quando') . ($x['pais'] !== '' ? ' · ' . $h('pais') : '') . ($x['origem'] !== '' ? ' · veio de ' . strtoupper($h('origem')) : '') . '</span>';
  if (!empty($x['link'])) echo '<br>' . $h('link');
  echo '<br><i>' . nl2br($h('mensagem')) . '</i><br><a href="mailto:' . $h('email') . '">' . $h('email') . '</a>';
  $num = preg_replace('/\D/', '', isset($x['whatsapp']) ? $x['whatsapp'] : '');
  if (strlen($num) >= 8) echo ' · ' . $h('whatsapp');
  echo '</div>';
}
?>
<p class="note">"Abriram" conta uma vez por visita. Ir para o pagamento não quer dizer que pagou: as vendas confirmadas estão no Stripe.</p>
<?php
$grupos = array('Calculadora' => 'calc_', 'Página de links e links curtos' => array('site_', 'link_'), 'Formulário de pedido' => 'pedido_', 'Ferramentas de PDF' => 'ferr_', 'Página do Kit (9,90 €)' => 'ckpag_', 'Página da Orientação (35 €)' => 'orient_', 'Página de Serviços (análise grátis)' => 'serv_', 'Página do Currículo' => 'curr_', 'Fale conosco (formulário de contato)' => 'cont_', 'Kit Trabalhar em Portugal (R$ 47): página de venda' => 'kitbr_', 'Kit: página depois do pagamento e listas baixadas' => array('kit_acesso', 'lista_'), 'Página inicial do site' => array('home_', 'porta_', 'topo_'));
// origem das visitas (?de=nome nos links das automações)
$orig = array();
foreach ($T as $e => $n) { if (preg_match('/^de_([a-z0-9]+)_(.+)$/', $e, $mm)) { $tg = strtoupper($mm[1]); if (!isset($orig[$tg])) $orig[$tg] = array('abriu' => 0, 'mensagem' => 0, 'pagamento' => 0);
  if (strpos($mm[2], 'abriu') === 0) $orig[$tg]['abriu'] += $n; elseif ($mm[2] === 'mensagem') $orig[$tg]['mensagem'] += $n; elseif ($mm[2] === 'pagamento') $orig[$tg]['pagamento'] += $n; } }
echo '<h2>De onde vieram (automações e vídeos)</h2>';
if (!$orig) echo '<p class="note">Nada ainda neste período. Aparece aqui quem abre o site por um link com ?de=nome.</p>';
else { echo '<table><tr><td><b>Origem</b></td><td class="n">abriram</td><td class="n">mensagem</td><td class="n">pagamento</td></tr>'; arsort($orig);
  foreach ($orig as $tg => $o) echo '<tr><td>' . htmlspecialchars($tg) . '</td><td class="n">' . $o['abriu'] . '</td><td class="n">' . $o['mensagem'] . '</td><td class="n">' . $o['pagamento'] . '</td></tr>'; echo '</table>'; }
foreach ($grupos as $g => $ps) {
  $ps = (array)$ps; $rows = '';
  foreach ($T as $e => $n) { foreach ($ps as $p) if (strpos($e, $p) === 0) { $rows .= '<tr><td>' . htmlspecialchars(isset($L[$e]) ? $L[$e] : str_replace('_', ' ', $e)) . '</td><td class="n">' . $n . '</td></tr>'; } }
  echo '<h2>' . $g . '</h2>' . ($rows ? '<table>' . $rows . '</table>' : '<p class="note">Nada ainda neste período.</p>');
}
// tudo o que não entrou em nenhum grupo acima
$todos = array(); foreach ($grupos as $g => $ps) foreach ((array)$ps as $p) $todos[] = $p; $todos[] = 'de_';
$rows = ''; foreach ($T as $e => $n) { $ok = false; foreach ($todos as $p) if (strpos($e, $p) === 0) $ok = true; if (!$ok) $rows .= '<tr><td>' . htmlspecialchars(isset($L[$e]) ? $L[$e] : str_replace('_', ' ', $e)) . '</td><td class="n">' . $n . '</td></tr>'; }
echo '<h2>Outros cliques</h2>' . ($rows ? '<table>' . $rows . '</table>' : '<p class="note">Nada ainda neste período.</p>');
?>
<h2>Calculadora (residência permanente)</h2>
<div class="big">
  <div><b><?= v($T, 'calc_abriu') ?></b><span>abriram a calculadora</span></div>
  <div><b><?= pref($T, 'calc_resultado_') ?></b><span>chegaram até a data</span></div>
  <div><b><?= v($T, 'calc_quero_checklist') ?></b><span>viram o preço do checklist</span></div>
  <div><b><?= v($T, 'calc_pagar_checklist') + v($T, 'link_checklist') ?></b><span>foram para o pagamento do checklist</span></div>
</div>
<h2>Dia a dia: calculadora</h2>
<table><?php $i = 0; foreach ($data as $d => $ev) { if ($i++ >= 14) break;
  echo '<tr><td>' . date('d/m', strtotime($d)) . '</td><td class="n">' . (isset($ev['calc_abriu']) ? $ev['calc_abriu'] : 0) . ' abriram · ' . (isset($ev['calc_quero_checklist']) ? $ev['calc_quero_checklist'] : 0) . ' viram preço</td></tr>'; } ?></table>
</main></body></html>
