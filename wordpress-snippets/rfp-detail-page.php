/**
 * Plugin Name: GTC 360 - GovSpend RFP Detail Page & Routing
 * Description: Rewrite rules, query vars, dynamic SEO titles, and single detail page template for GovSpend RFPs (/rfps/name/id/).
 * Version: 2.9.0
 * Author: GTC 360 Advisors
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// =====================================================================
// 1. QUERY VARS & REWRITE RULES FOR /rfps/slug/id/
// =====================================================================
add_filter( 'query_vars', function ( $vars ) {
    $vars[] = 'rfp_identifier';
    return $vars;
} );

add_action( 'init', function () {
    add_rewrite_tag( '%rfp_identifier%', '([^/]+)' );

    // 1. Match /rfps/any-title-slug/12345/
    add_rewrite_rule(
        '^rfps/([^/]+)/([^/]+)/?$',
        'index.php?pagename=rfp-detail&rfp_identifier=$matches[2]',
        'top'
    );
    // 2. Match /rfps/12345/
    add_rewrite_rule(
        '^rfps/([^/]+)/?$',
        'index.php?pagename=rfp-detail&rfp_identifier=$matches[1]',
        'top'
    );
}, 20 );

// Request routing hook
add_action( 'request', function ( $query_vars ) {
    $request_uri = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
    if ( preg_match( '#^rfps/(?:[^/]+/)?([^/]+)/?$#', $request_uri, $matches ) ) {
        $query_vars['pagename']       = 'rfp-detail';
        $query_vars['rfp_identifier'] = $matches[1];
        unset( $query_vars['page'] );
    }
    return $query_vars;
} );

// Helper to generate canonical RFP URL
function gtc360_get_rfp_url( $rfp_id_or_number, $title = '' ) {
    $slug = ! empty( $title ) ? sanitize_title( $title ) : 'rfp';
    $clean_id = sanitize_title( $rfp_id_or_number );
    return home_url( '/rfps/' . $slug . '/' . $clean_id . '/' );
}

// Helper to look up RFP from Database
function gtc360_get_rfp_by_identifier( $identifier ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'rfps_cache';

    if ( empty( $identifier ) ) {
        return null;
    }

    $clean = sanitize_text_field( $identifier );
    
    // 1. Direct numeric Primary Key lookup
    if ( is_numeric( $clean ) ) {
        $rfp = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE id = %d LIMIT 1", $clean ) );
        if ( $rfp ) return $rfp;
    }

    // 2. Direct match on bid_number or rfp_id
    $rfp = $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM {$table_name} WHERE bid_number = %s OR rfp_id = %s LIMIT 1",
        $clean, $clean
    ) );
    if ( $rfp ) return $rfp;

    // 3. Match by normalized bid_number (handling slashes, dashes, spaces)
    $clean_lower = strtolower( $clean );
    $rfp = $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM {$table_name} WHERE REPLACE(REPLACE(LOWER(bid_number), '/', '-'), ' ', '-') = %s LIMIT 1",
        $clean_lower
    ) );
    if ( $rfp ) return $rfp;

    // 4. Fallback: match by title slug from the URL
    $request_uri = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
    if ( preg_match( '#^rfps/([^/]+)/#', $request_uri, $m ) ) {
        $title_slug = $m[1];
        $words = array_filter( explode( '-', $title_slug ) );
        if ( count( $words ) >= 2 ) {
            $first_few = implode( ' ', array_slice( $words, 0, 4 ) );
            $like = '%' . $wpdb->esc_like( $first_few ) . '%';
            $rfp = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE title LIKE %s LIMIT 1",
                $like
            ) );
            if ( $rfp ) return $rfp;
        }
    }

    return null;
}

// Instant cached count of total RFPs in database
if ( ! function_exists( 'gtc360_get_rfp_count' ) ) {
    function gtc360_get_rfp_count() {
        global $wpdb;
        $table = $wpdb->prefix . 'rfps_cache';
        $count = wp_cache_get( 'gtc360_total_rfp_count' );
        if ( false === $count ) {
            if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) === $table ) {
                $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
            } else {
                $count = 14912;
            }
            wp_cache_set( 'gtc360_total_rfp_count', $count, '', 3600 );
        }
        return $count;
    }
}

// =====================================================================
// 2. DYNAMIC SEO & BROWSER TITLES
// Pattern: {Project Name} | {Procurement Type} in {State}
// =====================================================================
if ( ! function_exists( 'gtc360_get_rfp_meta_title' ) ) {
    /**
     * Generate clean SEO Meta Title following pattern:
     * {Project Name} | {Procurement Type} in {State}
     */
    function gtc360_get_rfp_meta_title( $rfp, $include_branding = false ) {
        if ( ! $rfp ) {
            return $include_branding ? 'RFP & Contract Opportunity - GTC 360° Advisors' : 'RFP & Contract Opportunity';
        }

        // 1. {Project Name}
        $project_name = ! empty( $rfp->title ) ? trim( wp_strip_all_tags( $rfp->title ) ) : '';
        if ( empty( $project_name ) ) {
            $project_name = ! empty( $rfp->bid_number ) ? 'Solicitation ' . trim( $rfp->bid_number ) : 'Government Solicitation';
        }

        // 2. {Procurement Type}
        $raw = ! empty( $rfp->raw_json ) ? json_decode( $rfp->raw_json, true ) : [];
        $purchase_method = ! empty( $raw['purchase_method'] ) ? trim( $raw['purchase_method'] ) : '';
        $bid_type        = ! empty( $raw['bid_type'] ) ? trim( $raw['bid_type'] ) : ( ! empty( $raw['projectType'] ) ? trim( $raw['projectType'] ) : '' );

        if ( ! empty( $purchase_method ) ) {
            $procurement_type = $purchase_method;
        } elseif ( ! empty( $bid_type ) ) {
            $procurement_type = $bid_type;
        } else {
            // Intelligent fallback detection from title
            if ( preg_match( '/\b(RFP|Request for Proposals?)\b/i', $project_name ) ) {
                $procurement_type = 'RFP';
            } elseif ( preg_match( '/\b(RFQ|Request for Quotations?|Request for Qualifications?)\b/i', $project_name ) ) {
                $procurement_type = 'RFQ';
            } elseif ( preg_match( '/\b(IFB|Invitation for Bids?)\b/i', $project_name ) ) {
                $procurement_type = 'IFB';
            } else {
                $procurement_type = 'RFP';
            }
        }

        // 3. {State}
        $state = ! empty( $rfp->state ) ? trim( $rfp->state ) : '';
        if ( empty( $state ) && ! empty( $rfp->state_code ) ) {
            $us_states = [
                'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas',
                'CA' => 'California', 'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware',
                'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii', 'ID' => 'Idaho',
                'IL' => 'Illinois', 'IN' => 'Indiana', 'IA' => 'Iowa', 'KS' => 'Kansas',
                'KY' => 'Kentucky', 'LA' => 'Louisiana', 'ME' => 'Maine', 'MD' => 'Maryland',
                'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota', 'MS' => 'Mississippi',
                'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska', 'NV' => 'Nevada',
                'NH' => 'New Hampshire', 'NJ' => 'New Jersey', 'NM' => 'New Mexico', 'NY' => 'New York',
                'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio', 'OK' => 'Oklahoma',
                'OR' => 'Oregon', 'PA' => 'Pennsylvania', 'RI' => 'Rhode Island', 'SC' => 'South Carolina',
                'SD' => 'South Dakota', 'TN' => 'Tennessee', 'TX' => 'Texas', 'UT' => 'Utah',
                'VT' => 'Vermont', 'VA' => 'Virginia', 'WA' => 'Washington', 'WV' => 'West Virginia',
                'WI' => 'Wisconsin', 'WY' => 'Wyoming', 'DC' => 'Washington DC'
            ];
            $code = strtoupper( trim( $rfp->state_code ) );
            $state = $us_states[ $code ] ?? $code;
        }

        // Clean assembly: {Project Name} | {Procurement Type} in {State}
        if ( ! empty( $state ) && strcasecmp( $state, 'N/a' ) !== 0 && strcasecmp( $state, 'None' ) !== 0 ) {
            $meta_title = "{$project_name} | {$procurement_type} in {$state}";
        } else {
            $meta_title = "{$project_name} | {$procurement_type}";
        }

        return $include_branding ? $meta_title . ' - GTC 360° Advisors' : $meta_title;
    }
}

// Native WordPress & Themes (Astra, Elementor, etc.)
add_filter( 'document_title_parts', function ( $title_parts ) {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( ! empty( $identifier ) ) {
        $rfp = gtc360_get_rfp_by_identifier( $identifier );
        if ( $rfp ) {
            $title_parts['title'] = gtc360_get_rfp_meta_title( $rfp, false );
        }
    }
    return $title_parts;
}, 9999 );

// Legacy wp_title
add_filter( 'wp_title', function ( $title ) {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( ! empty( $identifier ) ) {
        $rfp = gtc360_get_rfp_by_identifier( $identifier );
        if ( $rfp ) {
            return gtc360_get_rfp_meta_title( $rfp, true );
        }
    }
    return $title;
}, 9999 );

// Yoast SEO
add_filter( 'wpseo_title', function ( $title ) {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( ! empty( $identifier ) ) {
        $rfp = gtc360_get_rfp_by_identifier( $identifier );
        if ( $rfp ) {
            return gtc360_get_rfp_meta_title( $rfp, true );
        }
    }
    return $title;
}, 9999 );

