<?php
/**
 * Natural-language query intent parsing (v1.51.0).
 *
 * Extracts structured shopping constraints from a raw search query BEFORE
 * the embedding/search pipeline runs:
 *
 *   "running shoes under $50"      → price_max 50,  semantic "running shoes"
 *   "ténis entre 30 e 80 euros"    → 30–80,         semantic "ténis"
 *   "cheapest wireless headphones" → sort price_asc, semantic "wireless headphones"
 *   "winter coats on sale"         → on_sale,       semantic "winter coats"
 *
 * This is the deterministic (regex) tier: zero LLM cost, always on, and the
 * free-plan answer to "type what you want in plain language". A paid tier
 * can later swap in an LLM intent parser that returns the SAME shape, so
 * the search pipeline never cares which tier produced the intent.
 *
 * Design rules (see the 1.45 design notes):
 *  - Constraints are ADDITIVE hints, never replacements. A false positive
 *    must not be able to empty a result set on its own — the integration
 *    layer applies price/sort/stock as a filter on top of the normal tiers
 *    and falls back when the filtered set is empty.
 *  - A bare number is never treated as a price. It needs either a currency
 *    marker ($, €, £, R$, "euros", …) or a strong price keyword ("under",
 *    "abaixo de", "unter", …) in front of it. "size 42" and "iphone 15"
 *    pass through untouched.
 *  - All language patterns (en, pt, es, fr, de, it) are matched regardless
 *    of site locale: a pt_PT store gets English-speaking visitors too.
 *
 * Pure static class — no WordPress calls — so the whole thing is covered by
 * the fast unit suite (tests/unit/QueryIntentTest.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AI_Search_Query_Intent {

    /** Currency symbols accepted next to a number. */
    const CUR_SYM = '(?:€|\$|£|R\$)';

    /** Currency words accepted after a number. */
    const CUR_WORD = '(?:euros?|eur|dollars?|usd|pounds?|gbp|reais|d[óo]lares?|libras?)';

    /** A price-ish number: up to 6 digits, optional 1-2 decimals, comma or dot. */
    const NUM = '\d{1,6}(?:[.,]\d{1,2})?';

    /**
     * Parse a raw search query into a structured intent.
     *
     * @param string $query Raw search query as typed by the visitor.
     * @return array {
     *     @type float|null $price_min
     *     @type float|null $price_max
     *     @type string|null $sort           price_asc|price_desc|rating|date
     *     @type bool       $on_sale
     *     @type bool       $in_stock
     *     @type string     $semantic_query  Query with constraint phrases stripped;
     *                                       falls back to the original when stripping
     *                                       would leave (almost) nothing.
     *     @type string[]   $matched         Raw fragments that were recognised.
     * }
     */
    public static function parse( $query ) {
        $intent = array(
            'price_min'      => null,
            'price_max'      => null,
            'sort'           => null,
            'on_sale'        => false,
            'in_stock'       => false,
            'semantic_query' => (string) $query,
            'matched'        => array(),
        );

        $query = trim( (string) $query );
        if ( '' === $query ) {
            return $intent;
        }

        $working = $query;

        // Order matters: ranges first (so "between 30 and 80" is not half-eaten
        // by the single-bound passes), then bounded, then qualitative hints.
        $working = self::match_between( $working, $intent );
        $working = self::match_dash_range( $working, $intent );
        $working = self::match_max( $working, $intent );
        $working = self::match_min( $working, $intent );
        $working = self::match_sort( $working, $intent );
        $working = self::match_flags( $working, $intent );

        $intent['semantic_query'] = self::clean_remainder( $working, $query );

        return $intent;
    }

    /**
     * Whether the parsed intent carries any constraint at all.
     *
     * @param array $intent Output of parse().
     * @return bool
     */
    public static function has_constraints( $intent ) {
        return null !== $intent['price_min']
            || null !== $intent['price_max']
            || null !== $intent['sort']
            || ! empty( $intent['on_sale'] )
            || ! empty( $intent['in_stock'] );
    }

    /* ---------------------------------------------------------------------
     * Matching passes. Each consumes its fragment from the working string.
     * ------------------------------------------------------------------- */

    /** "between 30 and 80 (euros)" / "entre 30 e 80" / "zwischen 30 und 80" */
    private static function match_between( $working, array &$intent ) {
        $money   = self::money_token();
        $pattern = '/(?<![\p{L}\p{N}])(?:between|entre|zwischen|tra|fra)\s+' . $money
            . '\s+(?:and|e|y|et|und)\s+' . $money . '(?![\p{L}\p{N}])/iu';

        return self::consume( $pattern, $working, $intent, function ( $fragment ) use ( &$intent ) {
            $numbers = self::extract_numbers( $fragment );
            if ( count( $numbers ) >= 2 ) {
                $intent['price_min'] = min( $numbers[0], $numbers[1] );
                $intent['price_max'] = max( $numbers[0], $numbers[1] );
                return true;
            }
            return false;
        } );
    }

    /** "€30-80", "30-80€", "$30-$80", "30 - 80 euros" — currency marker required. */
    private static function match_dash_range( $working, array &$intent ) {
        $sym     = self::CUR_SYM;
        $word    = self::CUR_WORD;
        $num     = self::NUM;
        $pattern = '/(?<![\p{L}\p{N}])(?:' . $sym . '\s*)?' . $num . '\s*[-–]\s*(?:' . $sym . '\s*)?' . $num
            . '(?:\s*(?:' . $sym . '|' . $word . '))?(?![\p{L}\p{N}])/iu';

        return self::consume( $pattern, $working, $intent, function ( $fragment ) use ( &$intent, $sym, $word ) {
            // Reject bare "30-80" (model numbers, sizes): currency must appear.
            if ( ! preg_match( '/' . $sym . '|' . $word . '/iu', $fragment ) ) {
                return false;
            }
            $numbers = self::extract_numbers( $fragment );
            if ( count( $numbers ) >= 2 ) {
                $intent['price_min'] = min( $numbers[0], $numbers[1] );
                $intent['price_max'] = max( $numbers[0], $numbers[1] );
                return true;
            }
            return false;
        } );
    }

    /** Upper bound: "under $50", "até 30", "unter 50€", "moins de 40", … */
    private static function match_max( $working, array &$intent ) {
        $keywords = array(
            // en
            'cheaper than', 'less than', 'no more than', 'at most', 'up to', 'under', 'below', 'maximum', 'max',
            // pt
            'abaixo de', 'menos de', 'at[ée]', 'no m[áa]ximo', 'm[áa]ximo',
            // es
            'por debajo de', 'como m[áa]ximo', 'hasta',
            // fr
            '[àa] moins de', 'moins de', 'en dessous de', "jusqu['’][àa]", 'au maximum',
            // de
            'weniger als', 'h[öo]chstens', 'maximal', 'unter', 'bis',
            // it
            'meno di', 'al massimo', 'massimo', 'fino a', 'sotto i', 'sotto',
        );

        return self::match_bound( $working, $intent, $keywords, 'price_max', true );
    }

    /** Lower bound: "over 100", "a partir de 50€", "mehr als 30", … */
    private static function match_min( $working, array &$intent ) {
        $strong = array(
            // en
            'more than', 'at least', 'starting at', 'over', 'above',
            // pt
            'acima de', 'mais de', 'a partir de', 'no m[íi]nimo',
            // es
            'm[áa]s de', 'por encima de',
            // fr
            'plus de', '[àa] partir de', 'au moins',
            // de
            'mehr als', '[üu]ber', 'mindestens',
            // it
            'pi[ùu] di', 'a partire da', 'sopra i', 'sopra', 'oltre',
        );
        $working = self::match_bound( $working, $intent, $strong, 'price_min', true );

        // Weak keywords ("from", "ab", "desde", "dès", "da") are too common as
        // ordinary words — they only count when the number is currency-marked.
        $weak = array( 'from', 'ab', 'desde', 'd[èe]s', 'da' );

        return self::match_bound( $working, $intent, $weak, 'price_min', false );
    }

    /**
     * Shared bound matcher.
     *
     * @param bool $allow_bare Whether a bare (currency-less) number satisfies the keyword.
     */
    private static function match_bound( $working, array &$intent, array $keywords, $key, $allow_bare ) {
        if ( null !== $intent[ $key ] ) {
            return $working; // Already set by a range pass.
        }
        // Longest alternatives first so "sotto i" wins over "sotto".
        usort( $keywords, function ( $a, $b ) {
            return strlen( $b ) - strlen( $a );
        } );
        $kw      = '(?:' . implode( '|', $keywords ) . ')';
        $sym     = self::CUR_SYM;
        $word    = self::CUR_WORD;
        $num     = self::NUM;
        $pattern = '/(?<![\p{L}\p{N}])' . $kw . '\s+(?:' . $sym . '\s*)?(' . $num . ')'
            . '(?:\s*(?:' . $sym . '|' . $word . '))?(?![\p{L}\p{N}])/iu';

        return self::consume( $pattern, $working, $intent, function ( $fragment ) use ( &$intent, $key, $allow_bare, $sym, $word ) {
            if ( ! $allow_bare && ! preg_match( '/' . $sym . '|' . $word . '/iu', $fragment ) ) {
                return false;
            }
            $numbers = self::extract_numbers( $fragment );
            if ( empty( $numbers ) ) {
                return false;
            }
            $intent[ $key ] = $numbers[0];
            return true;
        } );
    }

    /** Sort hints: cheapest / best rated / newest / most expensive, 6 languages. */
    private static function match_sort( $working, array &$intent ) {
        $groups = array(
            'price_asc'  => array(
                'cheapest', 'lowest price',
                'mais barat[oa]s?', 'm[áa]s barat[oa]s?',
                'moins ch[eè]re?s?', 'g[üu]nstigste\w*', 'billigste\w*',
                'pi[ùu] economic\w+',
            ),
            'price_desc' => array(
                'most expensive', 'highest price',
                'mais car[oa]s?', 'm[áa]s car[oa]s?',
                'plus ch[eè]re?s?', 'teuerste\w*', 'pi[ùu] car[oa]',
            ),
            'rating'     => array(
                'best rated', 'top rated', 'highest rated', 'best reviewed',
                'melhor avaliad\w+', 'mejor valorad\w+', 'mieux not[ée]\w*',
                'am besten bewertet\w*', 'pi[ùu] votat\w+', 'migliori recensit\w+',
            ),
            'date'       => array(
                'newest', 'latest', 'most recent', 'new arrivals',
                'novidades', 'mais recentes?', 'm[áa]s recientes?',
                'nouveaut[ée]s?', 'plus r[ée]cents?', 'neueste\w*',
                'novit[àa]', 'pi[ùu] recenti?',
            ),
        );

        foreach ( $groups as $sort => $words ) {
            usort( $words, function ( $a, $b ) {
                return strlen( $b ) - strlen( $a );
            } );
            $pattern = '/(?<![\p{L}\p{N}])(?:' . implode( '|', $words ) . ')(?![\p{L}\p{N}])/iu';
            $working = self::consume( $pattern, $working, $intent, function () use ( &$intent, $sort ) {
                $intent['sort'] = $sort;
                return true;
            } );
            if ( null !== $intent['sort'] ) {
                break;
            }
        }

        return $working;
    }

    /** Boolean flags: on sale / in stock, 6 languages. */
    private static function match_flags( $working, array &$intent ) {
        $sale = array(
            'on sale', 'discounted',
            'em promo[çc][ãa]o', 'em saldos?', 'com desconto',
            'en oferta', 'en rebajas', 'con descuento',
            'en soldes?', 'en promo(?:tion)?',
            'im angebot', 'reduziert',
            'in saldo', 'in offerta', 'in sconto', 'scontat\w+',
        );
        $stock = array(
            'in stock', 'available now',
            'em stock', 'em estoque',
            'en stock', 'auf lager', 'disponibile',
        );

        $pattern = '/(?<![\p{L}\p{N}])(?:' . implode( '|', $sale ) . ')(?![\p{L}\p{N}])/iu';
        $working = self::consume( $pattern, $working, $intent, function () use ( &$intent ) {
            $intent['on_sale'] = true;
            return true;
        } );

        $pattern = '/(?<![\p{L}\p{N}])(?:' . implode( '|', $stock ) . ')(?![\p{L}\p{N}])/iu';
        $working = self::consume( $pattern, $working, $intent, function () use ( &$intent ) {
            $intent['in_stock'] = true;
            return true;
        } );

        return $working;
    }

    /* ---------------------------------------------------------------------
     * Helpers.
     * ------------------------------------------------------------------- */

    /** A number optionally wrapped in currency markers. */
    private static function money_token() {
        return '(?:' . self::CUR_SYM . '\s*)?' . self::NUM . '(?:\s*(?:' . self::CUR_SYM . '|' . self::CUR_WORD . '))?';
    }

    /**
     * Run $pattern over $working once; when $record accepts the match, remove
     * the fragment from the string and log it in $intent['matched'].
     *
     * @param string   $pattern Regex with the full fragment as match 0.
     * @param string   $working Current working copy of the query.
     * @param array    $intent  Intent being built (receives 'matched').
     * @param callable $record  Receives the fragment, returns bool (false =
     *                          rejected, string stays untouched).
     * @return string Updated working copy.
     */
    private static function consume( $pattern, $working, array &$intent, $record ) {
        if ( ! preg_match( $pattern, $working, $m ) ) {
            return $working;
        }
        $fragment = $m[0];
        if ( ! $record( $fragment ) ) {
            return $working;
        }
        $intent['matched'][] = trim( $fragment );
        $pos                 = strpos( $working, $fragment );
        if ( false !== $pos ) {
            $working = substr_replace( $working, ' ', $pos, strlen( $fragment ) );
        }
        return $working;
    }

    /** Pull all numbers out of a fragment, normalising decimal commas. */
    private static function extract_numbers( $fragment ) {
        preg_match_all( '/' . self::NUM . '/u', $fragment, $m );
        return array_map(
            function ( $raw ) {
                return (float) str_replace( ',', '.', $raw );
            },
            $m[0]
        );
    }

    /**
     * Tidy the leftover text into the semantic query. If stripping left
     * (almost) nothing, fall back to the original so the embedding always
     * has something meaningful to work with.
     */
    private static function clean_remainder( $working, $original ) {
        $working = preg_replace( '/\s+/u', ' ', $working );
        $working = trim( $working, " \t\n\r\0\x0B,;:-" );
        // Dangling connectors left behind by a removed fragment
        // ("shoes under $50 and in stock" → "shoes and").
        $working = preg_replace( '/(?:^|\s)(?:and|or|e|y|et|und|o|ou)$/iu', '', $working );
        $working = trim( $working );

        if ( mb_strlen( $working ) < 2 ) {
            return $original;
        }
        return $working;
    }
}
