import displayQuickView from './display-quick-view';

(function( $ ) {
	'use strict';

	$(function () {

        let zyptQuickViewLinkForBlock = `<p class="zypento-quick-view-woo-block-link"><span>${zypentoWooQuickView.labels.blockLink}</span></p>`;
        $('.wc-block-components-product-button[data-block-name="woocommerce/product-button"]').append(zyptQuickViewLinkForBlock);

        $('body').on('click', '.zypento-quick-view-woo-block-link', function(){
            let productId;
            let el = $(this).closest('.wc-block-product');
            console.log( 'line#14', typeof el, el.length, typeof el.length, (0 === el.length), ( 0 !== el.length ) );
            if ( 0 === el.length ) {
                console.log( 'line#16' );
                let el = $(this).closest('.wp-block-button');
                let elContent = el.attr('data-wc-context');
                console.log( elContent );
                if (
                    'undefined' === typeof elContent
                ) {
                    elContent = el.attr('data-wp-context');
                }
                console.log( elContent );
                productId = JSON.parse( elContent );
                if ( 'object' === typeof productId ) {
                    productId = productId.productId;
                }
            }
            if ( 0 !== el.length ) {
                console.log( 'line#24' );
                productId = el.attr('data-wc-key');
                if ( 'string' !== typeof productId ) {
                    productId = el.attr('data-wp-key');
                }
                if ( 'string' === typeof productId ) {
                    productId = productId.replace('product-item-', '');
                }
            }
            
            console.log( productId );
            displayQuickView( productId );
        });

        $('body').on('click', '.zypento-quick-view-close', function(){
            $('.zypento-quick-view-woo-container').css({'display':'block'}).animate(
                {
                    'opacity':0,
                },
                1000,
                function(){
                    $('.zypento-quick-view-woo-container').css({'display':'none'});
                    jQuery('.zypento-quick-view-woo-overlay').find('.zypento-spinner').css({'display':'inline-block'});
                    jQuery('.zypento-quick-view-woo-overlay').find('.zypento-message').css({'display':'block'});
                    jQuery('.zypento-quick-view-woo-overlay').find('.zypento-error').css({'display':'none'});
                    jQuery('.zypento-quick-view-woo-overlay').css({'display':'block'});
                    $('body').removeClass('zypento-no-scroll');
                }
            );
        });

        $('body').on('click', '.zypento-quick-view-woo-product-cart-quantity .zypento-plus', function(){
            let el = $(this).closest('.zypento-quick-view-woo-product-cart-quantity');
            let quantity = el.find('input').val();
            quantity++;
            el.find('input').val(quantity);
        });

        $('body').on('click', '.zypento-quick-view-woo-product-cart-quantity .zypento-minus', function(){
            let el = $(this).closest('.zypento-quick-view-woo-product-cart-quantity');
            let quantity = el.find('input').val();
            quantity--;
            el.find('input').val(quantity);
        });

        $('body').on('click', '.zypento-quick-view-woo-product-cart-add', function(){
            let el = $(this);
            let parent = $(this).closest('.zypento-quick-view-woo-product-cart');
            let message = parent.siblings('.zypento-quick-view-woo-product-cart-message');
            let quantity = parent.find('input').val();
            let product = el.attr('data-product');
            message.text('').attr('data-type', 'hidden');
            console.log(product, quantity, typeof quantity);
            if ( 'undefined' === typeof quantity || 0 === parseInt( quantity ) ) {
                message.attr('data-type', 'error');
                return;
            }

            jQuery.ajax({

                type: 'POST',
                url: zypentoWooQuickView.api.add,
                data: {
                    'nonce': zypentoWooQuickView.nonce,
                    'product': product,
                    'quantity': quantity,
                },
                beforeSend: function (xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', zypentoWooQuickView.wpRestNonce);
                },
                xhrFields: { withCredentials: true },
                timeout: 10000,
                success: function(jsonData) {
        
                    console.log(jsonData);

                    if (
                        'object' === typeof jsonData &&
                        Object.prototype.hasOwnProperty.call( jsonData, "result" ) &&
                        jsonData.result
                    ) {

                        message.text(zypentoWooQuickView.labels.added).attr('data-type', '');

                    }

                    if (
                        'object' !== typeof jsonData ||
                        ! Object.prototype.hasOwnProperty.call( jsonData, "result" ) ||
                        ! jsonData.result
                    ) {

                        message.text(zypentoWooQuickView.labels.error).attr('data-type', 'error');

                    }
        
                },
                error: function(xhr, status, error) {
        
                    message.text(zypentoWooQuickView.labels.error).attr('data-type', 'error');
        
                },
        
            });

        });

    });

})( jQuery );