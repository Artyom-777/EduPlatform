document.addEventListener('DOMContentLoaded', () => {
    const checkoutForm = document.querySelector('#cwc-checkout-form');
    const paymentElementContainer = document.querySelector('#cwc-payment-element');
    const paymentMessage = document.querySelector('#cwc-payment-message');
    const placeOrderButton = document.querySelector('#cwc-place-order');

    if (
        !checkoutForm ||
        !paymentElementContainer ||
        !paymentMessage ||
        !placeOrderButton ||
        typeof Stripe === 'undefined' ||
        typeof cwcCheckout === 'undefined'
    ) {
        return;
    }

    const stripe = Stripe(cwcCheckout.publishableKey);

    let elements = null;
    let paymentElement = null;
    let createdOrderId = null;
    let checkoutToken = null;
    let paymentReady = false;
    let isSubmitting = false;
    let isRedirecting = false;

    const getThankYouUrl = () => {
        if (!cwcCheckout.thankYouUrl) {
            throw new Error('Thank You page URL is not configured.');
        }

        const url = new URL(cwcCheckout.thankYouUrl, window.location.origin);

        url.searchParams.set('order_id', String(createdOrderId));
        url.searchParams.set('key', checkoutToken);

        return url.toString();
    };

    const showMessage = (message, isError = true) => {
        paymentMessage.textContent = message;
        paymentMessage.classList.toggle('is-error', isError);
        paymentMessage.classList.toggle('is-success', !isError);
    };

    const createOrder = async () => {
        const formData = new FormData(checkoutForm);

        formData.append('action', 'cwc_create_order');
        formData.append('nonce', cwcCheckout.nonce);

        const response = await fetch(cwcCheckout.ajaxUrl, {
            method: 'POST',
            body: formData,
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.data?.message || 'Unable to create order.'
            );
        }

        return {
            orderId: result.data.orderId,
            checkoutToken: result.data.checkoutToken,
        };
    };

    const createPaymentIntent = async (orderId, checkoutToken) => {
        const response = await fetch(cwcCheckout.ajaxUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'cwc_create_payment_intent',
                nonce: cwcCheckout.nonce,
                order_id: String(orderId),
                checkout_token: checkoutToken,
            }),
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.data?.message || 'Unable to initialize payment.'
            );
        }

        return result.data.clientSecret;
    };

    placeOrderButton.disabled = false;

    checkoutForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (isSubmitting) {
            return;
        }

        isSubmitting = true;
        placeOrderButton.disabled = true;

        try {
            // First stage: create order and initialize payment.
            if (!paymentReady) {
                if (!createdOrderId) {
                    showMessage('Creating your order...', false);
                
                    const orderData = await createOrder();
                
                    createdOrderId = orderData.orderId;
                    checkoutToken = orderData.checkoutToken;
                }

                showMessage('Initializing secure payment...', false);

                const clientSecret = await createPaymentIntent(
                    createdOrderId,
                    checkoutToken
                );

                if (!clientSecret) {
                    throw new Error('Payment initialization failed.');
                }

                elements = stripe.elements({
                    clientSecret,
                    appearance: {
                        theme: 'stripe',
                    },
                });

                paymentElement = elements.create('payment');
                paymentElement.mount('#cwc-payment-element');

                paymentReady = true;

                showMessage(
                    'Order created. Complete your payment details and click Place Order again.',
                    false
                );

                return;
            }

            // Second stage: confirm payment.
            showMessage('Processing payment...', false);

            const thankYouUrl = getThankYouUrl();

            const { error, paymentIntent } = await stripe.confirmPayment({
                elements,
                confirmParams: {
                    return_url: thankYouUrl,
                },
                redirect: 'if_required',
            });

            if (error) {
                throw new Error(error.message);
            }

            if (paymentIntent?.status === 'succeeded') {
                isRedirecting = true;
                window.location.assign(thankYouUrl);
                return;
            }
            
            if (paymentIntent?.status === 'processing') {
                isRedirecting = true;
                window.location.assign(thankYouUrl);
                return;
            }

            throw new Error(
                'Payment status: ' + (paymentIntent?.status || 'unknown')
            );

        } catch (error) {
            console.error('CWC Checkout error:', error);

            showMessage(
                error.message || 'An unexpected checkout error occurred.'
            );

        } finally {
            isSubmitting = false;
        
            if (!isRedirecting) {
                placeOrderButton.disabled = false;
            }
        }
    });
});
