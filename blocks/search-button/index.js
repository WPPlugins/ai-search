( function ( blocks, element, blockEditor, components, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'ai-search/search-button', {
		edit: function ( props ) {
			var attrs = props.attributes;
			var blockProps = blockEditor.useBlockProps();

			return el(
				element.Fragment,
				{},
				el(
					blockEditor.InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: __( 'Search button', 'ai-search' ) },
						el( components.ToggleControl, {
							label: __( 'Show label next to the icon', 'ai-search' ),
							checked: !! attrs.showLabel,
							onChange: function ( v ) { props.setAttributes( { showLabel: v } ); }
						} ),
						el( components.TextControl, {
							label: __( 'Label', 'ai-search' ),
							value: attrs.label,
							onChange: function ( v ) { props.setAttributes( { label: v } ); }
						} ),
						el( components.TextControl, {
							label: __( 'Placeholder', 'ai-search' ),
							value: attrs.placeholder,
							onChange: function ( v ) { props.setAttributes( { placeholder: v } ); }
						} ),
						el( components.TextControl, {
							label: __( 'Post type (blank = all searchable)', 'ai-search' ),
							value: attrs.postType,
							onChange: function ( v ) { props.setAttributes( { postType: v } ); }
						} ),
						el( components.RangeControl, {
							label: __( 'Results shown', 'ai-search' ),
							min: 3,
							max: 12,
							value: attrs.limit,
							onChange: function ( v ) { props.setAttributes( { limit: v } ); }
						} ),
						el( components.ToggleControl, {
							label: __( 'Show images', 'ai-search' ),
							checked: !! attrs.showImages,
							onChange: function ( v ) { props.setAttributes( { showImages: v } ); }
						} ),
						el( components.ToggleControl, {
							label: __( 'Show price', 'ai-search' ),
							checked: !! attrs.showPrice,
							onChange: function ( v ) { props.setAttributes( { showPrice: v } ); }
						} ),
						el( components.ToggleControl, {
							label: __( 'Show tier badges (Exact / Keyword / AI)', 'ai-search' ),
							checked: !! attrs.showBadges,
							onChange: function ( v ) { props.setAttributes( { showBadges: v } ); }
						} )
					)
				),
				el(
					'div',
					blockProps,
					el(
						'span',
						{ className: 'ai-search-button', style: { display: 'inline-flex', alignItems: 'center', gap: '8px', padding: '0.5em 0.7em', border: '1px solid currentColor', borderRadius: '4px' } },
						el( 'span', { 'aria-hidden': true }, '\u26B2' ),
						attrs.showLabel ? el( 'span', {}, attrs.label || __( 'Search', 'ai-search' ) ) : null
					),
					el(
						'p',
						{ style: { fontSize: '0.85em', opacity: 0.7, marginTop: '8px' } },
						__( 'Opens a search overlay with live results.', 'ai-search' )
					)
				)
			);
		},
		save: function () { return null; }
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
