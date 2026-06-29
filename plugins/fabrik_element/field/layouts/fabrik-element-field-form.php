<?php

defined('JPATH_BASE') or die;

use Joomla\Utilities\ArrayHelper;

// Add span with id so that element fxs work.
$d = $displayData;

$divClass = '';
$class = ArrayHelper::getValue($d->attributes, 'class', '');
$class = str_replace($d->sizeClass, '', $class);

for ($i = 1; $i <= 12; $i++) {
    if ($d->sizeClass === 'span' . $i) {
        $divClass = ' col-sm-' . $i;
    }
}

$start = $divClass === '' ? '' : '<div class="' . $divClass . '">';
$end = $divClass === '' ? '' : '</div>';
echo $start;

if ($d->scanQR) :
    $d->attributes['class'] .= ' qrcode-text';
	?>
    <style>
        .qrcode-text-btn {
            display: inline-block;
            height: 1em;
            width: 1em;
            background: url(<?php echo COM_FABRIK_LIVESITE; ?>media/com_fabrik/images/qr_icon.svg) 50% 50% no-repeat;
            cursor: pointer!important;
        }

        .qrcode-text-btn > input[type=file] {
            position: absolute;
            overflow: hidden;
            width: 1px;
            height: 1px;
            opacity: 0;
        }

        .qrcode-text {
            padding-right: 1.7em;
            margin-right: 0;
            vertical-align: middle;
			float:left;
        }

        .qrcode-text + .qrcode-text-btn {
            width: 1.7em;
            margin-left: -1.7em;
            vertical-align: middle;
        }
    </style>
<?php
endif;

// Determine if we need an input group wrapper
$hasInputGroup = (!empty($d->prefix) || !empty($d->suffix) || $d->scanQR);

if ($hasInputGroup) : ?>
	<div class="input-group">
<?php endif; ?>

	<?php if (!empty($d->prefix)) : ?>
		<span class="input-group-text"><?php echo $d->prefix; ?></span>
	<?php endif; ?>

	<input
		<?php foreach ($d->attributes as $key => $value) :
		echo $key . '="' . $value . '" ';
	endforeach;
		?> />

	<?php if (!empty($d->suffix)) : ?>
		<span class="input-group-text"><?php echo $d->suffix; ?></span>
	<?php endif; ?>

	<?php 
	if ($d->scanQR) :
	?>
		<label class="qrcode-text-btn">
			<input type="file"
				   accept="image/*"
				   capture="environment"
				   tabindex="-1"
				   id="<?php echo $d->attributes['id'] . '_qr_upload'; ?>"
			>
		</label>
	<?php
	endif;

if ($hasInputGroup) : ?>
	</div>
<?php endif; ?>

<?php echo $end; ?>