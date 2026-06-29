<?php
/**
 * Bootstrap Tabs Form Template
 *
 * @package     Joomla
 * @subpackage  Fabrik
 * @copyright   Copyright (C) 2005-2020  Media A-Team, Inc. - All rights reserved.
 * @license     GNU/GPL http://www.gnu.org/copyleft/gpl.html
 * @since       3.1
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

// Register FontAwesome for UI icons safely
$wa = \Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager();
$wa->registerStyle('custom-fontawesome-picker', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css');
$wa->useStyle('custom-fontawesome-picker');

$form = $this->form;
$model = $this->getModel();
$groupTmpl = $model->editable ? 'group' : 'group_details';

// Determine if we are loaded inside the Map Bubble iframe
$app = \Joomla\CMS\Factory::getApplication();
$isMapBubble = $app->input->getInt('is_map_bubble', 0);

// Hide empty error boxes completely using CSS display none
$active = ($form->error != '') ? '' : ' d-none';

if ($model->isMultiPage() && FabrikHelperHTML::isDebug())
{
	$app = Factory::getApplication();
	$app->enqueueMessage(Text::_('COM_FABRIK_ERR_TAB_FORM_TEMPLATE_INCOMPATIBLE_WITH_MULTIPAGE_FORMS'), 'error');
}

if ($this->params->get('show_page_heading', 1)) : ?>
	<div class="componentheading<?php echo $this->params->get('pageclass_sfx')?>">
	<?php echo $this->escape($this->params->get('page_heading')); ?>
	</div>
<?php
endif;

if ($this->params->get('show-title', 1)) :?>
	<div class="page-header fabrikPageHeader">
        <h4><?php echo $form->label;?></h4>
	</div>
<?php
endif;

echo $form->intro;
?>
<form method="post" <?php echo $form->attribs?>>
<?php
echo $this->plugintop;
?>

<?php if ($isMapBubble): ?>
<style>
    /* UI/UX Optimization for Map Bubble */
    .fabrikActions, .page-header, .fabrikPageHeader, .componentheading { 
        display: none !important; 
    }
    
    html, body { 
        padding: 0 !important;
        margin: 0 !important;
        background-color: transparent !important;
    }

    #imbris-tab-content-wrapper {
        padding: 10px 15px !important;
        margin: 0px !important;
    }

    /* Force col-12 behavior inside the map bubble for responsive vertical stacking */
    .row-fluid .col-sm-4, 
    .row-fluid .col-sm-8,
    .row-fluid .col-md-4,
    .row-fluid .col-md-8,
    .row-fluid .span4,
    .row-fluid .span8 {
        width: 100% !important;
        float: none !important;
        display: block !important;
        margin-left: 0 !important;
        margin-bottom: 5px;
    }
    
    .row-fluid .col-sm-4,
    .row-fluid .col-md-4,
    .row-fluid .span4 { 
        font-weight: bold; 
        color: #444; 
        margin-bottom: 2px;
        padding-top: 10px;
    }
    
    .row-fluid .col-sm-8,
    .row-fluid .col-md-8,
    .row-fluid .span8 {
        margin-bottom: 10px;
    }
    
    .row-fluid { 
        margin-bottom: 5px !important; 
        border-bottom: 1px solid #f0f0f0;
    }
    .row-fluid:last-child {
        border-bottom: none;
    }
</style>
<?php endif; ?>

<div class="fabrikMainError alert alert-danger alert-dismissible fabrikError <?php echo $active; ?>" style="<?php echo ($form->error != '') ? '' : 'display: none !important;'; ?>">
	<button class="btn-close" data-bs-dismiss="alert" aria-label="<?php echo Text::_('JCLOSE'); ?>"></button>
	<?php echo $form->error?>
</div>

<div class="row-fluid nav">
	<div class="col-sm-6 pull-right">
		<?php
		echo $this->loadTemplate('buttons');
		?>
	</div>
	<div class="col-sm-6">
		<?php
		echo $this->loadTemplate('relateddata');
		?>
	</div>
</div>

<?php
$i = 0;
$tabs = array();
$is_err = false;
$db = \Joomla\CMS\Factory::getDbo();

