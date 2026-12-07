<?php
/** @var array $t @var callable $e @var string $since @var int $codes_left @var bool $required @var string $action @var string $nonce @var string $error @var bool $move_open @var string $back @var string $username */
if (!isset($t, $e)) {
	http_response_code(404);
	exit;
}
$title = $t['heading_manage'];
?>
<h1><?php echo $e($t['heading_manage']); ?></h1>
<div class="alert ok"><?php echo $e(sprintf($t['text_status_on'], $since)); ?></div>
<p><?php echo $e(sprintf($t['text_codes_left'], $codes_left)); ?></p>
<?php if ($error) { ?><div class="alert error" role="alert"><?php echo $e($error); ?></div><?php } ?>
<form method="post" action="<?php echo $e($action); ?>" autocomplete="off">
	<input type="hidden" name="admin_2fa_nonce" value="<?php echo $e($nonce); ?>">
	<label for="admin-2fa-code"><?php echo $e($t['text_confirm_action']); ?></label>
	<input type="text" id="admin-2fa-code" name="admin_2fa_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 \-]{6,8}" maxlength="8" required>
	<button type="submit" name="admin_2fa_action" value="regenerate"><?php echo $e($t['button_regenerate']); ?></button>
	<?php if ($required) { ?>
	<p class="note"><small><?php echo $e($t['text_required_policy']); ?></small></p>
	<?php } else { ?>
	<button type="submit" name="admin_2fa_action" value="disable" class="secondary"><?php echo $e($t['button_disable']); ?></button>
	<?php } ?>
</form>
<details<?php echo $move_open ? ' open' : ''; ?>>
	<summary><?php echo $e($t['text_move']); ?></summary>
	<form method="post" action="<?php echo $e($action); ?>" autocomplete="off">
		<input type="hidden" name="admin_2fa_action" value="move">
		<input type="hidden" name="admin_2fa_nonce" value="<?php echo $e($nonce); ?>">
		<label for="admin-2fa-move-code" class="spaced"><?php echo $e($t['entry_move_code']); ?></label>
		<input type="text" id="admin-2fa-move-code" name="admin_2fa_code" autocapitalize="characters" spellcheck="false" maxlength="16" required<?php echo $move_open ? ' autofocus' : ''; ?>>
		<button type="submit" class="secondary"><?php echo $e($t['button_move']); ?></button>
	</form>
</details>
<div class="foot">
	<span><?php echo $e(sprintf($t['text_signed_in_as'], $username)); ?></span>
	<a href="<?php echo $e($back); ?>"><?php echo $e($t['text_back']); ?></a>
</div>
