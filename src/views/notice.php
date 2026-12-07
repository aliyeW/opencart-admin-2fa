<?php
/** @var array $t @var callable $e @var string $heading @var string $message @var string $kind @var string $link @var string $link_text */
if (!isset($t, $e)) {
	http_response_code(404);
	exit;
}
$title = $heading;
?>
<h1><?php echo $e($heading); ?></h1>
<div class="alert <?php echo $kind === 'error' ? 'error' : 'ok'; ?>" role="<?php echo $kind === 'error' ? 'alert' : 'status'; ?>"><?php echo $e($message); ?></div>
<?php if ($link) { ?><a class="button" href="<?php echo $e($link); ?>"><?php echo $e($link_text); ?></a><?php } ?>