// Rank Math SEO
add_filter( 'rank_math/frontend/title', function ( $title ) {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( ! empty( $identifier ) ) {
        $rfp = gtc360_get_rfp_by_identifier( $identifier );
        if ( $rfp ) {
            return gtc360_get_rfp_meta_title( $rfp, true );
        }
    }
    return $title;
}, 9999 );

// All in One SEO (AIOSEO)
add_filter( 'aioseo_title', function ( $title ) {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( ! empty( $identifier ) ) {
        $rfp = gtc360_get_rfp_by_identifier( $identifier );
        if ( $rfp ) {
            return gtc360_get_rfp_meta_title( $rfp, true );
        }
    }
    return $title;
}, 9999 );

// Social / Open Graph & Twitter Cards
add_filter( 'wpseo_opengraph_title', function ( $title ) {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( ! empty( $identifier ) ) {
        $rfp = gtc360_get_rfp_by_identifier( $identifier );
        if ( $rfp ) {
            return gtc360_get_rfp_meta_title( $rfp, true );
        }
    }
    return $title;
}, 9999 );

add_filter( 'rank_math/opengraph/facebook/title', function ( $title ) {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( ! empty( $identifier ) ) {
        $rfp = gtc360_get_rfp_by_identifier( $identifier );
        if ( $rfp ) {
            return gtc360_get_rfp_meta_title( $rfp, true );
        }
    }
    return $title;
}, 9999 );

add_filter( 'rank_math/opengraph/twitter/title', function ( $title ) {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( ! empty( $identifier ) ) {
        $rfp = gtc360_get_rfp_by_identifier( $identifier );
        if ( $rfp ) {
            return gtc360_get_rfp_meta_title( $rfp, true );
        }
    }
    return $title;
}, 9999 );

add_filter( 'get_canonical_url', function ( $canonical_url ) {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( ! empty( $identifier ) ) {
        $rfp = gtc360_get_rfp_by_identifier( $identifier );
        if ( $rfp ) {
            $bid_num = ! empty( $rfp->bid_number ) ? $rfp->bid_number : $rfp->id;
            return gtc360_get_rfp_url( $bid_num, $rfp->title );
        }
    }
    return $canonical_url;
}, 10 );

// =====================================================================
// 3. TEMPLATE REDIRECT ROUTING & FULL PAGE DELIVERY
// =====================================================================
add_action( 'template_redirect', function () {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( empty( $identifier ) ) {
        $request_uri = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
        if ( preg_match( '#^rfps/(?:[^/]+/)?([^/]+)/?$#', $request_uri, $matches ) ) {
            $identifier = $matches[1];
            set_query_var( 'rfp_identifier', $identifier );
        }
    }

    if ( ! empty( $identifier ) ) {
        global $wp_query;
        $wp_query->is_404  = false;
        $wp_query->is_page = true;
        status_header( 200 );

        get_header();
        ?>
        <div id="primary" class="content-area primary gtc-rfp-viewport-wrapper">
            <main id="main" class="site-main" role="main">
                <?php echo gtc360_render_rfp_detail_page( $identifier ); ?>
            </main>
        </div>
        <?php
        get_footer();
        exit;
    }
}, 1 );

add_shortcode( 'gtc360_rfp_detail', 'gtc360_render_rfp_detail_page' );
add_shortcode( 'rfp_detail', 'gtc360_render_rfp_detail_page' );

// =====================================================================
// 4. SANITIZATION ENGINE (CLEANS GHOST ROWS & PAGINATION ARTIFACTS)
// =====================================================================
function gtc360_dom_tidy_tables( $html ) {
    if ( trim( $html ) === '' || stripos( $html, '<table' ) === false ) {
        return $html;
    }

    $prev = libxml_use_internal_errors( true );
    $dom  = new DOMDocument();
    $dom->loadHTML( '<?xml encoding="utf-8"?><div id="gtc-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
    libxml_clear_errors();
    libxml_use_internal_errors( $prev );
    $xp = new DOMXPath( $dom );

    $is_blank = function ( $n ) use ( $xp ) {
        if ( preg_match( '/[^\s\x{00A0}]/u', $n->textContent ) ) {
            return false;
        }
        return $xp->query( './/img|.//input|.//a|.//hr', $n )->length === 0;
    };

    // 1. Strip presentational attributes (keep colspan/rowspan/class)
    foreach ( $xp->query( '//table|//thead|//tbody|//tr|//td|//th' ) as $n ) {
        foreach ( [ 'width', 'height', 'cellpadding', 'cellspacing', 'bgcolor', 'valign', 'align', 'border', 'style' ] as $a ) {
            $n->removeAttribute( $a );
        }
    }

    // 2. Remove pagination artifacts: a lone "12" / "1-10 of 17" cell that is the only cell in its row
    foreach ( iterator_to_array( $xp->query( '//td|//th' ) ) as $c ) {
        if ( $xp->query( './/table', $c )->length || $xp->query( 'preceding-sibling::*|following-sibling::*', $c )->length ) {
            continue;
        }
        $t = trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $c->textContent ) );
        if ( preg_match( '/^\d+$/', $t ) || preg_match( '/^\d+(-\d+)?\s*of\s*\d+$/i', $t ) ) {
            $c->parentNode->removeChild( $c );
        }
    }

    // 3. Remove blank rows / sections / tables, innermost first, until stable
    do {
        $removed = 0;
        $nodes   = array_reverse( iterator_to_array( $xp->query( '//tr|//thead|//tbody|//tfoot|//table' ) ) );
        foreach ( $nodes as $n ) {
            if ( $n->parentNode && $is_blank( $n ) ) {
                $n->parentNode->removeChild( $n );
                $removed++;
            }
        }
    } while ( $removed > 0 );

    // 4. Wrap ONLY top-level tables (no nested wrappers)
    foreach ( iterator_to_array( $xp->query( '//table[not(ancestor::table)]' ) ) as $t ) {
        $wrap = $dom->createElement( 'div' );
        $wrap->setAttribute( 'class', 'gtc-table-wrap' );
        $t->parentNode->replaceChild( $wrap, $t );
        $wrap->appendChild( $t );
    }

    $root = $xp->query( '//div[@id="gtc-root"]' )->item( 0 );
    $out  = '';
    foreach ( $root->childNodes as $child ) {
        $out .= $dom->saveHTML( $child );
    }
    return $out;
}

function gtc360_clean_solicitation_details( $raw_html ) {
    if ( empty( $raw_html ) ) {
        return '';
    }

    $clean = preg_replace( '/<\/?(html|head|body)[^>]*>/i', '', $raw_html );
    $clean = str_replace( [ '&nbsp;', '&#160;' ], ' ', $clean );

    // 1. Remove third-party vendor copyright notices
    $clean = preg_replace( '/Copyright\s*©?\s*\d{4}\s*Periscope\s*Holdings[^<]*/i', '', $clean );

    // [Step 2 removed per instructions]

    // 3. Strip hardcoded inline heights and widths
    $clean = preg_replace( '/<(table|tr|td|th)([^>]*?)\s+(width|height)=["\']?[^"\'>\s]+["\']?([^>]*?)>/i', '<$1$2$4>', $clean );
    $clean = preg_replace( '/<(table|tr|td|th)([^>]*?)\s+style=["\'][^"\']*?(width|height)\s*:[^;"\']*?[;"\']([^>]*?)>/i', '<$1$2$4>', $clean );

    // [Step 4 removed per instructions]

    // 5. BREAK OUT NESTED AMENDMENTS: Prevent left-column blank voids
    $clean = preg_replace_callback(
        '/<td[^>]*>\s*(?:<b>)?\s*Amendments:?\s*(?:<\/b>)?\s*<\/td>\s*<td[^>]*>(.*?)<\/td>/is',
        function ( $matches ) {
            return '<td colspan="4" class="gtc-amendments-breakout-cell"><div class="gtc-sub-heading">Procurement Amendments</div><div class="gtc-amendment-scroll-wrap">' . $matches[1] . '</div></td>';
        },
        $clean
    );

    // 6. BREAK OUT FILE ATTACHMENTS LIST: Prevent tall vertical text stretches
    $clean = preg_replace_callback(
        '/<td[^>]*>\s*(?:<b>)?\s*File\s*Attachments:?\s*(?:<\/b>)?\s*<\/td>\s*<td[^>]*>(.*?)<\/td>/is',
        function ( $matches ) {
            $formatted_files = nl2br( trim( strip_tags( $matches[1] ) ) );
            return '<td colspan="4" class="gtc-attachments-breakout-cell"><div class="gtc-sub-heading">Attached Files &amp; Addenda</div><div class="gtc-attachment-scroll-wrap">' . $formatted_files . '</div></td>';
        },
        $clean
    );

    // 7. Wrap ONLY top-level tables in responsive wrappers (via DOM)
    $clean = gtc360_dom_tidy_tables( $clean );

    // 8. Normalize nested definition lists
    $clean = preg_replace( '/<dl[^>]*>/i', '<div class="gtc-raw-dl-block">', $clean );
    $clean = preg_replace( '/<\/dl>/i', '</div>', $clean );
    $clean = preg_replace( '/<dt[^>]*>/i', '<div class="gtc-raw-dt">', $clean );
    $clean = preg_replace( '/<\/dt>/i', '</div>', $clean );
    $clean = preg_replace( '/<dd[^>]*>/i', '<div class="gtc-raw-dd">', $clean );
    $clean = preg_replace( '/<\/dd>/i', '</div>', $clean );

    $allowed_tags = [
        'div'    => [ 'class' => true, 'id' => true ],
        'p'      => [ 'class' => true ],
        'span'   => [ 'class' => true ],
        'b'      => [],
        'strong' => [],
        'i'      => [],
        'em'     => [],
        'u'      => [],
        'ul'     => [ 'class' => true ],
        'ol'     => [ 'class' => true ],
        'li'     => [ 'class' => true ],
        'br'     => [],
        'hr'     => [ 'class' => true ],
        'h1'     => [],
        'h2'     => [],
        'h3'     => [],
        'h4'     => [],
        'h5'     => [],
        'h6'     => [],
        'table'  => [ 'class' => true ],
        'thead'  => [],
        'tbody'  => [],
        'tr'     => [],
        'th'     => [],
        'td'     => [ 'colspan' => true, 'rowspan' => true, 'class' => true ],
        'a'      => [ 'href' => true, 'title' => true, 'target' => true, 'rel' => true, 'class' => true ],
    ];

    return wp_kses( $clean, $allowed_tags );
}

