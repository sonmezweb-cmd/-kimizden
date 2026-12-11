<?php
// YALNIZ YEREL TEST: Claude Messages API taklidi. Gelen isteği tests/_out/anthropic_last.json'a yazar.
$body = file_get_contents('php://input');
@mkdir(__DIR__ . '/_out', 0777, true);
file_put_contents(__DIR__ . '/_out/anthropic_last.json', json_encode([
    'path' => $_SERVER['REQUEST_URI'], 'headers' => array_filter(getallheaders(), fn($k) => !in_array(strtolower($k), ["content-length","content-type","host","accept","user-agent","accept-encoding","connection"], true), ARRAY_FILTER_USE_KEY),
    'body' => json_decode($body, true),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$req = json_decode($body, true) ?: [];
$hdr = array_change_key_case(getallheaders());
if (in_array('bad-key', [$hdr['x-api-key'] ?? '', preg_replace('/^Bearer /', '', $hdr['authorization'] ?? '')], true)) {
    http_response_code(401); header('Content-Type: application/json');
    echo json_encode(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']]); exit;
}
preg_match('/Anahtar kelime: "([^"]+)"/u', (string)($req['messages'][0]['content'] ?? ''), $m);
$kw = $m[1] ?? 'dijital davetiye';
$para = str_repeat("Bu paragraf test amaçlı yazılmış uzun bir metindir ve davetiye hazırlığında dikkat edilecek noktaları anlatır. ", 4);
$html = "<h1>Başlık h2'ye dönmeli</h1><p>$para</p><h2>Neden dijital?</h2><p>$para <a href=\"{{koleksiyon}}\">temalarımıza göz atın</a> ve <a href=\"javascript:alert(1)\">kötü bağlantı</a>.</p>"
      . "<script>alert('x')</script><ul><li onclick=\"x()\">Madde bir</li><li>Madde iki</li></ul><h3>Alt başlık</h3><p style=\"color:red\">$para</p><img src=x onerror=alert(1)><blockquote>Özgün bir söz.</blockquote><p>$para</p>";
$out = ['title' => ucfirst($kw) . ': Kapsamlı Rehber', 'meta_description' => "$kw hakkında bilmeniz gerekenler: adım adım rehber, örnekler ve ipuçları.",
    'excerpt' => "$kw için pratik bir rehber.", 'body_html' => $html,
    'faq' => [['q' => 'Ne kadar sürede hazırlanır?', 'a' => 'Bilgiler tamamlandıktan sonra 24 saat içinde.'], ['q' => 'WhatsApp ile gönderilebilir mi?', 'a' => 'Evet, bağlantı olarak.']]];
header('Content-Type: application/json');
echo json_encode(['id' => 'msg_test_' . bin2hex(random_bytes(4)), 'type' => 'message', 'role' => 'assistant', 'model' => $req['model'] ?? 'x',
    'content' => [['type' => 'text', 'text' => json_encode($out, JSON_UNESCAPED_UNICODE)]],
    'stop_reason' => 'end_turn', 'stop_sequence' => null,
    'usage' => ['input_tokens' => 1200, 'output_tokens' => 3000, 'cache_creation_input_tokens' => 0, 'cache_read_input_tokens' => 0]]);
