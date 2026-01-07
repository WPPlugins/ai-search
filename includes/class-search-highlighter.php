<?php
/**
 * AI Search Highlighter
 *
 * Highlights search terms in search results (titles and excerpts).
 *
 * @since 1.10.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AI_Search_Highlighter {

	/**
	 * Singleton instance.
	 *
	 * @var AI_Search_Highlighter|null
	 */
	private static $instance = null;

	/**
	 * Current search terms.
	 *
	 * @var array
	 */
	private $search_terms = [];

	/**
	 * Whether highlighting is enabled.
	 *
	 * @var bool
	 */
	private $enabled = true;

	/**
	 * Get singleton instance.
	 *
	 * @return AI_Search_Highlighter
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->enabled = get_option( 'ai_search_highlight_enabled', true );
		$this->register_hooks();
	}

	/**
	 * Register hooks.
	 */
	private function register_hooks() {
		if ( ! $this->enabled ) {
			return;
		}

		// Only apply on search pages and frontend
		add_action( 'pre_get_posts', [ $this, 'capture_search_terms' ] );

		// Filter title and excerpt to add highlights
		add_filter( 'the_title', [ $this, 'highlight_title' ], 10, 2 );
		add_filter( 'the_excerpt', [ $this, 'highlight_excerpt' ] );
		add_filter( 'get_the_excerpt', [ $this, 'highlight_excerpt' ], 10, 2 );

		// Add highlight styles
		add_action( 'wp_head', [ $this, 'add_highlight_styles' ] );
	}

	/**
	 * Capture search terms from the query.
	 *
	 * @param WP_Query $query The query object.
	 */
	public function capture_search_terms( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}

		$search_query = get_search_query();
		if ( empty( $search_query ) ) {
			return;
		}

		// Parse search terms
		$this->search_terms = $this->parse_search_terms( $search_query );
	}

	/**
	 * Parse search query into individual terms.
	 *
	 * @param string $query Search query.
	 * @return array Array of search terms.
	 */
	private function parse_search_terms( $query ) {
		$query = sanitize_text_field( $query );
		$terms = [];

		// Handle quoted phrases
		if ( preg_match_all( '/"([^"]+)"/', $query, $matches ) ) {
			$terms = array_merge( $terms, $matches[1] );
			$query = preg_replace( '/"[^"]+"/', '', $query );
		}

		// Split remaining query into words
		$words = preg_split( '/\s+/', trim( $query ), -1, PREG_SPLIT_NO_EMPTY );

		foreach ( $words as $word ) {
			$word = trim( $word, '.,!?;:\'"()[]{}' );
			if ( strlen( $word ) >= 2 ) {
				$terms[] = $word;
			}
		}

		// Remove duplicates and empty values
		$terms = array_unique( array_filter( $terms ) );

		// Sort by length (longest first) to handle overlapping terms correctly
		usort( $terms, function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		});

		return $terms;
	}

	/**
	 * Highlight search terms in post title.
	 *
	 * @param string $title The post title.
	 * @param int    $post_id The post ID.
	 * @return string Highlighted title.
	 */
	public function highlight_title( $title, $post_id = 0 ) {
		// Only highlight on search pages
		if ( ! is_search() || is_admin() || empty( $this->search_terms ) ) {
			return $title;
		}

		// Don't highlight in widgets, menus, etc.
		if ( ! in_the_loop() ) {
			return $title;
		}

		return $this->apply_highlights( $title );
	}

	/**
	 * Highlight search terms in post excerpt.
	 *
	 * @param string  $excerpt The post excerpt.
	 * @param WP_Post $post The post object (optional).
	 * @return string Highlighted excerpt.
	 */
	public function highlight_excerpt( $excerpt, $post = null ) {
		// Only highlight on search pages
		if ( ! is_search() || is_admin() || empty( $this->search_terms ) ) {
			return $excerpt;
		}

		return $this->apply_highlights( $excerpt );
	}

	/**
	 * Apply highlights to text.
	 *
	 * @param string $text Text to highlight.
	 * @return string Highlighted text.
	 */
	private function apply_highlights( $text ) {
		if ( empty( $this->search_terms ) || empty( $text ) ) {
			return $text;
		}

		// Store existing HTML tags to preserve them
		$text_without_tags = wp_strip_all_tags( $text );
		$has_html          = $text !== $text_without_tags;

		foreach ( $this->search_terms as $term ) {
			$term = preg_quote( $term, '/' );

			// Match whole words or partial matches
			$pattern = '/(' . $term . ')/iu';

			if ( $has_html ) {
				// For HTML content, only highlight text nodes (not inside tags)
				$text = preg_replace_callback(
					'/(<[^>]+>)|(' . $term . ')/iu',
					function ( $matches ) {
						// If it's an HTML tag, return it unchanged
						if ( ! empty( $matches[1] ) ) {
							return $matches[1];
						}
						// Otherwise, wrap in highlight span
						return '<mark class="ai-search-highlight">' . esc_html( $matches[2] ) . '</mark>';
					},
					$text
				);
			} else {
				// For plain text, simple replacement
				$text = preg_replace(
					$pattern,
					'<mark class="ai-search-highlight">$1</mark>',
					$text
				);
			}
		}

		return $text;
	}

	/**
	 * Add CSS styles for highlighting.
	 */
	public function add_highlight_styles() {
		if ( ! is_search() ) {
			return;
		}

		$highlight_color = apply_filters( 'ai_search_highlight_color', '#fff3cd' );
		$text_color      = apply_filters( 'ai_search_highlight_text_color', 'inherit' );

		?>
		<style id="ai-search-highlight-styles">
			.ai-search-highlight {
				background-color: <?php echo esc_attr( $highlight_color ); ?>;
				color: <?php echo esc_attr( $text_color ); ?>;
				padding: 0.1em 0.2em;
				border-radius: 2px;
				font-weight: inherit;
			}
			/* Dark mode support */
			@media (prefers-color-scheme: dark) {
				.ai-search-highlight {
					background-color: #664d03;
					color: #fff3cd;
				}
			}
		</style>
		<?php
	}

	/**
	 * Get current search terms.
	 *
	 * @return array
	 */
	public function get_search_terms() {
		return $this->search_terms;
	}

	/**
	 * Manually set search terms (useful for AJAX contexts).
	 *
	 * @param string|array $terms Search terms.
	 */
	public function set_search_terms( $terms ) {
		if ( is_string( $terms ) ) {
			$this->search_terms = $this->parse_search_terms( $terms );
		} elseif ( is_array( $terms ) ) {
			$this->search_terms = array_filter( array_map( 'sanitize_text_field', $terms ) );
		}
	}

	/**
	 * Create a highlighted excerpt around the search term.
	 *
	 * @param string $content Full content.
	 * @param int    $context_length Number of characters around the match.
	 * @return string Contextual excerpt with highlights.
	 */
	public function create_contextual_excerpt( $content, $context_length = 150 ) {
		if ( empty( $this->search_terms ) || empty( $content ) ) {
			return wp_trim_words( $content, 55 );
		}

		$content = wp_strip_all_tags( $content );

		// Find the first occurrence of any search term
		$first_match_pos = null;
		$matched_term    = null;

		foreach ( $this->search_terms as $term ) {
			$pos = stripos( $content, $term );
			if ( $pos !== false && ( $first_match_pos === null || $pos < $first_match_pos ) ) {
				$first_match_pos = $pos;
				$matched_term    = $term;
			}
		}

		if ( $first_match_pos === null ) {
			// No match found, return standard excerpt
			return wp_trim_words( $content, 55 );
		}

		// Calculate start and end positions for context
		$start = max( 0, $first_match_pos - $context_length );
		$end   = min( strlen( $content ), $first_match_pos + strlen( $matched_term ) + $context_length );

		// Adjust to word boundaries
		if ( $start > 0 ) {
			$space_pos = strpos( $content, ' ', $start );
			if ( $space_pos !== false && $space_pos < $first_match_pos ) {
				$start = $space_pos + 1;
			}
		}

		if ( $end < strlen( $content ) ) {
			$space_pos = strrpos( substr( $content, 0, $end ), ' ' );
			if ( $space_pos !== false && $space_pos > $first_match_pos ) {
				$end = $space_pos;
			}
		}

		// Extract the excerpt
		$excerpt = substr( $content, $start, $end - $start );

		// Add ellipsis if needed
		if ( $start > 0 ) {
			$excerpt = '...' . $excerpt;
		}
		if ( $end < strlen( $content ) ) {
			$excerpt = $excerpt . '...';
		}

		// Apply highlighting
		return $this->apply_highlights( $excerpt );
	}
}
