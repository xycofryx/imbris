<?php
defined('JPATH_BASE') or die;
use Joomla\CMS\Language\Text;

$d = $displayData;
$val = empty($d->value) ? '0,0,0' : $d->value;
?>

<div class="fabrikSubElementContainer" style="position:relative;">
	<input class="fabrikinput" type="hidden" name="<?php echo $d->name; ?>" id="<?php echo $d->id; ?>" value="<?php echo $val; ?>" />
	
	<div class="d-flex align-items-center">
		<div id="<?php echo $d->id; ?>_bgoutput" class="waterqualitycolor_bgoutput rounded-circle shadow-sm" 
		     style="cursor:pointer; border:2px solid #ccc; width:35px; height:35px; background-color:rgb(<?php echo $val; ?>); position:relative; z-index:10; transition: transform 0.2s;">
		</div>
		<span id="<?php echo $d->id; ?>_status_label" class="ms-3 fw-bold text-secondary" style="font-size:0.95rem;">
			<?php echo $d->label; ?>
		</span>
	</div>

<?php if ($d->editable) : ?>
	<div class="modal fade waterqualitycolor-widget" id="<?php echo $d->id; ?>_modal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-sm">
			<div class="modal-content shadow-lg border-0">
				
				<div class="modal-header border-bottom pb-2 mb-2">
					<div class="d-flex align-items-center">
						<div id="<?php echo $d->id; ?>_fgoutput" class="rounded-circle border border-secondary shadow-sm" 
							 style="width:20px; height:20px; margin-right:10px; background-color:rgb(<?php echo $val; ?>)"></div> 
						<h6 class="modal-title fw-bold text-dark"><?php echo Text::_('PLG_FABRIK_WATERQUALITYCOLOR_COLOUR');?></h6>
					</div>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="<?php echo $d->id; ?>_closebtn" style="font-size: 0.8rem;"></button>
				</div>
				
				<div class="modal-body pt-0">
					<?php if ($d->showPicker) : ?>
						<ul class="nav nav-pills nav-fill mb-3 bg-light rounded p-1" role="tablist" style="font-size: 0.85rem;">
							<li class="nav-item" role="presentation">
								<button class="nav-link active py-1" id="<?php echo $d->id; ?>-swatch-tab" data-bs-toggle="tab" data-bs-target="#<?php echo $d->id; ?>-swatch" type="button" role="tab" aria-selected="true"><?php echo Text::_('PLG_FABRIK_WATERQUALITYCOLOR_SWATCH'); ?></button>
							</li>
							<li class="nav-item" role="presentation">
								<button class="nav-link py-1" id="<?php echo $d->id; ?>-picker-tab" data-bs-toggle="tab" data-bs-target="#<?php echo $d->id; ?>-picker" type="button" role="tab" aria-selected="false"><?php echo Text::_('PLG_FABRIK_WATERQUALITYCOLOR_PICKER');?></button>
							</li>
						</ul>
						<div class="tab-content">
							<div class="tab-pane fade show active" id="<?php echo $d->id; ?>-swatch" role="tabpanel"></div>
							
							<div class="tab-pane fade" id="<?php echo $d->id; ?>-picker" role="tabpanel">
								<div class="row g-2">
									<div class="col-12 mb-2">
										<input type="color" class="form-control form-control-color w-100 shadow-sm" id="<?php echo $d->id; ?>_nativepicker" title="Visual Color Picker" style="height:45px;">
									</div>
									<div class="col-12 mb-2">
										<div class="input-group input-group-sm shadow-sm">
											<span class="input-group-text fw-bold text-secondary" style="width:50px;">HEX</span>
											<input type="text" class="form-control" id="<?php echo $d->id; ?>_hex">
										</div>
									</div>
									
									<div class="col-4">
										<div class="input-group input-group-sm shadow-sm">
											<span class="input-group-text text-danger fw-bold px-2">R</span>
											<input type="number" class="form-control px-1 text-center" id="<?php echo $d->id; ?>_r" min="0" max="255">
										</div>
									</div>
									<div class="col-4">
										<div class="input-group input-group-sm shadow-sm">
											<span class="input-group-text text-success fw-bold px-2">G</span>
											<input type="number" class="form-control px-1 text-center" id="<?php echo $d->id; ?>_g" min="0" max="255">
										</div>
									</div>
									<div class="col-4">
										<div class="input-group input-group-sm shadow-sm">
											<span class="input-group-text text-primary fw-bold px-2">B</span>
											<input type="number" class="form-control px-1 text-center" id="<?php echo $d->id; ?>_b" min="0" max="255">
										</div>
									</div>

									<div class="col-4">
										<div class="input-group input-group-sm shadow-sm mt-1">
											<span class="input-group-text text-secondary fw-bold px-2">H</span>
											<input type="number" class="form-control px-1 text-center" id="<?php echo $d->id; ?>_h" min="0" max="360">
										</div>
									</div>
									<div class="col-4">
										<div class="input-group input-group-sm shadow-sm mt-1">
											<span class="input-group-text text-secondary fw-bold px-2">S</span>
											<input type="number" class="form-control px-1 text-center" id="<?php echo $d->id; ?>_s" min="0" max="100">
										</div>
									</div>
									<div class="col-4">
										<div class="input-group input-group-sm shadow-sm mt-1">
											<span class="input-group-text text-secondary fw-bold px-2">L</span>
											<input type="number" class="form-control px-1 text-center" id="<?php echo $d->id; ?>_l" min="0" max="100">
										</div>
									</div>
								</div>
							</div>
						</div>
					<?php else : ?>
						<div class="tab-pane fade show active" id="<?php echo $d->id; ?>-swatch"></div>
					<?php endif; ?>
				</div>
				
			</div>
		</div>
	</div>
<?php endif;?>
</div>