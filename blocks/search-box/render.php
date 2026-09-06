<?php
/**
 * Server render for ai-search/search-box.
 *
 * Prints an accessible combobox shell; view.js fills the listbox from the
 * /ai-search/v1/suggest endpoint. Without JavaScript this degrades to a
 * plain search form that submits to the site's normal results page - the
 * plugin's own tiered search then handles the query.
 *
 * @since 1.33.0
 *
 * Available vars: $attributes, $content, $block.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$aisb_id          = wp_unique_id( 'ai-search-box-' );
$aisb_placeholder = ! empty( $attributes['placeholder'] )
    ? $attributes['placeholder']
    : __( 'Search products...', 'ai-search' );
$aisb_post_type   = isset( $attributes['postType'] ) ? sanitize_key( $attributes['postType'] ) : '';
$aisb_limit       = isset( $attributes['limit'] ) ? max( 1, min( 12, (int) $attributes['limit'] ) ) : 6;

$aisb_config = array(
    'endpoint'   => esc_url_raw( rest_url( 'ai-search/v1/suggest' ) ),
    'postType'   => $aisb_post_type,
    'limit'      => $aisb_limit,
    'showImages' => ! empty( $attributes['showImages'] ),
    'showPrice'  => ! empty( $attributes['showPrice'] ),
    // Tier badges are diagnostic, not shopper-facing: only editors see
    // them, unless the site opted into public badges in General settings.
    'showBadges' => ! empty( $attributes['showBadges'] )
        && ( current_user_can( 'edit_posts' ) || get_option( 'ai_search_badge_public', false ) ),
    'i18n'       => array(
        'noResults' => __( 'No results yet', 'ai-search' ),
        'searching' => __( 'Searching...', 'ai-search' ),
        'aiHeading' => __( 'AI suggestions', 'ai-search' ),
        'seeAll'    => __( 'See all results', 'ai-search' ),
        'aiSuggestions' => __( 'AI suggestions', 'ai-search' ),
        /* translators: %d: number of search results */
        'resultsFound' => __( '%d results', 'ai-search' ),
    ),
);
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes( array( 'class' => 'ai-search-box' ) ) ); ?>
     data-ai-search-box="<?php echo esc_attr( wp_json_encode( $aisb_config ) ); ?>">
    <form class="ai-search-box__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
        <label class="screen-reader-text" for="<?php echo esc_attr( $aisb_id ); ?>">
            <?php esc_html_e( 'Search', 'ai-search' ); ?>
        </label>
        <input
            type="search"
            id="<?php echo esc_attr( $aisb_id ); ?>"
            class="ai-search-box__input"
            name="s"
            value="<?php echo esc_attr( get_search_query() ); ?>"
            placeholder="<?php echo esc_attr( $aisb_placeholder ); ?>"
            autocomplete="off"
            role="combobox"
            aria-expanded="false"
            aria-controls="<?php echo esc_attr( $aisb_id ); ?>-listbox"
            aria-autocomplete="list"
        />
        <?php if ( '' !== $aisb_post_type ) : ?>
            <input type="hidden" name="post_type" value="<?php echo esc_attr( $aisb_post_type ); ?>" />
        <?php endif; ?>
        <button type="submit" class="ai-search-box__submit">
            <?php esc_html_e( 'Search', 'ai-search' ); ?>
        </button>
    <div
        id="<?php echo esc_attr( $aisb_id ); ?>-listbox"
        class="ai-search-box__results"
        role="listbox"
        aria-label="<?php esc_attr_e( 'Search suggestions', 'ai-search' ); ?>"
        hidden
    ></div>
    </form>


    <div class="screen-reader-text" aria-live="polite" data-ai-search-status></div>
</div>
