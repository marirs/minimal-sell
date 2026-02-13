/**
 * Minimal Sell — PayPal Checkout
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var container = document.getElementById('msell-paypal-button');
		if (!container || typeof msellData === 'undefined') {
			return;
		}

		// Wait for PayPal SDK to load
		var attempts = 0;
		var waitForPayPal = setInterval(function () {
			attempts++;
			if (typeof paypal !== 'undefined') {
				clearInterval(waitForPayPal);
				initPayPal();
			} else if (attempts > 50) {
				clearInterval(waitForPayPal);
				container.innerHTML = '<p style="color:#dc3545;">PayPal failed to load. Please check your Client ID in Settings → Minimal Sell.</p>';
			}
		}, 200);

		function initPayPal() {
			// Ensure price is a properly formatted string
			var price = parseFloat(msellData.price).toFixed(2);

			paypal.Buttons({
				style: {
					layout: 'vertical',
					color: msellData.buttonColor || 'blue',
					shape: 'rect',
					label: 'pay',
					height: 45
				},

				createOrder: function (data, actions) {
					return actions.order.create({
						intent: 'CAPTURE',
						purchase_units: [{
							amount: {
								value: price,
								currency_code: msellData.currency
							},
							description: document.title
						}]
					});
				},

				onApprove: function (data) {
					console.log('[MSELL] onApprove fired, orderID:', data.orderID);
					container.innerHTML = '<p>Processing payment...</p>';

					// Send order ID directly to server — no actions.order calls needed
					// onApprove only fires after successful payment approval
					var formData = new FormData();
					formData.append('action', 'msell_capture_payment');
					formData.append('post_id', msellData.postId);
					formData.append('transaction_id', data.orderID);
					formData.append('buyer_email', data.payerID || '');
					formData.append('amount_paid', price);
					formData.append('nonce', msellData.nonce);

					console.log('[MSELL] Sending AJAX to:', msellData.ajaxUrl);

					fetch(msellData.ajaxUrl, {
						method: 'POST',
						body: formData
					})
					.then(function (response) {
						console.log('[MSELL] AJAX status:', response.status);
						return response.text();
					})
					.then(function (text) {
						console.log('[MSELL] Server response:', text);

						var result;
						try {
							result = JSON.parse(text);
						} catch (e) {
							container.innerHTML = '<p style="color:#dc3545;">Invalid server response: ' + text.substring(0, 100) + '</p>';
							return;
						}

						if (result.success) {
							// Store token in cookie so page shows download on refresh
							if (result.data.token) {
								var expires = new Date();
								expires.setTime(expires.getTime() + (48 * 60 * 60 * 1000));
								document.cookie = 'msell_token_' + msellData.postId + '=' + result.data.token + ';expires=' + expires.toUTCString() + ';path=/;SameSite=Lax';
							}

							var buySection = document.querySelector('.msell-buy-section');
							if (buySection) {
								buySection.style.display = 'none';
							}

							var successDiv = document.getElementById('msell-success-message');
							if (successDiv) {
								successDiv.style.display = 'block';
								successDiv.className = 'msell-success';
								successDiv.innerHTML =
									'<h3>Payment Successful!</h3>' +
									'<p>Thank you for your purchase. A download link has also been sent to your email.</p>' +
									'<a href="' + result.data.download_url + '" class="msell-download-link">Download Now</a>';

								if (buySection) {
									buySection.parentNode.insertBefore(successDiv, buySection);
								}
							}
						} else {
							var msg = (result.data && result.data.message) ? result.data.message : 'Unknown error';
							console.error('[MSELL] Server error:', msg);
							container.innerHTML = '<p style="color:#dc3545;">Error: ' + msg + '</p>';
						}
					})
					.catch(function (err) {
						console.error('[MSELL] Fetch error:', err);
						container.innerHTML = '<p style="color:#dc3545;">Error: ' + err.message + '. If payment was completed, please contact support.</p>';
					});
				},

				onCancel: function () {
					console.log('Payment cancelled by user.');
				},

				onError: function (err) {
					console.error('PayPal error:', err);
					container.innerHTML = '<p style="color:#dc3545;">PayPal encountered an error. Please try again or contact support.</p>';
				}
			}).render('#msell-paypal-button');
		}
	});
})();
