<?php
/**
 * Bootstrap Google Map Viz Filter Template
 *
 * @package      Joomla.Plugin
 * @subpackage   Fabrik.visualization.googlemap
 * @copyright    Copyright (C) 2005-2020  Media A-Team, Inc. - All rights reserved.
 * @license      GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;

if ($this->showFilters) : ?>
<form method="post" name="filter" action="<?php echo $this->filterFormURL; ?>" class="fabrikAdvancedMapFilterForm">
	<div class="fabrikAdvancedMapFilterBox card shadow-lg border-0" style="display:none;">
		<div class="card-header bg-transparent border-bottom pt-2 pb-2 d-flex flex-wrap justify-content-between align-items-center">
			<h6 class="card-title mb-0 fw-bold"><i class="fas fa-search me-2 text-primary"></i><?php echo Text::_('Search & Filter'); ?></h6>
			<div class="d-flex gap-2 mt-2 mt-md-0">
				<button type="submit" class="btn btn-primary btn-sm fw-semibold fabrik_filter_submit">
					<i class="fas fa-filter me-1"></i><?php echo Text::_('COM_FABRIK_GO'); ?>
				</button>
				<button type="button" class="btn btn-light btn-sm text-muted clearFilters fw-semibold border">
					<i class="fas fa-times me-1"></i><?php echo Text::_('COM_FABRIK_CLEAR'); ?>
				</button>
			</div>
		</div>
		<div class="card-body p-3">
            <div class="row g-3">
				<?php foreach ($this->filters as $table => $filters) : ?>
					<?php if (!empty($filters)) : ?>
						<div class="col-12 mb-1 mt-2 text-muted small fw-bold text-uppercase border-bottom pb-1"><?php echo Text::_($table); ?></div>
						<?php foreach ($filters as $filter) : ?>
                            <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
								<label class="form-label small fw-semibold <?php echo $filter->required == 1 ? 'required' : ''; ?>"><?php echo $filter->label; ?></label>
								<div class="fabrik-filter-element">
									<?php echo $filter->element; ?>
								</div>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
				<?php endforeach; ?>
            </div>
		</div>
	</div>
</form>
<?php endif; ?>