jQuery(document).ready(function($) {

    // MAKE ALL FONT TO 12px
    $('.pagination a').css('font-size', '12px');



    // Apply to <select> and <textarea> elements
    $('select:not(.form-control), textarea:not(.form-control)').addClass('form-control form-control-sm');

    // BLACKOUT OVERLAY ON MODAL
    // Insert blackout overlay once
    if ($('.modal-blackout-overlay').length === 0) {
        $('body').append('<div class="modal-blackout-overlay"></div>');
    }

    // Handle addbutton click
    $(document).on('click', '.addbutton, .advanced-search-link, .fabrik_edit, .fabrik_view', function() {
        setTimeout(function() {
        var $modal = $('.fabrikWindow.modal:visible');
        if ($modal.length > 0) {
            $('.modal-blackout-overlay').fadeIn(200);

            // Remove blackout if modal is closed by Bootstrap
            $modal.off('hidden.bs.modal').on('hidden.bs.modal', function () {
            $('.modal-blackout-overlay').fadeOut(200);
            });

            // Bind Go Back button inside modal (wait till it's rendered)
            setTimeout(function() {
            $modal.find('button[name="Goback"], .goback').off('click.gobackfix').on('click.gobackfix', function() {
                console.log('Goback button inside modal clicked');
                $('.modal-blackout-overlay').fadeOut(200);
            });
            }, 200);
        }
        }, 300);
    });

    // // Remove blackout if .closeFabWin is clicked
    // $(document).on('click', 'a.closeFabWin, button.save', function() {
    //     console.log('CloseFabWin clicked');
    //     $('.modal-blackout-overlay').fadeOut(200);
    // });

    $(document).on('click', 'a.closeFabWin, button.save', function(e) {
        e.preventDefault(); // Stop default action (like page refresh)
        console.log('Close/Save clicked');
        
        $('.modal-blackout-overlay').fadeOut(200);
        
        // If you need to manually trigger your AJAX here:
        // myAjaxSaveFunction(); 
    });

    // ADD form-control-sm to ADD EDIT AND
    // $(document).on('mousemove', function () {
    //     $('input[type="text"]:not(.form-control-sm), ' +
    //         'input[type="email"]:not(.form-control-sm), ' +
    //         'input[type="number"]:not(.form-control-sm), ' +
    //         'input[type="password"]:not(.form-control-sm), ' +
    //         'input[type="search"]:not(.form-control-sm), ' +
    //         'input[type="tel"]:not(.form-control-sm), ' +
    //         'input[type="url"]:not(.form-control-sm), ' +
    //         'input[type="date"]:not(.form-control-sm), ' +
    //         'input[type="datetime-local"]:not(.form-control-sm), ' +
    //         'input[type="month"]:not(.form-control-sm), ' +
    //         'input[type="time"]:not(.form-control-sm), ' +
    //         'input[type="week"]:not(.form-control-sm), ' +
    //         'select:not(.form-control-sm)')
    //         .addClass('form-control form-control-sm');
    //     $('select').addClass('form-select form-select-sm');           
    // });


    // ON MOUSE MOVE replace validation ICON 
    $(document).ready(function () {
        $(document).on('mousemove', function () {
            $("label span.small").removeClass("icon-eye-open").addClass("fa-asterisk text-danger");
            $(".plg-googlemap .fabrikElement").removeClass("col-sm-10").addClass("col-sm-12");
        });
    }); 

});