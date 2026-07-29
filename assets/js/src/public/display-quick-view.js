const displayQuickView = ( product ) => {

    let viewportWidth = jQuery(window).width();
    console.log( viewportWidth );
    console.log( 'test 1' );
    if ( viewportWidth > 1200 ) {
        let leftOffset = ( viewportWidth - 900 ) / 2;

    }

    let nonce = '';
    if (
        'object' === typeof zypentoWooQuickView &&
        Object.prototype.hasOwnProperty.call( zypentoWooQuickView, "nonce" )
    ) {

        nonce = zypentoWooQuickView.nonce;

    }

    let wpRestNonce = '';
    if (
        'object' === typeof zypentoWooQuickView &&
        Object.prototype.hasOwnProperty.call( zypentoWooQuickView, "wpRestNonce" )
    ) {

        wpRestNonce = zypentoWooQuickView.wpRestNonce;

    }
    
    jQuery('.zypento-quick-view-woo-container').css({'display':'block'}).animate(
        {
            'opacity':1,
        },
        1000,
        function(){

            jQuery.ajax({

                type: 'POST',
                url: zypentoWooQuickView.api.fetch,
                data: {
                    'nonce': nonce,
                    'product': product,
                },
                beforeSend: function (xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', wpRestNonce);
                },
                timeout: 10000,
                success: function(jsonData) {
        
                    console.log(jsonData);

                    if (
                        Object.prototype.hasOwnProperty.call( jsonData, "result" ) &&
                        jsonData.result &&
                        Object.prototype.hasOwnProperty.call( jsonData, "data" ) &&
                        'object' === typeof jsonData.data
                    ) {

                        jQuery.each(jsonData.data, function(key, value){

                            if ( 'rating' === key ) {
                                jQuery('[data-type="rating"]').attr('data-rating', value);
                                return;
                            }

                            if ( 'images' === key ) { console.log(value, typeof value, 'object' === typeof value);
                                let images = '';
                                if ( 'object' === typeof value ) {
                                    jQuery.each(value, function(key, value){
                                        images += `<li class="splide__slide"><img src="${value}" /></li>`;
                                    });
                                }
                                jQuery('.zypento-quick-view-woo-images').find('.splide__list').html(images);
                                return;
                            }

                            jQuery('[data-type="' + key + '"]').text(value);

                        });
                        jQuery('.zypento-quick-view-woo-product-cart-add').attr('data-product', product);
                        jQuery('.zypento-quick-view-woo-product-cart-quantity').find('input').val('1');
                        new Splide( '.splide' ).mount();
                        jQuery('.zypento-quick-view-woo-overlay').css({'display':'none'});
                        jQuery('body').addClass('zypento-no-scroll');
                        jQuery('.zypento-quick-view-close').css({'display':'block'});
                        return;

                    }

                    jQuery('.zypento-quick-view-woo-overlay').find('.zypento-spinner').css({'display':'none'});
                    jQuery('.zypento-quick-view-woo-overlay').find('.zypento-message').css({'display':'none'});
                    jQuery('.zypento-quick-view-woo-overlay').find('.zypento-error').css({'display':'block'});
                    jQuery('.zypento-quick-view-close').css({'display':'block'});
                    jQuery('body').addClass('zypento-no-scroll');
        
                },
                error: function(xhr, status, error) {
        
                    jQuery('.zypento-quick-view-woo-overlay').find('.zypento-spinner').css({'display':'none'});
                    jQuery('.zypento-quick-view-woo-overlay').find('.zypento-message').css({'display':'none'});
                    jQuery('.zypento-quick-view-woo-overlay').find('.zypento-error').css({'display':'block'});
                    jQuery('.zypento-quick-view-close').css({'display':'block'});
        
                },
        
            });

            

        }
    );

}

export default displayQuickView;
