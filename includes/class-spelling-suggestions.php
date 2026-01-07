<?php
/**
 * AI Search Spelling Suggestions
 *
 * Provides "Did you mean?" spelling suggestions using Levenshtein distance
 * and a vocabulary built from post titles and content.
 *
 * @since 1.10.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AI_Search_Spelling_Suggestions {

	/**
	 * Singleton instance.
	 *
	 * @var AI_Search_Spelling_Suggestions|null
	 */
	private static $instance = null;

	/**
	 * Cached vocabulary.
	 *
	 * @var array|null
	 */
	private $vocabulary = null;

	/**
	 * Maximum Levenshtein distance for suggestions.
	 */
	const MAX_DISTANCE = 2;

	/**
	 * Minimum word length to consider for suggestions.
	 */
	const MIN_WORD_LENGTH = 3;

	/**
	 * Get singleton instance.
	 *
	 * @return AI_Search_Spelling_Suggestions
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
		$this->register_hooks();
	}

	/**
	 * Register hooks.
	 */
	private function register_hooks() {
		// Rebuild vocabulary when posts are saved
		add_action( 'save_post', [ $this, 'invalidate_vocabulary_cache' ] );
		add_action( 'delete_post', [ $this, 'invalidate_vocabulary_cache' ] );

		// Schedule vocabulary rebuild
		add_action( 'ai_search_rebuild_vocabulary', [ $this, 'rebuild_vocabulary' ] );
	}

	/**
	 * Get spelling suggestion for a search query.
	 *
	 * @param string $query The search query.
	 * @return string|null Suggested query or null if no suggestion.
	 */
	public function get_suggestion( $query ) {
		$query = sanitize_text_field( strtolower( trim( $query ) ) );

		if ( empty( $query ) ) {
			return null;
		}

		// Check cache first
		$cache_key  = 'ai_search_suggestion_' . md5( $query );
		$cached     = get_transient( $cache_key );
		if ( false !== $cached ) {
			return $cached === 'none' ? null : $cached;
		}

		$vocabulary = $this->get_vocabulary();
		if ( empty( $vocabulary ) ) {
			return null;
		}

		$words           = preg_split( '/\s+/', $query );
		$corrected_words = [];
		$has_correction  = false;

		foreach ( $words as $word ) {
			$word = trim( $word, '.,!?;:\'"()[]{}' );

			if ( strlen( $word ) < self::MIN_WORD_LENGTH ) {
				$corrected_words[] = $word;
				continue;
			}

			// Check if word exists in vocabulary
			if ( isset( $vocabulary[ $word ] ) ) {
				$corrected_words[] = $word;
				continue;
			}

			// Find closest match using Levenshtein distance
			$best_match    = null;
			$best_distance = self::MAX_DISTANCE + 1;
			$best_freq     = 0;

			foreach ( $vocabulary as $vocab_word => $frequency ) {
				// Quick length check to avoid unnecessary calculations
				if ( abs( strlen( $vocab_word ) - strlen( $word ) ) > self::MAX_DISTANCE ) {
					continue;
				}

				$distance = levenshtein( $word, $vocab_word );

				// Use frequency as tiebreaker for same distance
				if ( $distance < $best_distance ||
					( $distance === $best_distance && $frequency > $best_freq ) ) {
					$best_distance = $distance;
					$best_match    = $vocab_word;
					$best_freq     = $frequency;
				}
			}

			if ( $best_match && $best_distance <= self::MAX_DISTANCE ) {
				$corrected_words[] = $best_match;
				$has_correction    = true;
			} else {
				$corrected_words[] = $word;
			}
		}

		$suggestion = $has_correction ? implode( ' ', $corrected_words ) : null;

		// Don't suggest the same thing
		if ( $suggestion === $query ) {
			$suggestion = null;
		}

		// Cache the result
		set_transient( $cache_key, $suggestion ?? 'none', HOUR_IN_SECONDS );

		return $suggestion;
	}

	/**
	 * Get multiple suggestions for a query (for autocomplete).
	 *
	 * @param string $query The search query.
	 * @param int    $limit Maximum number of suggestions.
	 * @return array Array of suggestions.
	 */
	public function get_suggestions( $query, $limit = 5 ) {
		$query = sanitize_text_field( strtolower( trim( $query ) ) );

		if ( empty( $query ) || strlen( $query ) < self::MIN_WORD_LENGTH ) {
			return [];
		}

		$vocabulary  = $this->get_vocabulary();
		$suggestions = [];

		// Find similar words
		foreach ( $vocabulary as $word => $frequency ) {
			// Check if word starts with query (prefix match)
			if ( strpos( $word, $query ) === 0 ) {
				$suggestions[ $word ] = [
					'word'     => $word,
					'distance' => 0,
					'freq'     => $frequency,
					'type'     => 'prefix',
				];
				continue;
			}

			// Check Levenshtein distance for similar words
			if ( abs( strlen( $word ) - strlen( $query ) ) <= self::MAX_DISTANCE ) {
				$distance = levenshtein( $query, $word );
				if ( $distance <= self::MAX_DISTANCE && $distance > 0 ) {
					$suggestions[ $word ] = [
						'word'     => $word,
						'distance' => $distance,
						'freq'     => $frequency,
						'type'     => 'similar',
					];
				}
			}
		}

		// Sort by distance (ascending), then by frequency (descending)
		uasort( $suggestions, function ( $a, $b ) {
			if ( $a['distance'] !== $b['distance'] ) {
				return $a['distance'] - $b['distance'];
			}
			return $b['freq'] - $a['freq'];
		});

		// Return just the words
		return array_slice( array_keys( $suggestions ), 0, $limit );
	}

	/**
	 * Get vocabulary from cache or build it.
	 *
	 * @return array Word => frequency map.
	 */
	public function get_vocabulary() {
		if ( null !== $this->vocabulary ) {
			return $this->vocabulary;
		}

		// Try to get from transient
		$cached = get_transient( 'ai_search_vocabulary' );
		if ( false !== $cached ) {
			$this->vocabulary = $cached;
			return $this->vocabulary;
		}

		// Build vocabulary
		$this->vocabulary = $this->build_vocabulary();

		// Cache for 1 day
		set_transient( 'ai_search_vocabulary', $this->vocabulary, DAY_IN_SECONDS );

		return $this->vocabulary;
	}

	/**
	 * Build vocabulary from post titles and content.
	 *
	 * @return array Word => frequency map.
	 */
	public function build_vocabulary() {
		global $wpdb;

		$vocabulary = [];

		// Get all published post titles and excerpts
		$posts = $wpdb->get_results(
			"SELECT post_title, post_excerpt
			FROM {$wpdb->posts}
			WHERE post_status = 'publish'
			AND post_type IN ('post', 'page', 'product')
			LIMIT 5000",
			ARRAY_A
		);

		if ( empty( $posts ) ) {
			return $vocabulary;
		}

		// Common stop words to exclude
		$stop_words = $this->get_stop_words();

		foreach ( $posts as $post ) {
			$text = strtolower( $post['post_title'] . ' ' . $post['post_excerpt'] );

			// Extract words
			$words = preg_split( '/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY );

			foreach ( $words as $word ) {
				// Skip short words and stop words
				if ( strlen( $word ) < self::MIN_WORD_LENGTH || isset( $stop_words[ $word ] ) ) {
					continue;
				}

				// Skip pure numbers
				if ( is_numeric( $word ) ) {
					continue;
				}

				if ( ! isset( $vocabulary[ $word ] ) ) {
					$vocabulary[ $word ] = 0;
				}
				$vocabulary[ $word ]++;
			}
		}

		// Also add terms from taxonomies
		$terms = get_terms([
			'taxonomy'   => [ 'category', 'post_tag', 'product_cat', 'product_tag' ],
			'hide_empty' => true,
			'fields'     => 'names',
		]);

		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$words = preg_split( '/[^a-z0-9]+/', strtolower( $term ), -1, PREG_SPLIT_NO_EMPTY );
				foreach ( $words as $word ) {
					if ( strlen( $word ) >= self::MIN_WORD_LENGTH && ! isset( $stop_words[ $word ] ) ) {
						if ( ! isset( $vocabulary[ $word ] ) ) {
							$vocabulary[ $word ] = 0;
						}
						$vocabulary[ $word ] += 5; // Give taxonomy terms higher weight
					}
				}
			}
		}

		// Sort by frequency for better performance
		arsort( $vocabulary );

		// Keep only top words to limit memory usage
		return array_slice( $vocabulary, 0, 10000, true );
	}

	/**
	 * Rebuild vocabulary cache.
	 */
	public function rebuild_vocabulary() {
		$this->vocabulary = null;
		delete_transient( 'ai_search_vocabulary' );
		$this->get_vocabulary();
	}

	/**
	 * Invalidate vocabulary cache when posts change.
	 *
	 * @param int $post_id Post ID.
	 */
	public function invalidate_vocabulary_cache( $post_id ) {
		// Only invalidate for published posts
		$post = get_post( $post_id );
		if ( ! $post || $post->post_status !== 'publish' ) {
			return;
		}

		// Schedule rebuild instead of immediate to batch updates
		if ( ! wp_next_scheduled( 'ai_search_rebuild_vocabulary' ) ) {
			wp_schedule_single_event( time() + 300, 'ai_search_rebuild_vocabulary' );
		}
	}

	/**
	 * Get common stop words to exclude from vocabulary.
	 *
	 * @return array Stop words as keys.
	 */
	private function get_stop_words() {
		$words = [
			'the', 'and', 'for', 'are', 'but', 'not', 'you', 'all', 'can', 'had',
			'her', 'was', 'one', 'our', 'out', 'has', 'have', 'been', 'were', 'they',
			'this', 'that', 'with', 'from', 'will', 'what', 'when', 'where', 'which',
			'their', 'there', 'these', 'those', 'would', 'could', 'should', 'about',
			'after', 'before', 'between', 'into', 'through', 'during', 'being',
			'each', 'some', 'such', 'than', 'then', 'them', 'very', 'just', 'also',
			'only', 'other', 'more', 'most', 'like', 'your', 'here', 'make', 'made',
		];

		return array_flip( $words );
	}

	/**
	 * Check if a suggestion is valid (different from original and makes sense).
	 *
	 * @param string $original Original query.
	 * @param string $suggestion Suggested query.
	 * @return bool
	 */
	public function is_valid_suggestion( $original, $suggestion ) {
		if ( empty( $suggestion ) ) {
			return false;
		}

		$original   = strtolower( trim( $original ) );
		$suggestion = strtolower( trim( $suggestion ) );

		// Must be different
		if ( $original === $suggestion ) {
			return false;
		}

		// Check that the suggestion would return results
		$test_posts = get_posts([
			's'              => $suggestion,
			'posts_per_page' => 1,
			'post_status'    => 'publish',
		]);

		return ! empty( $test_posts );
	}
}