/**
 * Extract the highest-quality narrative for the RFP "Solicitation overview" card.
 * 
 * 1st Choice: "Scope of Services" / "Scope of Work" from description (if agency wrote one).
 * 2nd Choice: Extracted text from attached contract documents (parseBoxText).
 * 3rd Choice (Final Fallback): Cleaned summary with portal crawler noise stripped.
 * 
 * Never returns empty so the card is always displayed.
 */
function gtc360_extract_rfp_overview( $rfp, $raw = [], $extracted_texts = [] ) {
    $raw_desc = ! empty( $rfp->description ) ? (string) $rfp->description : '';

    // 1st Choice: Look for "Scope of Services" / "Scope of Work" inside description
    if ( ! empty( $raw_desc ) && strlen( $raw_desc ) > 40 ) {
        // Match specific labeled sections like Scope of Services / Scope of Work / Project Description
        if ( preg_match( '/(?:Scope of Services|Scope of Work|Detailed Scope|Project Description)[\s\S]*?<dd[^>]*>([\s\S]*?)<\/dd>/i', $raw_desc, $m ) ) {
            $extracted = trim( wp_strip_all_tags( $m[1] ) );
            if ( strlen( $extracted ) > 40 ) {
                return wpautop( esc_html( $extracted ) );
            }
        }
        // Match clean narrative <p> tags
        if ( preg_match_all( '/<p[^>]*>(.*?)<\/p>/is', $raw_desc, $p_matches ) ) {
            $paragraphs = [];
            foreach ( $p_matches[1] as $p_text ) {
                $clean_p = trim( wp_strip_all_tags( $p_text ) );
                if ( strlen( $clean_p ) > 50 && ! preg_match( '/^(Bid Solicitation|Header Information|Bid Number|Purchaser|Bid Opening Date|Bid Detail)/i', $clean_p ) ) {
                    $paragraphs[] = esc_html( $clean_p );
                }
            }
            if ( ! empty( $paragraphs ) ) {
                return '<p>' . implode( '</p><p>', array_slice( $paragraphs, 0, 3 ) ) . '</p>';
            }
        }
    }

    // 2nd Choice: Text from attached documents (parseBoxText)
    if ( ! empty( $extracted_texts ) && is_array( $extracted_texts ) ) {
        foreach ( $extracted_texts as $ext ) {
            if ( ! empty( $ext['text'] ) ) {
                $doc_snippet = trim( (string) $ext['text'] );
                if ( strlen( $doc_snippet ) > 50 ) {
                    // Optional character limit (uncomment if client prefers a shorter excerpt):
                    
                    if ( strlen( $doc_snippet ) > 1000 ) {
                        $doc_snippet = substr( $doc_snippet, 0, 1000 ) . '...';
                    }
                   
                    return wpautop( esc_html( $doc_snippet ) );
                }
            }
        }
    }

    // 3rd Choice (Final Fallback): Cleaned summary with portal scraper noise stripped
    $summary = ! empty( $rfp->summary ) ? trim( (string) $rfp->summary ) : '';
    if ( ! empty( $summary ) ) {
        // If Description: tag is present, extract what follows it
        if ( preg_match( '/Description:\s*([^:]+?)(?=\s+(?:Bid Opening Date|Purchaser|Organization|Department|Location|Fiscal Year)|$)/i', $summary, $desc_m ) ) {
            $clean_desc = trim( $desc_m[1] );
            if ( strlen( $clean_desc ) > 10 ) {
                return wpautop( esc_html( $clean_desc ) );
            }
        }

        // Clean out known scraper noise patterns
        $cleaned = preg_replace( '/Bid Solicitation:\s*\S+/i', '', $summary );
        $cleaned = preg_replace( '/Responses Due in[^H]+Header Information/i', '', $cleaned );
        $cleaned = preg_replace( '/Header Information/i', '', $cleaned );
        $cleaned = preg_replace( '/Bid Detail:\s*/i', '', $cleaned );
        $cleaned = preg_replace( '/Bid Opening Date:\s*[^A-Za-z]+(AM|PM)?/i', '', $cleaned );
        $cleaned = preg_replace( '/\s+/', ' ', $cleaned );
        $cleaned = trim( $cleaned );

        if ( ! empty( $cleaned ) ) {
            return wpautop( esc_html( $cleaned ) );
        }

        return wpautop( esc_html( $summary ) );
    }

    // Fallback: title
    $title_fallback = ! empty( $rfp->title ) ? $rfp->title : 'Solicitation overview and details are available upon request.';
    return wpautop( esc_html( $title_fallback ) );
}

function gtc360_rfp_faqs() {
    return [
        [
            'q' => 'What is an RFP (Request for Proposals)?',
            'a' => 'A Request for Proposals (RFP) is a formal solicitation issued by a government agency or public entity inviting vendors to submit competitive bids for goods, services, or construction. Unlike grants, RFPs are procurement contracts: you are paid to deliver a defined scope of work rather than awarded funds for a program.',
        ],
        [
            'q' => 'How is an RFP different from a grant?',
            'a' => 'Grants are non-repayable funds awarded to support a public mission or community program. RFPs and bids are government contracts: you compete by proposing your capability, past performance, and pricing to perform a specific government requirement. Winning an RFP means you enter into a binding commercial contract with the public agency.',
        ],
        [
            'q' => 'What is a Bid, an IFB, or a Solicitation?',
            'a' => 'These terms are often used across state, local, and federal procurement. An Invitation for Bids (IFB) is typically awarded to the lowest responsive and responsible bidder. An RFP evaluates both technical approach and price. A solicitation is the umbrella term for any formal government purchasing notice, including RFPs, IFBs, and Requests for Qualifications (RFQs).',
        ],
        [
            'q' => 'Who can respond to a government RFP or bid?',
            'a' => 'Any registered business, nonprofit, or qualified vendor that meets stated eligibility requirements can respond. Many state and local RFPs actively prioritize small businesses (SBEs), minority-owned firms (MBEs), women-owned firms (WBEs), and disabled veteran business enterprises (DVBEs). Always check the solicitation document for specific vendor requirements, insurance minimums, and bonding obligations.',
        ],
        [
            'q' => 'How does GTC 360&deg; Advisors help vendors respond to RFPs?',
            'a' => 'GTC 360&deg; Advisors provides capture strategy, proposal writing, compliance checklist development, competitive pricing analysis, and submission management. Our team reviews the solicitation requirements, identifies evaluation criteria, and builds a compliant, compelling response to maximize your probability of award on the timeline required.',
        ],
        [
            'q' => 'What is the difference between State &amp; Local and Federal procurement?',
            'a' => 'Federal contracts are governed strictly by the Federal Acquisition Regulation (FAR) and require SAM.gov registration plus a Unique Entity Identifier (UEI). State and local contracts operate under each individual jurisdiction’s procurement ordinances. GTC 360&deg; Advisors navigates both environments and advises on registration, local preference programs, and winning strategies.',
        ],
        [
            'q' => 'How early should I start preparing a proposal for an RFP?',
            'a' => 'For competitive government solicitations, we recommend starting at least 3 to 6 weeks before the submission deadline. Rushed proposals frequently miss mandatory compliance forms or fail formatting criteria. If this solicitation has already closed, reach out to us regarding future pipeline opportunities across all 50 states.',
        ],
    ];
}

// Global styles and Astra/Elementor footer locks
add_action( 'wp_head', function () {
    $identifier = get_query_var( 'rfp_identifier' );
    if ( empty( $identifier ) ) {
        return;
    }

    $rfp = gtc360_get_rfp_by_identifier( $identifier );
    if ( $rfp && function_exists( 'gtc360_get_rfp_meta_title' ) ) {
        $meta_title = gtc360_get_rfp_meta_title( $rfp, true );
        if ( ! empty( $meta_title ) && ! defined( 'WPSEO_VERSION' ) && ! defined( 'RANK_MATH_VERSION' ) && ! defined( 'AIOSEO_VERSION' ) ) {
            echo "\n    <!-- GTC360 RFP Dynamic Meta Title -->\n";
            echo '    <meta property="og:title" content="' . esc_attr( $meta_title ) . '" />' . "\n";
            echo '    <meta name="twitter:title" content="' . esc_attr( $meta_title ) . '" />' . "\n";
        }
    }
    ?>
    <style id="gtc-rfp-ast-footer-lock">
        #secondary, .widget-area, .sidebar-main, aside.widget-area {
            display: none !important;
        }
        .ast-container, #content .ast-container {
            max-width: 100% !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .site-content {
            padding-top: 0 !important;
            padding-bottom: 0 !important;
        }
        .gtc-rfp-viewport-wrapper {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            display: block !important;
            clear: both !important;
        }

        /* HARD-PIN ELEMENTOR & ASTRA FOOTER TO NAVY */
        footer.site-footer,
        #colophon,
        .ast-footer-builder-wrap,
        .ast-theme-footer,
        .site-footer .ast-builder-footer-grid-columns,
        .ast-footer-row,
        .site-footer .ast-footer-row,
        .ast-footer-copyright,
        #colophon .ast-container,
        #colophon .footer-adv,
        #colophon .footer-adv-overlay,
        [data-elementor-type="footer"],
        .elementor-location-footer {
            background-color: #142D4C !important;
            background: #142D4C !important;
            color: #ffffff !important;
            clear: both !important;
            display: block !important;
            position: relative !important;
            z-index: 99 !important;
        }
        footer.site-footer *,
        #colophon *,
        .elementor-location-footer * {
            color: #ffffff !important;
        }
        footer.site-footer a,
        #colophon a,
        .elementor-location-footer a {
            color: rgba(255, 255, 255, 0.85) !important;
        }
        footer.site-footer a:hover,
        #colophon a:hover,
        .elementor-location-footer a:hover {
            color: #958063 !important;
        }
    </style>
    <?php
}, 99 );