foreach ($this->groups as $group) :
	foreach ($group->elements as $element) {
		if ($element->error != '') {
			$is_err = true;
			break;
		}
	}
	$err_class = $is_err ? ' fabrikErrorGroup' : '';
	$tabId = $this->form->id . '_' . (int)$this->rowid . '_' . $i;
	
	$query = $db->getQuery(true)
		->select($db->quoteName('params'))
		->from($db->quoteName('#__fabrik_groups'))
		->where($db->quoteName('id') . ' = ' . (int)$group->id);
	$db->setQuery($query);
	$rawParams = $db->loadResult();
	
	$groupRegistry = new \Joomla\Registry\Registry($rawParams);
	$groupIcon = $groupRegistry->get('group_icon', '');

	$iconHtml = '';
	if (!empty($groupIcon)) {
		$iconHtml = '<i class="' . htmlspecialchars($groupIcon, ENT_QUOTES, 'UTF-8') . ' me-2"></i>';
	}

	if (!$model->isMultiPage() || $i === 0 || $group->splitPage) :
		$is_err = false;
		$tab = new stdClass;
		$tab->id = 'group' . $group->id . '_tab';
		$tab->class = $err_class;
		$tab->css = $group->css;
		$tab->href = 'group-tab' . $tabId;
		$tab->label = $iconHtml . (!empty($group->title) ? $group->title : $group->name);
		$tabs[] = $tab;
		$i ++;
	endif;
endforeach;

echo FabrikHelperHTML::getLayout('fabrik-tabs')->render((object) array('tabs' => $tabs));
?>

<div class="tab-content" id="imbris-tab-content-wrapper">
	<?php

	$i = 0;
	foreach ($this->groups as $group) :
		$this->group = $group;
		$tabId = $this->form->id . '_' . (int)$this->rowid . '_' . $i;
		$class = 'group' . $group->id . '_tab_content';

		if ($i == 0 || !$model->isMultiPage() || $group->splitPage) :
			if ($i != 0) :
				echo '</div>';
			endif;
			?>
			<div role="tabpanel" class="<?php echo $class; ?> tab-pane<?php if ($i == 0) echo " active"?>" id="group-tab<?php echo $tabId;?>">
			<?php
			$i++;
		endif; ?>
			<fieldset class="<?php echo $group->class; ?>" id="group<?php echo $group->id;?>" style="<?php echo $group->css;?>">
				<?php
				$query = $db->getQuery(true)
					->select($db->quoteName('params'))
					->from($db->quoteName('#__fabrik_groups'))
					->where($db->quoteName('id') . ' = ' . (int)$group->id);
				$db->setQuery($query);
				$rawParams = $db->loadResult();
				
				$groupRegistry = new \Joomla\Registry\Registry($rawParams);
				$groupIcon = $groupRegistry->get('group_icon', '');

				$iconHtml = '';
				if (!empty($groupIcon)) {
					$iconHtml = '<i class="' . htmlspecialchars($groupIcon, ENT_QUOTES, 'UTF-8') . ' me-2"></i>';
				}

				if ($group->showLegend) : ?>
					<legend class="legend mt-3"><?php echo $iconHtml . $group->title;?></legend>
				<?php
				endif;

				if (!empty($group->intro)) : ?>
					<div class="groupintro"><?php echo $group->intro ?></div>
				<?php
				endif;

				$this->elements = $group->elements;
				echo $this->loadTemplate($group->tmpl);

				if (!empty($group->outro)) : ?>
					<div class="groupoutro"><?php echo $group->outro ?></div>
				<?php
				endif;
			?>
			</fieldset>
		<?php
	endforeach;
	?>
	</div>
</div>

<style>
/* Remove bullet dots universally from file uploads and regular lists in forms */
.fabrikElement ul, 
.fabrikElement li,
ul.fabrikRepeatData,
ul.fabrikRepeatData li {
    list-style: none !important;
    list-style-type: none !important;
    padding-left: 0 !important;
    margin-left: 0 !important;
}

