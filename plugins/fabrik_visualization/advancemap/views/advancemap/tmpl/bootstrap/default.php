<?php
/**
 * Bootstrap 5 Advance Map Viz Template
 *
 * @package      Joomla.Plugin
 * @subpackage   Fabrik.visualization.advancemap
 * @copyright    Copyright (C) 2005-2026  Media A-Team, Inc. - All rights reserved.
 * @license      GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

$row = $this->row;
$params = $this->params;

// Safe Width
$width = $params->get('fb_gm_mapwidth', '100%');
$width = ($width === '0' || $width === '') ? '100%' : $width;
if (!strstr($width, '%') && !strstr($width, 'px')) {
	$width .= 'px';
}

// Safe Height
$height = $params->get('fb_gm_mapheight', '400');
$height = ($height === '0' || $height === '') ? '400' : $height;
if (!strstr($height, 'px') && !strstr($height, 'vh') && !strstr($height, '%')) {
    $height .= 'px';
}
?>
<div id="<?php echo $this->containerId;?>" class="fabrikAdvanceMap fabrik_visualization container-fluid px-0">
	<?php if ($this->params->get('show-title', 1)) : ?>
		<h1 class="mb-4"><?php echo $row->label;?></h1>
	<?php endif; ?>
	
    <div class="lead mb-4"><?php echo $row->intro_text;?></div>

	<div style="display: none;">
		<?php echo $this->loadTemplate('filter'); ?>
	</div>
	
    <div class="row" id="<?php echo $this->containerId . '_sub';?>">
		<?php if ($this->sidebarPosition == '1') : ?>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
			        <?php echo $this->loadTemplate('sidebar'); ?>
                </div>
            </div>
        </div>
		<?php endif; ?>
		
        <div class="col">
            <div class="card shadow-sm border-0 position-relative">
			    <div id="table_map_<?php echo $this->containerId;?>" class="rounded w-100" style="width: <?php echo $width;?>; height: <?php echo $height;?>;"></div>
            </div>
		</div>
        
		<?php if ($this->sidebarPosition == '2') : ?>
        <div class="col-md-3 mt-3 mt-md-0 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
			        <?php echo $this->loadTemplate('sidebar'); ?>
                </div>
            </div>
        </div>
		<?php endif; ?>
	</div>
</div>

<?php foreach ($this->groupTemplates as $table => $templates) :
	foreach ($templates as $label => $content) :
		?>
		<div style="display:none" class="groupedContent groupedContent<?php echo $table . $label?>"><?php echo $content?></div>
		<?php
	endforeach;
endforeach;