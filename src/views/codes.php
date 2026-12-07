<?php
/** @var array $t @var callable $e @var string[] $codes @var string $continue @var string $issuer @var string $cspNonce */
if (!isset($t, $e)) {
	http_response_code(404);
	exit;
}
$title = $t['heading_codes'];
$file = $t['codes_file_title'] . ($issuer !== '' ? ' - ' . $issuer : '') . "\n\n" . implode("\n", $codes) . "\n";
?>
<h1><?php echo $e($t['heading_codes']); ?></h1>
<p><?php echo $e($t['text_codes']); ?></p>
<ul class="codes" aria-label="<?php echo $e($t['heading_codes']); ?>">
	<?php foreach ($codes as $code) { ?><li><?php echo $e($code); ?></li><?php } ?>
</ul>
<div class="row noprint">
	<button type="button" class="secondary" data-admin2fa="copy"><?php echo $e($t['button_copy']); ?></button>
	<a class="button secondary" download="recovery-codes.txt" href="data:text/plain;charset=utf-8,<?php echo $e(rawurlencode($file)); ?>"><?php echo $e($t['button_download']); ?></a>
	<button type="button" class="secondary" data-admin2fa="print"><?php echo $e($t['button_print']); ?></button>
</div>
<a class="button noprint" href="<?php echo $e($continue); ?>"><?php echo $e($t['button_continue']); ?></a>
<script nonce="<?php echo $e($cspNonce); ?>">
(function () {
	var text = <?php echo json_encode($file, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	var copied = <?php echo json_encode($t['text_copied'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	document.addEventListener('click', function (event) {
		var target = event.target.closest('[data-admin2fa]');
		if (!target) return;
		if (target.getAttribute('data-admin2fa') === 'print') { window.print(); return; }
		if (navigator.clipboard) {
			navigator.clipboard.writeText(text).then(function () { target.textContent = copied; });
		}
	});
}());
</script>