/* Elegant Attachment styling */
.imbris-attachment-li {
    margin-bottom: 8px !important;
    display: block !important;
}
.imbris-attachment-btn {
    display: inline-flex !important;
    align-items: center;
    padding: 8px 15px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    color: #495057;
    text-decoration: none !important;
    font-weight: 500;
    font-size: 0.9rem;
    transition: all 0.2s ease;
    word-break: break-all;
}
.imbris-attachment-btn:hover {
    background: #e9ecef;
    border-color: #ced4da;
    color: #0d6efd;
    transform: translateY(-1px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}
.imbris-attachment-btn i {
    font-size: 1.1rem;
    color: #6c757d;
}
.imbris-attachment-btn:hover i {
    color: #0d6efd;
}

/* Smart Media Grid - 4-in-a-row smaller thumbnails */
.imbris-media-grid {
    display: grid !important;
    grid-template-columns: repeat(4, 1fr) !important;
    gap: 8px !important;
    margin: 15px 0 5px 0 !important;
    padding: 0 !important;
    list-style: none !important;
    width: 100% !important;
}
@media (max-width: 768px) {
    .imbris-media-grid { grid-template-columns: repeat(3, 1fr) !important; }
}
@media (max-width: 576px) {
    .imbris-media-grid { grid-template-columns: repeat(2, 1fr) !important; }
}
.imbris-media-item {
    position: relative !important;
    border-radius: 4px !important;
    overflow: hidden !important;
    margin: 0 !important;
    height: 100px !important;
    background: #111;
    display: block !important;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    cursor: pointer !important;
}
.imbris-gallery-item {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    display: block !important;
    transition: transform 0.3s ease;
}
.imbris-media-item:hover .imbris-gallery-item {
    transform: scale(1.08);
}
.video-play-btn {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: #fff;
    font-size: 2rem;
    text-shadow: 0 0 10px rgba(0,0,0,0.7);
    pointer-events: none;
}
</style>

<script type="text/javascript">
function initImbrisMediaGrid() {
    var wrapper = document.getElementById('imbris-tab-content-wrapper');
    if (!wrapper) return;

    var allMediaSlides = [];
    var slideIndex = 0;

    var elements = wrapper.querySelectorAll('.fabrikElement');
    
    elements.forEach(function(el) {
        if (el.dataset.mediaProcessed === 'true') return;
        
        var allLinks = Array.from(el.querySelectorAll('a, img:not(.imbris-gallery-item), video:not(.imbris-gallery-item)'));
        var mediaNodes = [];

        allLinks.forEach(function(node) {
            if (node.closest('.fabrikMap') || node.closest('.googlemap')) return;
            
            var src = node.href || node.src;
            if (!src) return;
            
            var isMedia = src.match(/\.(jpeg|jpg|gif|png|webp|bmp|mp4|webm|ogg|mov)(?:\?|$)/i);
            var isFabrikDownload = src.indexOf('plugin=fileupload') > -1 || src.indexOf('download=1') > -1;
            var isDocument = src.match(/\.(pdf|doc|docx|xls|xlsx|ppt|pptx|zip|rar|txt|csv)(?:\?|$)/i);

            if (isMedia || node.tagName.toLowerCase() === 'img' || node.tagName.toLowerCase() === 'video') {
                mediaNodes.push(node);
            } else if (isDocument || isFabrikDownload) {
                // IT'S AN ATTACHMENT - Style it elegantly instead of hiding it
                if (!node.classList.contains('imbris-attachment-btn')) {
                    node.classList.add('imbris-attachment-btn');
                    if (!node.querySelector('.fa-paperclip')) {
                        var originalText = node.textContent.trim();
                        node.innerHTML = '<i class="fas fa-paperclip me-2"></i> <span>' + originalText + '</span>';
                    }
                    var li = node.closest('li');
                    if (li) li.classList.add('imbris-attachment-li');
                }
            }
        });

        if (mediaNodes.length > 0) {
            var grid = document.createElement('div');
            grid.className = 'imbris-media-grid';
            
            mediaNodes.forEach(function(node) {
                var src = node.href || node.src;
                var isImg = src.match(/\.(jpeg|jpg|gif|png|webp|bmp)(?:\?|$)/i) || node.tagName.toLowerCase() === 'img';
                
                var item = document.createElement('div');
                item.className = 'imbris-media-item';

                // Photo vs Video thumbnail generation
                if (isImg) {
                    allMediaSlides.push('<img src="' + src + '" style="max-width:90vw;max-height:90vh;object-fit:contain;border-radius:6px;box-shadow:0 10px 25px rgba(0,0,0,0.5);">');
                    item.innerHTML = '<img src="' + src + '" class="imbris-gallery-item">';
                } else {
                    var thumbSrc = src.split('#')[0] + '#t=0.1';
                    allMediaSlides.push('<video src="' + src.split('#')[0] + '" controls autoplay style="max-width:90vw;max-height:90vh;border-radius:6px;box-shadow:0 10px 25px rgba(0,0,0,0.5);outline:none;"></video>');
                    item.innerHTML = '<div class="imbris-gallery-item" style="position:relative; width:100%; height:100%; background:#000;"><video src="' + thumbSrc + '" style="width:100%; height:100%; object-fit:cover;" muted playsinline></video><div class="video-play-btn">►</div></div>';
                }

                item.dataset.slideIndex = slideIndex++;
                item.onclick = function(e) {
                    e.preventDefault(); e.stopPropagation();
                    openVanillaSlider(parseInt(this.dataset.slideIndex), allMediaSlides);
                };

                grid.appendChild(item);
                
                // Hide original media node
                node.style.display = 'none';
                
                // Specifically hide list items that ONLY contained the media node link
                var li = node.closest('li');
                if (li) {
                    li.style.listStyle = 'none';
                    var remainingText = li.textContent.trim();
                    if (remainingText === '' || remainingText === node.textContent.trim()) {
                        li.style.display = 'none';
                    }
                }
            });

            el.appendChild(grid);
        }
        
        el.dataset.mediaProcessed = 'true';
    });
}

function openVanillaSlider(index, slides) {
    // Cross-iframe: Uses parent document for true full-screen UX
    var targetDoc = (window !== window.parent) ? window.parent.document : document;

    if (!targetDoc.getElementById('imbrisVanillaSlider')) {
        var sliderHtml = '<div id="imbrisVanillaSlider" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; z-index:10000000; background:rgba(0,0,0,0.95); align-items:center; justify-content:center;">' +
            '<span id="ivsClose" style="position:absolute; top:20px; right:30px; color:#fff; font-size:50px; cursor:pointer; font-family:sans-serif; line-height:1;">×</span>' +
            '<div id="ivsPrev" style="position:absolute; left:30px; color:#fff; font-size:60px; cursor:pointer; user-select:none;">❮</div>' +
            '<div id="ivsNext" style="position:absolute; right:30px; color:#fff; font-size:60px; cursor:pointer; user-select:none;">❯</div>' +
            '<div id="ivsContent" style="display:flex; align-items:center; justify-content:center; width:85%; height:85%;"></div></div>';
        targetDoc.body.insertAdjacentHTML('beforeend', sliderHtml);
        targetDoc.getElementById('ivsClose').onclick = function() { 
            targetDoc.getElementById('imbrisVanillaSlider').style.display = 'none';
            targetDoc.getElementById('ivsContent').innerHTML = ''; // Stops video playback safely
        };
    }
    
    var current = index;
    var render = function(i) { targetDoc.getElementById('ivsContent').innerHTML = slides[i]; };
    
    targetDoc.getElementById('ivsPrev').onclick = function() { current = (current > 0) ? current - 1 : slides.length - 1; render(current); };
    targetDoc.getElementById('ivsNext').onclick = function() { current = (current < slides.length - 1) ? current + 1 : 0; render(current); };
    
    targetDoc.getElementById('imbrisVanillaSlider').style.display = 'flex';
    render(current);
}

// Execute safely on static and dynamic loads
if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', initImbrisMediaGrid); } else { initImbrisMediaGrid(); }
var mediaObs = new MutationObserver(initImbrisMediaGrid);
mediaObs.observe(document.body, { childList: true, subtree: true });
</script>

<?php
if ($model->editable) : ?>
<div class="fabrikHiddenFields">
	<?php echo $this->hiddenFields; ?>
</div>
<?php
endif;
?>
<hr>
<?php
echo $this->pluginbottom;
echo $this->loadTemplate('actions');
?>
</form>
<?php
echo $form->outro;
echo $this->pluginend;
echo FabrikHelperHTML::keepalive();
?>