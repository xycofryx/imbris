<?php
defined('JPATH_BASE') or die;
$d = $displayData;
$val = empty($d->value) ? '' : $d->value;
$readOnly = $d->allowTyping ? '' : 'readonly="readonly"';
?>

<div class="fabrikSubElementContainer advanceddate-container" id="<?php echo $d->id; ?>">
    <div class="input-group shadow-sm">
        <span class="input-group-text bg-white text-secondary">
            <i class="fa-regular <?php echo $d->showTime ? 'fa-clock' : 'fa-calendar-days'; ?>"></i>
        </span>
        <input type="text" 
               class="form-control fabrikinput advanceddate-input" 
               name="<?php echo $d->name; ?>" 
               id="<?php echo $d->id; ?>_input" 
               value="<?php echo $val; ?>" 
               placeholder="<?php echo $d->placeholder; ?>"
               <?php echo $readOnly; ?> 
               style="background-color: #fff;" />
    </div>
</div>