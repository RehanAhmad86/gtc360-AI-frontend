// ============================================================
// GTC360 Internal Grant Pipeline Dashboard (Production v4.2)
// Features: Hardened White GTC 360° Header + Original Logo Alignment,
//           Fixed Pipeline Filters (Search, Category, Status),
//           Full-Width Workspace, GTC Navy & Brass Palette,
//           Dashboard Horizontal Spreadsheet + Universal Save All Button,
//           Multi-Keyword Search, Status Filter, Selective Chunked Bulk Add,
//           Clean 7-Column Pipeline Table, Pure CSV Export (20+ Columns)
// Shortcode: [gtc360_pipeline]
// NO <?php opening tag — file is included in PHP context
// ============================================================

// Optional: Paste a direct Media Library URL here to override auto-detection
if (!defined('GTC360_PIPELINE_LOGO_URL')) {
    define('GTC360_PIPELINE_LOGO_URL', '');
}

// ===== NON-BLOCKING SESSION HELPER =====
if (!function_exists('gtc360_pipeline_session_read')) {
    function gtc360_pipeline_session_read() {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
            session_write_close();
        }
    }
}

if (!function_exists('gtc360_pipeline_session_write')) {
    function gtc360_pipeline_session_write(callable $callback) {
        if (!headers_sent()) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $callback();
            session_write_close();
        }
    }
}

// ===== TABLE INSTALL & SCHEMA MIGRATION =====
if (!function_exists('gtc360_pipeline_install_table')) {
    function gtc360_pipeline_install_table() {
        global $wpdb;
        $table = $wpdb->prefix . 'gtc360_pipeline';
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS `{$table}` (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            source_id VARCHAR(120) NOT NULL,
            opportunity_number VARCHAR(100),
            state_region VARCHAR(255),
            agency VARCHAR(500),
            title TEXT,
            summary LONGTEXT,
            special_instructions TEXT,
            key_links TEXT,
            program_status VARCHAR(100),
            recurring VARCHAR(20),
            due_date VARCHAR(255),
            contact VARCHAR(500),
            expected_awards VARCHAR(100),
            total_funding VARCHAR(100),
            award_ceiling VARCHAR(100),
            award_floor VARCHAR(100),
            go_no_go VARCHAR(255) DEFAULT '',
            feedback TEXT,
            next_steps TEXT,
            funding_relationship_history TEXT,
            notes TEXT,
            category VARCHAR(100) DEFAULT 'Federal',
            added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            added_by VARCHAR(100),
            UNIQUE KEY unique_source (source_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        $col_type = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'source_id'",
                DB_NAME,
                $table
            )
        );
        if ($col_type && strtolower($col_type) !== 'varchar') {
            $wpdb->query("ALTER TABLE `{$table}` MODIFY `source_id` VARCHAR(120) NOT NULL");
        }

        $existing_cols = $wpdb->get_col("DESCRIBE `{$table}`", 0);
        if (is_array($existing_cols)) {
            if (!in_array('go_no_go', $existing_cols, true)) {
                $wpdb->query("ALTER TABLE `{$table}` ADD COLUMN `go_no_go` VARCHAR(255) DEFAULT '' AFTER `award_floor`");
            }
            if (!in_array('feedback', $existing_cols, true)) {
                $wpdb->query("ALTER TABLE `{$table}` ADD COLUMN `feedback` TEXT AFTER `go_no_go`");
            }
            if (!in_array('next_steps', $existing_cols, true)) {
                $wpdb->query("ALTER TABLE `{$table}` ADD COLUMN `next_steps` TEXT AFTER `feedback`");
            }
            if (!in_array('funding_relationship_history', $existing_cols, true)) {
                $wpdb->query("ALTER TABLE `{$table}` ADD COLUMN `funding_relationship_history` TEXT AFTER `next_steps`");
            }
            if (!in_array('notes', $existing_cols, true)) {
                $wpdb->query("ALTER TABLE `{$table}` ADD COLUMN `notes` TEXT AFTER `funding_relationship_history`");
            }
        }
    }
}

// ===== USER MANAGEMENT =====
if (!function_exists('gtc360_pipeline_get_users')) {
    function gtc360_pipeline_get_users() {
        $users = get_option('gtc360_pipeline_users', []);
        if (empty($users)) {
            $users = [
                'gtc360admin' => password_hash('Pipeline@2024', PASSWORD_DEFAULT),
            ];
            update_option('gtc360_pipeline_users', $users);
        }
        return $users;
    }
}

if (!function_exists('gtc360_pipeline_add_user')) {
    function gtc360_pipeline_add_user($username, $password) {
        if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
            return ['success' => false, 'message' => 'Username must be 3-50 alphanumeric/underscore characters.'];
        }
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters.'];
        }
        $users = gtc360_pipeline_get_users();
        if (isset($users[$username])) {
            return ['success' => false, 'message' => 'Username already exists.'];
        }
        $users[$username] = password_hash($password, PASSWORD_DEFAULT);
        update_option('gtc360_pipeline_users', $users);
        return ['success' => true, 'message' => 'User added successfully.'];
    }
}

if (!function_exists('gtc360_pipeline_delete_user')) {
    function gtc360_pipeline_delete_user($username, $current_user) {
        if ($username === $current_user) {
            return ['success' => false, 'message' => 'You cannot delete your own account.'];
        }
        $users = gtc360_pipeline_get_users();
        if (count($users) <= 1) {
            return ['success' => false, 'message' => 'Cannot delete the last user.'];
        }
        if (!isset($users[$username])) {
            return ['success' => false, 'message' => 'User not found.'];
        }
        unset($users[$username]);
        update_option('gtc360_pipeline_users', $users);
        return ['success' => true, 'message' => 'User deleted.'];
    }
}

// ===== AUTH =====
if (!function_exists('gtc360_pipeline_check_auth')) {
    function gtc360_pipeline_check_auth() {
        gtc360_pipeline_session_read();
        if (!isset($_SESSION['gtc360_pipeline_auth'])) {
            return false;
        }
        $last_active = isset($_SESSION['gtc360_pipeline_last_active']) ? (int) $_SESSION['gtc360_pipeline_last_active'] : 0;
        if ((time() - $last_active) > 7200) {
            gtc360_pipeline_logout();
            return false;
        }
        $auth_user = $_SESSION['gtc360_pipeline_auth'];
        if ((time() - $last_active) > 300) {
            gtc360_pipeline_session_write(function() {
                $_SESSION['gtc360_pipeline_last_active'] = time();
            });
        }
        return $auth_user;
    }
}

if (!function_exists('gtc360_pipeline_login')) {
    function gtc360_pipeline_login($username, $password) {
        $users = gtc360_pipeline_get_users();
        if (!isset($users[$username])) {
            return false;
        }
        if (!password_verify($password, $users[$username])) {
            return false;
        }
        gtc360_pipeline_session_write(function() use ($username) {
            session_regenerate_id(true);
            $_SESSION['gtc360_pipeline_auth'] = $username;
            $_SESSION['gtc360_pipeline_last_active'] = time();
            $_SESSION['gtc360_pipeline_nonce'] = bin2hex(random_bytes(16));
        });
        return true;
    }
}

if (!function_exists('gtc360_pipeline_logout')) {
    function gtc360_pipeline_logout() {
        if (!headers_sent()) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION = [];
            session_destroy();
        }
    }
}

// ===== NONCE =====
if (!function_exists('gtc360_pipeline_get_nonce')) {
    function gtc360_pipeline_get_nonce() {
        gtc360_pipeline_session_read();
        if (empty($_SESSION['gtc360_pipeline_nonce'])) {
            $new_nonce = bin2hex(random_bytes(16));
            gtc360_pipeline_session_write(function() use ($new_nonce) {
                $_SESSION['gtc360_pipeline_nonce'] = $new_nonce;
            });
        }
        return $_SESSION['gtc360_pipeline_nonce'] ?? '';
    }
}

if (!function_exists('gtc360_pipeline_verify_nonce')) {
    function gtc360_pipeline_verify_nonce($nonce) {
        gtc360_pipeline_session_read();
        if (empty($_SESSION['gtc360_pipeline_nonce'])) {
            return false;
        }
        return hash_equals($_SESSION['gtc360_pipeline_nonce'], (string) $nonce);
    }
}

// ===== SITE LOGO HELPER (EXACT `blue-outline-hz-1` / ORIGINAL HEADER LOGO) =====
if (!function_exists('gtc360_pipeline_get_logo_html')) {
    function gtc360_pipeline_get_logo_html() {
        $logo_url = GTC360_PIPELINE_LOGO_URL;

        if (empty($logo_url)) {
            global $wpdb;
            $att_id = $wpdb->get_var(
                "SELECT ID FROM {$wpdb->posts}
                 WHERE post_type = 'attachment'
                   AND (guid LIKE '%blue-outline-hz-1%' OR post_name LIKE '%blue-outline-hz%')
                 ORDER BY ID DESC LIMIT 1"
            );
            if ($att_id) {
                $logo_url = wp_get_attachment_image_url((int)$att_id, 'full');
            }
        }

        if (empty($logo_url)) {
            $logo_id = get_theme_mod('custom_logo');
            if ($logo_id) {
                $logo_url = wp_get_attachment_image_url($logo_id, 'full');
            }
        }

        if (!empty($logo_url)) {
            return '<a href="' . esc_url(home_url('/')) . '" class="gtc360-pl-logo-link" title="GTC 360° Advisors"><img src="' . esc_url($logo_url) . '" alt="GTC Advisors" class="gtc360-pl-logo-img"></a>';
        }
        return '<a href="' . esc_url(home_url('/')) . '" class="gtc360-pl-logo-text">GTC ADVISORS</a>';
    }
}

// ===== STATUS NORMALIZER HELPER =====
if (!function_exists('gtc360_pipeline_normalize_status_cat')) {
    function gtc360_pipeline_normalize_status_cat($status) {
        $s = strtolower(trim((string)$status));
        if (strpos($s, 'forecast') !== false) {
            return 'forecasted';
        }
        if (strpos($s, 'close') !== false || strpos($s, 'archiv') !== false) {
            return 'closed';
        }
        return 'open';
    }
}

// ===== DEEP METADATA EXTRACTOR =====
if (!function_exists('gtc360_pipeline_extract_raw')) {
    function gtc360_pipeline_extract_raw($raw_json_string) {
        $data = [];
        if (empty($raw_json_string)) {
            return $data;
        }
        $json = is_array($raw_json_string) ? $raw_json_string : json_decode($raw_json_string, true);
        if (!is_array($json)) {
            return $data;
        }

        $flat = $json;
        if (!empty($json['data']) && is_array($json['data'])) {
            $flat = array_merge($flat, $json['data']);
        }
        if (!empty($flat['synopsis']) && is_array($flat['synopsis'])) {
            $flat = array_merge($flat, $flat['synopsis']);
        }
        if (!empty($flat['agencyEnriched']) && is_array($flat['agencyEnriched'])) {
            $flat = array_merge($flat, $flat['agencyEnriched']);
        }

        foreach (['summary', 'description', 'Synopsis', 'synopsisDesc', 'Purpose', 'Description'] as $key) {
            if (!empty($flat[$key]) && is_string($flat[$key])) {
                $data['summary'] = wp_strip_all_tags($flat[$key]);
                break;
            }
        }

        $contact_parts = [];
        if (!empty($flat['agencyContactName'])) $contact_parts[] = trim((string)$flat['agencyContactName']);
        if (!empty($flat['purchaser'])) $contact_parts[] = trim((string)$flat['purchaser']);
        if (!empty($flat['agencyContactEmail'])) $contact_parts[] = trim((string)$flat['agencyContactEmail']);
        elseif (!empty($flat['contactEmail'])) $contact_parts[] = trim((string)$flat['contactEmail']);
        elseif (!empty($flat['email'])) $contact_parts[] = trim((string)$flat['email']);
        if (!empty($flat['agencyContactPhone'])) $contact_parts[] = trim((string)$flat['agencyContactPhone']);
        elseif (!empty($flat['phone'])) $contact_parts[] = trim((string)$flat['phone']);

        if (!empty($contact_parts)) {
            $data['contact'] = implode(' | ', array_unique(array_filter($contact_parts)));
        } else {
            foreach (['contact', 'Contact', 'ContactInfo', 'contactInfo', 'buyer_contact'] as $key) {
                if (!empty($flat[$key]) && is_string($flat[$key])) {
                    $data['contact'] = trim($flat[$key]);
                    break;
                }
            }
        }

        foreach (['additionalInfoUrl', 'fundingDescLinkUrl', 'keyLinks', 'grantUrl', 'GrantURL', 'link', 'url', 'applicationUrl', 'bidURL', 'website'] as $key) {
            if (!empty($flat[$key])) {
                $data['key_links'] = is_array($flat[$key]) ? implode("\n", $flat[$key]) : (string)$flat[$key];
                break;
            }
        }

        foreach (['awardCeilingFormatted', 'awardCeiling', 'award_ceiling', 'AwardCeiling', 'maximumAward', 'EstAmounts'] as $key) {
            if (isset($flat[$key]) && $flat[$key] !== '' && $flat[$key] !== null) {
                $val = trim((string)$flat[$key]);
                $digits = preg_replace('/[^0-9.]/', '', $val);
                if (is_numeric($digits) && (float)$digits > 0 && strpos($val, '$') === false && preg_match('/^[0-9,.]+$/', $val)) {
                    $data['award_ceiling'] = '$' . number_format((float)$digits);
                } else {
                    $data['award_ceiling'] = $val;
                }
                break;
            }
        }

        foreach (['awardFloorFormatted', 'awardFloor', 'award_floor', 'AwardFloor', 'minimumAward'] as $key) {
            if (isset($flat[$key]) && $flat[$key] !== '' && $flat[$key] !== null) {
                $val = trim((string)$flat[$key]);
                $digits = preg_replace('/[^0-9.]/', '', $val);
                if (is_numeric($digits) && (float)$digits > 0 && strpos($val, '$') === false && preg_match('/^[0-9,.]+$/', $val)) {
                    $data['award_floor'] = '$' . number_format((float)$digits);
                } else {
                    $data['award_floor'] = $val;
                }
                break;
            }
        }

        foreach (['numberOfAwards', 'expectedNumberOfAwards', 'expected_awards', 'estimatedAwards', 'EstAwards'] as $key) {
            if (isset($flat[$key]) && $flat[$key] !== '' && $flat[$key] !== null) {
                $data['expected_awards'] = trim((string)$flat[$key]);
                break;
            }
        }

        foreach (['estimatedFundingFormatted', 'totalFunding', 'total_funding', 'TotalFunding', 'programBudget', 'estimatedTotalProgramFunding', 'EstAvailFunds'] as $key) {
            if (isset($flat[$key]) && $flat[$key] !== '' && $flat[$key] !== null) {
                $val = trim((string)$flat[$key]);
                $digits = preg_replace('/[^0-9.]/', '', $val);
                if (is_numeric($digits) && (float)$digits > 0 && strpos($val, '$') === false && preg_match('/^[0-9,.]+$/', $val)) {
                    $data['total_funding'] = '$' . number_format((float)$digits);
                } else {
                    $data['total_funding'] = $val;
                }
                break;
            }
        }

        foreach (['programStatus', 'program_status', 'ProgramStatus', 'opportunityStatus', 'oppStatus', 'Status'] as $key) {
            if (!empty($flat[$key]) && is_string($flat[$key])) {
                $data['program_status'] = $flat[$key];
                break;
            }
        }

        foreach (['recurring', 'Recurring', 'isRecurring'] as $key) {
            if (isset($flat[$key]) && $flat[$key] !== '' && $flat[$key] !== null) {
                $val = $flat[$key];
                if (is_bool($val)) {
                    $data['recurring'] = $val ? 'Yes' : 'No';
                } else {
                    $data['recurring'] = (strtolower((string)$val) === 'true' || $val === '1' || strtolower((string)$val) === 'yes') ? 'Yes' : 'No';
                }
                break;
            }
        }

        foreach (['specialInstructions', 'special_instructions', 'instructions', 'applicantEligibilityDesc', 'ApplicantTypeNotes'] as $key) {
            if (!empty($flat[$key]) && is_string($flat[$key])) {
                $data['special_instructions'] = wp_strip_all_tags($flat[$key]);
                break;
            }
        }

        foreach (['state', 'region', 'stateCode', 'agencyState', 'Geography'] as $key) {
            if (!empty($flat[$key]) && is_string($flat[$key])) {
                $data['raw_state'] = $flat[$key];
                break;
            }
        }

        return $data;
    }
}