// =====================================================================
// 5. RFP DETAIL PAGE RENDERER
// =====================================================================
function gtc360_render_rfp_detail_page( $identifier = null ) {
    if ( empty( $identifier ) ) {
        $identifier = get_query_var( 'rfp_identifier' );
    }
    if ( empty( $identifier ) ) {
        $request_uri = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
        if ( preg_match( '#^rfps/(?:[^/]+/)?([^/]+)/?$#', $request_uri, $matches ) ) {
            $identifier = $matches[1];
        }
    }
    if ( empty( $identifier ) ) {
        return '<div class="gtc-notice" style="max-width:820px;margin:40px auto;padding:24px 28px;border-radius:12px;background:#F2F5F7;border:1px solid #e2e5ea;color:#142D4C;line-height:1.7;">No RFP specified. <a href="' . esc_url( home_url( '/non-profits/' ) ) . '">Browse opportunities</a>.</div>';
    }

    $rfp = gtc360_get_rfp_by_identifier( $identifier );
    if ( ! $rfp ) {
        return '<div class="gtc-notice" style="max-width:820px;margin:40px auto;padding:24px 28px;border-radius:12px;background:#F2F5F7;border:1px solid #e2e5ea;color:#142D4C;line-height:1.7;"><strong>Solicitation not found.</strong><br>The requested RFP could not be located in our procurement cache. <a href="' . esc_url( home_url( '/non-profits/?grant_status=rfps' ) ) . '">Browse all RFPs</a>.</div>';
    }

    $raw = ! empty( $rfp->raw_json ) ? json_decode( $rfp->raw_json, true ) : [];
    $raw = is_array( $raw ) ? $raw : [];

    // Parse attached documents and check for extracted contract texts (parseBoxText)
    $documents      = [];
    $extracted_texts = [];

    if ( ! empty( $raw['documents'] ) && is_array( $raw['documents'] ) ) {
        foreach ( $raw['documents'] as $d ) {
            if ( is_array( $d ) && ! empty( $d['url'] ) ) {
                $doc_name = ! empty( $d['fileName'] ) ? $d['fileName'] : ( ! empty( $d['name'] ) ? $d['name'] : basename( $d['url'] ) );
                $documents[] = [
                    'name' => $doc_name,
                    'url'  => $d['url'],
                    'size' => ! empty( $d['contentLength'] ) ? size_format( (int) $d['contentLength'], 1 ) : ( $d['size'] ?? '' ),
                ];

                if ( ! empty( $d['parseBoxText'] ) && strlen( trim( $d['parseBoxText'] ) ) > 50 ) {
                    $extracted_texts[] = [
                        'doc_title' => $doc_name,
                        'text'      => trim( $d['parseBoxText'] ),
                    ];
                }
            }
        }
    }

    // Dates & Timing Calculations
    $tz         = new DateTimeZone( 'America/New_York' );
    $now        = new DateTime( 'now', $tz );
    $is_closed  = false;
    $days_left  = null;
    $close_obj  = null;
    $posted_obj = null;

    if ( ! empty( $rfp->publish_date ) && $rfp->publish_date !== '0000-00-00' && $rfp->publish_date !== '0000-00-00 00:00:00' ) {
        try { $posted_obj = new DateTime( $rfp->publish_date, $tz ); } catch ( Exception $e ) {}
    }
    if ( ! empty( $rfp->due_date ) && $rfp->due_date !== '0000-00-00' && $rfp->due_date !== '0000-00-00 00:00:00' ) {
        try {
            $close_obj = new DateTime( $rfp->due_date, $tz );
            $today     = ( clone $now )->setTime( 0, 0, 0 );
            $end       = ( clone $close_obj )->setTime( 0, 0, 0 );
            $diff      = $today->diff( $end );
            $days_left = (int) $diff->format( '%r%a' );
            if ( $days_left < 0 ) {
                $is_closed = true;
            }
        } catch ( Exception $e ) {}
    }

    // Normalized Metadata
    $department      = $raw['department'] ?? '';
    $fiscal_year     = $raw['fiscal_year'] ?? '';
    $bid_type        = $raw['bid_type'] ?? ( $raw['projectType'] ?? '' );
    $purchase_method = $raw['purchase_method'] ?? '';
    $begin_date      = $raw['begin_date'] ?? '';
    $end_date        = $raw['end_date'] ?? '';
    $available_date  = $raw['available_date'] ?? '';
    $location_code   = $raw['location'] ?? '';
    $type_code       = $raw['type_code'] ?? '';
    $elec_quote      = $raw['allow_electronic_quote'] ?? '';
    $buyer_name      = $rfp->buyer_contact ?? ( $raw['purchaser'] ?? ( $raw['contactInfo'] ?? '' ) );
    $attach_count    = ! empty( $rfp->documents_count ) ? (int) $rfp->documents_count : count( $documents );
    $nigp_codes      = $raw['NIGPCode'] ?? [];

    // Cleaned description & multi-tier overview narrative
    $desc_clean   = ! empty( $rfp->description ) ? gtc360_clean_solicitation_details( $rfp->description ) : '';
    $summary_text = gtc360_extract_rfp_overview( $rfp, $raw, $extracted_texts );

    $status_label = 'Open for Responses';
    if ( $is_closed ) {
        $status_label = 'Solicitation Closed';
    } elseif ( $days_left === 0 ) {
        $status_label = 'Closes Today';
    } elseif ( $days_left !== null && $days_left <= 7 ) {
        $status_label = 'Closing Soon';
    }

    $faqs = gtc360_rfp_faqs();

    ob_start();
    ?>
    <style id="gtc-rfp-detail-style">
    .gtc-rfp-root {
        --navy: var(--ast-global-color-0, #142D4C);
        --gold: var(--ast-global-color-1, #958063);
        --slate: var(--ast-global-color-2, #3a3a3a);
        --muted: var(--ast-global-color-3, #5A6270);
        --wash: var(--ast-global-color-6, #F2F5F7);
        --white: #ffffff;
        --rule: #e2e5ea;
        --card-border: #e7eaee;
        --radius: 12px;
        color: var(--slate);
        font-size: 15px;
        line-height: 1.7;
        font-family: inherit;
        font-variant-numeric: tabular-nums;
        width: 100%;
        overflow-x: hidden;
    }
    .gtc-rfp-root * { box-sizing: border-box; }
    .gtc-rfp-root h1, .gtc-rfp-root h2, .gtc-rfp-root h3, .gtc-rfp-root h4 { margin: 0; font-weight: 700; color: var(--navy); }
    .gtc-rfp-root p { margin: 0 0 1em; }
    .gtc-rfp-root a { color: var(--navy); text-decoration: none; transition: color .2s ease; }
    .gtc-rfp-root a:hover { color: var(--gold); }
    .gtc-in { max-width: 1240px; margin: 0 auto; padding: 0 clamp(16px, 3vw, 32px); width: 100%; }
    .gtc-val { font-variant-numeric: tabular-nums; letter-spacing: .02em; font-weight: 600; }
    .gtc-eyebrow { font-size: 11.5px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: var(--muted); margin: 0 0 8px; }
		.gtc-card .gtc-eyebrow {
    margin-bottom: 14px !important; /* change 14px to whatever spacing you like */
}

    /* Full-width Hero */
    .gtc-hero {
        position: relative;
        background: var(--navy);
        color: var(--white);
        width: 100vw;
        margin-left: calc(50% - 50vw);
        padding: clamp(36px, 4.5vw, 64px) 0;
        overflow: hidden;
    }
    .gtc-hero::after {
        content: "";
        position: absolute;
        left: 0; right: 0; top: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--gold) 0%, var(--gold) 24%, rgba(255,255,255,.15) 24%);
    }
    .gtc-crumbs { font-size: 13px; color: rgba(255,255,255,.65); margin: 0 0 24px; }
    .gtc-crumbs a { color: rgba(255,255,255,.7); }
    .gtc-crumbs a:hover { color: var(--white); text-decoration: underline; }
    .gtc-crumbs em { font-style: normal; padding: 0 8px; color: rgba(255,255,255,.3); }
    .gtc-hero-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.25fr) minmax(320px, 380px);
        gap: clamp(28px, 4vw, 56px);
        align-items: start;
    }
    .gtc-status {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        margin: 0 0 16px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--white);
        background: rgba(255,255,255,.1);
        border: 1px solid rgba(255,255,255,.2);
        padding: 6px 14px;
        border-radius: 100px;
    }
    .gtc-status i { width: 8px; height: 8px; border-radius: 50%; background: var(--gold); flex: none; }
    .gtc-status.is-closed { color: rgba(255,255,255,.75); background: rgba(220,38,38,.2); border-color: rgba(220,38,38,.4); }
    .gtc-status.is-closed i { background: #ef4444; }
    .gtc-hero h1 {
        font-size: clamp(24px, 3.2vw, 38px);
        line-height: 1.25;
        color: var(--white);
        max-width: 26ch;
        word-break: break-word;
        text-wrap: balance;
    }
    .gtc-agency { margin: 16px 0 0; font-size: clamp(15px, 1.3vw, 18px); color: rgba(255,255,255,.85); }
    .gtc-ids { display: flex; flex-wrap: wrap; gap: 8px; margin: 20px 0 0; padding: 0; list-style: none; }
    .gtc-ids li {
        font-size: 13px;
        padding: 6px 12px;
        border-radius: 6px;
        background: rgba(255,255,255,.08);
        border: 1px solid rgba(255,255,255,.15);
        color: rgba(255,255,255,.9);
    }
    .gtc-ids b { font-weight: 500; color: rgba(255,255,255,.5); margin-right: 6px; }

    /* Countdown Meter */
    .gtc-meter {
        padding: 24px;
        background: rgba(255,255,255,.06);
        border: 1px solid rgba(255,255,255,.15);
        border-radius: var(--radius);
        backdrop-filter: blur(4px);
    }
    .gtc-meter-head { display: flex; align-items: baseline; gap: 14px; flex-wrap: wrap; }
    .gtc-meter-n { font-size: clamp(38px, 4.5vw, 54px); font-weight: 800; line-height: .9; color: var(--gold); }
    .gtc-meter-t { font-size: 14px; color: rgba(255,255,255,.8); line-height: 1.5; }
    .gtc-meter-t b { display: block; color: var(--white); font-weight: 600; font-size: 14.5px; margin-top: 2px; }
    .gtc-hero-cta {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin: 14px 0 0;
        background: var(--white);
        color: var(--navy) !important;
        font-weight: 700;
        font-size: 15px;
        padding: 15px 20px;
        border-radius: 8px;
        transition: all .2s ease;
        box-shadow: 0 4px 14px rgba(0,0,0,.15);
    }
    .gtc-hero-cta:hover { background: var(--gold); color: #000 !important; transform: translateY(-1px); }
    .gtc-hero-note { margin: 12px 0 0; font-size: 12px; line-height: 1.5; color: rgba(255,255,255,.6); text-align: center; }

    /* Stats Strip */
    .gtc-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        margin-top: 28px;
        margin-bottom: 24px;
    }
    .gtc-stat {
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-height: 84px;
        padding: 16px 20px;
        background: var(--white);
        border: 1px solid var(--card-border);
        border-radius: var(--radius);
        box-shadow: 0 2px 6px rgba(0,0,0,.02);
    }
    .gtc-stat b { display: block; font-size: clamp(16px, 1.25vw, 19px); word-break: break-word; line-height: 1.35; color: var(--navy); }
    .gtc-stat span { font-size: 12px; margin-top: 4px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; font-weight: 600; }
    .gtc-stat.is-empty b { color: var(--muted); font-weight: 400; }

    /* Main Columns Layout */
    .gtc-cols {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 360px;
        gap: 24px;
        align-items: start;
        margin-bottom: 24px;
    }
    .gtc-card {
        background: var(--white);
        border: 1px solid var(--card-border);
        border-radius: var(--radius);
        padding: clamp(22px, 2.5vw, 34px);
        box-shadow: 0 2px 8px rgba(0,0,0,.02);
    }
    .gtc-card + .gtc-card { margin-top: 24px; }
    .gtc-card > h2 { font-size: clamp(20px, 2vw, 26px); line-height: 1.3; color: var(--navy); margin-bottom: 18px; }
    .gtc-prose { max-width: 100%; color: var(--slate); font-size: 15px; line-height: 1.75; }

    /* Dedicated Full Width Card for Solicitation Details */
    .gtc-full-card {
        width: 100%;
        margin-top: 24px;
        margin-bottom: 24px;
    }

    /* Timeline */
    .gtc-timeline { list-style: none; margin: 0; padding: 0 0 0 28px; position: relative; }
    .gtc-timeline::before { content: ""; position: absolute; left: 5px; top: 10px; bottom: 10px; width: 2px; background: var(--rule); }
    .gtc-timeline li { position: relative; padding: 0 0 22px; margin: 0; }
    .gtc-timeline li:last-child { padding-bottom: 0; }
    .gtc-timeline li::before {
        content: "";
        position: absolute;
        left: -28px;
        top: 6px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--white);
        border: 2px solid var(--rule);
    }
    .gtc-timeline li.is-past::before { background: var(--rule); border-color: var(--rule); }
    .gtc-timeline li.is-now::before { background: var(--gold); border-color: var(--gold); box-shadow: 0 0 0 4px rgba(149,128,99,.2); }
    .gtc-timeline li.is-closed::before { background: #ef4444; border-color: #ef4444; }
    .gtc-timeline .d { font-weight: 700; font-size: 15px; color: var(--navy); }
    .gtc-timeline .t { font-size: 13.5px; color: var(--muted); display: block; margin-top: 2px; }

    /* Key-Value Definition Lists */
    .gtc-dl { display: grid; grid-template-columns: minmax(140px, 220px) 1fr; margin: 0; }
    .gtc-dl dt { padding: 12px 16px 12px 0; border-top: 1px solid var(--rule); font-size: 13.5px; color: var(--muted); font-weight: 600; }
    .gtc-dl dd { padding: 12px 0; border-top: 1px solid var(--rule); margin: 0; color: var(--slate); font-weight: 500; word-break: break-word; }
    .gtc-dl dt:first-of-type, .gtc-dl dd:first-of-type { border-top: 0; padding-top: 0; }

    /* Attached Documents */
    .gtc-doc-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; }
    .gtc-doc-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 14px 18px;
        background: var(--wash);
        border: 1px solid var(--rule);
        border-radius: 8px;
        transition: background .2s;
    }
    .gtc-doc-item:hover { background: #e9edf1; }
    .gtc-doc-info { display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1; }
    .gtc-doc-icon {
        width: 38px;
        height: 38px;
        background: rgba(20,45,76,.08);
        color: var(--navy);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 17px;
    }
    .gtc-doc-name { font-size: 14px; font-weight: 600; color: var(--navy); word-break: break-all; }
    .gtc-doc-size { font-size: 12px; color: var(--muted); margin-top: 2px; }
    .gtc-doc-dl {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
        color: var(--navy);
        background: var(--white);
        border: 1px solid var(--rule);
        border-radius: 6px;
        padding: 8px 14px;
        white-space: nowrap;
        flex-shrink: 0;
        transition: all .2s ease;
    }
    .gtc-doc-dl:hover { background: var(--navy); color: var(--white) !important; border-color: var(--navy); }

    /* ========================================================= */
    /* UNIFORM PROCUREMENT DETAIL ENGINE (CLEAN & BORDER-SAFE)   */
    /* ========================================================= */
    .gtc-desc-content {
        width: 100%;
        color: var(--slate);
        font-size: 14.5px;
        line-height: 1.65;
    }
    .gtc-desc-content p { margin: 0 0 14px; }
    .gtc-desc-content h1, .gtc-desc-content h2, .gtc-desc-content h3, .gtc-desc-content h4 {
        margin: 28px 0 14px;
        color: var(--navy);
        border-bottom: 2px solid var(--wash);
        padding-bottom: 8px;
        font-size: clamp(18px, 1.8vw, 22px);
    }
    .gtc-sub-heading {
        font-size: 15px;
        font-weight: 700;
        color: var(--navy);
        margin: 14px 0 8px;
    }

    /* Wrap tables in uniform border containers */
    .gtc-table-wrap {
        width: 100% !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
        margin: 16px 0 24px !important;
        border: 1px solid var(--rule) !important;
        border-radius: 8px !important;
        background: #ffffff !important;
    }
    .gtc-desc-content table {
        width: 100% !important;
        border-collapse: collapse !important;
        border: none !important;
        margin: 0 !important;
        empty-cells: hide !important;
    }

    /* HARD CSS SUPPRESSION FOR GHOST ROWS AND EMPTY CELLS */
    .gtc-desc-content tr:empty,
    .gtc-desc-content td:empty {
        display: none !important;
        border: none !important;
        padding: 0 !important;
        margin: 0 !important;
        height: 0 !important;
        line-height: 0 !important;
    }
    .gtc-desc-content .gtc-table-wrap:empty,
    .gtc-desc-content table:empty {
        display: none !important;
    }

    /* Force clean uniform table rows */
    .gtc-desc-content tr {
        border-bottom: 1px solid var(--rule) !important;
    }
    .gtc-desc-content tr:last-child {
        border-bottom: none !important;
    }

    .gtc-desc-content th,
    .gtc-desc-content td {
        padding: 12px 18px !important;
        border: 1px solid var(--rule) !important;
        vertical-align: top !important;
        font-size: 14px !important;
        line-height: 1.6 !important;
        color: var(--slate) !important;
        word-break: normal !important;
        overflow-wrap: break-word !important;
        white-space: normal !important;
    }

    .gtc-desc-content th {
        background: var(--wash) !important;
        color: var(--navy) !important;
        font-weight: 700 !important;
        text-align: left !important;
        white-space: nowrap !important;
    }

    /* Style label cells cleanly */
    .gtc-desc-content td b,
    .gtc-desc-content td strong {
        color: var(--navy);
        font-weight: 700;
        display: inline-block;
    }

    /* AMENDMENT SCROLL PANEL - CAPPED & CLEAN */
    .gtc-amendments-breakout-cell {
        padding: 0 !important;
        background: #fff;
    }
    .gtc-amendment-scroll-wrap {
        max-height: 360px;
        overflow-y: auto;
        border: 1px solid var(--rule);
        border-radius: 8px;
        background: #FAFBFD;
        margin: 8px 0 16px;
        padding: 0;
    }
    .gtc-amendment-scroll-wrap table {
        width: 100% !important;
        margin: 0 !important;
        border: none !important;
    }
    .gtc-amendment-scroll-wrap th {
        position: sticky;
        top: 0;
        background: var(--navy) !important;
        color: #fff !important;
        z-index: 2;
    }

    /* ATTACHMENT SCROLL PANEL - CAPPED & CLEAN */
    .gtc-attachments-breakout-cell {
        padding: 14px 18px !important;
        background: #fff;
    }
    .gtc-attachment-scroll-wrap {
        max-height: 180px;
        overflow-y: auto;
        border: 1px solid var(--rule);
        border-radius: 6px;
        background: #FAFBFD;
        padding: 12px 16px;
        font-size: 13.5px;
        line-height: 1.7;
        color: var(--slate);
    }

    /* Convert Raw DL blocks to uniform grid cards */
    .gtc-raw-dl-block {
        display: grid;
        grid-template-columns: minmax(180px, 240px) 1fr;
        gap: 6px 18px;
        padding: 12px 16px;
        border-bottom: 1px solid var(--rule);
        background: #fff;
    }
    .gtc-raw-dl-block:nth-child(even) {
        background: #FAFBFD;
    }
    .gtc-raw-dt { 
        font-weight: 700; 
        color: var(--navy); 
        font-size: 13.5px; 
    }
    .gtc-raw-dd { 
        color: var(--slate); 
        font-size: 14px; 
        margin: 0; 
        word-break: break-word; 
    }

    /* Document texts (parseBoxText) card */
    .gtc-extracted-doc {
        margin-top: 20px;
        padding: 20px;
        background: #FAFBFD;
        border: 1px solid var(--rule);
        border-radius: 8px;
    }
    .gtc-extracted-doc h4 {
        margin-bottom: 12px;
        font-size: 15px;
        color: var(--navy);
        display: flex;
        align-items: center;
        gap: 8px;
        border-bottom: none;
        padding-bottom: 0;
    }
    .gtc-extracted-pre {
        white-space: pre-wrap;
        word-break: break-word;
        font-family: inherit;
        font-size: 13.5px;
        line-height: 1.65;
        color: var(--slate);
        max-height: 500px;
        overflow-y: auto;
        padding: 16px;
        background: #ffffff;
        border: 1px solid var(--rule);
        border-radius: 6px;
    }

    /* NIGP Badges */
    .gtc-nigp-list { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0 20px; list-style: none; padding: 0; }
    .gtc-nigp-badge { background: var(--wash); border: 1px solid var(--rule); padding: 5px 12px; border-radius: 100px; font-size: 12.5px; color: var(--navy); font-weight: 600; }

    /* Sidebar Rail */
    .gtc-rail { position: sticky; top: 24px; display: grid; gap: 20px; }
    .gtc-cta {
        background: var(--navy);
        color: var(--white);
        border-radius: var(--radius);
        padding: 28px;
        box-shadow: 0 4px 14px rgba(20,45,76,.15);
    }
    .gtc-cta h3 { font-size: 20px; line-height: 1.35; color: var(--white); margin-bottom: 12px; }
    .gtc-cta p { font-size: 14px; color: rgba(255,255,255,.8); line-height: 1.6; }
    .gtc-side-cta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 20px 0 0;
        background: var(--white);
        color: var(--navy) !important;
        padding: 14px 18px;
        border-radius: 8px;
        font-size: 14.5px;
        font-weight: 700;
        transition: all .2s;
    }
    .gtc-side-cta:hover { background: var(--gold); color: #000 !important; }
    .gtc-fine { font-size: 12px; color: rgba(255,255,255,.65); margin: 14px 0 0; line-height: 1.5; }
    .gtc-fine a { color: rgba(255,255,255,.9); text-decoration: underline; }

    .gtc-card.gtc-side h3 { font-size: 17px; margin-bottom: 4px; color: var(--navy); }
    .gtc-mini { margin: 12px 0 0; display: grid; gap: 14px; }
    .gtc-mini > div { display: grid; gap: 2px; }
    .gtc-mini dt { font-size: 12px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .03em; }
    .gtc-mini dd { margin: 0; font-size: 14px; font-weight: 600; color: var(--navy); word-break: break-word; }
    .gtc-official-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        margin-top: 16px;
        padding: 11px;
        background: var(--wash);
        border: 1px solid var(--rule);
        border-radius: 6px;
        font-size: 13.5px;
        font-weight: 700;
        color: var(--navy);
        transition: all .2s ease;
    }
    .gtc-official-btn:hover { background: var(--navy); color: var(--white) !important; }
    .gtc-src { margin: 0; font-size: 12px; color: var(--muted); text-align: center; }

    /* FAQ Sections */
    .gtc-lower { margin-top: 24px; }
    .gtc-lower .gtc-card + .gtc-card { margin-top: 24px; }
    .gtc-faq-group .gtc-faq-heading { font-size: clamp(20px, 2vw, 24px); color: var(--navy); }
    .gtc-faq-intro { margin: 12px 0 20px; max-width: 76ch; color: var(--slate); font-size: 15px; }
    .gtc-faq { list-style: none; margin: 0; padding: 0; }
    .gtc-faq > li { border-top: 1px solid var(--rule); margin: 0; padding: 0; }
    .gtc-faq > li:first-child { border-top: 0; }
    .gtc-acc > summary {
        list-style: none;
        cursor: pointer;
        display: flex;
        gap: 16px;
        align-items: flex-start;
        justify-content: space-between;
        padding: 16px 0;
    }
    .gtc-acc > summary::-webkit-details-marker, .gtc-acc > summary::marker { display: none; content: ""; }
    .gtc-acc > summary h4 { font-size: 16px; font-weight: 600; line-height: 1.5; color: var(--navy); transition: color .2s; }
    .gtc-acc:hover > summary h4 { color: var(--gold); }
    .gtc-sign { flex: none; position: relative; width: 16px; height: 16px; margin-top: 4px; }
    .gtc-sign::before, .gtc-sign::after { content: ""; position: absolute; background: var(--gold); transition: transform .22s ease, opacity .22s ease; }
    .gtc-sign::before { top: 7px; left: 0; width: 16px; height: 2px; }
    .gtc-sign::after { left: 7px; top: 0; width: 2px; height: 16px; }
    .gtc-acc[open] .gtc-sign::after { transform: rotate(90deg); opacity: 0; }
    .gtc-ans { margin: 0 0 16px; font-size: 14.5px; line-height: 1.7; color: var(--slate); padding-right: clamp(0px, 4vw, 48px); }
    .gtc-ans a { text-decoration: underline; text-underline-offset: 2px; }

    /* Full Width Bottom Callout Box */
    .gtc-close {
        background: var(--navy);
        color: var(--white);
        border-radius: var(--radius);
        padding: clamp(28px, 4vw, 44px);
        margin: 28px 0 44px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 28px;
        flex-wrap: wrap;
        box-shadow: 0 6px 20px rgba(20,45,76,.12);
    }
    .gtc-close h3 { font-size: clamp(20px, 2.2vw, 26px); color: var(--white); max-width: 34ch; }
    .gtc-close h3 span { color: var(--gold); }
    .gtc-close p { margin: 10px 0 0; color: rgba(255,255,255,.75); max-width: 56ch; font-size: 14.5px; }
    .gtc-close-cta {
        background: var(--gold);
        color: #000 !important;
        font-weight: 700;
        font-size: 15px;
        padding: 14px 24px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all .2s;
    }
    .gtc-close-cta:hover { background: var(--white); color: var(--navy) !important; }

    /* Responsive Queries */
    @media (max-width: 1080px) {
        .gtc-cols { grid-template-columns: 1fr; }
        .gtc-rail { position: static; }
        .gtc-stats { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 840px) {
        .gtc-hero-grid { grid-template-columns: 1fr; gap: 28px; }
        .gtc-hero h1 { max-width: none; }
        .gtc-raw-dl-block { grid-template-columns: 1fr; gap: 4px; }
    }
    @media (max-width: 600px) {
        .gtc-stats { grid-template-columns: 1fr; }
        .gtc-dl { grid-template-columns: 1fr; }
        .gtc-dl dt { padding-bottom: 2px; }
        .gtc-dl dd { padding-top: 2px; border-top: 0; }
        .gtc-meter { padding: 18px; }
        .gtc-doc-item { flex-direction: column; align-items: flex-start; }
        .gtc-doc-dl { width: 100%; justify-content: center; }
    }
    </style>

    <div class="gtc-rfp-root">

        <!-- 1. FULL-BLEED HERO -->
        <header class="gtc-hero">
            <div class="gtc-in">
                <nav class="gtc-crumbs" aria-label="Breadcrumb">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a><em>/</em><a href="<?php echo esc_url( home_url( '/non-profits/?grant_status=rfps' ) ); ?>">RFPs &amp; Bids</a><em>/</em><span class="gtc-val"><?php echo esc_html( $rfp->bid_number ?? $identifier ); ?></span>
                </nav>
                <div class="gtc-hero-grid">
                    <div>
                        <p class="gtc-status<?php echo $is_closed ? ' is-closed' : ''; ?>">
                            <i aria-hidden="true"></i><?php echo esc_html( $status_label ); ?>
                        </p>
                        <p class="gtc-eyebrow">Government Contract Solicitation</p>
                        <h1><?php echo esc_html( $rfp->title ); ?></h1>
                        <?php if ( ! empty( $rfp->agency ) ) : ?>
                            <p class="gtc-agency"><?php echo esc_html( $rfp->agency ); ?></p>
                        <?php endif; ?>
                        <ul class="gtc-ids">
                            <?php if ( ! empty( $rfp->bid_number ) ) : ?>
                                <li><b>Solicitation #</b><span class="gtc-val"><?php echo esc_html( $rfp->bid_number ); ?></span></li>
                            <?php endif; ?>
                            <?php if ( ! empty( $rfp->state_code ) ) : ?>
                                <li><b>State</b><span class="gtc-val"><?php echo esc_html( $rfp->state_code ); ?></span></li>
                            <?php endif; ?>
                            <?php if ( ! empty( $rfp->agency_type ) ) : ?>
                                <li><?php echo esc_html( $rfp->agency_type ); ?></li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <div>
                        <?php if ( $close_obj ) : ?>
                            <div class="gtc-meter">
                                <div class="gtc-meter-head">
                                    <span class="gtc-meter-n gtc-val"><?php echo $days_left >= 0 ? esc_html( $days_left ) : 0; ?></span>
                                    <span class="gtc-meter-t">
                                        <?php if ( $is_closed ) : ?>
                                            days &mdash; this solicitation has closed
                                        <?php elseif ( $days_left === 1 ) : ?>
                                            day until responses close
                                        <?php else : ?>
                                            days until responses close
                                        <?php endif; ?>
                                        <b><?php echo esc_html( $close_obj->format( 'D, F j, Y' ) ); ?></b>
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <a href="#" class="gtc-hero-cta live-chat-btn"
                           data-rfp-id="<?php echo esc_attr( $rfp->bid_number ?? '' ); ?>"
                           data-rfp-title="<?php echo esc_attr( $rfp->title ); ?>">
                            Request RFP support
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h7v7h-2V6.41l-9.29 9.3-1.42-1.42L17.59 5H14V3z"/><path d="M5 5h5V3H5c-1.1 0-2 .9-2 2v14a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2v-5h-2v5H5V5z"/></svg>
                        </a>
                        <p class="gtc-hero-note">Winning government proposals usually start 4+ weeks ahead.</p>
                    </div>
                </div>
            </div>
        </header>

        <!-- 2. CONTAINER SECTION -->
        <div class="gtc-in">

            <!-- STATS STRIP -->
            <div class="gtc-stats">
                <div class="gtc-stat">
                    <b class="gtc-val"><?php echo esc_html( ! empty( $purchase_method ) ? $purchase_method : ( ! empty( $bid_type ) ? $bid_type : 'RFP / Bid' ) ); ?></b>
                    <span>Procurement Vehicle</span>
                </div>
                <div class="gtc-stat<?php echo empty( $rfp->agency_type ) ? ' is-empty' : ''; ?>">
                    <b class="gtc-val"><?php echo esc_html( ! empty( $rfp->agency_type ) ? $rfp->agency_type : 'State & Local' ); ?></b>
                    <span>Jurisdiction Level</span>
                </div>
                <div class="gtc-stat">
                    <b class="gtc-val"><?php echo esc_html( ! empty( $rfp->state ) ? $rfp->state : 'N/a' ); ?><?php echo ! empty( $rfp->state_code ) ? ' (' . esc_html( $rfp->state_code ) . ')' : ''; ?></b>
                    <span>Place of Performance</span>
                </div>
                <div class="gtc-stat<?php echo $attach_count === 0 ? ' is-empty' : ''; ?>">
                    <b class="gtc-val"><?php echo $attach_count > 0 ? esc_html( $attach_count ) : 'None listed'; ?></b>
                    <span>Attached Documents</span>
                </div>
            </div>

            <!-- TWO-COLUMN CONTENT GRID -->
            <div class="gtc-cols">

                <!-- MAIN COLUMN -->
                <div>

                    <!-- SCOPE & SUMMARY -->
                    <?php if ( ! empty( $summary_text ) ) : ?>
                        <section class="gtc-card">
                            <h3 class="gtc-eyebrow">Scope of work</h3>
                            <h2>Solicitation overview</h2>
                            <div class="gtc-prose"><?php echo $summary_text; ?></div>
                        </section>
                    <?php endif; ?>

                    <!-- SCHEDULE TIMELINE (Commented out per client request) -->
                    <?php /* if ( $posted_obj || $close_obj ) : ?>
                        <section class="gtc-card">
                            <p class="gtc-eyebrow">Important dates</p>
                            <h2>Procurement schedule</h2>
                            <ul class="gtc-timeline">
                                <?php if ( ! empty( $available_date ) ) : ?>
                                    <li class="is-past">
                                        <span class="d gtc-val"><?php echo esc_html( date( 'F j, Y', strtotime( $available_date ) ) ); ?></span>
                                        <span class="t">Documents available</span>
                                    </li>
                                <?php endif; ?>

                                <?php if ( $posted_obj ) : ?>
                                    <li class="is-past">
                                        <span class="d gtc-val"><?php echo esc_html( $posted_obj->format( 'F j, Y' ) ); ?></span>
                                        <span class="t">Solicitation posted</span>
                                    </li>
                                <?php endif; ?>

                                <?php if ( $close_obj && ! $is_closed ) : ?>
                                    <li class="is-now">
                                        <span class="d gtc-val"><?php echo esc_html( $now->format( 'F j, Y' ) ); ?></span>
                                        <span class="t">Today &mdash; <?php echo esc_html( $days_left ); ?> <?php echo $days_left === 1 ? 'day' : 'days'; ?> remaining in response window</span>
                                    </li>
                                <?php endif; ?>

                                <?php if ( $close_obj ) : ?>
                                    <li<?php echo $is_closed ? ' class="is-closed"' : ''; ?>>
                                        <span class="d gtc-val"><?php echo esc_html( $close_obj->format( 'F j, Y' ) ); ?></span>
                                        <span class="t"><?php echo $is_closed ? 'Submission window closed' : 'Responses due / Closing date'; ?></span>
                                    </li>
                                <?php endif; ?>

                                <?php if ( ! empty( $begin_date ) ) : ?>
                                    <li>
                                        <span class="d gtc-val"><?php echo esc_html( date( 'F j, Y', strtotime( $begin_date ) ) ); ?></span>
                                        <span class="t">Anticipated contract begin date</span>
                                    </li>
                                <?php endif; ?>

                                <?php if ( ! empty( $end_date ) ) : ?>
                                    <li>
                                        <span class="d gtc-val"><?php echo esc_html( date( 'F j, Y', strtotime( $end_date ) ) ); ?></span>
                                        <span class="t">Contract end date</span>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </section>
                    <?php endif; */ ?>

                    <!-- AWARDING AGENCY -->
                    <section class="gtc-card">
                        <h3 class="gtc-eyebrow" style="margin-bottom: 16px;">Awarding agency</h3>
<!--                         <h2>Issuing organization</h2> -->
                        <dl class="gtc-dl">
                            <dt>Agency name</dt>
                            <dd><?php echo esc_html( $rfp->agency ); ?></dd>

                            <?php if ( ! empty( $department ) ) : ?>
                                <dt>Department</dt><dd><?php echo esc_html( $department ); ?></dd>
                            <?php endif; ?>
                            <?php if ( ! empty( $rfp->state ) ) : ?>
                                <dt>Jurisdiction</dt>
                                <dd><?php echo esc_html( $rfp->state ); ?><?php echo ! empty( $rfp->state_code ) ? ' (' . esc_html( $rfp->state_code ) . ')' : ''; ?></dd>
                            <?php endif; ?>
                            <?php if ( ! empty( $rfp->agency_type ) ) : ?>
                                <dt>Agency level</dt><dd><?php echo esc_html( $rfp->agency_type ); ?></dd>
                            <?php endif; ?>
                            <?php if ( ! empty( $buyer_name ) ) : ?>
                                <dt>Buyer / Contact</dt><dd><?php echo esc_html( $buyer_name ); ?></dd>
                            <?php endif; ?>
                            <?php if ( ! empty( $fiscal_year ) ) : ?>
                                <dt>Fiscal year</dt><dd>FY <?php echo esc_html( $fiscal_year ); ?></dd>
                            <?php endif; ?>
                            <?php if ( ! empty( $type_code ) ) : ?>
                                <dt>Type code</dt><dd><?php echo esc_html( $type_code ); ?></dd>
                            <?php endif; ?>
                            <?php if ( ! empty( $location_code ) ) : ?>
                                <dt>Location code</dt><dd><?php echo esc_html( $location_code ); ?></dd>
                            <?php endif; ?>
                            <?php if ( ! empty( $elec_quote ) ) : ?>
                                <dt>Electronic quotes</dt><dd><?php echo esc_html( $elec_quote ); ?></dd>
                            <?php endif; ?>
                            <dt>Source</dt>
                            <dd>govspend.com</dd>
                        </dl>
                    </section>

                    <!-- DOCUMENTS ATTACHMENT CARD -->
                    <?php if ( ! empty( $documents ) ) : ?>
                        <section class="gtc-card">
                            <p class="gtc-eyebrow">Procurement attachments</p>
                            <h2>Solicitation documents &amp; addenda (<?php echo count( $documents ); ?>)</h2>
                            <ul class="gtc-doc-list">
                                <?php foreach ( $documents as $d ) :
                                    $ext   = strtolower( pathinfo( $d['name'], PATHINFO_EXTENSION ) );
                                    $icons = [
                                        'pdf'  => '&#128196;',
                                        'doc'  => '&#128196;',
                                        'docx' => '&#128196;',
                                        'xls'  => '&#128202;',
                                        'xlsx' => '&#128202;',
                                        'zip'  => '&#128427;',
                                    ];
                                    $icon  = $icons[ $ext ] ?? '&#128206;';
                                ?>
                                    <li class="gtc-doc-item">
                                        <div class="gtc-doc-info">
                                            <div class="gtc-doc-icon"><?php echo $icon; ?></div>
                                            <div>
                                                <div class="gtc-doc-name"><?php echo esc_html( $d['name'] ); ?></div>
                                                <?php if ( ! empty( $d['size'] ) ) : ?>
                                                    <div class="gtc-doc-size"><?php echo esc_html( $d['size'] ); ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <a href="<?php echo esc_url( $d['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="gtc-doc-dl">Download &nearr;</a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>

                </div><!-- /main column -->

                <!-- SIDEBAR RAIL -->
                <aside class="gtc-rail">
                    <div class="gtc-cta">
                        <h3>Pursuing this contract opportunity?</h3>
                        <p>GTC 360&deg; Advisors assists vendors with capture strategy, compliance checklists, competitive pricing, proposal writing, and timely submission.</p>
                        <a href="#" class="gtc-side-cta live-chat-btn"
                           data-rfp-id="<?php echo esc_attr( $rfp->bid_number ?? '' ); ?>"
                           data-rfp-title="<?php echo esc_attr( $rfp->title ); ?>">
                            Request RFP support
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h7v7h-2V6.41l-9.29 9.3-1.42-1.42L17.59 5H14V3z"/><path d="M5 5h5V3H5c-1.1 0-2 .9-2 2v14a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2v-5h-2v5H5V5z"/></svg>
                        </a>
                        <p class="gtc-fine">
                            <?php if ( $days_left !== null && $days_left > 0 ) : ?>
                                <?php echo esc_html( $days_left ); ?> days out &mdash; competitive proposals usually start 4+ weeks ahead.
                            <?php endif; ?>
                            Or email <a href="mailto:info@gtc360.com">info@gtc360.com</a>.
                        </p>
                    </div>

                    <div class="gtc-card gtc-side">
                        <h3>At a glance</h3>
                        <p class="gtc-eyebrow">Solicitation details</p>
                        <dl class="gtc-mini">
                            <?php if ( ! empty( $rfp->bid_number ) ) : ?>
                                <div><dt>Solicitation number</dt><dd class="gtc-val"><?php echo esc_html( $rfp->bid_number ); ?></dd></div>
                            <?php endif; ?>
                            <?php if ( $posted_obj ) : ?>
                                <div><dt>Posted date</dt><dd class="gtc-val"><?php echo esc_html( $posted_obj->format( 'M j, Y' ) ); ?></dd></div>
                            <?php endif; ?>
                            <?php if ( $close_obj ) : ?>
                                <div>
                                    <dt>Close date</dt>
                                    <dd class="gtc-val" style="<?php echo $is_closed ? 'color:#dc2626;' : ''; ?>">
                                        <?php echo esc_html( $close_obj->format( 'M j, Y' ) ); ?><?php echo $is_closed ? ' (Closed)' : ''; ?>
                                    </dd>
                                </div>
                            <?php endif; ?>
                            <?php if ( ! empty( $rfp->state_code ) ) : ?>
                                <div><dt>Place of Performance</dt><dd><?php echo esc_html( $rfp->state_code ); ?></dd></div>
                            <?php endif; ?>
                            <?php if ( ! empty( $rfp->agency_type ) ) : ?>
                                <div><dt>Agency level</dt><dd><?php echo esc_html( $rfp->agency_type ); ?></dd></div>
                            <?php endif; ?>
                            <div><dt>Source database</dt><dd>govspend.com</dd></div>
                        </dl>
                        <?php /* if ( ! empty( $rfp->rfp_url ) ) : ?>
                            <a href="<?php echo esc_url( $rfp->rfp_url ); ?>" target="_blank" rel="noopener noreferrer" class="gtc-official-btn">
                                View official posting &nearr;
                            </a>
                        <?php endif; */ ?>
                    </div>

                    <?php /* <p class="gtc-src gtc-val">Source: GovSpend Procurement Database</p> */ ?>
                </aside>

            </div><!-- /gtc-cols -->

            <!-- 3. FULL-WIDTH BREAKOUT: COMPLETE SOLICITATION DETAILS (Commented out per client request) -->
            <?php /* if ( ! empty( $desc_clean ) || ! empty( $extracted_texts ) || ! empty( $nigp_codes ) ) : ?>
                <section class="gtc-card gtc-full-card">
                    <p class="gtc-eyebrow">Line items, specifications &amp; terms</p>
                    <h2>Full solicitation details</h2>

                    <?php if ( ! empty( $nigp_codes ) && is_array( $nigp_codes ) ) : ?>
                        <p style="font-size:13.5px;font-weight:700;margin-bottom:6px;color:var(--navy);">NIGP Commodity Codes:</p>
                        <ul class="gtc-nigp-list">
                            <?php foreach ( $nigp_codes as $code ) : ?>
                                <li class="gtc-nigp-badge"><?php echo esc_html( $code ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="gtc-desc-content">
                        <?php if ( ! empty( $desc_clean ) ) : ?>
                            <?php echo $desc_clean; ?>
                        <?php endif; ?>

                        <?php if ( ! empty( $extracted_texts ) ) : ?>
                            <div style="margin-top:32px;">
                                <h3 style="font-size:19px;color:var(--navy);margin-bottom:12px;">Detailed Specifications &amp; Scope from Attached Documents</h3>
                                <?php foreach ( $extracted_texts as $ext_doc ) : ?>
                                    <div class="gtc-extracted-doc">
                                        <h4><span>&#128196;</span> <?php echo esc_html( $ext_doc['doc_title'] ); ?> (Parsed Contract Document)</h4>
                                        <pre class="gtc-extracted-pre"><?php echo esc_html( $ext_doc['text'] ); ?></pre>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <p style="font-size:12.5px;color:var(--muted);margin:24px 0 0;border-top:1px solid var(--rule);padding-top:12px;">
                        Content extracted directly from the issuing government portal. For authoritative technical exhibits, download official documents listed above.
                    </p>
                </section>
            <?php endif; */ ?>

            <!-- 4. FAQS SECTION -->
            <div class="gtc-lower">
                <section class="gtc-card">
                    <div class="gtc-faq-group">
                        <h3 class="gtc-faq-heading">About Government RFPs &amp; Solicitations</h3>
                        <p class="gtc-faq-intro">Government RFPs and competitive bids are won through preparation, compliance, and a compelling value proposition. The questions below cover procurement fundamentals and how GTC 360&deg; Advisors assists prospective vendors.</p>
                        <ul class="gtc-faq">
                            <?php foreach ( $faqs as $faq ) : ?>
                                <li>
                                    <details class="gtc-acc">
                                        <summary>
                                            <h4><?php echo esc_html( $faq['q'] ); ?></h4>
                                            <span class="gtc-sign" aria-hidden="true"></span>
                                        </summary>
                                        <div class="gtc-ans"><?php echo wp_kses_post( $faq['a'] ); ?></div>
                                    </details>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </section>
            </div>

            <!-- 5. BOTTOM FULL-WIDTH CALLOUT -->
            <div class="gtc-close">
                <div>
                    <?php if ( $days_left !== null && $days_left > 0 ) : ?>
                        <h3><?php echo esc_html( $days_left ); ?> days is enough time &mdash; <span>if you start now.</span></h3>
                    <?php else : ?>
                        <h3>Planning for the <span>next solicitation?</span></h3>
                    <?php endif; ?>
                    <p>Tell us the opportunity and our team will provide an honest read on fit, required subcontracting partners, and what a compliant submission requires.</p>
                </div>
                <a href="#" class="gtc-close-cta live-chat-btn"
                   data-rfp-id="<?php echo esc_attr( $rfp->bid_number ?? '' ); ?>"
                   data-rfp-title="<?php echo esc_attr( $rfp->title ); ?>">
                    Request RFP support
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h7v7h-2V6.41l-9.29 9.3-1.42-1.42L17.59 5H14V3z"/><path d="M5 5h5V3H5c-1.1 0-2 .9-2 2v14a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2v-5h-2v5H5V5z"/></svg>
                </a>
            </div>

        </div><!-- /gtc-in -->
    </div><!-- /gtc-rfp-root -->

    <script>
    document.addEventListener('DOMContentLoaded', function(){
        var triggerBtns = document.querySelectorAll('.live-chat-btn, .gtc-hero-cta, .gtc-side-cta, .gtc-close-cta');
        triggerBtns.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var h1Elem = document.querySelector('.gtc-hero h1, h1');
                var grantName = h1Elem ? h1Elem.innerText.trim() : document.title;
                var pageUrl = window.location.href;

                var titleField = document.querySelector('input[name="grant_title"], #gtc-grant-title');
                var urlField = document.querySelector('input[name="grant_url"], #gtc-grant-url');

                if (titleField) titleField.value = grantName;
                if (urlField) urlField.value = pageUrl;
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}