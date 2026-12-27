<?php /* $kind: ok or error. $html: the message, already escaped. admin.js makes the same thing in toast(). */ ?>
<div class="toast <?= $kind ?>"<?= $kind === 'error' ? ' role="alert"' : '' ?>><p><?= $html ?></p><button type="button" class="toast-close" aria-label="Close"></button></div>
