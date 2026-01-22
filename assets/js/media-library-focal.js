jQuery(document).ready(function($) {
    'use strict';

    // Handle open focal picker button
    $(document).on('click', '.dir-open-focal-picker', function(e) {
        e.preventDefault();
        var $button = $(this);
        var $wrap = $button.closest('.dir-focal-point-picker-wrap');
        var $preview = $wrap.find('.dir-focal-preview');
        
        if ($preview.is(':visible')) {
            $preview.slideUp();
            $button.text('Set Focal Point Visually');
        } else {
            $preview.slideDown();
            $button.text('Hide Focal Point Picker');
        }
    });

    // Handle image click to set focal point
    $(document).on('click', '.dir-focal-image', function(e) {
        var $img = $(this);
        var $wrap = $img.closest('.dir-focal-point-picker-wrap');
        var offset = $img.offset();
        var width = $img.width();
        var height = $img.height();
        
        var x = ((e.pageX - offset.left) / width) * 100;
        var y = ((e.pageY - offset.top) / height) * 100;
        
        x = Math.round(Math.max(0, Math.min(100, x)));
        y = Math.round(Math.max(0, Math.min(100, y)));
        
        // Update marker position
        $wrap.find('.dir-focal-marker').css({
            left: x + '%',
            top: y + '%'
        });
        
        // Update display
        $wrap.find('.dir-focal-x-display').text(x);
        $wrap.find('.dir-focal-y-display').text(y);
        
        // Update hidden fields
        $('input[id$="dir_focal_point_x"]').val(x);
        $('input[id$="dir_focal_point_y"]').val(y);
    });

    // Handle reset button
    $(document).on('click', '.dir-reset-focal', function(e) {
        e.preventDefault();
        var $wrap = $(this).closest('.dir-focal-point-picker-wrap');
        
        // Reset to center
        $wrap.find('.dir-focal-marker').css({
            left: '50%',
            top: '50%'
        });
        
        $wrap.find('.dir-focal-x-display').text('50');
        $wrap.find('.dir-focal-y-display').text('50');
        
        $('input[id$="dir_focal_point_x"]').val(50);
        $('input[id$="dir_focal_point_y"]').val(50);
    });

    // Handle apply button
    $(document).on('click', '.dir-apply-focal', function(e) {
        e.preventDefault();
        var $button = $(this);
        var originalText = $button.text();
        
        $button.text('Applied!').prop('disabled', true);
        
        setTimeout(function() {
            $button.text(originalText).prop('disabled', false);
        }, 2000);
    });
});
