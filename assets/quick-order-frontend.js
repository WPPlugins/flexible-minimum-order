/* global jQuery, flexmiorQuickOrder */
(function ($) {
	'use strict';

	var Cfg = window.flexmiorQuickOrder || {};

	/**
	 * Bind submit handler to any present Quick Order form (inline or inside a modal).
	 */
	function bindForm($form) {
		if ($form.data('flexmiorBound')) {
			return;
		}
		$form.data('flexmiorBound', true);

		$form.on('submit', function (e) {
			e.preventDefault();

			var $msg = $form.find('.flexmior-qo-message');
			$msg.removeClass('is-success is-error').hide().text('');

			// Native HTML5 required check first.
			var nativeValid = true;
			$form.find('[required]').each(function () {
				if (!$.trim($(this).val())) {
					$(this).addClass('flexmior-qo-error');
					nativeValid = false;
				} else {
					$(this).removeClass('flexmior-qo-error');
				}
			});
			if (!nativeValid) {
				$msg.addClass('is-error').text(Cfg.strings.required || 'Please fill in all required fields.').show();
				return;
			}

			var $btn = $form.find('.flexmior-qo-submit');
			var originalText = $btn.text();
			$btn.prop('disabled', true).text(Cfg.strings.submitting || 'Submitting...');

			var data = $form.serializeArray();
			data.push({ name: 'action', value: 'flexmior_quick_order_submit' });

			$.post(Cfg.ajaxUrl, data)
				.done(function (res) {
					if (res && res.success) {
						$msg.addClass('is-success').text(res.data && res.data.message ? res.data.message : Cfg.strings.success).show();
						$form[0].reset();
					} else {
						var errMsg = (res && res.data && res.data.message) ? res.data.message : Cfg.strings.error;
						$msg.addClass('is-error').text(errMsg).show();
						if (window.console && console.warn) {
							console.warn('[FlexmiorQO] Server returned error:', res);
						}
					}
				})
				.fail(function (jqXHR) {
					// Try to extract a useful message from the failed response.
					var msg = Cfg.strings.error;
					if (jqXHR && jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message) {
						msg = jqXHR.responseJSON.data.message;
					} else if (jqXHR && jqXHR.status) {
						msg += ' (HTTP ' + jqXHR.status + ')';
					}
					$msg.addClass('is-error').text(msg).show();
					if (window.console && console.warn) {
						console.warn('[FlexmiorQO] AJAX failed:', jqXHR && jqXHR.status, jqXHR && jqXHR.responseText);
					}
				})
				.always(function () {
					$btn.prop('disabled', false).text(originalText);
				});
		});
	}

	/**
	 * Modal handling — trigger opens modal, overlay/close button closes.
	 */
	function bindModal() {
		var $modal = $('#flexmior-qo-modal');
		if (!$modal.length) {
			return;
		}

		// Open: prefer the pre-rendered form inside the modal (modal mode). Fallback
		// to cloning an inline form on the page when the modal is empty (shortcode use).
		$(document).on('click', '.flexmior-qo-modal-trigger', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var pid = $(this).data('product-id');
			var $content = $modal.find('.flexmior-qo-modal-content');

			// If the modal already contains a form for this product, just reset & show.
			var $existingInModal = $content.find('.flexmior-qo-wrap[data-product-id="' + pid + '"]').first();
			if ($existingInModal.length) {
				var $form = $existingInModal.find('form');
				if ($form.length) {
					$form[0].reset();
					$existingInModal.find('.flexmior-qo-message').removeClass('is-success is-error').hide().text('');
					bindForm($form);
				}
			} else {
				// Clone from an inline form on the page (shortcode scenario).
				var $existing = $('.flexmior-qo-wrap[data-product-id="' + pid + '"]').first();
				$content.empty();
				if ($existing.length) {
					var $clone = $existing.clone(true, true);
					$clone.find('form')[0].reset();
					$clone.find('.flexmior-qo-message').removeClass('is-success is-error').hide().text('');
					$content.append($clone);
					bindForm($clone.find('form'));
				} else {
					$content.html('<p>' + (Cfg.strings.error || 'Form unavailable.') + '</p>');
				}
			}

			$modal.css('display', 'flex');
			$('body').css('overflow', 'hidden');
		});

		$modal.on('click', '.flexmior-qo-modal-overlay, .flexmior-qo-modal-close', function () {
			$modal.hide();
			$('body').css('overflow', '');
		});

		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' && $modal.is(':visible')) {
				$modal.hide();
				$('body').css('overflow', '');
			}
		});
	}

	/**
	 * Collapsible inline mode — toggle on button click.
	 */
	function bindCollapsible() {
		$(document).on('click', '.flexmior-qo-toggle', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var $btn  = $(this);
			var $body = $btn.next('.flexmior-qo-collapsible-body');
			var isOpen = $btn.attr('aria-expanded') === 'true';
			if (isOpen) {
				$body.slideUp(200);
				$btn.attr('aria-expanded', 'false');
			} else {
				$body.slideDown(200);
				$btn.attr('aria-expanded', 'true');
				// Auto-focus first input for convenience.
				setTimeout(function () {
					$body.find('input:visible, textarea:visible, select:visible').first().focus();
				}, 210);
			}
		});
	}

	/**
	 * Variable products: mirror the variation chosen in the WooCommerce
	 * variations form into every Quick Order form on the page, so the
	 * submission records the exact variation (not just the parent product).
	 */
	function bindVariationSync() {
		$(document).on('found_variation', 'form.variations_form', function (e, variation) {
			if (variation && variation.variation_id) {
				$('.flexmior-qo-variation-id').val(variation.variation_id);
			}
		});
		$(document).on('reset_data hide_variation', 'form.variations_form', function () {
			$('.flexmior-qo-variation-id').val(0);
		});
	}

	$(function () {
		$('.flexmior-qo-form').each(function () {
			bindForm($(this));
		});
		bindModal();
		bindCollapsible();
		bindVariationSync();
	});
})(jQuery);
