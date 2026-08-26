/**
 * Use Ilyes Zoom Meeting Gutenberg Block Editor Script.
 */
(function (wp) {
	'use strict';

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls || wp.editor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	registerBlockType('use-ilyes/zoom-meeting', {
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			var inspector = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('إعدادات الاجتماع', 'use-ilyes'), initialOpen: true },
					el(TextControl, {
						label: __('رقم تعريف الاجتماع (Meeting ID):', 'use-ilyes'),
						value: attributes.meetingId || '',
						type: 'number',
						onChange: function (val) {
							setAttributes({ meetingId: parseInt(val, 10) || 0 });
						},
						help: __('أدخل المعرف الداخلي للاجتماع من قائمة اجتماعات Use Ilyes.', 'use-ilyes'),
					}),
					el(ToggleControl, {
						label: __('إظهار العداد التنازلي', 'use-ilyes'),
						checked: attributes.showCountdown,
						onChange: function (val) {
							setAttributes({ showCountdown: val });
						},
					})
				)
			);

			var preview = attributes.meetingId > 0 && ServerSideRender
				? el(ServerSideRender, {
						block: 'use-ilyes/zoom-meeting',
						attributes: attributes,
				  })
				: el(
						'div',
						{
							style: {
								padding: '24px',
								background: '#f8fafc',
								border: '2px dashed #cbd5e1',
								borderRadius: '8px',
								textAlign: 'center',
								color: '#475569',
							},
						},
						el('span', { className: 'dashicons dashicons-video-alt3', style: { fontSize: '36px', width: '36px', height: '36px', color: '#2563eb', marginBottom: '8px' } }),
						el('h4', { style: { margin: '8px 0', color: '#0f172a' } }, __('كتلة اجتماع Zoom - Use Ilyes', 'use-ilyes')),
						el('p', { style: { margin: '0', fontSize: '13px' } }, __('يرجى تحديد رقم تعريف الاجتماع من الشريط الجانبي للإعدادات.', 'use-ilyes'))
				  );

			return el('div', { className: 'use-ilyes-block-editor-wrap' }, inspector, preview);
		},

		save: function () {
			// Dynamic block rendered via PHP callback
			return null;
		},
	});
})(window.wp);
