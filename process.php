<?php
/**
 * Contact form handler for diegoduenas.es.
 * Called by js/custom.js (ajaxSubmit, POST, fields: name, email, phone, message).
 * Any 2xx answer shows the "sent" message on the page, any other answer shows the error message.
 */

// The recipient address is not in this file (the repository is public): it is read from
// contact-config.php, one level above the web root. See contact-config.example.php.
const CONTACT_CONFIG = __DIR__ . '/../contact-config.php';
const CONTACT_FROM = 'noreply@diegoduenas.es'; // must be on the site's domain: the mail relay only accepts senders it has validated
const CONTACT_DAILY_MAX  = 50; // upper bound on messages per day, all visitors together, so the form cannot be used to flood the mailbox
const CONTACT_QUOTA_FILE = '/var/www/diegoduenas.es/tmp/contact.quota';

function contact_field(string $key, int $max): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    // No control characters: they would allow injecting mail headers.
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
    return mb_substr($value, 0, $max);
}

function contact_fail(int $status): void
{
    http_response_code($status);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    contact_fail(405);
}

$name    = str_replace(["\r", "\n"], ' ', contact_field('name', 100));
$email   = str_replace(["\r", "\n"], '', contact_field('email', 254));
$phone   = str_replace(["\r", "\n"], ' ', contact_field('phone', 40));
$message = contact_field('message', 5000);

if ($name === '' || $message === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    contact_fail(422);
}

$config = is_file(CONTACT_CONFIG) ? include CONTACT_CONFIG : null;
$to     = is_array($config) ? (string) ($config['to'] ?? '') : '';
if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
    contact_fail(500);
}

// Daily quota, shared by all visitors.
$quota = fopen(CONTACT_QUOTA_FILE, 'c+');
if ($quota === false || !flock($quota, LOCK_EX)) {
    contact_fail(500);
}
[$day, $count] = array_pad(explode(' ', (string) stream_get_contents($quota)), 2, '0');
if ($day !== gmdate('Ymd')) {
    $day   = gmdate('Ymd');
    $count = '0';
}
if ((int) $count >= CONTACT_DAILY_MAX) {
    flock($quota, LOCK_UN);
    contact_fail(429);
}
ftruncate($quota, 0);
rewind($quota);
fwrite($quota, $day . ' ' . ((int) $count + 1));
fflush($quota);
flock($quota, LOCK_UN);
fclose($quota);

$body = "Nuevo mensaje:\r\n"
    . "name : $name\r\n"
    . "email : $email\r\n"
    . "phone : $phone\r\n"
    . "message : " . str_replace(["\r\n", "\r", "\n"], "\r\n", $message) . "\r\n";

$headers = [
    'From'                      => '"Web diegoduenas.es" <' . CONTACT_FROM . '>',
    'Reply-To'                  => $email,
    'MIME-Version'              => '1.0',
    'Content-Type'              => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => 'base64',
];

$subject = '=?UTF-8?B?' . base64_encode('Tiene un mensaje.') . '?=';

if (!mail($to, $subject, chunk_split(base64_encode($body)), $headers, '-f ' . CONTACT_FROM)) {
    contact_fail(500);
}

http_response_code(200);
header('Content-Type: text/plain; charset=UTF-8');
echo 'OK';
