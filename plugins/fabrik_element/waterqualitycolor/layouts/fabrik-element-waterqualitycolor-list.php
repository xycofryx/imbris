<?php
defined('JPATH_BASE') or die;

$d = $displayData;

foreach ($d->data as $item)
{
	echo '<div class="d-flex align-items-center mb-1">';
	echo '<div class="rounded-circle shadow-sm me-2" style="width:20px; height:20px; border:1px solid #ccc; background-color:rgb(' . $item->rgb . ')" title="' . $item->label . '"></div>';
	echo '<span class="badge bg-secondary text-white">' . $item->label . '</span>';
	echo '</div>';
}