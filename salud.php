<?php
// Script de salud (Health Check) para HAProxy
http_response_code(200);
header('Content-Type: text/plain; charset=utf-8');
echo "OK";
?>
