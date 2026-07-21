<?php
// Serves a simple grey avatar SVG with correct MIME type
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=86400');
echo '<svg xmlns="http://www.w3.org/2000/svg" width="110" height="110" viewBox="0 0 110 110">
  <circle cx="55" cy="55" r="55" fill="#cbd5e1"/>
  <circle cx="55" cy="42" r="20" fill="#94a3b8"/>
  <ellipse cx="55" cy="95" rx="32" ry="22" fill="#94a3b8"/>
</svg>';
?>
