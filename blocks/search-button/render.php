<?php
/**
 * Server render for ai-search/search-button.
 *
 * A trigger (icon, optionally with a label) that opens a search overlay.
 * The overlay markup is printed here, hidden, and reuses the same
 * suggestions endpoint and result shape as the AI Search Box block.
 *
 * Without JavaScript the trigger is a plain link to the site's search
 * page, so the button is never a dead end.
 *
 * @since 1.33.0
 *
 * Available vars: $attributes, $content, $block.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$aisbtn_id          = wp_unique_id( 'ai-search-overlay-' );
$aisbtn_label       = ! empty( $attributes['label'] ) ? $attributes['label'] : __( 'Search', 'ai-search' );
$aisbtn_show_label  = ! empty( $attributes['showLabel'] );
$aisbtn_placeholder = ! empty( $attributes['placeholder'] )
    ? $attributes['placeholder']
    : __( 'What are you looking for?', 'ai-search' );
$aisbtn_post_type   = isset( $attributes['postType'] ) ? sanitize_key( $attributes['postType'] ) : '';
$aisbtn_limit       = isset( $attributes['limit'] ) ? max( 1, min( 12, (int) $attributes['limit'] ) ) : 6;

$aisbtn_config = array(
    'endpoint'   => esc_url_raw( rest_url( 'ai-search/v1/suggest' ) ),
    'postType'   => $aisbtn_post_type,
    'limit'      => $aisbtn_limit,
    'showImages' => ! empty( $attributes['showImages'] ),
    'showPrice'  => ! empty( $attributes['showPrice'] ),
    // Tier badges are diagnostic, not shopper-facing: only editors see
    // them, unless the site opted into public badges in General settings.
    'showBadges' => ! empty( $attributes['showBadges'] )
        && ( current_user_can( 'edit_posts' ) || get_option( 'ai_search_badge_public', false ) ),
    'overlay'    => $aisbtn_id,
    'i18n'       => array(
        'noResults' => __( 'No results yet', 'ai-search' ),
        'searching' => __( 'Searching...', 'ai-search' ),
        'seeAll'    => __( 'See all results', 'ai-search' ),
        'aiSuggestions' => __( 'AI suggestions', 'ai-search' ),
        /* translators: %d: number of search results */
        'resultsFound' => __( '%d results', 'ai-search' ),
    ),
);

$aisbtn_search_url = home_url( '/?s=' );
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes( array( 'class' => 'ai-search-button-wrap' ) ) ); ?>>
    <a
        class="ai-search-button"
        href="<?php echo esc_url( $aisbtn_search_url ); ?>"
        data-ai-search-trigger="<?php echo esc_attr( $aisbtn_id ); ?>"
        aria-haspopup="dialog"
    >
        <svg class="ai-search-button__icon" width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
            <circle cx="9" cy="9" r="6" stroke="currentColor" stroke-width="2"/>
            <line x1="13.5" y1="13.5" x2="18" y2="18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <?php if ( $aisbtn_show_label ) : ?>
            <span class="ai-search-button__label"><?php echo esc_html( $aisbtn_label ); ?></span>
        <?php else : ?>
            <span class="screen-reader-text"><?php echo esc_html( $aisbtn_label ); ?></span>
        <?php endif; ?>
    </a>

    <div
        class="ai-search-overlay"
        id="<?php echo esc_attr( $aisbtn_id ); ?>"
        data-ai-search-box="<?php echo esc_attr( wp_json_encode( $aisbtn_config ) ); ?>"
        role="dialog"
        aria-modal="true"
        aria-label="<?php esc_attr_e( 'Search', 'ai-search' ); ?>"
        hidden
    >
        <div class="ai-search-overlay__inner">
            <button type="button" class="ai-search-overlay__close" aria-label="<?php esc_attr_e( 'Close search', 'ai-search' ); ?>">&times;</button>

            <form class="ai-search-box__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
                <label class="screen-reader-text" for="<?php echo esc_attr( $aisbtn_id ); ?>-input">
                    <?php esc_html_e( 'Search', 'ai-search' ); ?>
                </label>
                <input
                    type="search"
                    id="<?php echo esc_attr( $aisbtn_id ); ?>-input"
                    class="ai-search-box__input"
                    name="s"
                    placeholder="<?php echo esc_attr( $aisbtn_placeholder ); ?>"
                    autocomplete="off"
                    role="combobox"
                    aria-expanded="false"
                    aria-controls="<?php echo esc_attr( $aisbtn_id ); ?>-listbox"
                    aria-autocomplete="list"
                />
                <?php if ( '' !== $aisbtn_post_type ) : ?>
                    <input type="hidden" name="post_type" value="<?php echo esc_attr( $aisbtn_post_type ); ?>" />
                <?php endif; ?>
            </form>

            <div
                id="<?php echo esc_attr( $aisbtn_id ); ?>-listbox"
                class="ai-search-box__results ai-search-box__results--overlay"
                role="listbox"
                aria-label="<?php esc_attr_e( 'Search suggestions', 'ai-search' ); ?>"
                hidden
            ></div>

            <div class="screen-reader-text" aria-live="polite" data-ai-search-status></div>
        </div>
    </div>
</div>
