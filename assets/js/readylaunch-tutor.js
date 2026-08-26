/**
 * ReadyLaunch Tutor LMS Integration JavaScript.
 *
 * @package UseIlyes
 * @since   1.4.0
 */

(function($) {
	'use strict';

	$(document).ready(function() {
		initViewSwitcher();
		initCurriculumAccordion();
	});

	/**
	 * تبديل نمط العرض بين Grid و List وحفظ الخيار في localStorage.
	 */
	function initViewSwitcher() {
		var $grid = $('.bb-rl-courses-grid');
		var $buttons = $('.bb-rl-view-btn');

		if (!$grid.length || !$buttons.length) {
			return;
		}

		var savedView = localStorage.getItem('use_ilyes_rl_view_mode');
		if (savedView === 'list') {
			$grid.addClass('list-view');
			$buttons.removeClass('is-active');
			$('.bb-rl-view-btn--list').addClass('is-active');
		}

		$buttons.on('click', function(e) {
			e.preventDefault();
			var view = $(this).data('view');

			$buttons.removeClass('is-active');
			$(this).addClass('is-active');

			if (view === 'list') {
				$grid.addClass('list-view');
				localStorage.setItem('use_ilyes_rl_view_mode', 'list');
			} else {
				$grid.removeClass('list-view');
				localStorage.setItem('use_ilyes_rl_view_mode', 'grid');
			}
		});
	}

	/**
	 * فتح وإغلاق أقسام المنهج (Curriculum Accordion).
	 */
	function initCurriculumAccordion() {
		$(document).on('click', '.bb-rl-accordion-header', function() {
			var $item = $(this).closest('.bb-rl-accordion-item');
			var $content = $item.find('.bb-rl-accordion-content');
			var isOpen = $item.hasClass('is-open');

			if (isOpen) {
				$content.slideUp(200);
				$item.removeClass('is-open');
			} else {
				$content.slideDown(200);
				$item.addClass('is-open');
			}
		});
	}

})(jQuery);
