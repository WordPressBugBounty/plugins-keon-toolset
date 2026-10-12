jQuery(document).ready(function($) {
    var baseThemeInstall = '';
    $(".ai-demo-import").click(function() {
        var base_html = direct_install.base_html;
        console.log(baseThemeInstall);
        if (baseThemeInstall !== 'bosa' && baseThemeInstall !== 'hello-shoppable') {
            $('body').append(base_html).addClass('keon-base-open');
            // Name the demo that is being imported in the promo sentence.
            var demoName = $.trim($(this).closest('.ai-item').find('.theme-name').text());
            if (demoName) {
                $('.base-install-demo-title').text(demoName);
            }
        }
    });
    $(document.body).on('click', '.close-base-notice', function() {
        $(".base-install-notice-outer").remove();
        $('body').removeClass('keon-base-open');
    });

    //install base theme
    $(document.body).on('click', '.install-base-theme', function() {
        var $btn = $(this);
        if ($btn.hasClass('updating-message')) {
            return; // Already working; ignore repeat clicks.
        }
        $btn.addClass('updating-message');
        $.ajax({
            type: "POST",
            url: direct_install.ajax_url,
            data: {
                action: 'install_base_theme',
                security: direct_install.nonce
            },
            success: function(response) {
                baseThemeInstall = response.data;
                $btn.removeClass('updating-message');
                $('.base-install-prompt').remove();
                $('.base-install-success').show();
                // Hand over to the import confirmation after a short countdown.
                var seconds = 5;
                var timer = setInterval(function() {
                    seconds--;
                    if (!$('.base-install-notice-outer').length) {
                        clearInterval(timer);
                        return;
                    }
                    if (seconds <= 0) {
                        clearInterval(timer);
                        $('.base-install-success .close-base-notice').trigger('click');
                        return;
                    }
                    $('.base-install-seconds').text(seconds);
                }, 1000);
            },
            error: function(xhr, ajaxOptions, thrownError) {
                $btn.removeClass('updating-message');
                console.log(thrownError);
            }
        });
    });
});