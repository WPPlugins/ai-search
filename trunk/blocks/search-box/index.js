( function ( blocks, element, blockEditor, components, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'ai-search/search-box', {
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
						{ title: __( 'Search box', 'ai-search' ) },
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
						'div',
						{ className: 'ai-search-box__form', style: { display: 'flex', gap: '8px' } },
						el( 'input', {
							type: 'search',
							className: 'ai-search-box__input',
							placeholder: attrs.placeholder || __( 'Search products...', 'ai-search' ),
							readOnly: true,
							style: { flex: 1, padding: '0.7em 1em', border: '1px solid currentColor', borderRadius: '4px' }
						} ),
						el( 'button', { type: 'button', className: 'ai-search-box__submit', disabled: true }, __( 'Search', 'ai-search' ) )
					),
					el(
						'p',
						{ style: { fontSize: '0.85em', opacity: 0.7, marginTop: '8px' } },
						__( 'Live results appear here as visitors type.', 'ai-search' )
					)
				)
			);
		},
		save: function () { return null; }
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