// ===== ENRICH ITEM METADATA BEFORE SAVING TO PIPELINE =====
if (!function_exists('gtc360_pipeline_enrich_item')) {
    function gtc360_pipeline_enrich_item($payload, $allow_remote_api = true) {
        $source_key  = (string)($payload['source_key'] ?? '');
        $source_type = (string)($payload['source_type'] ?? '');
        $raw_id      = (string)($payload['raw_grant_id'] ?? '');

        if ($source_type === 'Federal' || strpos($source_key, 'gov_') === 0) {
            $numeric_id = preg_replace('/\D/', '', $raw_id ?: $source_key);
            if (!empty($numeric_id)) {
                $detail = get_transient('grant_detail_' . $numeric_id);
                if (($detail === false || $detail === 'miss') && $allow_remote_api) {
                    if (function_exists('gtc_get_grant_data')) {
                        $detail = gtc_get_grant_data($numeric_id);
                    } else {
                        $resp = wp_remote_post('https://api.grants.gov/v1/api/fetchOpportunity', [
                            'headers' => ['Content-Type' => 'application/json'],
                            'body'    => wp_json_encode(['opportunityId' => (int)$numeric_id]),
                            'timeout' => 10,
                        ]);
                        if (!is_wp_error($resp)) {
                            $detail = json_decode(wp_remote_retrieve_body($resp), true);
                        }
                    }
                }

                if (is_array($detail) && !empty($detail['data'])) {
                    $extracted = gtc360_pipeline_extract_raw($detail);
                    foreach (['summary', 'special_instructions', 'key_links', 'contact', 'expected_awards', 'total_funding', 'award_ceiling', 'award_floor'] as $field) {
                        if (empty($payload[$field]) && !empty($extracted[$field])) {
                            $payload[$field] = $extracted[$field];
                        }
                    }
                    if (empty($payload['recurring'])) {
                        $payload['recurring'] = 'No';
                    }
                }
            }
        }

        if ($source_type === 'California' || strpos($source_key, 'ca_') === 0) {
            $portal_id = preg_replace('/\D/', '', $raw_id ?: $source_key);
            if (!empty($portal_id)) {
                $ca_grant = false;
                if (function_exists('ca_get_grant_by_id') && $allow_remote_api) {
                    $ca_grant = ca_get_grant_by_id($portal_id);
                } else {
                    $all_ca = get_transient('ca_grants_all_data');
                    if (is_array($all_ca)) {
                        foreach ($all_ca as $r) {
                            if ((string)($r['PortalID'] ?? '') === (string)$portal_id) {
                                $ca_grant = $r;
                                break;
                            }
                        }
                    }
                }

                if (is_array($ca_grant)) {
                    $extracted = gtc360_pipeline_extract_raw($ca_grant);
                    foreach (['summary', 'special_instructions', 'key_links', 'contact', 'expected_awards', 'total_funding', 'award_ceiling', 'award_floor'] as $field) {
                        if (empty($payload[$field]) && !empty($extracted[$field])) {
                            $payload[$field] = $extracted[$field];
                        }
                    }
                    if (!empty($ca_grant['ApplicationDeadline']) && stripos($ca_grant['ApplicationDeadline'], 'ongoing') !== false) {
                        $payload['recurring'] = 'Yes';
                    }
                }
            }
        }

        if ($source_type === 'RFP' || strpos($source_key, 'rfp_') === 0) {
            global $wpdb;
            $rfp_db_id = preg_replace('/\D/', '', $raw_id ?: $source_key);
            $rfps_table = $wpdb->prefix . 'rfps_cache';
            if (!empty($rfp_db_id) && $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $rfps_table)) === $rfps_table) {
                $rfp_row = $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$rfps_table}` WHERE id = %d LIMIT 1", (int)$rfp_db_id), ARRAY_A);
                if (!empty($rfp_row)) {
                    $extracted = gtc360_pipeline_extract_raw($rfp_row['raw_json'] ?? '');
                    foreach (['summary', 'special_instructions', 'key_links', 'contact', 'expected_awards', 'total_funding', 'award_ceiling', 'award_floor'] as $field) {
                        if (empty($payload[$field]) && !empty($extracted[$field])) {
                            $payload[$field] = $extracted[$field];
                        }
                    }
                    if (empty($payload['contact']) && !empty($rfp_row['buyer_contact'])) {
                        $payload['contact'] = $rfp_row['buyer_contact'];
                    }
                }
            }
        }

        if (empty($payload['recurring'])) {
            $payload['recurring'] = 'No';
        }

        return $payload;
    }
}

// ===== DATABASE SEARCH ENGINE (COMMA-SEPARATED MULTI-KEYWORD + SAFE STATUS FILTER) =====
if (!function_exists('gtc360_pipeline_search_grants')) {
    function gtc360_pipeline_search_grants($keyword, $source_filter = 'all', $status_filter = 'all') {
        global $wpdb;
        $raw_input = trim((string) sanitize_text_field($keyword));
        if ($raw_input === '') {
            return [];
        }

        $terms = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw_input)))));
        if (empty($terms)) {
            return [];
        }

        $is_multi_term = count($terms) > 1;
        $sql_limit     = $is_multi_term ? 100 : 60;
        $final_cap     = $is_multi_term ? 100 : 50;

        $unified_items = [];
        $grants_table  = $wpdb->prefix . 'grants_cache';
        $rfps_table    = $wpdb->prefix . 'rfps_cache';

        // 1. SEARCH `wp_grants_cache`
        if ($source_filter !== 'rfps' && $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $grants_table)) === $grants_table) {
            $cols       = $wpdb->get_col("DESCRIBE `{$grants_table}`", 0);
            $has_desc   = in_array('description', $cols, true);
            $has_source = in_array('source', $cols, true);
            $has_url    = in_array('grant_url', $cols, true);

            $term_clauses = [];
            $args         = [];
            foreach ($terms as $term) {
                $like = '%' . $wpdb->esc_like($term) . '%';
                if ($has_desc) {
                    $term_clauses[] = "(title LIKE %s OR agency LIKE %s OR opp_number LIKE %s OR grant_id LIKE %s OR cfda_list LIKE %s OR description LIKE %s)";
                    array_push($args, $like, $like, $like, $like, $like, $like);
                } else {
                    $term_clauses[] = "(title LIKE %s OR agency LIKE %s OR opp_number LIKE %s OR grant_id LIKE %s OR cfda_list LIKE %s)";
                    array_push($args, $like, $like, $like, $like, $like);
                }
            }

            $where_conditions = ['(' . implode(' OR ', $term_clauses) . ')'];

            if ($has_source) {
                if ($source_filter === 'federal') {
                    $where_conditions[] = "source = 'federal'";
                } elseif ($source_filter === 'california') {
                    $where_conditions[] = "source = 'california'";
                }
            }

            if ($status_filter === 'open') {
                $where_conditions[] = "(LOWER(opp_status) IN ('posted', 'open', 'active', 'ongoing') OR LOWER(close_date) = 'ongoing')";
            } elseif ($status_filter === 'forecasted') {
                $where_conditions[] = "LOWER(opp_status) LIKE %s";
                $args[] = '%forecast%';
            } elseif ($status_filter === 'closed') {
                $where_conditions[] = "LOWER(opp_status) IN ('closed', 'archived')";
            }

            $where_sql = implode(' AND ', $where_conditions);
            $sql       = "SELECT * FROM `{$grants_table}` WHERE {$where_sql} ORDER BY id DESC LIMIT {$sql_limit}";
            $rows      = $wpdb->get_results($wpdb->prepare($sql, ...$args), ARRAY_A);

            if (!empty($rows)) {
                foreach ($rows as $r) {
                    $gid      = trim((string)($r['grant_id'] ?? $r['id']));
                    $src_flag = strtolower(trim((string)($r['source'] ?? '')));
                    $is_ca    = ($src_flag === 'california' || stripos($gid, 'CA-') === 0);

                    if ($source_filter === 'federal' && $is_ca) continue;
                    if ($source_filter === 'california' && !$is_ca) continue;

                    $source_type = $is_ca ? 'California' : 'Federal';
                    $cat_val     = $is_ca ? 'State' : 'Federal';
                    $prefix_key  = $is_ca ? 'ca_' : 'gov_';
                    $clean_id    = $is_ca ? preg_replace('/^CA-/i', '', $gid) : $gid;

                    $opp_num = !empty($r['opp_number']) ? $r['opp_number'] : $gid;
                    $title   = (string)($r['title'] ?? 'Untitled Grant');
                    $agency  = (string)($r['agency'] ?? ($is_ca ? 'State of California' : 'Federal Agency'));
                    $status  = !empty($r['opp_status']) ? ucfirst(strtolower((string)$r['opp_status'])) : 'Posted';
                    $due     = (string)($r['close_date'] ?? '');
                    $cfda    = (string)($r['cfda_list'] ?? '');
                    $desc    = $has_desc ? wp_strip_all_tags((string)($r['description'] ?? '')) : '';

                    if (empty($desc) && !empty($cfda)) {
                        $desc = ($is_ca ? 'Categories: ' : 'CFDA Listing(s): ') . $cfda;
                    }

                    $link = $has_url ? (string)($r['grant_url'] ?? '') : '';
                    if (empty($link)) {
                        if ($is_ca && function_exists('ca_get_grant_url') && is_numeric($clean_id)) {
                            $link = ca_get_grant_url($clean_id, $title);
                        } elseif (!$is_ca && function_exists('gtc_get_grant_url') && is_numeric($clean_id)) {
                            $link = gtc_get_grant_url($clean_id, $title);
                        }
                    }

                    $unified_items[] = [
                        'source_key'           => $prefix_key . sanitize_key($clean_id),
                        'raw_grant_id'         => $clean_id,
                        'source_type'          => $source_type,
                        'category_value'       => $cat_val,
                        'opportunity_number'   => (string)$opp_num,
                        'title'                => $title,
                        'agency'               => $agency,
                        'state_region'         => $is_ca ? 'California' : 'Federal (National)',
                        'program_status'       => $status,
                        'status_cat'           => gtc360_pipeline_normalize_status_cat($status),
                        'due_date'             => $due,
                        'award_ceiling'        => '',
                        'award_floor'          => '',
                        'total_funding'        => '',
                        'expected_awards'      => '',
                        'summary'              => $desc,
                        'special_instructions' => '',
                        'key_links'            => $link,
                        'contact'              => '',
                        'recurring'            => (stripos($due, 'ongoing') !== false) ? 'Yes' : 'No',
                        'cfda_str'             => $cfda,
                    ];
                }
            }
        }

        // 2. SEARCH `wp_rfps_cache`
        if (($source_filter === 'all' || $source_filter === 'rfps') && $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $rfps_table)) === $rfps_table) {
            $term_clauses = [];
            $args         = [];
            foreach ($terms as $term) {
                $like = '%' . $wpdb->esc_like($term) . '%';
                $term_clauses[] = "(title LIKE %s OR agency LIKE %s OR bid_number LIKE %s OR summary LIKE %s)";
                array_push($args, $like, $like, $like, $like);
            }

            $where_conditions = ['(' . implode(' OR ', $term_clauses) . ')'];
            $today_str = current_time('Y-m-d');

            if ($status_filter === 'open') {
                $where_conditions[] = "(LOWER(status) IN ('open', 'active', 'posted', 'bidding') OR status IS NULL OR status = '') AND (due_date IS NULL OR due_date = '' OR due_date = '0000-00-00' OR due_date >= %s)";
                $args[] = $today_str;
            } elseif ($status_filter === 'forecasted') {
                $where_conditions[] = "LOWER(status) LIKE %s";
                $args[] = '%forecast%';
            } elseif ($status_filter === 'closed') {
                $where_conditions[] = "(LOWER(status) IN ('closed', 'archived') OR (due_date != '' AND due_date != '0000-00-00' AND due_date < %s))";
                $args[] = $today_str;
            }

            $where_sql = implode(' AND ', $where_conditions);
            $sql       = "SELECT * FROM `{$rfps_table}` WHERE {$where_sql} ORDER BY due_date DESC LIMIT {$sql_limit}";
            $rows      = $wpdb->get_results($wpdb->prepare($sql, ...$args), ARRAY_A);

            if (!empty($rows)) {
                foreach ($rows as $row) {
                    $raw = gtc360_pipeline_extract_raw($row['raw_json'] ?? '');
                    $state_region = !empty($row['state']) ? $row['state'] : (!empty($row['state_code']) ? $row['state_code'] : ($raw['raw_state'] ?? ''));

                    $raw_st = !empty($row['status']) ? strtolower(trim((string)$row['status'])) : '';
                    $due_dt = (string)($row['due_date'] ?? '');
                    if ($raw_st === '' && !empty($due_dt) && $due_dt !== '0000-00-00' && $due_dt < $today_str) {
                        $status = 'Closed';
                    } else {
                        $status = !empty($row['status']) ? ucfirst(strtolower((string)$row['status'])) : ($raw['program_status'] ?? 'Active');
                    }

                    $bid_num = !empty($row['bid_number']) ? (string)$row['bid_number'] : (string)$row['id'];
                    $summary = !empty($row['summary']) ? wp_strip_all_tags((string)$row['summary']) : ($raw['summary'] ?? '');

                    $link = !empty($row['rfp_url']) ? $row['rfp_url'] : ($raw['key_links'] ?? '');
                    if (empty($link) && function_exists('gtc360_get_rfp_url')) {
                        $link = gtc360_get_rfp_url($bid_num, $row['title'] ?? '');
                    }

                    $unified_items[] = [
                        'source_key'           => 'rfp_' . $row['id'],
                        'raw_grant_id'         => (string)$row['id'],
                        'source_type'          => 'RFP',
                        'category_value'       => 'RFP',
                        'opportunity_number'   => $bid_num,
                        'title'                => (string)($row['title'] ?? 'Untitled Solicitation'),
                        'agency'               => (string)($row['agency'] ?? ''),
                        'state_region'         => (string)$state_region,
                        'program_status'       => $status,
                        'status_cat'           => gtc360_pipeline_normalize_status_cat($status),
                        'due_date'             => $due_dt,
                        'award_ceiling'        => (string)($raw['award_ceiling'] ?? ''),
                        'award_floor'          => (string)($raw['award_floor'] ?? ''),
                        'total_funding'        => (string)($raw['total_funding'] ?? ''),
                        'expected_awards'      => (string)($raw['expected_awards'] ?? ''),
                        'summary'              => $summary,
                        'special_instructions' => (string)($raw['special_instructions'] ?? ''),
                        'key_links'            => (string)$link,
                        'contact'              => (string)($row['buyer_contact'] ?? ($raw['contact'] ?? '')),
                        'recurring'            => (string)($raw['recurring'] ?? 'No'),
                        'cfda_str'             => '',
                    ];
                }
            }
        }

        // 3. PRECISION RELEVANCE SCORING & DEDUPLICATION
        $stopwords = ['for', 'and', 'the', 'in', 'of', 'to', 'a', 'with', 'on', 'at', 'by', 'from', 'an'];
        $deduped   = [];
        $seen_keys = [];

        foreach ($unified_items as $item) {
            if (isset($seen_keys[$item['source_key']])) {
                continue;
            }
            $seen_keys[$item['source_key']] = true;

            $score     = 0;
            $title     = strtolower($item['title']);
            $number    = strtolower($item['opportunity_number']);
            $agency    = strtolower($item['agency']);
            $cfda      = strtolower($item['cfda_str']);
            $terms_hit = 0;

            foreach ($terms as $term) {
                $t_lower = strtolower($term);
                $hit_this_term = false;

                if ($number === $t_lower || ($number !== '' && strpos($number, $t_lower) !== false)) {
                    $score += 300;
                    $hit_this_term = true;
                }
                if ($cfda !== '' && strpos($cfda, $t_lower) !== false) {
                    $score += 250;
                    $hit_this_term = true;
                }
                if (strpos($title, $t_lower) !== false) {
                    $score += 200;
                    $hit_this_term = true;
                }

                $raw_tokens = array_filter(explode(' ', preg_replace('/[^\w\s]/', '', $t_lower)));
                $tokens = array_values(array_filter($raw_tokens, function($tok) use ($stopwords) {
                    return strlen($tok) > 1 && !in_array($tok, $stopwords, true);
                }));
                if (empty($tokens)) {
                    $tokens = array_values($raw_tokens);
                }

                $matched_in_title = 0;
                foreach ($tokens as $tok) {
                    if (strpos($title, $tok) !== false) {
                        $score += 50;
                        $matched_in_title++;
                        $hit_this_term = true;
                    }
                    if (strpos($agency, $tok) !== false) {
                        $score += 15;
                        $hit_this_term = true;
                    }
                }

                if (count($tokens) > 1 && $matched_in_title === count($tokens)) {
                    $score += 80;
                }

                if ($hit_this_term) {
                    $terms_hit++;
                }
            }

            if ($terms_hit > 1) {
                $score += ($terms_hit * 120);
            }

            $item['_score'] = $score;
            $deduped[] = $item;
        }

        usort($deduped, function($a, $b) {
            return ($b['_score'] ?? 0) <=> ($a['_score'] ?? 0);
        });

        return array_slice($deduped, 0, $final_cap);
    }
}

// ===== ADD SINGLE ITEM TO PIPELINE =====
if (!function_exists('gtc360_pipeline_add_item')) {
    function gtc360_pipeline_add_item($payload, $username, $allow_remote_api = true) {
        global $wpdb;
        $pipeline_table = $wpdb->prefix . 'gtc360_pipeline';

        $source_key = sanitize_text_field((string)($payload['source_key'] ?? ''));
        if ($source_key === '') {
            return ['success' => false, 'message' => 'Missing grant identifier.'];
        }

        $existing = $wpdb->get_var(
            $wpdb->prepare("SELECT id FROM `{$pipeline_table}` WHERE source_id = %s LIMIT 1", $source_key)
        );
        if ($existing) {
            return ['success' => false, 'message' => 'Already in pipeline.', 'skipped' => true];
        }

        $payload = gtc360_pipeline_enrich_item($payload, $allow_remote_api);

        $category = sanitize_text_field((string)($payload['category_value'] ?? ($payload['source_type'] ?? 'Federal')));
        if (!in_array($category, ['Federal', 'State', 'RFP', 'Philanthropic'], true)) {
            $category = 'Federal';
        }

        $result = $wpdb->insert(
            $pipeline_table,
            [
                'source_id'                    => $source_key,
                'opportunity_number'           => sanitize_text_field((string)($payload['opportunity_number'] ?? '')),
                'state_region'                 => sanitize_text_field((string)($payload['state_region'] ?? '')),
                'agency'                       => sanitize_text_field((string)($payload['agency'] ?? '')),
                'title'                        => sanitize_textarea_field((string)($payload['title'] ?? '')),
                'summary'                      => sanitize_textarea_field((string)($payload['summary'] ?? '')),
                'special_instructions'         => sanitize_textarea_field((string)($payload['special_instructions'] ?? '')),
                'key_links'                    => sanitize_textarea_field((string)($payload['key_links'] ?? '')),
                'program_status'               => sanitize_text_field((string)($payload['program_status'] ?? '')),
                'recurring'                    => sanitize_text_field((string)($payload['recurring'] ?? '')),
                'due_date'                     => sanitize_text_field((string)($payload['due_date'] ?? '')),
                'contact'                      => sanitize_text_field((string)($payload['contact'] ?? '')),
                'expected_awards'              => sanitize_text_field((string)($payload['expected_awards'] ?? '')),
                'total_funding'                => sanitize_text_field((string)($payload['total_funding'] ?? '')),
                'award_ceiling'                => sanitize_text_field((string)($payload['award_ceiling'] ?? '')),
                'award_floor'                  => sanitize_text_field((string)($payload['award_floor'] ?? '')),
                'go_no_go'                     => '',
                'feedback'                     => '',
                'next_steps'                   => '',
                'funding_relationship_history' => '',
                'notes'                        => '',
                'category'                     => $category,
                'added_by'                     => (string)$username,
            ],
            [
                '%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s',
            ]
        );

        if ($result === false) {
            return ['success' => false, 'message' => 'DB Error: ' . ($wpdb->last_error ?: 'Insert failed')];
        }
        return ['success' => true, 'message' => 'Added to pipeline.', 'pipeline_id' => $wpdb->insert_id];
    }
}

// ===== SAVE ADMIN-EDITABLE DASHBOARD ROW =====
if (!function_exists('gtc360_pipeline_save_dashboard_row')) {
    function gtc360_pipeline_save_dashboard_row($id, $fields) {
        global $wpdb;
        $pipeline_table = $wpdb->prefix . 'gtc360_pipeline';
        $id = (int) $id;
        if (!$id) {
            return ['success' => false, 'message' => 'Invalid row ID.'];
        }

        $res = $wpdb->update(
            $pipeline_table,
            [
                'go_no_go'                     => sanitize_text_field((string)($fields['go_no_go'] ?? '')),
                'feedback'                     => sanitize_textarea_field((string)($fields['feedback'] ?? '')),
                'next_steps'                   => sanitize_textarea_field((string)($fields['next_steps'] ?? '')),
                'funding_relationship_history' => sanitize_textarea_field((string)($fields['funding_relationship_history'] ?? '')),
                'notes'                        => sanitize_textarea_field((string)($fields['notes'] ?? '')),
            ],
            ['id' => $id],
            ['%s','%s','%s','%s','%s'],
            ['%d']
        );

        if ($res === false) {
            return ['success' => false, 'message' => 'Database save failed: ' . $wpdb->last_error];
        }
        return ['success' => true, 'message' => 'Saved'];
    }
}

// ===== ENRICH EXISTING PIPELINE ROWS =====
if (!function_exists('gtc360_pipeline_enrich_existing_rows')) {
    function gtc360_pipeline_enrich_existing_rows() {
        global $wpdb;
        $pipeline_table = $wpdb->prefix . 'gtc360_pipeline';
        $rows = $wpdb->get_results(
            "SELECT * FROM `{$pipeline_table}` WHERE (contact = '' OR contact IS NULL) AND (award_ceiling = '' OR award_ceiling IS NULL) LIMIT 25",
            ARRAY_A
        );
        $updated = 0;
        if (!empty($rows)) {
            foreach ($rows as $r) {
                $payload = [
                    'source_key'           => $r['source_id'],
                    'source_type'          => ($r['category'] === 'State') ? 'California' : (($r['category'] === 'RFP') ? 'RFP' : 'Federal'),
                    'opportunity_number'   => $r['opportunity_number'],
                    'title'                => $r['title'],
                    'summary'              => $r['summary'],
                    'special_instructions' => $r['special_instructions'],
                    'key_links'            => $r['key_links'],
                    'contact'              => $r['contact'],
                    'expected_awards'      => $r['expected_awards'],
                    'total_funding'        => $r['total_funding'],
                    'award_ceiling'        => $r['award_ceiling'],
                    'award_floor'          => $r['award_floor'],
                    'recurring'            => $r['recurring'],
                ];
                $enriched = gtc360_pipeline_enrich_item($payload, true);
                $wpdb->update(
                    $pipeline_table,
                    [
                        'summary'              => sanitize_textarea_field($enriched['summary']),
                        'special_instructions' => sanitize_textarea_field($enriched['special_instructions']),
                        'key_links'            => sanitize_textarea_field($enriched['key_links']),
                        'contact'              => sanitize_text_field($enriched['contact']),
                        'expected_awards'      => sanitize_text_field($enriched['expected_awards']),
                        'total_funding'        => sanitize_text_field($enriched['total_funding']),
                        'award_ceiling'        => sanitize_text_field($enriched['award_ceiling']),
                        'award_floor'          => sanitize_text_field($enriched['award_floor']),
                        'recurring'            => sanitize_text_field($enriched['recurring']),
                    ],
                    ['id' => (int)$r['id']],
                    ['%s','%s','%s','%s','%s','%s','%s','%s','%s'],
                    ['%d']
                );
                $updated++;
            }
        }
        return $updated;
    }
}

if (!function_exists('gtc360_pipeline_remove_from_pipeline')) {
    function gtc360_pipeline_remove_from_pipeline($id) {
        global $wpdb;
        $pipeline_table = $wpdb->prefix . 'gtc360_pipeline';
        $id = (int) $id;
        $result = $wpdb->delete($pipeline_table, ['id' => $id], ['%d']);
        if ($result === false) {
            return ['success' => false, 'message' => 'Database error.'];
        }
        return ['success' => true, 'message' => 'Removed from pipeline.'];
    }
}

if (!function_exists('gtc360_pipeline_get_pipeline')) {
    function gtc360_pipeline_get_pipeline($filters = []) {
        global $wpdb;
        $pipeline_table = $wpdb->prefix . 'gtc360_pipeline';

        $where = [];
        $values = [];

        if (!empty($filters['search'])) {
            $like = '%' . $wpdb->esc_like(sanitize_text_field($filters['search'])) . '%';
            $where[] = '(title LIKE %s OR agency LIKE %s OR opportunity_number LIKE %s)';
            $values[] = $like;
            $values[] = $like;
            $values[] = $like;
        }
        if (!empty($filters['category']) && $filters['category'] !== 'All') {
            $where[] = 'category = %s';
            $values[] = sanitize_text_field($filters['category']);
        }
        if (!empty($filters['status']) && $filters['status'] !== 'All') {
            $where[] = 'program_status LIKE %s';
            $values[] = '%' . $wpdb->esc_like(sanitize_text_field($filters['status'])) . '%';
        }

        $sql = "SELECT * FROM `{$pipeline_table}`";
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY added_at DESC';

        if (!empty($values)) {
            $rows = $wpdb->get_results($wpdb->prepare($sql, ...$values));
        } else {
            $rows = $wpdb->get_results($sql);
        }
        return $rows ?: [];
    }
}

if (!function_exists('gtc360_pipeline_get_total_count')) {
    function gtc360_pipeline_get_total_count() {
        global $wpdb;
        $pipeline_table = $wpdb->prefix . 'gtc360_pipeline';
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM `{$pipeline_table}`");
    }
}

// ===== STYLES (HARDENED WHITE GTC 360° HEADER + FULL-WIDTH + EXACT BRAND PALETTE) =====
if (!function_exists('gtc360_pipeline_styles')) {
    function gtc360_pipeline_styles() {
        return '
<style>
/* Hide WordPress Theme Header/Footer & Force Full-Width Workspace on Pipeline Page Only */
header#masthead,
.site-header,
.ast-main-header-wrap,
.elementor-location-header,
footer#colophon,
.site-footer,
.elementor-location-footer {
    display: none !important;
}
html, body {
    background-color: #FAFBFC !important;
    margin: 0 !important;
    padding: 0 !important;
}
#page, #content, .site-content, .ast-container, .elementor-section, .elementor-container, .entry-content {
    max-width: 100% !important;
    width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    background-color: #FAFBFC !important;
}

/* GTC 360° Brand Variables */
.gtc360-pl-wrap {
    --pl-navy: #142D4C;
    --pl-navy-deep: #0E1F35;
    --pl-brass: #958064;
    --pl-brass-hover: #7E6B52;
    --pl-brass-light: #C5B396;
    --pl-brass-text: #78654B;
    --pl-brass-bg: rgba(149, 128, 100, 0.12);
    --pl-brass-line: rgba(149, 128, 100, 0.35);
    --pl-green: #059669;
    --pl-green-bg: #ecfdf5;
    --pl-orange: #b45309;
    --pl-red: #b91c1c;
    --pl-red-bg: #fef2f2;
    --pl-grey: #64748b;
    --pl-bg: #FAFBFC;
    --pl-white: #ffffff;
    --pl-border: #E2E8F0;
    --pl-text: #142D4C;
    --pl-shadow: 0 1px 3px rgba(14, 31, 53, 0.05);
    --pl-radius: 10px;
    --pl-radius-sm: 7px;
    --pl-serif: Georgia, "Playfair Display", "Times New Roman", Times, serif;
    font-family: -apple-system, BlinkMacSystemFont, "Inter", "Segoe UI", Roboto, sans-serif;
    background: var(--pl-bg);
    min-height: 100vh;
    width: 100%;
    max-width: 100%;
    margin: 0;
    padding: 0;
    color: var(--pl-text);
    font-size: 14px;
    line-height: 1.5;
    box-sizing: border-box;
}
.gtc360-pl-wrap *, .gtc360-pl-wrap *::before, .gtc360-pl-wrap *::after {
    box-sizing: border-box;
}

.gtc360-pl-main {
    width: 100%;
    padding: 24px 28px 60px;
}

/* Login */
.gtc360-pl-login-outer { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; padding: 32px 16px; background: radial-gradient(ellipse at 75% 20%, rgba(20, 45, 76, 0.96) 0%, var(--pl-navy-deep) 100%); }
.gtc360-pl-login-card { background: var(--pl-white); border: 1px solid var(--pl-brass-line); border-radius: 14px; box-shadow: 0 20px 50px rgba(0,0,0,0.28); padding: 40px; width: 100%; max-width: 420px; }
.gtc360-pl-login-logo { text-align: center; margin-bottom: 20px; }
.gtc360-pl-login-logo img { height: 46px; width: auto; max-width: 180px; object-fit: contain; display: inline-block; }
.gtc360-pl-login-card h2 { font-family: var(--pl-serif); margin: 0 0 6px; color: var(--pl-navy); font-size: 1.55rem; font-weight: 400; text-align: center; }
.gtc360-pl-login-card > p { margin: 0 0 24px; color: var(--pl-grey); font-size: 0.88rem; text-align: center; }

/* Inputs */
.gtc360-pl-form-group { margin-bottom: 18px; }
.gtc360-pl-form-group label { display: block; font-size: 0.82rem; font-weight: 600; color: var(--pl-navy); margin-bottom: 6px; }
.gtc360-pl-wrap input[type="text"],
.gtc360-pl-wrap input[type="password"],
.gtc360-pl-wrap select,
.gtc360-pl-wrap textarea {
    display: block; width: 100%; padding: 10px 14px; border: 1.5px solid var(--pl-border);
    border-radius: var(--pl-radius-sm); font-size: 0.9rem; font-family: inherit; color: var(--pl-text);
    background: #fff; outline: none; transition: border-color 0.12s ease;
}
.gtc360-pl-wrap input[type="text"],
.gtc360-pl-wrap input[type="password"],
.gtc360-pl-wrap select { min-height: 42px; }
.gtc360-pl-wrap input:focus, .gtc360-pl-wrap select:focus, .gtc360-pl-wrap textarea:focus { border-color: var(--pl-brass); }

/* Alerts */
.gtc360-pl-error { background: var(--pl-red-bg); color: var(--pl-red); border: 1px solid #fecaca; border-radius: var(--pl-radius-sm); padding: 10px 14px; margin-bottom: 16px; font-size: 0.86rem; font-weight: 500; }
.gtc360-pl-success { background: var(--pl-green-bg); color: var(--pl-green); border: 1px solid #a7f3d0; border-radius: var(--pl-radius-sm); padding: 10px 14px; margin-bottom: 16px; font-size: 0.86rem; font-weight: 500; }

/* Buttons (Strict GTC 360° Brass & Navy) */
.gtc360-pl-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 10px 18px; border: none; border-radius: 9999px;
    font-size: 0.85rem; font-weight: 600; cursor: pointer; text-decoration: none;
    line-height: 1; white-space: nowrap; transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
}
.gtc360-pl-btn-primary { background: var(--pl-brass); color: #fff !important; box-shadow: 0 2px 6px rgba(149, 128, 100, 0.25); }
.gtc360-pl-btn-primary:hover { background: var(--pl-brass-hover); }
.gtc360-pl-btn-navy { background: var(--pl-navy); color: #fff !important; }
.gtc360-pl-btn-navy:hover { background: var(--pl-navy-deep); }
.gtc360-pl-btn-outline { background: #fff; color: var(--pl-navy) !important; border: 1px solid var(--pl-border) !important; }
.gtc360-pl-btn-outline:hover { background: #f8fafc; border-color: var(--pl-brass) !important; }
.gtc360-pl-btn-danger { background: #fff; color: var(--pl-red) !important; border: 1px solid #fecaca !important; }
.gtc360-pl-btn-danger:hover { background: var(--pl-red); color: #fff !important; border-color: var(--pl-red) !important; }
.gtc360-pl-btn-grey { background: #e2e8f0; color: var(--pl-grey) !important; cursor: not-allowed; }
.gtc360-pl-btn-full { width: 100%; }
.gtc360-pl-btn:disabled { opacity: 0.65; cursor: not-allowed; }

/* Crisp White Top Navigation Bar (Hardened Against Theme Button Overrides) */
.gtc360-pl-nav {
    background: #FFFFFF !important;
    border-bottom: 1px solid #E2E8F0 !important;
    padding: 0 28px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 20px !important;
    height: 68px !important;
    min-height: 68px !important;
    width: 100% !important;
    position: sticky !important;
    top: 0 !important;
    z-index: 900 !important;
    box-shadow: 0 1px 4px rgba(14, 31, 53, 0.05) !important;
}
.gtc360-pl-nav-left {
    display: flex !important;
    align-items: center !important;
    gap: 32px !important;
    height: 100% !important;
}
.gtc360-pl-logo-link {
    display: inline-flex !important;
    align-items: center !important;
    text-decoration: none !important;
    line-height: 1 !important;
    padding: 0 !important;
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    flex-shrink: 0 !important;
}
.gtc360-pl-logo-img {
    height: 38px !important;
    width: auto !important;
    max-width: 160px !important;
    object-fit: contain !important;
    display: block !important;
}
.gtc360-pl-logo-text {
    font-family: var(--pl-serif) !important;
    font-size: 1.15rem !important;
    font-weight: 700 !important;
    color: var(--pl-navy) !important;
    text-decoration: none !important;
    letter-spacing: 0.04em !important;
    border: 2px solid var(--pl-navy) !important;
    padding: 5px 12px !important;
}
.gtc360-pl-nav-tabs {
    display: flex !important;
    align-items: stretch !important;
    gap: 4px !important;
    height: 100% !important;
}
html body .gtc360-pl-wrap .gtc360-pl-nav-tab,
html body .gtc360-pl-wrap .gtc360-pl-nav-tab:focus,
html body .gtc360-pl-wrap .gtc360-pl-nav-tab:focus-visible,
html body .gtc360-pl-wrap .gtc360-pl-nav-tab:active {
    background: transparent !important;
    background-color: transparent !important;
    border: none !important;
    border-bottom: 3px solid transparent !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    outline: none !important;
    color: #64748B !important;
    padding: 0 16px !important;
    margin: 0 !important;
    height: 100% !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    cursor: pointer !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 7px !important;
    white-space: nowrap !important;
    transition: color 0.15s ease, border-color 0.15s ease !important;
}
html body .gtc360-pl-wrap .gtc360-pl-nav-tab:hover {
    background: transparent !important;
    background-color: transparent !important;
    color: var(--pl-navy) !important;
    border-bottom-color: rgba(149, 128, 100, 0.35) !important;
}
html body .gtc360-pl-wrap .gtc360-pl-nav-tab.active,
html body .gtc360-pl-wrap .gtc360-pl-nav-tab.active:hover,
html body .gtc360-pl-wrap .gtc360-pl-nav-tab.active:focus {
    background: transparent !important;
    background-color: transparent !important;
    color: var(--pl-navy) !important;
    border-bottom: 3px solid var(--pl-brass) !important;
}
.gtc360-pl-nav-badge {
    background: #F1F5F9 !important;
    color: var(--pl-navy) !important;
    border: 1px solid #E2E8F0 !important;
    font-size: 0.72rem !important;
    padding: 2px 8px !important;
    border-radius: 999px !important;
    font-weight: 700 !important;
    line-height: 1.2 !important;
}
html body .gtc360-pl-wrap .gtc360-pl-nav-tab.active .gtc360-pl-nav-badge {
    background: var(--pl-navy) !important;
    color: #FFFFFF !important;
    border-color: var(--pl-navy) !important;
}
.gtc360-pl-nav-right {
    display: flex !important;
    align-items: center !important;
    gap: 14px !important;
    flex-shrink: 0 !important;
}
.gtc360-pl-nav-user {
    color: var(--pl-navy) !important;
    font-size: 0.84rem !important;
    font-weight: 600 !important;
    white-space: nowrap !important;
}

/* View Panels */
.gtc360-pl-view-panel { display: none; }
.gtc360-pl-view-panel.active { display: block; }

/* Toolbar */
.gtc360-pl-bar {
    display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 20px;
    background: var(--pl-white); border: 1px solid var(--pl-border); border-radius: var(--pl-radius);
    padding: 14px 18px; box-shadow: var(--pl-shadow);
}
.gtc360-pl-bar input[type="text"] { flex: 1; min-width: 220px; background: #FAFBFC; }
.gtc360-pl-bar select { width: auto; min-width: 170px; background: #FAFBFC; cursor: pointer; }

.gtc360-pl-view-toggle { display: flex; border: 1.5px solid var(--pl-border); border-radius: var(--pl-radius-sm); overflow: hidden; }
.gtc360-pl-view-toggle button { background: #fff; border: none; padding: 9px 13px; cursor: pointer; font-size: 0.9rem; color: var(--pl-grey); }
.gtc360-pl-view-toggle button.active { background: var(--pl-navy); color: #fff; }

.gtc360-pl-section-heading { font-family: var(--pl-serif); font-size: 1.25rem; font-weight: 400; color: var(--pl-navy); margin: 0; }
.gtc360-pl-results-header {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 16px; flex-wrap: wrap; gap: 12px;
}
.gtc360-pl-results-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.gtc360-pl-bulk-group { display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.gtc360-pl-bulk-group select {
    width: auto !important; min-width: 175px; min-height: 38px !important; padding: 7px 12px !important; font-size: 0.84rem !important;
}

/* Badges */
.gtc360-pl-badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 0.72rem; font-weight: 600; white-space: nowrap; line-height: 1.3; }
.gtc360-pl-badge-opp { background: var(--pl-brass-bg); color: var(--pl-brass-text); border: 1px solid var(--pl-brass-line); }
.gtc360-pl-badge-src-fed { background: #F1F5F9; color: var(--pl-navy); border: 1px solid #CBD5E1; }
.gtc360-pl-badge-src-ca { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
.gtc360-pl-badge-src-rfp { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.gtc360-pl-badge-open { background: var(--pl-navy); color: #fff; }
.gtc360-pl-badge-forecasted { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
.gtc360-pl-badge-closed { background: var(--pl-red-bg); color: var(--pl-red); border: 1px solid #fecaca; }
.gtc360-pl-badge-rolling { background: var(--pl-brass); color: #fff; }
.gtc360-pl-badge-default { background: #f1f5f9; color: var(--pl-grey); }

/* Cards Grid */
.gtc360-pl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 18px; }
.gtc360-pl-card {
    background: var(--pl-white); border: 1px solid var(--pl-border); border-radius: 12px;
    box-shadow: var(--pl-shadow); display: flex; flex-direction: column; overflow: hidden;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.gtc360-pl-card:hover { border-color: var(--pl-brass); box-shadow: 0 4px 14px rgba(14, 31, 53, 0.06); }
.gtc360-pl-card-body { padding: 18px 20px; flex: 1; }
.gtc360-pl-card-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 8px; }
.gtc360-pl-card-title { font-size: 0.96rem; font-weight: 700; color: var(--pl-navy); line-height: 1.38; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.gtc360-pl-card-agency { font-size: 0.83rem; color: var(--pl-grey); margin-bottom: 10px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.gtc360-pl-card-meta { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-bottom: 10px; }
.gtc360-pl-card-funding { font-size: 0.84rem; color: var(--pl-brass-text); font-weight: 700; margin-bottom: 6px; }
.gtc360-pl-card-date { font-size: 0.8rem; color: var(--pl-grey); }
.gtc360-pl-card-footer { padding: 12px 20px; border-top: 1px solid var(--pl-border); background: #FAFBFC; display: flex; gap: 8px; }
.gtc360-pl-card-footer .gtc360-pl-btn { flex: 1; padding: 9px 12px; font-size: 0.82rem; }

/* Clean 7-Column Pipeline Table */
.gtc360-pl-table-wrap { overflow-x: auto; border-radius: var(--pl-radius); box-shadow: var(--pl-shadow); border: 1px solid var(--pl-border); background: #fff; }
.gtc360-pl-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; table-layout: auto; }
.gtc360-pl-table th {
    background: var(--pl-navy); color: #fff; padding: 13px 16px; text-align: left;
    font-weight: 600; white-space: nowrap; font-size: 0.8rem; letter-spacing: 0.02em;
}
.gtc360-pl-table td {
    padding: 14px 16px; border-bottom: 1px solid var(--pl-border); vertical-align: middle;
    color: var(--pl-text); word-break: normal; overflow-wrap: break-word;
}
.gtc360-pl-table tbody tr:last-child td { border-bottom: none; }
.gtc360-pl-table tbody tr:hover td { background: #FAFBFC; }

.gtc360-pl-opp-col { min-width: 260px; max-width: 400px; }
.gtc360-pl-opp-title {
    font-weight: 700; color: var(--pl-navy); font-size: 0.9rem; line-height: 1.38;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    margin-bottom: 6px;
}
.gtc360-pl-opp-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.gtc360-pl-agency-col { min-width: 170px; max-width: 250px; }
.gtc360-pl-agency-clamp {
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    line-height: 1.4; color: #334155; font-size: 0.84rem;
}
.gtc360-pl-nowrap-col { white-space: nowrap; }
.gtc360-pl-funding-col { white-space: nowrap; font-weight: 700; color: var(--pl-brass-text); }
.gtc360-pl-actions-col { white-space: nowrap; text-align: right; }
.gtc360-pl-actions-wrap { display: inline-flex; align-items: center; gap: 6px; }
.gtc360-pl-muted-dash { color: #94a3b8; }

/* ===== DASHBOARD HORIZONTAL SPREADSHEET VIEW ===== */
.gtc360-pl-dash-header {
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 12px; margin-bottom: 16px;
}
.gtc360-pl-dash-sub { font-size: 0.84rem; color: var(--pl-grey); margin-top: 2px; }
.gtc360-pl-dash-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.gtc360-pl-dash-global-status {
    font-size: 0.84rem; font-weight: 600; color: var(--pl-green);
}
.gtc360-pl-dash-scroll {
    width: 100%;
    overflow-x: auto;
    overflow-y: auto;
    max-height: 75vh;
    border: 1px solid var(--pl-border);
    border-radius: var(--pl-radius);
    background: #FFFFFF;
    box-shadow: var(--pl-shadow);
}
.gtc360-pl-sheet {
    border-collapse: separate;
    border-spacing: 0;
    width: max-content;
    min-width: 100%;
    font-size: 0.82rem;
}
.gtc360-pl-sheet thead th {
    position: sticky;
    top: 0;
    z-index: 20;
    background: var(--pl-navy-deep);
    color: #FFFFFF;
    padding: 12px 14px;
    text-align: left;
    font-weight: 600;
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    white-space: nowrap;
    border-right: 1px solid rgba(255,255,255,0.12);
    border-bottom: 2px solid var(--pl-brass);
}
.gtc360-pl-sheet thead th.is-admin-col {
    background: #1B3B5F;
    color: var(--pl-brass-light);
}
.gtc360-pl-sheet thead th.is-sticky-col {
    position: sticky;
    left: 0;
    z-index: 30;
    background: var(--pl-navy-deep);
    box-shadow: 2px 0 6px rgba(0,0,0,0.12);
}
.gtc360-pl-sheet tbody td {
    padding: 10px 14px;
    border-bottom: 1px solid var(--pl-border);
    border-right: 1px solid #F1F5F9;
    vertical-align: top;
    color: #1E293B;
    background: #FFFFFF;
}
.gtc360-pl-sheet tbody tr:hover td {
    background: #FAFBFC;
}
.gtc360-pl-sheet tbody tr[data-dirty="1"] td.gtc360-pl-sheet-col-edit {
    background: #FEFCE8 !important;
}
.gtc360-pl-sheet tbody td.is-sticky-col {
    position: sticky;
    left: 0;
    z-index: 10;
    background: #FFFFFF;
    font-weight: 700;
    color: var(--pl-navy);
    min-width: 155px;
    max-width: 185px;
    box-shadow: 2px 0 6px rgba(14, 31, 53, 0.06);
}
.gtc360-pl-sheet tbody tr:hover td.is-sticky-col {
    background: #FAFBFC;
}
.gtc360-pl-sheet-cell-text {
    max-height: 82px;
    overflow-y: auto;
    line-height: 1.45;
    word-break: normal;
    overflow-wrap: break-word;
}
.gtc360-pl-sheet-col-sm { min-width: 115px; max-width: 150px; }
.gtc360-pl-sheet-col-md { min-width: 180px; max-width: 240px; }
.gtc360-pl-sheet-col-lg { min-width: 260px; max-width: 340px; }
.gtc360-pl-sheet-col-edit { min-width: 190px; max-width: 230px; background: #FDFCFA !important; transition: background 0.15s ease; }
.gtc360-pl-sheet-input {
    width: 100% !important;
    min-height: 34px !important;
    padding: 6px 9px !important;
    font-size: 0.82rem !important;
    border: 1px solid #CBD5E1 !important;
    border-radius: 5px !important;
    background: #FFFFFF !important;
}
.gtc360-pl-sheet-textarea {
    width: 100% !important;
    min-height: 62px !important;
    padding: 6px 9px !important;
    font-size: 0.81rem !important;
    border: 1px solid #CBD5E1 !important;
    border-radius: 5px !important;
    background: #FFFFFF !important;
    resize: vertical;
    line-height: 1.38;
}

/* Modal */
.gtc360-pl-modal-overlay {
    display: none; position: fixed; inset: 0; background: rgba(14, 31, 53, 0.62);
    z-index: 999999; align-items: flex-start; justify-content: center; padding: 36px 16px; overflow-y: auto;
}
.gtc360-pl-modal-overlay.open { display: flex; }
.gtc360-pl-modal-box {
    background: #fff; border-radius: 14px; max-width: 780px; width: 100%; padding: 32px;
    position: relative; max-height: 86vh; overflow-y: auto; box-shadow: 0 20px 50px rgba(0,0,0,0.24);
    border: 1px solid var(--pl-brass-line);
}
.gtc360-pl-modal-close {
    position: absolute; top: 16px; right: 18px; width: 34px; height: 34px; background: #f1f5f9;
    border: none; border-radius: 50%; cursor: pointer; color: var(--pl-grey); font-size: 1.25rem;
    display: flex; align-items: center; justify-content: center;
}
.gtc360-pl-modal-close:hover { background: var(--pl-red-bg); color: var(--pl-red); }
.gtc360-pl-modal-title { font-family: var(--pl-serif); font-size: 1.28rem; font-weight: 400; color: var(--pl-navy); margin: 0 0 14px; padding-right: 40px; line-height: 1.38; }
.gtc360-pl-modal-divider { border: none; border-top: 1px solid var(--pl-border); margin: 18px 0; }
.gtc360-pl-modal-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 22px; }
.gtc360-pl-modal-label { font-size: 0.72rem; font-weight: 700; color: var(--pl-grey); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; }
.gtc360-pl-modal-value { font-size: 0.9rem; color: var(--pl-text); word-break: normal; overflow-wrap: break-word; line-height: 1.45; }
.gtc360-pl-modal-section-title { font-size: 0.76rem; font-weight: 700; color: var(--pl-brass-text); text-transform: uppercase; letter-spacing: 0.06em; margin: 18px 0 10px; }
.gtc360-pl-modal-text { font-size: 0.88rem; color: #334155; line-height: 1.65; white-space: pre-wrap; word-break: normal; overflow-wrap: break-word; }
.gtc360-pl-contact-box {
    background: #FAFBFC; border: 1px solid var(--pl-border); border-radius: 8px; padding: 12px 16px;
    display: flex; flex-direction: column; gap: 6px; font-size: 0.88rem;
}
.gtc360-pl-contact-box a, .gtc360-pl-links-list a {
    color: var(--pl-brass-text); text-decoration: none; word-break: break-all; font-weight: 600;
}
.gtc360-pl-contact-box a:hover, .gtc360-pl-links-list a:hover { text-decoration: underline; }
.gtc360-pl-links-list { display: flex; flex-direction: column; gap: 6px; }

/* Settings */
.gtc360-pl-settings-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; align-items: start; }
.gtc360-pl-settings-card { background: #fff; border-radius: var(--pl-radius); box-shadow: var(--pl-shadow); border: 1px solid var(--pl-border); padding: 24px; }
.gtc360-pl-settings-card h3 { font-family: var(--pl-serif); margin: 0 0 18px; font-size: 1.05rem; font-weight: 400; color: var(--pl-navy); padding-bottom: 10px; border-bottom: 1px solid var(--pl-border); }
.gtc360-pl-user-list { list-style: none; margin: 0; padding: 0; }
.gtc360-pl-user-list li { display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--pl-border); font-size: 0.88rem; }
.gtc360-pl-user-list li:last-child { border-bottom: none; }

/* Empty & Loading */
.gtc360-pl-empty { text-align: center; color: var(--pl-grey); padding: 48px 20px; background: #fff; border-radius: var(--pl-radius); border: 1px dashed var(--pl-brass-line); }
.gtc360-pl-loader { text-align: center; padding: 32px; color: var(--pl-brass-text); font-weight: 600; }

@media (max-width: 1024px) {
    .gtc360-pl-nav { height: auto !important; padding: 12px 16px !important; flex-wrap: wrap !important; }
    .gtc360-pl-nav-left { height: auto !important; flex-wrap: wrap !important; gap: 12px !important; }
    .gtc360-pl-nav-tabs { height: auto !important; flex-wrap: wrap !important; }
    html body .gtc360-pl-wrap .gtc360-pl-nav-tab { height: auto !important; padding: 10px 12px !important; }
    .gtc360-pl-settings-grid { grid-template-columns: 1fr; }
}
@media (max-width: 768px) {
    .gtc360-pl-main { padding: 16px 14px 40px; }
    .gtc360-pl-bar select, .gtc360-pl-bar input[type="text"], .gtc360-pl-bulk-group select { width: 100% !important; min-width: 100%; }
    .gtc360-pl-modal-box { padding: 22px 18px; }
    .gtc360-pl-modal-grid { grid-template-columns: 1fr; }
}
</style>';
    }
}

if (!function_exists('gtc360_pipeline_status_badge')) {
    function gtc360_pipeline_status_badge($status) {
        $s = strtolower(trim((string)$status));
        if (strpos($s, 'open') !== false || strpos($s, 'posted') !== false || strpos($s, 'active') !== false) {
            $cls = 'gtc360-pl-badge-open';
        } elseif (strpos($s, 'forecast') !== false) {
            $cls = 'gtc360-pl-badge-forecasted';
        } elseif (strpos($s, 'closed') !== false || strpos($s, 'close') !== false || strpos($s, 'archiv') !== false) {
            $cls = 'gtc360-pl-badge-closed';
        } elseif (strpos($s, 'rolling') !== false || strpos($s, 'ongoing') !== false) {
            $cls = 'gtc360-pl-badge-rolling';
        } else {
            $cls = 'gtc360-pl-badge-default';
        }
        return '<span class="gtc360-pl-badge ' . esc_attr($cls) . '">' . esc_html($status ?: 'Active') . '</span>';
    }
}

if (!function_exists('gtc360_pipeline_category_badge')) {
    function gtc360_pipeline_category_badge($cat) {
        $c = strtolower(trim((string)$cat));
        if ($c === 'federal') {
            return '<span class="gtc360-pl-badge gtc360-pl-badge-src-fed">Federal</span>';
        } elseif ($c === 'state' || $c === 'california') {
            return '<span class="gtc360-pl-badge gtc360-pl-badge-src-ca">State (CA)</span>';
        } elseif ($c === 'rfp') {
            return '<span class="gtc360-pl-badge gtc360-pl-badge-src-rfp">RFP / Bid</span>';
        }
        return '<span class="gtc360-pl-badge gtc360-pl-badge-default">' . esc_html($cat ?: 'Grant') . '</span>';
    }
}

if (!function_exists('gtc360_pipeline_render_login')) {
    function gtc360_pipeline_render_login($error = '') {
        ob_start();
        ?>
        <div class="gtc360-pl-login-outer">
            <div class="gtc360-pl-login-card">
                <div class="gtc360-pl-login-logo">
                    <?php echo gtc360_pipeline_get_logo_html(); ?>
                </div>
                <h2>Pipeline Workspace</h2>
                <p>GTC 360° Internal Grant Pipeline — Authorized Access Only</p>
                <?php if ($error): ?>
                    <div class="gtc360-pl-error"><?php echo esc_html($error); ?></div>
                <?php endif; ?>
                <form method="post" action="">
                    <input type="hidden" name="gtc360_pipeline_action" value="login">
                    <div class="gtc360-pl-form-group">
                        <label for="pl_username">Username</label>
                        <input type="text" id="pl_username" name="pl_username" required autocomplete="username">
                    </div>
                    <div class="gtc360-pl-form-group">
                        <label for="pl_password">Password</label>
                        <input type="password" id="pl_password" name="pl_password" required autocomplete="current-password">
                    </div>
                    <button type="submit" class="gtc360-pl-btn gtc360-pl-btn-primary gtc360-pl-btn-full">Sign In</button>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('gtc360_pipeline_render_nav')) {
    function gtc360_pipeline_render_nav($view, $user, $pipeline_count = 0) {
        ob_start();
        ?>
        <nav class="gtc360-pl-nav">
            <div class="gtc360-pl-nav-left">
                <?php echo gtc360_pipeline_get_logo_html(); ?>
                <div class="gtc360-pl-nav-tabs" id="gtc360PlNavTabs">
                    <button type="button" data-tab="search" class="gtc360-pl-nav-tab<?php echo ($view === 'search') ? ' active' : ''; ?>">
                        🔍 Search &amp; Add
                    </button>
                    <button type="button" data-tab="dashboard" class="gtc360-pl-nav-tab<?php echo ($view === 'dashboard') ? ' active' : ''; ?>">
                        📊 Dashboard
                    </button>
                    <button type="button" data-tab="pipeline" class="gtc360-pl-nav-tab<?php echo ($view === 'pipeline') ? ' active' : ''; ?>">
                        📋 Pipeline <span id="gtc360PlNavCount" class="gtc360-pl-nav-badge"><?php echo esc_html($pipeline_count); ?></span>
                    </button>
                    <button type="button" data-tab="settings" class="gtc360-pl-nav-tab<?php echo ($view === 'settings') ? ' active' : ''; ?>">
                        ⚙️ Settings
                    </button>
                </div>
            </div>
            <div class="gtc360-pl-nav-right">
                <span class="gtc360-pl-nav-user">👤 <?php echo esc_html($user); ?></span>
                <form method="post" action="" style="margin:0;">
                    <input type="hidden" name="gtc360_pipeline_action" value="logout">
                    <input type="hidden" name="_pipeline_nonce" value="<?php echo esc_attr(gtc360_pipeline_get_nonce()); ?>">
                    <button type="submit" class="gtc360-pl-btn gtc360-pl-btn-outline" style="padding:8px 14px;font-size:0.82rem;">
                        Logout
                    </button>
                </form>
            </div>
        </nav>
        <?php
        return ob_get_clean();
    }
}

// ===== RENDER DASHBOARD (HORIZONTAL SPREADSHEET LIST — NO PER-ROW SAVE BUTTONS) =====
if (!function_exists('gtc360_pipeline_build_dashboard_html')) {
    function gtc360_pipeline_build_dashboard_html($grants) {
        ob_start();
        if (empty($grants)) {
            echo '<div class="gtc360-pl-empty">No opportunities in your pipeline yet. Use <strong>Search &amp; Add</strong> to add grants or RFPs.</div>';
            return ob_get_clean();
        }
        $dash = '<span class="gtc360-pl-muted-dash">—</span>';
        ?>
        <div class="gtc360-pl-dash-scroll">
            <table class="gtc360-pl-sheet" id="gtc360PlDashSheet">
                <thead>
                    <tr>
                        <th class="is-sticky-col">Opportunity Number</th>
                        <th>State/Region</th>
                        <th>Agency</th>
                        <th>TITLE</th>
                        <th>SUMMARY</th>
                        <th>SPECIAL INSTRUCTIONS</th>
                        <th>Key Links</th>
                        <th>Program Status</th>
                        <th>Recurring (Y/N)</th>
                        <th>Due Date</th>
                        <th>Contact</th>
                        <th>Expected # of Awards</th>
                        <th>Total Program Funding</th>
                        <th>Award Ceiling</th>
                        <th>Award Floor</th>
                        <th class="is-admin-col">Go/No Go</th>
                        <th class="is-admin-col">Feedback</th>
                        <th class="is-admin-col">Next Steps</th>
                        <th class="is-admin-col">Funding/Relationship History</th>
                        <th class="is-admin-col">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grants as $g):
                        $go_no_go  = isset($g->go_no_go) ? (string)$g->go_no_go : '';
                        $feedback  = isset($g->feedback) ? (string)$g->feedback : '';
                        $next_step = isset($g->next_steps) ? (string)$g->next_steps : '';
                        $history   = isset($g->funding_relationship_history) ? (string)$g->funding_relationship_history : '';
                        $notes     = isset($g->notes) ? (string)$g->notes : '';
                        $link_val  = trim((string)$g->key_links);
                    ?>
                    <tr id="gtc360DashRow-<?php echo esc_attr($g->id); ?>" data-row-id="<?php echo esc_attr($g->id); ?>" data-dirty="0">
                        <td class="is-sticky-col">
                            <?php echo $g->opportunity_number ? esc_html($g->opportunity_number) : $dash; ?>
                        </td>
                        <td class="gtc360-pl-sheet-col-sm"><?php echo $g->state_region ? esc_html($g->state_region) : $dash; ?></td>
                        <td class="gtc360-pl-sheet-col-md"><div class="gtc360-pl-sheet-cell-text"><?php echo $g->agency ? esc_html($g->agency) : $dash; ?></div></td>
                        <td class="gtc360-pl-sheet-col-lg"><div class="gtc360-pl-sheet-cell-text"><strong><?php echo $g->title ? esc_html($g->title) : $dash; ?></strong></div></td>
                        <td class="gtc360-pl-sheet-col-lg"><div class="gtc360-pl-sheet-cell-text"><?php echo $g->summary ? esc_html($g->summary) : $dash; ?></div></td>
                        <td class="gtc360-pl-sheet-col-lg"><div class="gtc360-pl-sheet-cell-text"><?php echo $g->special_instructions ? esc_html($g->special_instructions) : $dash; ?></div></td>
                        <td class="gtc360-pl-sheet-col-sm">
                            <?php if ($link_val && preg_match('/^https?:\/\//i', $link_val)): ?>
                                <a href="<?php echo esc_url($link_val); ?>" target="_blank" rel="noopener noreferrer" style="color:var(--pl-brass-text);font-weight:600;">Open Link ↗</a>
                            <?php elseif ($link_val): ?>
                                <?php echo esc_html($link_val); ?>
                            <?php else: ?>
                                <?php echo $dash; ?>
                            <?php endif; ?>
                        </td>
                        <td class="gtc360-pl-sheet-col-sm"><?php echo $g->program_status ? gtc360_pipeline_status_badge($g->program_status) : $dash; ?></td>
                        <td class="gtc360-pl-sheet-col-sm"><?php echo $g->recurring !== '' ? esc_html($g->recurring) : $dash; ?></td>
                        <td class="gtc360-pl-sheet-col-sm"><?php echo $g->due_date ? esc_html($g->due_date) : $dash; ?></td>
                        <td class="gtc360-pl-sheet-col-md"><div class="gtc360-pl-sheet-cell-text"><?php echo $g->contact ? esc_html($g->contact) : $dash; ?></div></td>
                        <td class="gtc360-pl-sheet-col-sm"><?php echo $g->expected_awards !== '' ? esc_html($g->expected_awards) : $dash; ?></td>
                        <td class="gtc360-pl-sheet-col-sm"><?php echo $g->total_funding !== '' ? esc_html($g->total_funding) : $dash; ?></td>
                        <td class="gtc360-pl-sheet-col-sm"><?php echo $g->award_ceiling !== '' ? esc_html($g->award_ceiling) : $dash; ?></td>
                        <td class="gtc360-pl-sheet-col-sm"><?php echo $g->award_floor !== '' ? esc_html($g->award_floor) : $dash; ?></td>

                        <!-- 5 Admin-Editable Columns -->
                        <td class="gtc360-pl-sheet-col-edit">
                            <input type="text" class="gtc360-pl-sheet-input dash-field-gonogo"
                                   value="<?php echo esc_attr($go_no_go); ?>" placeholder="Go / No Go…">
                        </td>
                        <td class="gtc360-pl-sheet-col-edit">
                            <textarea class="gtc360-pl-sheet-textarea dash-field-feedback" placeholder="Enter feedback…"><?php echo esc_textarea($feedback); ?></textarea>
                        </td>
                        <td class="gtc360-pl-sheet-col-edit">
                            <textarea class="gtc360-pl-sheet-textarea dash-field-nextsteps" placeholder="Enter next steps…"><?php echo esc_textarea($next_step); ?></textarea>
                        </td>
                        <td class="gtc360-pl-sheet-col-edit">
                            <textarea class="gtc360-pl-sheet-textarea dash-field-history" placeholder="Funding / relationship history…"><?php echo esc_textarea($history); ?></textarea>
                        </td>
                        <td class="gtc360-pl-sheet-col-edit">
                            <textarea class="gtc360-pl-sheet-textarea dash-field-notes" placeholder="Additional notes…"><?php echo esc_textarea($notes); ?></textarea>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('gtc360_pipeline_render_dashboard')) {
    function gtc360_pipeline_render_dashboard($user) {
        $nonce      = gtc360_pipeline_get_nonce();
        $base       = remove_query_arg(['pview', '_enonce']);
        $export_url = add_query_arg(['pview' => 'export_csv', '_enonce' => $nonce], $base);
        $grants     = gtc360_pipeline_get_pipeline();

        ob_start();
        ?>
        <div class="gtc360-pl-dash-header">
            <div>
                <h2 class="gtc360-pl-section-heading">Opportunity Pipeline Dashboard</h2>
                <div class="gtc360-pl-dash-sub">Scroll horizontally to view all 20 columns. Edit any admin fields and click <strong>Save All Changes</strong> when ready.</div>
            </div>
            <div class="gtc360-pl-dash-actions">
                <span id="gtc360PlDashGlobalStatus" class="gtc360-pl-dash-global-status"></span>
                <button type="button" id="gtc360PlDashSaveAllBtn" class="gtc360-pl-btn gtc360-pl-btn-navy">
                    💾 Save All Changes
                </button>
                <a href="<?php echo esc_url($export_url); ?>" class="gtc360-pl-btn gtc360-pl-btn-primary">⬇ Export Full CSV</a>
            </div>
        </div>
        <div id="gtc360PlDashboardOutput">
            <?php echo gtc360_pipeline_build_dashboard_html($grants); ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

// ===== RENDER SEARCH RESULTS HTML =====
if (!function_exists('gtc360_pipeline_build_search_html')) {
    function gtc360_pipeline_build_search_html($keyword, $results, $added_keys) {
        ob_start();
        if (empty($results)) {
            echo '<div class="gtc360-pl-empty">No matching grants or RFPs found in your database for "' . esc_html($keyword) . '".</div>';
            return ob_get_clean();
        }

        $counts = ['all' => 0, 'open' => 0, 'forecasted' => 0, 'closed' => 0];
        foreach ($results as $r) {
            if (!in_array($r['source_key'], $added_keys, true)) {
                $counts['all']++;
                $sc = $r['status_cat'] ?? gtc360_pipeline_normalize_status_cat($r['program_status'] ?? '');
                if (isset($counts[$sc])) {
                    $counts[$sc]++;
                }
            }
        }
        ?>
        <div id="gtc360PlBulkFeedback"></div>
        <div class="gtc360-pl-results-header">
            <div class="gtc360-pl-section-heading">
                Showing <?php echo esc_html(count($results)); ?> database matches for "<?php echo esc_html($keyword); ?>"
            </div>
            <div class="gtc360-pl-results-actions">
                <div class="gtc360-pl-bulk-group">
                    <select id="gtc360PlBulkScope" title="Choose which results to bulk-add">
                        <option value="all">Add All (<?php echo esc_html($counts['all']); ?>)</option>
                        <option value="open">Add Open Only (<?php echo esc_html($counts['open']); ?>)</option>
                        <option value="forecasted">Add Forecasted Only (<?php echo esc_html($counts['forecasted']); ?>)</option>
                        <option value="closed">Add Closed Only (<?php echo esc_html($counts['closed']); ?>)</option>
                    </select>
                    <button type="button" id="gtc360PlAddAllBtn"
                            class="gtc360-pl-btn <?php echo $counts['all'] > 0 ? 'gtc360-pl-btn-navy' : 'gtc360-pl-btn-grey'; ?>"
                            <?php echo $counts['all'] === 0 ? 'disabled' : ''; ?>>
                        <?php echo $counts['all'] > 0 ? '+ Add to Pipeline (' . esc_html($counts['all']) . ')' : '✓ All Added'; ?>
                    </button>
                </div>

                <div class="gtc360-pl-view-toggle" id="gtc360PlSearchToggle">
                    <button type="button" class="active" data-view="grid" title="Grid view">⊞</button>
                    <button type="button" data-view="list" title="List view">≡</button>
                </div>
            </div>
        </div>

        <div class="gtc360-pl-grid" id="gtc360PlSearchResults">
            <?php foreach ($results as $item):
                $skey         = $item['source_key'];
                $is_added     = in_array($skey, $added_keys, true);
                $status_cat   = $item['status_cat'] ?? gtc360_pipeline_normalize_status_cat($item['program_status'] ?? '');
                $title_short  = mb_strlen($item['title']) > 85 ? mb_substr($item['title'], 0, 85) . '…' : $item['title'];
                $payload_json = htmlspecialchars(wp_json_encode($item), ENT_QUOTES, 'UTF-8');
                $src_badge    = gtc360_pipeline_category_badge($item['source_type']);
            ?>
            <div class="gtc360-pl-card" data-source-key="<?php echo esc_attr($skey); ?>">
                <div class="gtc360-pl-card-body">
                    <div class="gtc360-pl-card-header">
                        <div class="gtc360-pl-card-title" title="<?php echo esc_attr($item['title']); ?>"><?php echo esc_html($title_short); ?></div>
                        <?php echo gtc360_pipeline_status_badge($item['program_status']); ?>
                    </div>
                    <div class="gtc360-pl-card-agency"><?php echo esc_html($item['agency']); ?></div>
                    <div class="gtc360-pl-card-meta">
                        <?php echo $src_badge; ?>
                        <?php if (!empty($item['opportunity_number'])): ?>
                            <span class="gtc360-pl-badge gtc360-pl-badge-opp">#<?php echo esc_html($item['opportunity_number']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($item['state_region'])): ?>
                            <span style="color:var(--pl-grey);font-size:0.8rem;">📍 <?php echo esc_html($item['state_region']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($item['total_funding'])): ?>
                        <div class="gtc360-pl-card-funding">💰 Pool: <?php echo esc_html($item['total_funding']); ?></div>
                    <?php elseif (!empty($item['award_ceiling'])): ?>
                        <div class="gtc360-pl-card-funding">💰 Award: <?php echo esc_html($item['award_ceiling']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($item['due_date'])): ?>
                        <div class="gtc360-pl-card-date">📅 Due: <?php echo esc_html($item['due_date']); ?></div>
                    <?php endif; ?>
                </div>
                <div class="gtc360-pl-card-footer">
                    <?php if ($is_added): ?>
                        <button type="button" class="gtc360-pl-btn gtc360-pl-btn-grey gtc360-pl-btn-full gtc360-pl-add-btn"
                                data-source-key="<?php echo esc_attr($skey); ?>"
                                data-status-cat="<?php echo esc_attr($status_cat); ?>"
                                data-payload="<?php echo $payload_json; ?>"
                                disabled>✓ Already Added</button>
                    <?php else: ?>
                        <button type="button" class="gtc360-pl-btn gtc360-pl-btn-primary gtc360-pl-btn-full gtc360-pl-add-btn"
                                data-source-key="<?php echo esc_attr($skey); ?>"
                                data-status-cat="<?php echo esc_attr($status_cat); ?>"
                                data-payload="<?php echo $payload_json; ?>">
                            + Add to Pipeline
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div id="gtc360PlSearchListView" style="display:none;">
            <div class="gtc360-pl-table-wrap">
                <table class="gtc360-pl-table">
                    <thead>
                        <tr>
                            <th>Opportunity</th>
                            <th>Agency</th>
                            <th>State / Region</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $item):
                            $skey         = $item['source_key'];
                            $is_added     = in_array($skey, $added_keys, true);
                            $status_cat   = $item['status_cat'] ?? gtc360_pipeline_normalize_status_cat($item['program_status'] ?? '');
                            $payload_json = htmlspecialchars(wp_json_encode($item), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td class="gtc360-pl-opp-col">
                                <div class="gtc360-pl-opp-title" title="<?php echo esc_attr($item['title']); ?>"><?php echo esc_html($item['title']); ?></div>
                                <div class="gtc360-pl-opp-meta">
                                    <?php echo gtc360_pipeline_category_badge($item['source_type']); ?>
                                    <?php if (!empty($item['opportunity_number'])): ?>
                                        <span class="gtc360-pl-badge gtc360-pl-badge-opp">#<?php echo esc_html($item['opportunity_number']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="gtc360-pl-agency-col">
                                <div class="gtc360-pl-agency-clamp" title="<?php echo esc_attr($item['agency']); ?>"><?php echo esc_html($item['agency'] ?: '—'); ?></div>
                            </td>
                            <td class="gtc360-pl-nowrap-col"><?php echo esc_html($item['state_region'] ?: '—'); ?></td>
                            <td class="gtc360-pl-nowrap-col"><?php echo gtc360_pipeline_status_badge($item['program_status']); ?></td>
                            <td class="gtc360-pl-nowrap-col"><?php echo esc_html($item['due_date'] ?: '—'); ?></td>
                            <td class="gtc360-pl-actions-col">
                                <?php if ($is_added): ?>
                                    <button type="button" class="gtc360-pl-btn gtc360-pl-btn-grey gtc360-pl-add-btn"
                                            data-source-key="<?php echo esc_attr($skey); ?>"
                                            data-status-cat="<?php echo esc_attr($status_cat); ?>"
                                            data-payload="<?php echo $payload_json; ?>"
                                            disabled style="font-size:0.8rem;padding:7px 12px;">✓ Added</button>
                                <?php else: ?>
                                    <button type="button" class="gtc360-pl-btn gtc360-pl-btn-primary gtc360-pl-add-btn"
                                            data-source-key="<?php echo esc_attr($skey); ?>"
                                            data-status-cat="<?php echo esc_attr($status_cat); ?>"
                                            data-payload="<?php echo $payload_json; ?>"
                                            style="font-size:0.8rem;padding:7px 12px;">+ Add</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('gtc360_pipeline_render_search')) {
    function gtc360_pipeline_render_search($user) {
        ob_start();
        ?>
        <form id="gtc360PlSearchForm" class="gtc360-pl-bar">
            <input type="text" id="gtc360PlSearchInput" name="gtc360_search_keyword"
                   placeholder="Enter keyword(s) separated by commas (e.g., space, agriculture)…" required>
            <select id="gtc360PlSearchSource" name="source_filter">
                <option value="all">All Sources (Grants + RFPs)</option>
                <option value="federal">Federal Grants (Grants.gov)</option>
                <option value="california">California Grants</option>
                <option value="rfps">RFPs &amp; Bids (GovSpend)</option>
            </select>
            <select id="gtc360PlSearchStatus" name="status_filter">
                <option value="all">All Statuses</option>
                <option value="open">Open / Posted Only</option>
                <option value="forecasted">Forecasted Only</option>
                <option value="closed">Closed Only</option>
            </select>
            <button type="submit" id="gtc360PlSearchBtn" class="gtc360-pl-btn gtc360-pl-btn-primary">🔍 Search</button>
        </form>
        <div id="gtc360PlSearchOutput">
            <div class="gtc360-pl-empty">Search your database by single or comma-separated keywords (e.g., <strong>space, agriculture</strong>) and filter by status.</div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// ===== RENDER PIPELINE ITEMS HTML =====
if (!function_exists('gtc360_pipeline_build_pipeline_html')) {
    function gtc360_pipeline_build_pipeline_html($grants) {
        ob_start();
        if (empty($grants)) {
            echo '<div class="gtc360-pl-empty">No grants found in pipeline matching your criteria.</div>';
            return ob_get_clean();
        }
        $dash = '<span class="gtc360-pl-muted-dash">—</span>';
        ?>
        <div class="gtc360-pl-grid" id="gtc360PlPipelineGrid">
            <?php foreach ($grants as $g):
                $title_short      = mb_strlen($g->title) > 80 ? mb_substr($g->title, 0, 80) . '…' : $g->title;
                $summary_enc      = htmlspecialchars(json_encode((string)$g->summary), ENT_QUOTES, 'UTF-8');
                $instructions_enc = htmlspecialchars(json_encode((string)$g->special_instructions), ENT_QUOTES, 'UTF-8');
                $contact_enc      = htmlspecialchars(json_encode((string)$g->contact), ENT_QUOTES, 'UTF-8');
                $links_enc        = htmlspecialchars(json_encode((string)$g->key_links), ENT_QUOTES, 'UTF-8');
                $title_enc        = htmlspecialchars(json_encode((string)$g->title), ENT_QUOTES, 'UTF-8');
            ?>
            <div class="gtc360-pl-card" id="gtc360PlCard-<?php echo esc_attr($g->id); ?>">
                <div class="gtc360-pl-card-body">
                    <div class="gtc360-pl-card-header">
                        <div class="gtc360-pl-card-title"><?php echo esc_html($title_short); ?></div>
                        <?php if ($g->program_status): echo gtc360_pipeline_status_badge($g->program_status); endif; ?>
                    </div>
                    <div class="gtc360-pl-card-agency"><?php echo esc_html($g->agency); ?></div>
                    <div class="gtc360-pl-card-meta">
                        <?php echo gtc360_pipeline_category_badge($g->category); ?>
                        <?php if ($g->opportunity_number): ?>
                            <span class="gtc360-pl-badge gtc360-pl-badge-opp">#<?php echo esc_html($g->opportunity_number); ?></span>
                        <?php endif; ?>
                        <?php if ($g->state_region): ?>
                            <span style="color:var(--pl-grey);font-size:0.8rem;">📍 <?php echo esc_html($g->state_region); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($g->total_funding): ?>
                        <div class="gtc360-pl-card-funding">💰 <?php echo esc_html($g->total_funding); ?></div>
                    <?php elseif ($g->award_ceiling): ?>
                        <div class="gtc360-pl-card-funding">💰 <?php echo esc_html($g->award_ceiling); ?></div>
                    <?php endif; ?>
                    <?php if ($g->due_date): ?>
                        <div class="gtc360-pl-card-date">📅 Due: <?php echo esc_html($g->due_date); ?></div>
                    <?php endif; ?>
                </div>
                <div class="gtc360-pl-card-footer">
                    <button type="button" class="gtc360-pl-btn gtc360-pl-btn-primary gtc360-pl-details-btn"
                        data-id="<?php echo esc_attr($g->id); ?>"
                        data-title="<?php echo $title_enc; ?>"
                        data-agency="<?php echo esc_attr($g->agency); ?>"
                        data-oppnum="<?php echo esc_attr($g->opportunity_number); ?>"
                        data-state="<?php echo esc_attr($g->state_region); ?>"
                        data-status="<?php echo esc_attr($g->program_status); ?>"
                        data-due="<?php echo esc_attr($g->due_date); ?>"
                        data-summary="<?php echo $summary_enc; ?>"
                        data-instructions="<?php echo $instructions_enc; ?>"
                        data-contact="<?php echo $contact_enc; ?>"
                        data-links="<?php echo $links_enc; ?>"
                        data-ceiling="<?php echo esc_attr($g->award_ceiling); ?>"
                        data-floor="<?php echo esc_attr($g->award_floor); ?>"
                        data-awards="<?php echo esc_attr($g->expected_awards); ?>"
                        data-funding="<?php echo esc_attr($g->total_funding); ?>"
                        data-recurring="<?php echo esc_attr($g->recurring); ?>"
                        data-category="<?php echo esc_attr($g->category); ?>"
                        data-added="<?php echo esc_attr($g->added_at); ?>"
                        data-addedby="<?php echo esc_attr($g->added_by); ?>"
                        >View Details</button>
                    <button type="button" class="gtc360-pl-btn gtc360-pl-btn-danger gtc360-pl-remove-btn"
                        data-pipeline-id="<?php echo esc_attr($g->id); ?>"
                        data-source-key="<?php echo esc_attr($g->source_id); ?>">Remove</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div id="gtc360PlPipelineList" style="display:none;">
            <div class="gtc360-pl-table-wrap">
                <table class="gtc360-pl-table">
                    <thead>
                        <tr>
                            <th>Opportunity</th>
                            <th>Agency</th>
                            <th>State / Region</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th>Funding</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grants as $g):
                            $summary_enc      = htmlspecialchars(json_encode((string)$g->summary), ENT_QUOTES, 'UTF-8');
                            $instructions_enc = htmlspecialchars(json_encode((string)$g->special_instructions), ENT_QUOTES, 'UTF-8');
                            $contact_enc      = htmlspecialchars(json_encode((string)$g->contact), ENT_QUOTES, 'UTF-8');
                            $links_enc        = htmlspecialchars(json_encode((string)$g->key_links), ENT_QUOTES, 'UTF-8');
                            $title_enc        = htmlspecialchars(json_encode((string)$g->title), ENT_QUOTES, 'UTF-8');
                            $best_funding     = !empty($g->total_funding) ? $g->total_funding : (!empty($g->award_ceiling) ? $g->award_ceiling : '');
                        ?>
                        <tr id="gtc360PlRow-<?php echo esc_attr($g->id); ?>">
                            <td class="gtc360-pl-opp-col">
                                <div class="gtc360-pl-opp-title" title="<?php echo esc_attr($g->title); ?>"><?php echo esc_html($g->title); ?></div>
                                <div class="gtc360-pl-opp-meta">
                                    <?php echo gtc360_pipeline_category_badge($g->category); ?>
                                    <?php if ($g->opportunity_number): ?>
                                        <span class="gtc360-pl-badge gtc360-pl-badge-opp">#<?php echo esc_html($g->opportunity_number); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="gtc360-pl-agency-col">
                                <div class="gtc360-pl-agency-clamp" title="<?php echo esc_attr($g->agency); ?>"><?php echo $g->agency ? esc_html($g->agency) : $dash; ?></div>
                            </td>
                            <td class="gtc360-pl-nowrap-col"><?php echo $g->state_region ? esc_html($g->state_region) : $dash; ?></td>
                            <td class="gtc360-pl-nowrap-col"><?php echo $g->program_status ? gtc360_pipeline_status_badge($g->program_status) : $dash; ?></td>
                            <td class="gtc360-pl-nowrap-col"><?php echo $g->due_date ? esc_html($g->due_date) : $dash; ?></td>
                            <td class="gtc360-pl-funding-col"><?php echo $best_funding !== '' ? esc_html($best_funding) : $dash; ?></td>
                            <td class="gtc360-pl-actions-col">
                                <div class="gtc360-pl-actions-wrap">
                                    <button type="button" class="gtc360-pl-btn gtc360-pl-btn-primary gtc360-pl-details-btn"
                                        style="font-size:0.78rem;padding:6px 12px;"
                                        data-id="<?php echo esc_attr($g->id); ?>"
                                        data-title="<?php echo $title_enc; ?>"
                                        data-agency="<?php echo esc_attr($g->agency); ?>"
                                        data-oppnum="<?php echo esc_attr($g->opportunity_number); ?>"
                                        data-state="<?php echo esc_attr($g->state_region); ?>"
                                        data-status="<?php echo esc_attr($g->program_status); ?>"
                                        data-due="<?php echo esc_attr($g->due_date); ?>"
                                        data-summary="<?php echo $summary_enc; ?>"
                                        data-instructions="<?php echo $instructions_enc; ?>"
                                        data-contact="<?php echo $contact_enc; ?>"
                                        data-links="<?php echo $links_enc; ?>"
                                        data-ceiling="<?php echo esc_attr($g->award_ceiling); ?>"
                                        data-floor="<?php echo esc_attr($g->award_floor); ?>"
                                        data-awards="<?php echo esc_attr($g->expected_awards); ?>"
                                        data-funding="<?php echo esc_attr($g->total_funding); ?>"
                                        data-recurring="<?php echo esc_attr($g->recurring); ?>"
                                        data-category="<?php echo esc_attr($g->category); ?>"
                                        data-added="<?php echo esc_attr($g->added_at); ?>"
                                        data-addedby="<?php echo esc_attr($g->added_by); ?>"
                                        >Details</button>
                                    <button type="button" class="gtc360-pl-btn gtc360-pl-btn-danger gtc360-pl-remove-btn"
                                        data-pipeline-id="<?php echo esc_attr($g->id); ?>"
                                        data-source-key="<?php echo esc_attr($g->source_id); ?>"
                                        style="font-size:0.78rem;padding:6px 12px;">Remove</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('gtc360_pipeline_render_pipeline')) {
    function gtc360_pipeline_render_pipeline($user) {
        $nonce = gtc360_pipeline_get_nonce();
        $base = remove_query_arg(['pview', '_enonce']);
        $grants = gtc360_pipeline_get_pipeline();

        $export_url = add_query_arg([
            'pview'   => 'export_csv',
            '_enonce' => $nonce,
        ], $base);

        ob_start();
        ?>
        <form id="gtc360PlFilterForm" class="gtc360-pl-bar">
            <input type="text" id="plFilterSearch" name="pl_search" placeholder="Search pipeline…">
            <select id="plFilterCat" name="pl_cat">
                <option value="All">All Categories</option>
                <option value="Federal">Federal Grants</option>
                <option value="State">State Grants (CA)</option>
                <option value="RFP">RFPs &amp; Bids</option>
                <option value="Philanthropic">Philanthropic</option>
            </select>
            <select id="plFilterStatus" name="pl_status">
                <option value="All">All Statuses</option>
                <option value="Open">Open</option>
                <option value="Active">Active</option>
                <option value="Posted">Posted</option>
                <option value="Forecasted">Forecasted</option>
                <option value="Rolling">Rolling</option>
                <option value="Closed">Closed</option>
            </select>
            <button type="submit" id="gtc360PlFilterBtn" class="gtc360-pl-btn gtc360-pl-btn-navy">Filter</button>
            <div class="gtc360-pl-view-toggle" id="gtc360PlPipelineToggle">
                <button type="button" class="active" data-view="grid" title="Grid view">⊞</button>
                <button type="button" data-view="list" title="List view">≡</button>
            </div>
            <button type="button" id="gtc360PlEnrichBtn" class="gtc360-pl-btn gtc360-pl-btn-outline" title="Fetch missing contact & award details for existing items">↻ Refresh Details</button>
            <a id="gtc360PlExportLink" href="<?php echo esc_url($export_url); ?>"
               data-base="<?php echo esc_url($export_url); ?>"
               class="gtc360-pl-btn gtc360-pl-btn-primary">⬇ Export CSV</a>
        </form>

        <div id="gtc360PlPipelineOutput">
            <?php echo gtc360_pipeline_build_pipeline_html($grants); ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('gtc360_pipeline_render_settings')) {
    function gtc360_pipeline_render_settings($user) {
        $users = gtc360_pipeline_get_users();
        ob_start();
        ?>
        <div class="gtc360-pl-section-heading" style="margin-bottom:16px;">Account Settings</div>
        <div id="gtc360PlSettingsMsg"></div>
        <div class="gtc360-pl-settings-grid">

            <!-- Change Password -->
            <div class="gtc360-pl-settings-card">
                <h3>🔑 Change Password</h3>
                <form id="gtc360PlChangePwForm">
                    <div class="gtc360-pl-form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_pw" required autocomplete="current-password">
                    </div>
                    <div class="gtc360-pl-form-group">
                        <label>New Password</label>
                        <input type="password" name="new_pw" required autocomplete="new-password">
                    </div>
                    <div class="gtc360-pl-form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_pw" required autocomplete="new-password">
                    </div>
                    <button type="submit" class="gtc360-pl-btn gtc360-pl-btn-primary gtc360-pl-btn-full">Update Password</button>
                </form>
            </div>

            <!-- Add User -->
            <div class="gtc360-pl-settings-card">
                <h3>➕ Add New User</h3>
                <form id="gtc360PlAddUserForm">
                    <div class="gtc360-pl-form-group">
                        <label>Username</label>
                        <input type="text" name="new_username" required pattern="[a-zA-Z0-9_]{3,50}" title="3-50 alphanumeric/underscore characters">
                    </div>
                    <div class="gtc360-pl-form-group">
                        <label>Password</label>
                        <input type="password" name="new_user_pw" required>
                    </div>
                    <div class="gtc360-pl-form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="new_user_confirm_pw" required>
                    </div>
                    <button type="submit" class="gtc360-pl-btn gtc360-pl-btn-primary gtc360-pl-btn-full">Add User</button>
                </form>
            </div>

            <!-- Current Users -->
            <div class="gtc360-pl-settings-card">
                <h3>👥 Current Users</h3>
                <ul class="gtc360-pl-user-list" id="gtc360PlUserList">
                    <?php foreach (array_keys($users) as $uname): ?>
                    <li id="gtc360PlUserItem-<?php echo esc_attr($uname); ?>">
                        <span><?php echo esc_html($uname); ?> <?php if ($uname === $user): ?><small style="color:var(--pl-grey);">(you)</small><?php endif; ?></span>
                        <?php if ($uname !== $user && count($users) > 1): ?>
                        <button type="button" class="gtc360-pl-btn gtc360-pl-btn-danger gtc360-pl-delete-user-btn"
                                data-username="<?php echo esc_attr($uname); ?>"
                                style="font-size:0.78rem;padding:5px 10px;">Delete</button>
                        <?php else: ?>
                        <span style="font-size:0.78rem;color:var(--pl-grey);">—</span>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        </div>
        <?php
        return ob_get_clean();
    }
}

// ===== PURE CSV EXPORT (INCLUDES ALL 20 CLIENT COLUMNS + METADATA) =====
if (!function_exists('gtc360_pipeline_export_csv')) {
    function gtc360_pipeline_export_csv() {
        $nonce = sanitize_text_field(wp_unslash($_GET['_enonce'] ?? ''));
        if (!gtc360_pipeline_verify_nonce($nonce)) {
            wp_die('Invalid nonce.');
        }
        if (!gtc360_pipeline_check_auth()) {
            wp_die('Unauthorized.');
        }

        $filters = [
            'search'   => sanitize_text_field(wp_unslash($_GET['pl_search'] ?? '')),
            'category' => sanitize_text_field(wp_unslash($_GET['pl_cat'] ?? 'All')),
            'status'   => sanitize_text_field(wp_unslash($_GET['pl_status'] ?? 'All')),
        ];
        $grants = gtc360_pipeline_get_pipeline($filters);

        while (ob_get_level()) {
            ob_end_clean();
        }

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="gtc360-pipeline-' . date('Y-m-d') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'Opportunity Number', 'State/Region', 'Agency', 'TITLE', 'SUMMARY',
            'SPECIAL INSTRUCTIONS', 'Key Links', 'Program Status', 'Recurring (Y/N)',
            'Due Date', 'Contact', 'Expected # of Awards', 'Total Program Funding',
            'Award Ceiling', 'Award Floor', 'Go/No Go', 'Feedback', 'Next Steps',
            'Funding/Relationship History', 'Notes', 'Category', 'Added At', 'Added By',
        ]);
        foreach ($grants as $g) {
            fputcsv($out, [
                $g->opportunity_number,
                $g->state_region,
                $g->agency,
                $g->title,
                $g->summary,
                $g->special_instructions,
                $g->key_links,
                $g->program_status,
                $g->recurring,
                $g->due_date,
                $g->contact,
                $g->expected_awards,
                $g->total_funding,
                $g->award_ceiling,
                $g->award_floor,
                isset($g->go_no_go) ? $g->go_no_go : '',
                isset($g->feedback) ? $g->feedback : '',
                isset($g->next_steps) ? $g->next_steps : '',
                isset($g->funding_relationship_history) ? $g->funding_relationship_history : '',
                isset($g->notes) ? $g->notes : '',
                $g->category,
                $g->added_at,
                $g->added_by,
            ]);
        }
        fclose($out);
        exit;
    }
}

if (!function_exists('gtc360_pipeline_early_csv_export')) {
    function gtc360_pipeline_early_csv_export() {
        if (isset($_GET['pview']) && sanitize_text_field(wp_unslash($_GET['pview'])) === 'export_csv') {
            gtc360_pipeline_export_csv();
            exit;
        }
    }
}
add_action('template_redirect', 'gtc360_pipeline_early_csv_export', 1);

// ===== MAIN SHORTCODE (SPA CONTROLLER) =====
if (!function_exists('gtc360_pipeline_shortcode')) {
    function gtc360_pipeline_shortcode() {
        static $table_installed = false;
        if (!$table_installed) {
            gtc360_pipeline_install_table();
            $table_installed = true;
        }
        gtc360_pipeline_get_users();

        if (isset($_POST['gtc360_pipeline_action'])) {
            $action = sanitize_text_field(wp_unslash($_POST['gtc360_pipeline_action']));
            if ($action === 'login') {
                $username = sanitize_text_field(wp_unslash($_POST['pl_username'] ?? ''));
                $password = wp_unslash($_POST['pl_password'] ?? '');
                if (gtc360_pipeline_login($username, $password)) {
                    $redirect = remove_query_arg('pview');
                    wp_redirect(add_query_arg('pview', 'search', $redirect));
                    exit;
                }
                return '<div class="gtc360-pl-wrap">' . gtc360_pipeline_styles() . gtc360_pipeline_render_login('Invalid username or password.') . '</div>';
            }
            if ($action === 'logout') {
                $nonce_in = sanitize_text_field(wp_unslash($_POST['_pipeline_nonce'] ?? ''));
                if (gtc360_pipeline_verify_nonce($nonce_in)) {
                    gtc360_pipeline_logout();
                }
                wp_redirect(remove_query_arg(['pview', '_enonce']));
                exit;
            }
        }

        $auth_user = gtc360_pipeline_check_auth();
        if (!$auth_user) {
            return '<div class="gtc360-pl-wrap">' . gtc360_pipeline_styles() . gtc360_pipeline_render_login('') . '</div>';
        }

        $view = sanitize_text_field(wp_unslash($_GET['pview'] ?? 'search'));
        if (!in_array($view, ['search', 'dashboard', 'pipeline', 'settings'], true)) {
            $view = 'search';
        }

        $nonce          = gtc360_pipeline_get_nonce();
        $ajax_url       = admin_url('admin-ajax.php');
        $pipeline_count = gtc360_pipeline_get_total_count();

        ob_start();
        ?>
        <div class="gtc360-pl-wrap" id="gtc360PlApp">
            <?php echo gtc360_pipeline_styles(); ?>
            <?php echo gtc360_pipeline_render_nav($view, $auth_user, $pipeline_count); ?>

            <!-- Shared Modal -->
            <div class="gtc360-pl-modal-overlay" id="gtc360PlModal" role="dialog" aria-modal="true">
                <div class="gtc360-pl-modal-box">
                    <button type="button" class="gtc360-pl-modal-close" id="gtc360PlModalClose" title="Close">×</button>
                    <div id="gtc360PlModalContent"></div>
                </div>
            </div>

            <div class="gtc360-pl-main">
                <!-- Panel 1: Search & Add (Default) -->
                <div id="gtc360PlPanel-search" class="gtc360-pl-view-panel<?php echo ($view === 'search') ? ' active' : ''; ?>">
                    <?php echo gtc360_pipeline_render_search($auth_user); ?>
                </div>

                <!-- Panel 2: Dashboard (Horizontal Spreadsheet + Universal Save) -->
                <div id="gtc360PlPanel-dashboard" class="gtc360-pl-view-panel<?php echo ($view === 'dashboard') ? ' active' : ''; ?>">
                    <?php echo gtc360_pipeline_render_dashboard($auth_user); ?>
                </div>

                <!-- Panel 3: Pipeline -->
                <div id="gtc360PlPanel-pipeline" class="gtc360-pl-view-panel<?php echo ($view === 'pipeline') ? ' active' : ''; ?>">
                    <?php echo gtc360_pipeline_render_pipeline($auth_user); ?>
                </div>

                <!-- Panel 4: Settings -->
                <div id="gtc360PlPanel-settings" class="gtc360-pl-view-panel<?php echo ($view === 'settings') ? ' active' : ''; ?>">
                    <?php echo gtc360_pipeline_render_settings($auth_user); ?>
                </div>
            </div>
        </div>

        <script>
        (function() {
            var ajaxUrl = <?php echo json_encode($ajax_url); ?>;
            var nonce   = <?php echo json_encode($nonce); ?>;
            var app     = document.getElementById('gtc360PlApp');
            if (!app) return;

            var pipeOut = document.getElementById('gtc360PlPipelineOutput');
            var dashOut = document.getElementById('gtc360PlDashboardOutput');

            function postAjax(action, params) {
                var fd = new FormData();
                fd.append('action', 'gtc360_pipeline_ajax');
                fd.append('gtc360_pipeline_action', action);
                fd.append('_pipeline_nonce', nonce);
                for (var k in params) {
                    if (Object.prototype.hasOwnProperty.call(params, k)) {
                        fd.append(k, params[k]);
                    }
                }
                return fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function(r) { return r.json(); });
            }

            function updateNavCount(newCount) {
                var badge = document.getElementById('gtc360PlNavCount');
                if (badge && typeof newCount !== 'undefined' && newCount !== null) {
                    badge.textContent = newCount;
                }
            }

            function updateDashSaveBtnCount() {
                var saveAllBtn = document.getElementById('gtc360PlDashSaveAllBtn');
                if (!saveAllBtn) return;
                var dirtyRows = document.querySelectorAll('#gtc360PlDashSheet tbody tr[data-dirty="1"]');
                var count = dirtyRows.length;
                saveAllBtn.textContent = count > 0 ? '💾 Save All Changes (' + count + ')' : '💾 Save All Changes';
            }

            function syncPipelineAndDashboard(data) {
                if (!data) return;
                if (data.pipeline_html && pipeOut) {
                    pipeOut.innerHTML = data.pipeline_html;
                    applySavedPipelineView();
                }
                if (data.dashboard_html && dashOut) {
                    dashOut.innerHTML = data.dashboard_html;
                    updateDashSaveBtnCount();
                }
                if (typeof data.pipeline_count !== 'undefined') {
                    updateNavCount(data.pipeline_count);
                }
            }

            // Track edits in Dashboard spreadsheet for Universal Save
            app.addEventListener('input', function(e) {
                if (e.target && e.target.closest('#gtc360PlDashSheet')) {
                    var tr = e.target.closest('tr[data-row-id]');
                    if (tr) {
                        tr.setAttribute('data-dirty', '1');
                        updateDashSaveBtnCount();
                    }
                }
            });

            // Universal Save All Changes button handler
            var dashSaveAllBtn = document.getElementById('gtc360PlDashSaveAllBtn');
            var dashGlobalSt   = document.getElementById('gtc360PlDashGlobalStatus');
            if (dashSaveAllBtn) {
                dashSaveAllBtn.addEventListener('click', function() {
                    var dirtyRows = document.querySelectorAll('#gtc360PlDashSheet tbody tr[data-dirty="1"]');
                    if (!dirtyRows.length) {
                        if (dashGlobalSt) {
                            dashGlobalSt.style.color = 'var(--pl-grey)';
                            dashGlobalSt.textContent = 'No unsaved changes';
                            setTimeout(function() { dashGlobalSt.textContent = ''; }, 2500);
                        }
                        return;
                    }

                    var payload = [];
                    dirtyRows.forEach(function(tr) {
                        payload.push({
                            id: tr.dataset.rowId,
                            go_no_go: tr.querySelector('.dash-field-gonogo').value,
                            feedback: tr.querySelector('.dash-field-feedback').value,
                            next_steps: tr.querySelector('.dash-field-nextsteps').value,
                            funding_relationship_history: tr.querySelector('.dash-field-history').value,
                            notes: tr.querySelector('.dash-field-notes').value
                        });
                    });

                    dashSaveAllBtn.disabled = true;
                    dashSaveAllBtn.textContent = 'Saving ' + payload.length + ' row(s)…';
                    if (dashGlobalSt) dashGlobalSt.textContent = '';

                    postAjax('save_all_dashboard_rows', { rows_payload: JSON.stringify(payload) })
                        .then(function(res) {
                            dashSaveAllBtn.disabled = false;
                            if (res.success) {
                                dirtyRows.forEach(function(tr) {
                                    tr.setAttribute('data-dirty', '0');
                                });
                                updateDashSaveBtnCount();
                                if (dashGlobalSt) {
                                    dashGlobalSt.style.color = 'var(--pl-green)';
                                    dashGlobalSt.textContent = '✓ ' + ((res.data && res.data.message) ? res.data.message : 'All changes saved');
                                    setTimeout(function() { dashGlobalSt.textContent = ''; }, 4000);
                                }
                            } else {
                                updateDashSaveBtnCount();
                                alert((res.data && res.data.message) ? res.data.message : 'Save failed.');
                            }
                        })
                        .catch(function() {
                            dashSaveAllBtn.disabled = false;
                            updateDashSaveBtnCount();
                            alert('Network error while saving changes.');
                        });
                });
            }

            // 1. INSTANT SPA TAB SWITCHING
            var tabBtns = document.querySelectorAll('#gtc360PlNavTabs .gtc360-pl-nav-tab');
            var panels  = document.querySelectorAll('.gtc360-pl-view-panel');

            function switchTab(targetTab) {
                tabBtns.forEach(function(b) {
                    b.classList.toggle('active', b.dataset.tab === targetTab);
                });
                panels.forEach(function(p) {
                    p.classList.toggle('active', p.id === 'gtc360PlPanel-' + targetTab);
                });
                if (window.history && window.history.replaceState) {
                    var url = new URL(window.location.href);
                    url.searchParams.set('pview', targetTab);
                    window.history.replaceState({}, '', url.toString());
                }
            }

            tabBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    switchTab(btn.dataset.tab);
                });
            });

            // 2. INSTANT MULTI-KEYWORD + STATUS DATABASE SEARCH
            var searchForm = document.getElementById('gtc360PlSearchForm');
            var searchOut  = document.getElementById('gtc360PlSearchOutput');
            var searchBtn  = document.getElementById('gtc360PlSearchBtn');
            if (searchForm) {
                searchForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    var kw  = document.getElementById('gtc360PlSearchInput').value.trim();
                    var src = document.getElementById('gtc360PlSearchSource').value;
                    var st  = document.getElementById('gtc360PlSearchStatus').value;
                    if (!kw) return;
                    searchBtn.disabled = true;
                    searchBtn.textContent = 'Searching…';
                    searchOut.innerHTML = '<div class="gtc360-pl-loader">Searching your database…</div>';

                    postAjax('search_grants', { keyword: kw, source_filter: src, status_filter: st })
                        .then(function(res) {
                            searchBtn.disabled = false;
                            searchBtn.textContent = '🔍 Search';
                            if (res.success && res.data && res.data.html) {
                                searchOut.innerHTML = res.data.html;
                                updateBulkControls();
                            } else {
                                searchOut.innerHTML = '<div class="gtc360-pl-error">Search failed. Please try again.</div>';
                            }
                        })
                        .catch(function() {
                            searchBtn.disabled = false;
                            searchBtn.textContent = '🔍 Search';
                            searchOut.innerHTML = '<div class="gtc360-pl-error">Network error.</div>';
                        });
                });
            }

            // 3. INSTANT AJAX PIPELINE FILTERING & ENRICHMENT
            var filterForm   = document.getElementById('gtc360PlFilterForm');
            var filterBtn    = document.getElementById('gtc360PlFilterBtn');
            var filterCat    = document.getElementById('plFilterCat');
            var filterStatus = document.getElementById('plFilterStatus');
            var enrichBtn    = document.getElementById('gtc360PlEnrichBtn');

            function refreshPipeline() {
                var s  = document.getElementById('plFilterSearch').value.trim();
                var c  = filterCat ? filterCat.value : 'All';
                var st = filterStatus ? filterStatus.value : 'All';

                var expLink = document.getElementById('gtc360PlExportLink');
                if (expLink && expLink.dataset.base) {
                    var u = new URL(expLink.dataset.base, window.location.origin);
                    if (s) u.searchParams.set('pl_search', s);
                    else u.searchParams.delete('pl_search');
                    if (c !== 'All') u.searchParams.set('pl_cat', c);
                    else u.searchParams.delete('pl_cat');
                    if (st !== 'All') u.searchParams.set('pl_status', st);
                    else u.searchParams.delete('pl_status');
                    expLink.href = u.toString();
                }

                if (filterBtn) {
                    filterBtn.disabled = true;
                    filterBtn.textContent = 'Loading…';
                }
                postAjax('filter_pipeline', { pl_search: s, pl_cat: c, pl_status: st })
                    .then(function(res) {
                        if (filterBtn) {
                            filterBtn.disabled = false;
                            filterBtn.textContent = 'Filter';
                        }
                        if (res.success && res.data && res.data.html && pipeOut) {
                            pipeOut.innerHTML = res.data.html;
                            applySavedPipelineView();
                        }
                    })
                    .catch(function() {
                        if (filterBtn) {
                            filterBtn.disabled = false;
                            filterBtn.textContent = 'Filter';
                        }
                    });
            }

            if (filterForm) {
                filterForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    refreshPipeline();
                });
            }
            if (filterCat) {
                filterCat.addEventListener('change', refreshPipeline);
            }
            if (filterStatus) {
                filterStatus.addEventListener('change', refreshPipeline);
            }

            if (enrichBtn) {
                enrichBtn.addEventListener('click', function() {
                    enrichBtn.disabled = true;
                    enrichBtn.textContent = '↻ Fetching Details…';
                    postAjax('enrich_pipeline', {})
                        .then(function(res) {
                            enrichBtn.disabled = false;
                            enrichBtn.textContent = '↻ Refresh Details';
                            if (res.success && res.data) {
                                syncPipelineAndDashboard(res.data);
                            }
                        })
                        .catch(function() {
                            enrichBtn.disabled = false;
                            enrichBtn.textContent = '↻ Refresh Details';
                        });
                });
            }

            function applySavedPipelineView() {
                var saved = localStorage.getItem('gtc360PlPipelineView') || 'grid';
                var pgrid = document.getElementById('gtc360PlPipelineGrid');
                var plist = document.getElementById('gtc360PlPipelineList');
                var ptog  = document.getElementById('gtc360PlPipelineToggle');
                if (pgrid && plist) {
                    pgrid.style.display = (saved === 'list') ? 'none' : '';
                    plist.style.display = (saved === 'list') ? '' : 'none';
                }
                if (ptog) {
                    ptog.querySelectorAll('button').forEach(function(b) {
                        b.classList.toggle('active', b.dataset.view === saved);
                    });
                }
            }
            applySavedPipelineView();

            function updateBulkControls() {
                var scopeSel = document.getElementById('gtc360PlBulkScope');
                var bulkBtn  = document.getElementById('gtc360PlAddAllBtn');
                if (!scopeSel || !bulkBtn) return;

                var unadded = document.querySelectorAll('#gtc360PlSearchResults .gtc360-pl-add-btn:not([disabled])');
                var counts  = { all: 0, open: 0, forecasted: 0, closed: 0 };
                unadded.forEach(function(b) {
                    counts.all++;
                    var sc = b.dataset.statusCat || 'open';
                    if (counts[sc] !== undefined) counts[sc]++;
                });

                if (scopeSel.options[0]) scopeSel.options[0].text = 'Add All (' + counts.all + ')';
                if (scopeSel.options[1]) scopeSel.options[1].text = 'Add Open Only (' + counts.open + ')';
                if (scopeSel.options[2]) scopeSel.options[2].text = 'Add Forecasted Only (' + counts.forecasted + ')';
                if (scopeSel.options[3]) scopeSel.options[3].text = 'Add Closed Only (' + counts.closed + ')';

                var selectedScope = scopeSel.value;
                var targetCount   = counts[selectedScope] || 0;

                if (targetCount > 0) {
                    bulkBtn.disabled = false;
                    bulkBtn.classList.remove('gtc360-pl-btn-grey');
                    bulkBtn.classList.add('gtc360-pl-btn-navy');
                    bulkBtn.textContent = '+ Add to Pipeline (' + targetCount + ')';
                } else {
                    bulkBtn.disabled = true;
                    bulkBtn.classList.remove('gtc360-pl-btn-navy');
                    bulkBtn.classList.add('gtc360-pl-btn-grey');
                    bulkBtn.textContent = (counts.all === 0) ? '✓ All Added' : 'None in Selection (0)';
                }
            }

            app.addEventListener('change', function(e) {
                if (e.target && e.target.id === 'gtc360PlBulkScope') {
                    updateBulkControls();
                }
            });

            // 4. EVENT DELEGATION FOR DYNAMIC BUTTONS
            app.addEventListener('click', function(e) {
                var toggleBtn = e.target.closest('.gtc360-pl-view-toggle button');
                if (toggleBtn) {
                    var wrapper = toggleBtn.parentElement;
                    wrapper.querySelectorAll('button').forEach(function(b) { b.classList.remove('active'); });
                    toggleBtn.classList.add('active');
                    var mode = toggleBtn.dataset.view;

                    if (wrapper.id === 'gtc360PlSearchToggle') {
                        var sg = document.getElementById('gtc360PlSearchResults');
                        var sl = document.getElementById('gtc360PlSearchListView');
                        if (sg) sg.style.display = (mode === 'grid') ? '' : 'none';
                        if (sl) sl.style.display = (mode === 'list') ? '' : 'none';
                    } else if (wrapper.id === 'gtc360PlPipelineToggle') {
                        localStorage.setItem('gtc360PlPipelineView', mode);
                        applySavedPipelineView();
                    }
                    return;
                }

                // CHUNKED BULK ADD (4 items per batch)
                var bulkBtn = e.target.closest('#gtc360PlAddAllBtn');
                if (bulkBtn && !bulkBtn.disabled) {
                    var scopeSel = document.getElementById('gtc360PlBulkScope');
                    var scope    = scopeSel ? scopeSel.value : 'all';
                    var allUnadded = document.querySelectorAll('#gtc360PlSearchResults .gtc360-pl-add-btn:not([disabled])');

                    var targetBtns = [];
                    allUnadded.forEach(function(btn) {
                        var sc = btn.dataset.statusCat || 'open';
                        if (scope === 'all' || sc === scope) {
                            targetBtns.push(btn);
                        }
                    });

                    if (!targetBtns.length) return;

                    var itemsToProcess = [];
                    targetBtns.forEach(function(btn) {
                        try {
                            itemsToProcess.push({
                                key: btn.dataset.sourceKey,
                                payload: JSON.parse(btn.dataset.payload)
                            });
                        } catch (err) {}
                    });

                    var total      = itemsToProcess.length;
                    var chunkSize  = 4;
                    var totalAdded = 0;

                    bulkBtn.disabled = true;
                    if (scopeSel) scopeSel.disabled = true;

                    function processNextChunk(startIndex) {
                        var chunk = itemsToProcess.slice(startIndex, startIndex + chunkSize);
                        if (!chunk.length) return;

                        var isLast = (startIndex + chunkSize >= total);
                        bulkBtn.textContent = 'Adding ' + Math.min(startIndex + chunk.length, total) + ' / ' + total + '…';

                        var payloads = chunk.map(function(c) { return c.payload; });
                        postAjax('add_batch_to_pipeline', {
                            batch_payload: JSON.stringify(payloads),
                            is_last_batch: isLast ? '1' : '0'
                        })
                        .then(function(res) {
                            if (res.success) {
                                totalAdded += (res.data && res.data.added_count) ? res.data.added_count : 0;
                                chunk.forEach(function(c) {
                                    document.querySelectorAll('.gtc360-pl-add-btn[data-source-key="' + c.key + '"]').forEach(function(b) {
                                        b.textContent = '✓ Already Added';
                                        b.disabled = true;
                                        b.classList.remove('gtc360-pl-btn-primary');
                                        b.classList.add('gtc360-pl-btn-grey');
                                    });
                                });
                                if (res.data && typeof res.data.pipeline_count !== 'undefined') {
                                    updateNavCount(res.data.pipeline_count);
                                }
                                if (isLast) {
                                    syncPipelineAndDashboard(res.data);
                                    if (scopeSel) scopeSel.disabled = false;
                                    updateBulkControls();
                                    var fb = document.getElementById('gtc360PlBulkFeedback');
                                    if (fb) {
                                        fb.innerHTML = '<div class="gtc360-pl-success">Successfully added ' + totalAdded + ' item(s) to pipeline &amp; dashboard.</div>';
                                        setTimeout(function() { fb.innerHTML = ''; }, 5000);
                                    }
                                } else {
                                    processNextChunk(startIndex + chunkSize);
                                }
                            } else {
                                if (scopeSel) scopeSel.disabled = false;
                                updateBulkControls();
                                alert((res.data && res.data.message) ? res.data.message : 'Batch add failed.');
                            }
                        })
                        .catch(function() {
                            if (scopeSel) scopeSel.disabled = false;
                            updateBulkControls();
                            alert('Network error during bulk add.');
                        });
                    }

                    processNextChunk(0);
                    return;
                }

                // Add Single Item to Pipeline
                var addBtn = e.target.closest('.gtc360-pl-add-btn');
                if (addBtn && !addBtn.disabled) {
                    var skey    = addBtn.dataset.sourceKey;
                    var payload = addBtn.dataset.payload;
                    addBtn.disabled = true;
                    addBtn.textContent = 'Adding…';
                    postAjax('add_to_pipeline', { item_payload: payload })
                        .then(function(res) {
                            if (res.success) {
                                document.querySelectorAll('.gtc360-pl-add-btn[data-source-key="' + skey + '"]').forEach(function(b) {
                                    b.textContent = '✓ Already Added';
                                    b.disabled = true;
                                    b.classList.remove('gtc360-pl-btn-primary');
                                    b.classList.add('gtc360-pl-btn-grey');
                                });
                                updateBulkControls();
                                syncPipelineAndDashboard(res.data);
                            } else {
                                var errMsg = (res.data && res.data.message) ? res.data.message : 'Error';
                                alert(errMsg);
                                addBtn.textContent = '+ Add to Pipeline';
                                addBtn.disabled = false;
                            }
                        })
                        .catch(function() {
                            addBtn.textContent = '+ Add to Pipeline';
                            addBtn.disabled = false;
                            alert('Network error while adding to pipeline.');
                        });
                    return;
                }

                // Remove from Pipeline
                var remBtn = e.target.closest('.gtc360-pl-remove-btn');
                if (remBtn && !remBtn.disabled) {
                    if (!confirm('Remove this grant from the pipeline?')) return;
                    var pid  = remBtn.dataset.pipelineId;
                    var rkey = remBtn.dataset.sourceKey;
                    remBtn.disabled = true;
                    remBtn.textContent = '…';
                    postAjax('remove_from_pipeline', { pipeline_id: pid })
                        .then(function(res) {
                            if (res.success) {
                                var card    = document.getElementById('gtc360PlCard-' + pid);
                                var row     = document.getElementById('gtc360PlRow-' + pid);
                                var dashRow = document.getElementById('gtc360DashRow-' + pid);
                                if (card) card.remove();
                                if (row) row.remove();
                                if (dashRow) dashRow.remove();

                                updateDashSaveBtnCount();
                                if (res.data && typeof res.data.pipeline_count !== 'undefined') {
                                    updateNavCount(res.data.pipeline_count);
                                }

                                if (rkey) {
                                    document.querySelectorAll('.gtc360-pl-add-btn[data-source-key="' + rkey + '"]').forEach(function(b) {
                                        b.disabled = false;
                                        b.classList.remove('gtc360-pl-btn-grey');
                                        b.classList.add('gtc360-pl-btn-primary');
                                        b.textContent = b.classList.contains('gtc360-pl-btn-full') ? '+ Add to Pipeline' : '+ Add';
                                    });
                                    updateBulkControls();
                                }
                            } else {
                                remBtn.disabled = false;
                                remBtn.textContent = 'Remove';
                                alert((res.data && res.data.message) ? res.data.message : 'Error removing.');
                            }
                        })
                        .catch(function() {
                            remBtn.disabled = false;
                            remBtn.textContent = 'Remove';
                        });
                    return;
                }

                // View Details Modal
                var detBtn = e.target.closest('.gtc360-pl-details-btn');
                if (detBtn) {
                    openDetailsModal(detBtn);
                    return;
                }
            });

            // Modal Logic
            var modal = document.getElementById('gtc360PlModal');
            var modalContent = document.getElementById('gtc360PlModalContent');
            var modalClose = document.getElementById('gtc360PlModalClose');

            function esc(str) {
                var d = document.createElement('div');
                d.textContent = str || '';
                return d.innerHTML;
            }

            function formatContactHtml(rawContact) {
                var parts = rawContact.split('|').map(function(p) { return p.trim(); }).filter(Boolean);
                var out = '<div class="gtc360-pl-contact-box">';
                parts.forEach(function(part) {
                    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(part)) {
                        out += '<div>📧 <a href="mailto:' + esc(part) + '">' + esc(part) + '</a></div>';
                    } else if (/^[\d\-\(\)\s\+\.]{7,20}$/.test(part)) {
                        out += '<div>📞 <a href="tel:' + esc(part.replace(/[^\d+]/g, '')) + '">' + esc(part) + '</a></div>';
                    } else {
                        var linked = esc(part).replace(/([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/g, '<a href="mailto:$1">$1</a>');
                        out += '<div>👤 ' + linked + '</div>';
                    }
                });
                out += '</div>';
                return out;
            }

            function formatLinksHtml(rawLinks) {
                var lines = rawLinks.split(/\r?\n/).map(function(l) { return l.trim(); }).filter(Boolean);
                var out = '<div class="gtc360-pl-links-list">';
                lines.forEach(function(line) {
                    if (/^https?:\/\//i.test(line)) {
                        out += '<a href="' + esc(line) + '" target="_blank" rel="noopener noreferrer">🔗 ' + esc(line) + ' ↗</a>';
                    } else {
                        out += '<div class="gtc360-pl-modal-text">' + esc(line) + '</div>';
                    }
                });
                out += '</div>';
                return out;
            }

            function openDetailsModal(btn) {
                var t            = JSON.parse(btn.dataset.title || '""');
                var summary      = JSON.parse(btn.dataset.summary || '""');
                var instructions = JSON.parse(btn.dataset.instructions || '""');
                var contact      = JSON.parse(btn.dataset.contact || '""');
                var links        = JSON.parse(btn.dataset.links || '""');
                var agency       = btn.dataset.agency || '';
                var oppnum       = btn.dataset.oppnum || '';
                var state        = btn.dataset.state || '';
                var status       = btn.dataset.status || '';
                var due          = btn.dataset.due || '';
                var ceiling      = btn.dataset.ceiling || '';
                var floor        = btn.dataset.floor || '';
                var awards       = btn.dataset.awards || '';
                var funding      = btn.dataset.funding || '';
                var recurring    = btn.dataset.recurring || '';
                var category     = btn.dataset.category || '';
                var added        = btn.dataset.added || '';
                var addedby      = btn.dataset.addedby || '';

                var html = '<div class="gtc360-pl-modal-title">' + esc(t) + '</div>';
                html += '<hr class="gtc360-pl-modal-divider">';
                html += '<div class="gtc360-pl-modal-grid">';
                html += '<div><div class="gtc360-pl-modal-label">Opportunity Number</div><div class="gtc360-pl-modal-value">' + (oppnum ? esc(oppnum) : '—') + '</div></div>';
                html += '<div><div class="gtc360-pl-modal-label">Agency</div><div class="gtc360-pl-modal-value">' + (agency ? esc(agency) : '—') + '</div></div>';
                html += '<div><div class="gtc360-pl-modal-label">State / Region</div><div class="gtc360-pl-modal-value">' + (state ? esc(state) : '—') + '</div></div>';
                html += '<div><div class="gtc360-pl-modal-label">Program Status</div><div class="gtc360-pl-modal-value">' + (status ? esc(status) : '—') + '</div></div>';
                html += '<div><div class="gtc360-pl-modal-label">Due Date</div><div class="gtc360-pl-modal-value">' + (due ? esc(due) : '—') + '</div></div>';
                html += '<div><div class="gtc360-pl-modal-label">Recurring</div><div class="gtc360-pl-modal-value">' + (recurring ? esc(recurring) : 'No') + '</div></div>';
                html += '</div>';

                html += '<hr class="gtc360-pl-modal-divider">';
                html += '<div class="gtc360-pl-modal-section-title">Funding &amp; Award Details</div>';
                html += '<div class="gtc360-pl-modal-grid">';
                html += '<div><div class="gtc360-pl-modal-label">Total Program Funding</div><div class="gtc360-pl-modal-value">' + (funding ? esc(funding) : '—') + '</div></div>';
                html += '<div><div class="gtc360-pl-modal-label">Expected # of Awards</div><div class="gtc360-pl-modal-value">' + (awards ? esc(awards) : '—') + '</div></div>';
                html += '<div><div class="gtc360-pl-modal-label">Award Ceiling / Amount</div><div class="gtc360-pl-modal-value">' + (ceiling ? esc(ceiling) : '—') + '</div></div>';
                html += '<div><div class="gtc360-pl-modal-label">Award Floor</div><div class="gtc360-pl-modal-value">' + (floor ? esc(floor) : '—') + '</div></div>';
                html += '</div>';

                if (contact) {
                    html += '<hr class="gtc360-pl-modal-divider">';
                    html += '<div class="gtc360-pl-modal-section-title">Contact Information</div>';
                    html += formatContactHtml(contact);
                }

                if (links) {
                    html += '<hr class="gtc360-pl-modal-divider">';
                    html += '<div class="gtc360-pl-modal-section-title">Key Links</div>';
                    html += formatLinksHtml(links);
                }

                if (summary) {
                    html += '<hr class="gtc360-pl-modal-divider">';
                    html += '<div class="gtc360-pl-modal-section-title">Summary</div>';
                    html += '<div class="gtc360-pl-modal-text">' + esc(summary) + '</div>';
                }

                if (instructions) {
                    html += '<hr class="gtc360-pl-modal-divider">';
                    html += '<div class="gtc360-pl-modal-section-title">Special Instructions / Eligibility</div>';
                    html += '<div class="gtc360-pl-modal-text">' + esc(instructions) + '</div>';
                }

                html += '<hr class="gtc360-pl-modal-divider">';
                html += '<div style="display:flex;gap:20px;flex-wrap:wrap;font-size:0.82rem;color:var(--pl-grey);">';
                if (category) html += '<span>Category: <strong>' + esc(category) + '</strong></span>';
                if (added) html += '<span>Added: <strong>' + esc(added) + '</strong></span>';
                if (addedby) html += '<span>Added By: <strong>' + esc(addedby) + '</strong></span>';
                html += '</div>';

                modalContent.innerHTML = html;
                modal.classList.add('open');
                document.body.style.overflow = 'hidden';
            }

            function closeModal() {
                modal.classList.remove('open');
                document.body.style.overflow = '';
            }
            if (modalClose) modalClose.addEventListener('click', closeModal);
            if (modal) modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
            document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });

            // 5. SETTINGS FORMS
            var msgBox = document.getElementById('gtc360PlSettingsMsg');
            function showMsg(msg, ok) {
                if (!msgBox) return;
                msgBox.innerHTML = '<div class="' + (ok ? 'gtc360-pl-success' : 'gtc360-pl-error') + '">' + esc(msg) + '</div>';
                setTimeout(function() { msgBox.innerHTML = ''; }, 4000);
            }

            var cpForm = document.getElementById('gtc360PlChangePwForm');
            if (cpForm) {
                cpForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    var fd = new FormData(cpForm);
                    var cp = fd.get('current_pw'), np = fd.get('new_pw'), cc = fd.get('confirm_pw');
                    if (np !== cc) { showMsg('New passwords do not match.', false); return; }
                    postAjax('change_password', { current_password: cp, new_password: np, confirm_password: cc })
                        .then(function(res) {
                            showMsg((res.data && res.data.message) || 'Updated', res.success);
                            if (res.success) cpForm.reset();
                        });
                });
            }

            var auForm = document.getElementById('gtc360PlAddUserForm');
            if (auForm) {
                auForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    var fd = new FormData(auForm);
                    var un = fd.get('new_username'), pw = fd.get('new_user_pw'), cp = fd.get('new_user_confirm_pw');
                    if (pw !== cp) { showMsg('Passwords do not match.', false); return; }
                    postAjax('add_user', { new_username: un, new_user_password: pw })
                        .then(function(res) {
                            showMsg((res.data && res.data.message) || 'Added', res.success);
                            if (res.success) {
                                auForm.reset();
                                var list = document.getElementById('gtc360PlUserList');
                                if (list) {
                                    var li = document.createElement('li');
                                    li.id = 'gtc360PlUserItem-' + un;
                                    li.innerHTML = '<span>' + esc(un) + '</span><button type="button" class="gtc360-pl-btn gtc360-pl-btn-danger gtc360-pl-delete-user-btn" data-username="' + esc(un) + '" style="font-size:0.78rem;padding:5px 10px;">Delete</button>';
                                    list.appendChild(li);
                                }
                            }
                        });
                });
            }

            app.addEventListener('click', function(e) {
                var delBtn = e.target.closest('.gtc360-pl-delete-user-btn');
                if (delBtn) {
                    var un = delBtn.dataset.username;
                    if (!confirm('Delete user "' + un + '"?')) return;
                    postAjax('delete_user', { del_username: un })
                        .then(function(res) {
                            showMsg((res.data && res.data.message) || 'Deleted', res.success);
                            if (res.success) {
                                var li = document.getElementById('gtc360PlUserItem-' + un);
                                if (li) li.remove();
                            }
                        });
                }
            });
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}

// ===== WP AJAX HANDLER =====
if (!function_exists('gtc360_pipeline_ajax_handler')) {
    function gtc360_pipeline_ajax_handler() {
        $auth_user = gtc360_pipeline_check_auth();
        if (!$auth_user) {
            wp_send_json_error(['message' => 'Not authenticated.']);
        }
        $nonce_in = sanitize_text_field(wp_unslash($_POST['_pipeline_nonce'] ?? ''));
        if (!gtc360_pipeline_verify_nonce($nonce_in)) {
            wp_send_json_error(['message' => 'Invalid session token. Please refresh the page.']);
        }

        $action = sanitize_text_field(wp_unslash($_POST['gtc360_pipeline_action'] ?? ''));

        if ($action === 'search_grants') {
            global $wpdb;
            $kw  = sanitize_text_field(wp_unslash($_POST['keyword'] ?? ''));
            $src = sanitize_text_field(wp_unslash($_POST['source_filter'] ?? 'all'));
            $st  = sanitize_text_field(wp_unslash($_POST['status_filter'] ?? 'all'));
            $results = $kw !== '' ? gtc360_pipeline_search_grants($kw, $src, $st) : [];
            $pipeline_table = $wpdb->prefix . 'gtc360_pipeline';
            $rows_in_pl = $wpdb->get_col("SELECT source_id FROM `{$pipeline_table}`");
            $added_keys = $rows_in_pl ? array_map('strval', $rows_in_pl) : [];
            $html = gtc360_pipeline_build_search_html($kw, $results, $added_keys);
            wp_send_json_success(['html' => $html]);
        }

        if ($action === 'filter_pipeline') {
            $filters = [
                'search'   => sanitize_text_field(wp_unslash($_POST['pl_search'] ?? '')),
                'category' => sanitize_text_field(wp_unslash($_POST['pl_cat'] ?? 'All')),
                'status'   => sanitize_text_field(wp_unslash($_POST['pl_status'] ?? 'All')),
            ];
            $grants = gtc360_pipeline_get_pipeline($filters);
            $html = gtc360_pipeline_build_pipeline_html($grants);
            wp_send_json_success(['html' => $html]);
        }

        if ($action === 'save_all_dashboard_rows') {
            $raw_rows = wp_unslash($_POST['rows_payload'] ?? '');
            $rows     = json_decode($raw_rows, true);
            if (!is_array($rows) || empty($rows)) {
                wp_send_json_error(['message' => 'No rows received to save.']);
            }
            $saved_count = 0;
            foreach ($rows as $row) {
                $rid = (int) ($row['id'] ?? 0);
                if ($rid > 0) {
                    $res = gtc360_pipeline_save_dashboard_row($rid, $row);
                    if (!empty($res['success'])) {
                        $saved_count++;
                    }
                }
            }
            wp_send_json_success([
                'saved_count' => $saved_count,
                'message'     => "Saved changes for {$saved_count} opportunity(ies).",
            ]);
        }

        if ($action === 'enrich_pipeline') {
            gtc360_pipeline_enrich_existing_rows();
            $grants = gtc360_pipeline_get_pipeline();
            wp_send_json_success([
                'pipeline_html'  => gtc360_pipeline_build_pipeline_html($grants),
                'dashboard_html' => gtc360_pipeline_build_dashboard_html($grants),
                'pipeline_count' => count($grants),
            ]);
        }

        if ($action === 'add_to_pipeline') {
            $raw_payload = wp_unslash($_POST['item_payload'] ?? '');
            $payload = json_decode($raw_payload, true);
            if (!is_array($payload) || empty($payload['source_key'])) {
                wp_send_json_error(['message' => 'Invalid item data.']);
            }
            gtc360_pipeline_install_table();
            $result = gtc360_pipeline_add_item($payload, $auth_user, true);
            if ($result['success']) {
                $grants = gtc360_pipeline_get_pipeline();
                $result['pipeline_html']  = gtc360_pipeline_build_pipeline_html($grants);
                $result['dashboard_html'] = gtc360_pipeline_build_dashboard_html($grants);
                $result['pipeline_count'] = count($grants);
                wp_send_json_success($result);
            } else {
                wp_send_json_error($result);
            }
        }

        if ($action === 'add_batch_to_pipeline') {
            $raw_batch = wp_unslash($_POST['batch_payload'] ?? '');
            $is_last   = ($_POST['is_last_batch'] ?? '0') === '1';
            $items     = json_decode($raw_batch, true);
            if (!is_array($items) || empty($items)) {
                wp_send_json_error(['message' => 'No valid items in batch.']);
            }

            gtc360_pipeline_install_table();
            $added_count = 0;
            foreach ($items as $item) {
                if (is_array($item) && !empty($item['source_key'])) {
                    $res = gtc360_pipeline_add_item($item, $auth_user, true);
                    if (!empty($res['success'])) {
                        $added_count++;
                    }
                }
            }

            $response_data = [
                'added_count'    => $added_count,
                'pipeline_count' => gtc360_pipeline_get_total_count(),
            ];
            if ($is_last) {
                $grants = gtc360_pipeline_get_pipeline();
                $response_data['pipeline_html']  = gtc360_pipeline_build_pipeline_html($grants);
                $response_data['dashboard_html'] = gtc360_pipeline_build_dashboard_html($grants);
            }
            wp_send_json_success($response_data);
        }

        if ($action === 'remove_from_pipeline') {
            $pipeline_id = (int) ($_POST['pipeline_id'] ?? 0);
            if (!$pipeline_id) wp_send_json_error(['message' => 'Invalid ID.']);
            $result = gtc360_pipeline_remove_from_pipeline($pipeline_id);
            if ($result['success']) {
                $result['pipeline_count'] = gtc360_pipeline_get_total_count();
                wp_send_json_success($result);
            } else {
                wp_send_json_error($result);
            }
        }

        if ($action === 'change_password') {
            $current = wp_unslash($_POST['current_password'] ?? '');
            $newpass = wp_unslash($_POST['new_password'] ?? '');
            $confirm = wp_unslash($_POST['confirm_password'] ?? '');
            if (empty($current) || empty($newpass) || empty($confirm)) {
                wp_send_json_error(['message' => 'All fields are required.']);
            }
            if ($newpass !== $confirm) {
                wp_send_json_error(['message' => 'New passwords do not match.']);
            }
            if (strlen($newpass) < 6) {
                wp_send_json_error(['message' => 'Password must be at least 6 characters.']);
            }
            $users = gtc360_pipeline_get_users();
            if (!isset($users[$auth_user]) || !password_verify($current, $users[$auth_user])) {
                wp_send_json_error(['message' => 'Current password is incorrect.']);
            }
            $users[$auth_user] = password_hash($newpass, PASSWORD_DEFAULT);
            update_option('gtc360_pipeline_users', $users);
            wp_send_json_success(['message' => 'Password changed successfully.']);
        }

        if ($action === 'add_user') {
            $username = sanitize_text_field(wp_unslash($_POST['new_username'] ?? ''));
            $newpass  = wp_unslash($_POST['new_user_password'] ?? '');
            $result = gtc360_pipeline_add_user($username, $newpass);
            $result['success'] ? wp_send_json_success($result) : wp_send_json_error($result);
        }

        if ($action === 'delete_user') {
            $username = sanitize_text_field(wp_unslash($_POST['del_username'] ?? ''));
            $result = gtc360_pipeline_delete_user($username, $auth_user);
            $result['success'] ? wp_send_json_success($result) : wp_send_json_error($result);
        }

        wp_send_json_error(['message' => 'Unknown action.']);
    }
}
add_action('wp_ajax_gtc360_pipeline_ajax', 'gtc360_pipeline_ajax_handler');
add_action('wp_ajax_nopriv_gtc360_pipeline_ajax', 'gtc360_pipeline_ajax_handler');

add_shortcode('gtc360_pipeline', 'gtc360_pipeline_shortcode');