/**
 * alg-wc-cs-block-notices.js
 *
 * Shows the "Additional notices" on the Cart and Checkout blocks.
 *
 * @version 2.3.0
 * @since   2.3.0
 *
 * @author WPFactory
 */

(function (data) {
	var shown = [];
	var last = "[]";

	data.subscribe(function () {
		var cart = data.select("wc/store/cart");
		if (!cart || !cart.hasFinishedResolution("getCartData")) {
			return;
		}

		var extension = cart.getCartData().extensions["alg-wc-cond-shipping"];
		var notices = (extension && extension.notices) || [];
		var current = JSON.stringify(notices);
		if (current === last) {
			return;
		}
		last = current;

		var context = document.querySelector(".wp-block-woocommerce-checkout")
			? "wc/checkout"
			: "wc/cart";
		var actions = data.dispatch("core/notices");

		shown.forEach(function (id) {
			actions.removeNotice(id, context);
		});
		shown = notices.map(function (content, i) {
			var id = "alg-wc-cond-shipping-" + i;
			actions.createNotice("info", content, {
				id: id,
				context: context,
				isDismissible: true,
				speak: false,
			});
			return id;
		});
	});
})(window.wp.data);
