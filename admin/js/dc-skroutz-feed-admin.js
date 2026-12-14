jQuery(function($) {
	'use strict';

	$('.xml-feed-for-skroutz-for-woocommerce-settings select.select-woo-input').selectWoo({width: '300px'});

	const minutesInput = $('.dicha-skroutz-cron-minute-input-wrapper');

	$('#dicha_skroutz_feed_cron_hour').on('change', function() {
		$(this).val() < 1 ? minutesInput.hide() : minutesInput.show();
	});

	// Optional product data: the tag select only for Product tag, the meta key only for Custom field, the line about the
	// product page only for Field on the product page, the fixed text for any source but Not used.
	function toggleOptionalInputs() {
		const field = $(this).closest('.dicha-skroutz-optional-field');
		const source = $(this).val();

		field.find('.dicha-skroutz-optional-tag').toggle('tag' === source);
		field.find('.dicha-skroutz-optional-plugin').toggle('plugin_field' === source);
		field.find('.dicha-skroutz-optional-meta').toggle('meta' === source);
		field.find('.dicha-skroutz-optional-text').toggle('' !== source);
	}

	$('.dicha-skroutz-optional-source').on('change', toggleOptionalInputs).each(toggleOptionalInputs);

	// The two buttons of the feed URL box: send the form only after the person confirms the question printed on it.
	$('form[data-dicha-skroutz-confirm]').on('submit', function(event) {
		if (!window.confirm($(this).attr('data-dicha-skroutz-confirm'))) {
			event.preventDefault();
		}
	});

	// Copy URL button: the Clipboard API on a secure page, a temporary textarea otherwise, the selected text as the last resort.
	$('.dicha-skroutz-copy-url').on('click', function() {
		const button = $(this);
		const text = button.attr('data-url');

		// The original label is kept once per button, the restore timer too, so quick clicks never store a message as the label.
		if (undefined === button.data('label')) {
			button.data('label', button.text());
		}
		clearTimeout(button.data('timer'));
		button.text(button.data('label'));

		function done(message, restore) {
			button.text(message);
			wp.a11y.speak(message);
			if (restore) {
				button.data('timer', setTimeout(function() {
					button.text(button.data('label'));
				}, 2000));
			}
		}

		function fallback() {
			const area = $('<textarea readonly>').val(text).css({position: 'fixed', top: 0, opacity: 0}).appendTo('body');
			let copied = false;

			area.trigger('select');
			try {
				copied = document.execCommand('copy');
			} catch (e) {
				copied = false;
			}
			area.remove();
			button.trigger('focus');

			if (copied) {
				done(button.attr('data-copied'), true);
				return;
			}

			const code = button.siblings('code')[0];
			window.getSelection().selectAllChildren(code);
			done(button.attr('data-manual'), false);
		}

		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(function() {
				done(button.attr('data-copied'), true);
			}, fallback);
		} else {
			fallback();
		}
	});

	// remove successful run param from url if exists
	const url = new URL(window.location.href);
	const searchParams = new URLSearchParams(url.search);

	if (searchParams.has('feed_success')) {
		searchParams.delete('feed_success');
		window.history.replaceState(null, '', `${url.origin}${url.pathname}?${searchParams.toString()}`);
	}
});
