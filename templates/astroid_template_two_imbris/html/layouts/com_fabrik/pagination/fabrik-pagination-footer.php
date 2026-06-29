<?php
/**
 * Layout: List Pagination Footer
 *
 * @package     Joomla
 * @subpackage  Fabrik
 * @copyright   Copyright (C) 2005-2015 fabrikar.com - All rights reserved.
 * @license     GNU/GPL http://www.gnu.org/copyleft/gpl.html
 * @since       3.3.3
 */

 $d = $displayData;

 if ($d->showNav) :
 ?>
 <div class="list-footer container">
	 <div class="row pb-2 ">
		 <div class="">
			 <div class="input-group input-group-sm d-flex justify-content-center">
				 <span class="input-group-text">
					 <?php echo $d->label; ?>
				 </span>
				 <?php echo $d->list; ?>
				 <span class="input-group-text">
					 <?php echo $d->pagesCounter; ?>
				 </span>
			 </div>
		 </div>
	 </div>
 
	 <div class="row">
		 <div class="">
			 <?php echo $d->links; ?>
		 </div>
	 </div>
 
	 <input type="hidden" name="limitstart<?php echo $d->id; ?>" id="limitstart<?php echo $d->id; ?>" value="<?php echo $d->value; ?>" />
 </div>
 
 <?php else :
	 if ($d->showTotal) : ?>
	 <div class="list-footer container">
		 <div class="row">
			 <div class="">
				 <div class="input-group input-group-sm">
					 <span class="input-group-text"><?php echo $d->pagesCounter; ?></span>
				 </div>
			 </div>
		 </div>
	 </div>
 <?php
	 endif;
 endif;
 
