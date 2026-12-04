<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
<footer class="app-footer">
  <span>Sinichi · Telehealth</span>
  <span><?= $privateTeamPreview ? 'Do not enter real patient or payment information on this site.' : 'Not for medical emergencies.' ?></span>
</footer>
