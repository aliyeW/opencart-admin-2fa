<?php
/** @var array $t @var callable $e @var string $username @var string $action @var string $nonce @var string $error @var bool $recovery_open @var string $logout */
if (!isset($t, $e)) {
	http_response_code(404);
	exit;
}
$title = $t['heading_challenge'];
?>
<h1><?php echo $e($t['heading_challenge']); ?></h1>
<p><?php echo $e($t['text_challenge']); ?></p>
<?php if ($error) { ?><div class="alert error" role="alert"><?php echo $e($error); ?></div><?php } ?>
<form method="post" action="<?php echo $e($action); ?>" autocomplete="off">
	<input type="hidden" name="admin_2fa_action" value="verify">
	<input type="hidden" name="admin_2fa_nonce" value="<?php echo $e($nonce); ?>">
	<label for="admin-2fa-code"><?php echo $e($t['entry_code']); ?></label>
	<input type="text" id="admin-2fa-code" name="admin_2fa_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 \-]{6,8}" maxlength="8" required<?php echo $recovery_open ? '' : ' autofocus'; ?>>
	<button type="submit"><?php echo $e($t['button_verify']); ?></button>
</form>
<details<?php echo $recovery_open ? ' open' : ''; ?>>
	<summary><?php echo $e($t['text_use_recovery']); ?></summary>
	<form method="post" action="<?php echo $e($action); ?>" autocomplete="off">
		<input type="hidden" name="admin_2fa_action" value="verify">
		<input type="hidden" name="admin_2fa_nonce" value="<?php echo $e($nonce); ?>">
		<input type="hidden" name="admin_2fa_recovery" value="1">
		<label for="admin-2fa-recovery" class="spaced"><?php echo $e($t['entry_recovery']); ?></label>
		<input type="text" id="admin-2fa-recovery" name="admin_2fa_code" autocapitalize="characters" spellcheck="false" maxlength="16" placeholder="XXXXX-XXXXX" required<?php echo $recovery_open ? ' autofocus' : ''; ?>>
		<button type="submit" class="secondary"><?php echo $e($t['button_use_recovery']); ?></button>
	</form>
</details>
<div class="foot">
	<span><?php echo $e(sprintf($t['text_signed_in_as'], $username)); ?></span>
	<a href="<?php echo $e($logout); ?>"><?php echo $e($t['text_logout']); ?></a>
</div>
