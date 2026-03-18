<?php
// simple QR code via Google Chart
if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('Missing id');
}
$id = urlencode($_GET['id']);
// redirect to Google API image for caching simplicity
header('Content-Type: image/png');
readfile("https://chart.googleapis.com/chart?cht=qr&chs=200x200&chl={$id}");
