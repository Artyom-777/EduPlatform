document.addEventListener('DOMContentLoaded', () => {
    const thankYouPage = document.querySelector('.cwc-thank-you-page');

    if (
        !thankYouPage ||
        typeof cwcThankYou === 'undefined'
    ) {
        return;
    }

    const orderId = thankYouPage.dataset.orderId;
    const checkoutToken = thankYouPage.dataset.checkoutToken;

    const statusContainer = document.querySelector('#cwc-payment-status');
    const statusLabel = document.querySelector('#cwc-payment-status-label');

    if (!orderId || !checkoutToken || !statusContainer) {
        return;
    }

    const maxDuration = 5 * 60 * 1000;
    const pollingInterval = 3000;
    const startTime = Date.now();

    let isChecking = false;
    let isFinished = false;

    const updateStatus = (status) => {
        if (status === 'paid') {
            statusContainer.className = 'cwc-thank-you-success';

            statusContainer.replaceChildren();

            const heading = document.createElement('h1');
            heading.textContent = 'Thank you for your order!';

            const message = document.createElement('p');
            message.textContent = 'Your payment has been successfully received.';

            statusContainer.append(heading, message);

            if (statusLabel) {
                statusLabel.textContent = 'Paid';
            }

            isFinished = true;
            return;
        }

        if (['failed', 'canceled'].includes(status)) {
            statusContainer.className = 'cwc-thank-you-failed';

            statusContainer.replaceChildren();

            const heading = document.createElement('h1');
            heading.textContent = 'Payment not completed';

            const message = document.createElement('p');
            message.textContent = 'Your payment was not successful.';

            statusContainer.append(heading, message);

            if (statusLabel) {
                statusLabel.textContent =
                    status.charAt(0).toUpperCase() + status.slice(1);
            }

            isFinished = true;
            return;
        }

        if (statusLabel) {
            statusLabel.textContent =
                status.charAt(0).toUpperCase() + status.slice(1);
        }
    };

    const checkPaymentStatus = async () => {
        if (isChecking || isFinished) {
            return;
        }

        if (Date.now() - startTime >= maxDuration) {
            isFinished = true;
            return;
        }

        isChecking = true;

        try {
            const response = await fetch(cwcThankYou.ajaxUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'cwc_check_order_status',
                    nonce: cwcThankYou.nonce,
                    order_id: orderId,
                    checkout_token: checkoutToken,
                }),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                if (response.status === 400 || response.status === 403 || response.status === 404) {
                    isFinished = true;
                }

                return;
            }

            const paymentStatus = result.data?.paymentStatus;

            if (typeof paymentStatus !== 'string') {
                return;
            }

            updateStatus(paymentStatus);

        } catch (error) {
            console.error('CWC payment status error:', error);
        } finally {
            isChecking = false;
        }
    };

    // Poll only while the order is pending or processing.
    if (
        statusContainer.classList.contains('cwc-thank-you-pending')
    ) {
        checkPaymentStatus();

        const pollingTimer = setInterval(() => {
            if (isFinished) {
                clearInterval(pollingTimer);
                return;
            }

            checkPaymentStatus();
        }, pollingInterval);
    }
});
