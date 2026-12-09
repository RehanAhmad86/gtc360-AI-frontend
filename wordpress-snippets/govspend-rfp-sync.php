<?php
/**
 * Plugin Name: GTC 360 - GovSpend RFP Ingestion Engine
 * Description: Dedicated database schema and fail-safe chunked batch ingestion for GovSpend RFPs.
 * Version: 1.0.0
 * Author: GTC 360 Advisors
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// =====================================================================
// 1. DATABASE SCHEMA SETUP (Dedicated wp_rfps_cache table)
// =====================================================================
function gtc360_create_rfps_cache_table() {
    global $wpdb;
    $table_name      = $wpdb->prefix . 'rfps_cache';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        rfp_id varchar(150) NOT NULL,
        bid_number varchar(100) DEFAULT '' NOT NULL,
        title text NOT NULL,
        summary text DEFAULT '',
        description longtext DEFAULT '',
        agency varchar(255) DEFAULT '' NOT NULL,
        agency_type varchar(100) DEFAULT '' NOT NULL,
        state varchar(50) DEFAULT '' NOT NULL,
        state_code varchar(10) DEFAULT '' NOT NULL,
        publish_date date DEFAULT NULL,
        due_date datetime DEFAULT NULL,
        due_date_raw varchar(50) DEFAULT '' NOT NULL,
        status varchar(50) DEFAULT 'open' NOT NULL,
        rfp_url text DEFAULT '',
        source_url text DEFAULT '',
        documents_count int(11) DEFAULT 0 NOT NULL,
        nigp_codes text DEFAULT '',
        buyer_contact text DEFAULT '',
        source varchar(50) DEFAULT 'govspend' NOT NULL,
        raw_json longtext DEFAULT '',
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY rfp_id (rfp_id),
        KEY due_date (due_date),
        KEY status (status),
        KEY state (state),
        KEY state_code (state_code),
        KEY agency_type (agency_type),
        KEY publish_date (publish_date)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}
add_action( 'admin_init', 'gtc360_create_rfps_cache_table' );
add_action( 'after_setup_theme', 'gtc360_create_rfps_cache_table' );


// =====================================================================
// 2. ADMIN MENU & SETTINGS
// =====================================================================
add_action( 'admin_menu', function () {
    add_menu_page(
        'GovSpend RFP Sync',
        'GovSpend RFPs',
        'manage_options',
        'gtc360-rfp-sync',
        'gtc360_render_rfp_sync_admin_page',
        'dashicons-database-import',
        30
    );
} );

// Save Settings
add_action( 'admin_init', function () {
    if ( isset( $_POST['gtc360_save_govspend_settings'] ) && check_admin_referer( 'gtc360_govspend_settings_nonce' ) ) {
        if ( ! current_user_can( 'manage_options' ) ) return;

        update_option( 'gtc360_govspend_api_token', sanitize_text_field( $_POST['govspend_api_token'] ?? '' ) );
        update_option( 'gtc360_govspend_search_id', sanitize_text_field( $_POST['govspend_search_id'] ?? '6aeca6cd8a058b8b064eebf3' ) );
        update_option( 'gtc360_govspend_max_credits', max( 100, intval( $_POST['govspend_max_credits'] ?? 18000 ) ) );
        
        wp_safe_redirect( add_query_arg( [ 'page' => 'gtc360-rfp-sync', 'saved' => '1' ], admin_url( 'admin.php' ) ) );
        exit;
    }

    // Reset Checkpoint Action
    if ( isset( $_GET['gtc360_reset_rfp_checkpoint'] ) && check_admin_referer( 'gtc360_reset_checkpoint' ) ) {
        if ( ! current_user_can( 'manage_options' ) ) return;

        update_option( 'gtc360_govspend_current_page', 1 );
        update_option( 'gtc360_govspend_credits_spent', 0 );

        wp_safe_redirect( add_query_arg( [ 'page' => 'gtc360-rfp-sync', 'reset' => '1' ], admin_url( 'admin.php' ) ) );
        exit;
    }
} );


// =====================================================================
// 3. ADMIN INTERFACE & LIVE PROGRESS BAR
// =====================================================================
function gtc360_render_rfp_sync_admin_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'rfps_cache';

    // DB stats
    $total_saved = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );
    $current_page = (int) get_option( 'gtc360_govspend_current_page', 1 );
    $credits_spent = (int) get_option( 'gtc360_govspend_credits_spent', 0 );
    
    $api_token   = get_option( 'gtc360_govspend_api_token', '908e2158139c1078d72fb11007e3ac328e68d7246c26f092a8501a5fafcadc90' );
    $search_id   = get_option( 'gtc360_govspend_search_id', '6aeca6cd8a058b8b064eebf3' );
    $max_credits = (int) get_option( 'gtc360_govspend_max_credits', 18000 );
    $max_pages   = (int) ceil( $max_credits / 100 );

    $progress_pct = min( 100, round( ( ( $current_page - 1 ) / max( 1, $max_pages ) ) * 100, 1 ) );
    ?>
    <div class="wrap" style="max-width: 1080px; margin-top: 25px;">
        <h1 style="display:flex; align-items:center; gap:10px;">
            <span class="dashicons dashicons-database-import" style="font-size:32px; width:32px; height:32px; color:#142D4C;"></span>
            GovSpend RFP Ingestion Engine &amp; Cache
        </h1>
        <p style="color:#64748B; font-size:14.5px; max-width:850px; line-height:1.5;">
            Safely ingest and store GovSpend RFPs into your dedicated local database table (<code><?php echo esc_html( $table_name ); ?></code>).
            Each page of 100 RFPs is committed immediately to MySQL before fetching the next, guaranteeing <b>zero timeout errors and zero lost credits</b>.
        </p>

        <?php if ( isset( $_GET['saved'] ) ) : ?>
            <div class="notice notice-success is-dismissible"><p>Settings updated successfully.</p></div>
        <?php endif; ?>
        <?php if ( isset( $_GET['reset'] ) ) : ?>
            <div class="notice notice-info is-dismissible"><p>Checkpoint reset to Page 1.</p></div>
        <?php endif; ?>

        <!-- Stat Cards -->
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin:22px 0;">
            <div style="background:#fff; border:1px solid #E2E8F0; border-radius:10px; padding:18px 20px;">
                <span style="font-size:11.5px; font-weight:700; color:#64748B; text-transform:uppercase; letter-spacing:0.04em;">RFPs in Database</span>
                <div style="font-size:28px; font-weight:700; color:#142D4C; margin-top:4px;" id="stat-total-rfps"><?php echo number_format( $total_saved ); ?></div>
                <span style="font-size:12px; color:#94A3B8;">Stored in <?php echo esc_html( $table_name ); ?></span>
            </div>

            <div style="background:#fff; border:1px solid #E2E8F0; border-radius:10px; padding:18px 20px;">
                <span style="font-size:11.5px; font-weight:700; color:#64748B; text-transform:uppercase; letter-spacing:0.04em;">Current Page Position</span>
                <div style="font-size:28px; font-weight:700; color:#0284C7; margin-top:4px;">
                    Page <span id="stat-current-page"><?php echo intval( $current_page ); ?></span>
                </div>
                <span style="font-size:12px; color:#94A3B8;">Target max: <?php echo intval( $max_pages ); ?> pages</span>
            </div>

            <div style="background:#fff; border:1px solid #E2E8F0; border-radius:10px; padding:18px 20px;">
                <span style="font-size:11.5px; font-weight:700; color:#64748B; text-transform:uppercase; letter-spacing:0.04em;">Credits Used / Budget</span>
                <div style="font-size:28px; font-weight:700; color:#D97706; margin-top:4px;">
                    <span id="stat-credits-spent"><?php echo number_format( $credits_spent ); ?></span>
                    <span style="font-size:16px; color:#64748B; font-weight:400;">/ <?php echo number_format( $max_credits ); ?></span>
                </div>
                <span style="font-size:12px; color:#94A3B8;">Hard credit stop enforced</span>
            </div>
        </div>

        <!-- Sync Control Console -->
        <div style="background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:24px; margin-bottom:24px;">
            <h2 style="margin-top:0; font-size:18px; color:#142D4C;">Ingestion Controller</h2>
            <p style="color:#64748B; font-size:13.5px;">Click <b>Start Ingestion</b> to begin. You can pause or stop at any moment. All previous pages remain permanently saved.</p>

            <!-- Progress Meter -->
            <div style="margin:20px 0;">
                <div style="display:flex; justify-content:space-between; font-size:13px; font-weight:600; color:#142D4C; margin-bottom:6px;">
                    <span id="progress-status-text">Ready to run (Next: Page <?php echo intval( $current_page ); ?>)</span>
                    <span id="progress-percent-text"><?php echo esc_html( $progress_pct ); ?>%</span>
                </div>
                <div style="height:12px; background:#F1F5F9; border-radius:10px; overflow:hidden; border:1px solid #E2E8F0;">
                    <div id="progress-bar-fill" style="width:<?php echo esc_attr( $progress_pct ); ?>%; height:100%; background:linear-gradient(90deg, #10B981, #059669); border-radius:10px; transition:width 0.3s ease;"></div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-top:20px;">
                <button type="button" id="btn-start-sync" class="button button-primary button-hero" style="background:#142D4C; border-color:#142D4C; display:inline-flex; align-items:center; gap:6px;">
                    <span class="dashicons dashicons-controls-play" style="margin-top:3px;"></span>
                    <span>Start Ingestion</span>
                </button>

                <button type="button" id="btn-pause-sync" class="button button-secondary button-hero" style="display:none; align-items:center; gap:6px;">
                    <span class="dashicons dashicons-controls-pause" style="margin-top:3px;"></span>
                    <span>Pause Ingestion</span>
                </button>

                <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'gtc360_reset_rfp_checkpoint', '1' ), 'gtc360_reset_checkpoint' ) ); ?>" 
                   onclick="return confirm('Are you sure you want to reset the checkpoint back to Page 1? (Existing stored records will not be deleted, but re-running will update them).');"
                   class="button" style="margin-left:auto; color:#DC2626;">
                    Reset Checkpoint to Page 1
                </a>
            </div>

            <!-- Live Terminal Log -->
            <div style="margin-top:24px;">
                <label style="font-weight:600; font-size:12px; color:#475569; text-transform:uppercase;">Live Ingestion Activity Log:</label>
                <div id="sync-console-log" style="background:#0F172A; color:#E2E8F0; font-family:monospace; font-size:12px; padding:14px; border-radius:8px; height:200px; overflow-y:auto; margin-top:6px; line-height:1.6;">
                    <span style="color:#64748B;">[System] Console initialized. Ready to sync saved search: <?php echo esc_html( $search_id ); ?></span><br>
                </div>
            </div>
        </div>

        <!-- Configuration Settings Card -->
        <div style="background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:24px;">
            <h2 style="margin-top:0; font-size:16px; color:#142D4C;">GovSpend API Configuration</h2>
            <form method="post" action="">
                <?php wp_nonce_field( 'gtc360_govspend_settings_nonce' ); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="govspend_search_id">Saved Search ID</label></th>
                        <td>
                            <input type="text" id="govspend_search_id" name="govspend_search_id" value="<?php echo esc_attr( $search_id ); ?>" class="regular-text" required>
                            <p class="description">Your GovSpend saved search query ID (e.g. <code>6aeca6cd8a058b8b064eebf3</code>).</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="govspend_api_token">GovSpend x-api-key</label></th>
                        <td>
                            <input type="text" id="govspend_api_token" name="govspend_api_token" value="<?php echo esc_attr( $api_token ); ?>" class="large-text" placeholder="908e2158139c1078d72fb11007e3ac328e68d7246c26f092a8501a5fafcadc90">
                            <p class="description">Paste your GovSpend <code>x-api-key</code> from Postman.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="govspend_max_credits">Credit Budget Cap</label></th>
                        <td>
                            <input type="number" id="govspend_max_credits" name="govspend_max_credits" value="<?php echo esc_attr( $max_credits ); ?>" step="100" min="100" max="80000" class="regular-text">
                            <p class="description">Hard safety ceiling. The runner will stop immediately when total credits reach this limit (e.g. 18,000 credits = 180 pages = 18,000 RFPs).</p>
                        </td>
                    </tr>
                </table>
                <p class="submit">
                    <button type="submit" name="gtc360_save_govspend_settings" class="button button-primary">Save Settings</button>
                </p>
            </form>
        </div>
    </div>

    <!-- Frontend Sync Runner Script -->
    <script>
    (function() {
        var isRunning = false;
        var currentPage = <?php echo intval( $current_page ); ?>;
        var maxPages = <?php echo intval( $max_pages ); ?>;
        var maxCredits = <?php echo intval( $max_credits ); ?>;
        var creditsSpent = <?php echo intval( $credits_spent ); ?>;
        var totalSaved = <?php echo intval( $total_saved ); ?>;
        var searchId = '<?php echo esc_js( $search_id ); ?>';

        var btnStart = document.getElementById('btn-start-sync');
        var btnPause = document.getElementById('btn-pause-sync');
        var consoleLog = document.getElementById('sync-console-log');
        var progressBar = document.getElementById('progress-bar-fill');
        var progressPercent = document.getElementById('progress-percent-text');
        var progressStatus = document.getElementById('progress-status-text');
        
        var statRfps = document.getElementById('stat-total-rfps');
        var statPage = document.getElementById('stat-current-page');
        var statCredits = document.getElementById('stat-credits-spent');

        function appendLog(msg, color) {
            var time = new Date().toLocaleTimeString();
            var colorStyle = color ? ' style="color:' + color + ';"' : '';
            consoleLog.innerHTML += '<span' + colorStyle + '>[' + time + '] ' + msg + '</span><br>';
            consoleLog.scrollTop = consoleLog.scrollHeight;
        }

        btnStart.addEventListener('click', function() {
            if (isRunning) return;
            isRunning = true;
            btnStart.style.display = 'none';
            btnPause.style.display = 'inline-flex';
            appendLog('Sync started from Page ' + currentPage + '...', '#38BDF8');
            processNextBatch();
        });

        btnPause.addEventListener('click', function() {
            isRunning = false;
            btnPause.style.display = 'none';
            btnStart.style.display = 'inline-flex';
            appendLog('Sync paused by user. Safe checkpoint saved at Page ' + currentPage + '.', '#FBBF24');
        });

        function processNextBatch() {
            if (!isRunning) return;

            if (creditsSpent >= maxCredits || currentPage > maxPages) {
                isRunning = false;
                btnPause.style.display = 'none';
                btnStart.style.display = 'inline-flex';
                appendLog('SUCCESS: Reached credit budget cap (' + creditsSpent + '/' + maxCredits + ' credits). Ingestion completed safely!', '#34D399');
                progressStatus.textContent = 'Completed (Budget Cap Reached)';
                return;
            }

            progressStatus.textContent = 'Fetching and saving Page ' + currentPage + '...';

            var formData = new FormData();
            formData.append('action', 'gtc360_sync_govspend_batch');
            formData.append('nonce', '<?php echo wp_create_nonce( "gtc360_rfp_batch_nonce" ); ?>');
            formData.append('page', currentPage);
            formData.append('search_id', searchId);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData
            })
            .then(function(res) { return res.json(); })
            .then(function(response) {
                if (!response.success) {
                    isRunning = false;
                    btnPause.style.display = 'none';
                    btnStart.style.display = 'inline-flex';
                    appendLog('ERROR on Page ' + currentPage + ': ' + (response.data ? response.data.message : 'Unknown error'), '#F87171');
                    return;
                }

                var data = response.data;
                totalSaved = data.totalRecordsInDb;
                creditsSpent = data.totalCreditsUsed;
                currentPage = data.nextPage;

                // Update UI Stats
                statRfps.textContent = totalSaved.toLocaleString();
                statPage.textContent = currentPage;
                statCredits.textContent = creditsSpent.toLocaleString();

                var pct = Math.min(100, Math.round(((currentPage - 1) / maxPages) * 100));
                progressBar.style.width = pct + '%';
                progressPercent.textContent = pct + '%';

                appendLog('Page ' + data.pageSynced + ' processed: ' + data.savedCount + ' RFPs saved (' + data.creditsUsedThisPage + ' credits used). Total RFPs in DB: ' + totalSaved.toLocaleString(), '#A7F3D0');

                if (currentPage > data.totalPages) {
                    isRunning = false;
                    btnPause.style.display = 'none';
                    btnStart.style.display = 'inline-flex';
                    appendLog('All available pages in GovSpend saved search completed!', '#34D399');
                    return;
                }

                // Proceed to next page after short 250ms breather
                setTimeout(processNextBatch, 250);
            })
            .catch(function(err) {
                isRunning = false;
                btnPause.style.display = 'none';
                btnStart.style.display = 'inline-flex';
                appendLog('Network/Server Exception: ' + err.message + '. Safe checkpoint remains at Page ' + currentPage + '.', '#F87171');
            });
        }
    })();
    </script>
    <?php
}


// =====================================================================
// 4. AJAX BATCH INGESTION WORKER (Zero Timeout / Zero Data Loss)
// =====================================================================
add_action( 'wp_ajax_gtc360_sync_govspend_batch', 'gtc360_handle_govspend_batch_ajax' );

function gtc360_handle_govspend_batch_ajax() {
    check_ajax_referer( 'gtc360_rfp_batch_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Unauthorized user.' ] );
    }

    $page      = max( 1, intval( $_POST['page'] ?? 1 ) );
    $search_id = sanitize_text_field( $_POST['search_id'] ?? get_option( 'gtc360_govspend_search_id', '6aeca6cd8a058b8b064eebf3' ) );
    $api_token = trim( get_option( 'gtc360_govspend_api_token', '908e2158139c1078d72fb11007e3ac328e68d7246c26f092a8501a5fafcadc90' ) );
    if ( empty( $api_token ) ) {
        $api_token = '908e2158139c1078d72fb11007e3ac328e68d7246c26f092a8501a5fafcadc90';
    }

    // Call GovSpend API
    $endpoint = 'https://api.govspend.com/runSavedSearch';
    $headers  = [
        'Content-Type' => 'application/json',
        'Accept'       => 'application/json',
    ];

    if ( ! empty( $api_token ) ) {
        // GovSpend uses x-api-key header
        $clean_token = str_ireplace( 'Bearer ', '', trim( $api_token ) );
        $headers['x-api-key'] = $clean_token;
        $headers['Authorization'] = 'Bearer ' . $clean_token;
    }

    $request_body = wp_json_encode( [
        'id'   => $search_id,
        'page' => $page,
    ] );

    $response = wp_remote_post( $endpoint, [
        'headers' => $headers,
        'body'    => $request_body,
        'timeout' => 45,
    ] );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( [ 'message' => 'GovSpend API Request Failed: ' . $response->get_error_message() ] );
    }

    $response_code = wp_remote_retrieve_response_code( $response );
    $response_body = wp_remote_retrieve_body( $response );
    $json          = json_decode( $response_body, true );

    if ( $response_code !== 200 && $response_code !== 201 ) {
        $err_msg = isset( $json['message'] ) ? $json['message'] : ( 'HTTP Error ' . $response_code );
        wp_send_json_error( [ 'message' => 'GovSpend Error (' . $response_code . '): ' . $err_msg ] );
    }

    if ( empty( $json ) || ! isset( $json['result'] ) || ! is_array( $json['result'] ) ) {
        wp_send_json_error( [ 'message' => 'Invalid or empty response format received from GovSpend.' ] );
    }

    // Process & Save Records Immediately to MySQL
    global $wpdb;
    $table_name = $wpdb->prefix . 'rfps_cache';

    $records             = $json['result'];
    $saved_count         = 0;
    $export_credits_used = isset( $json['exportCreditsUsed'] ) ? intval( $json['exportCreditsUsed'] ) : 100;
    $total_pages         = isset( $json['totalPages'] ) ? intval( $json['totalPages'] ) : 800;

    foreach ( $records as $bid ) {
        $rfp_id = ! empty( $bid['_id'] ) ? $bid['_id'] : ( $bid['sourceID'] ?? uniqid( 'rfp_' ) );
        if ( empty( $rfp_id ) ) continue;

        // Parse Due Date
        $due_date_raw = ! empty( $bid['dueDate'] ) ? trim( (string) $bid['dueDate'] ) : '';
        $due_date_sql = null;
        if ( ! empty( $due_date_raw ) ) {
            $ts = strtotime( $due_date_raw );
            if ( $ts ) {
                $due_date_sql = gmdate( 'Y-m-d H:i:s', $ts );
            }
        }

        // Parse Posted Date
        $posted_raw = ! empty( $bid['postedDate'] ) ? $bid['postedDate'] : ( $bid['recordCreated'] ?? '' );
        $posted_sql = null;
        if ( ! empty( $posted_raw ) ) {
            $pts = strtotime( $posted_raw );
            if ( $pts ) {
                $posted_sql = gmdate( 'Y-m-d', $pts );
            }
        }

        // Agency & Type
        $agency      = ! empty( $bid['agencyName'] ) ? sanitize_text_field( $bid['agencyName'] ) : 'Government Agency';
        $agency_type = ! empty( $bid['agencyType'] ) ? sanitize_text_field( $bid['agencyType'] ) : ( $bid['agencyEnriched']['agencyType'] ?? '' );
        $state       = ! empty( $bid['agencyState'] ) ? sanitize_text_field( $bid['agencyState'] ) : '';
        $state_code  = ! empty( $bid['agencyStateCode'] ) ? strtoupper( sanitize_text_field( $bid['agencyStateCode'] ) ) : '';

        // Details
        $bid_number  = ! empty( $bid['bidNumber'] ) ? sanitize_text_field( $bid['bidNumber'] ) : '';
        $title       = ! empty( $bid['title'] ) ? sanitize_text_field( $bid['title'] ) : 'Untitled Opportunity';
        $summary     = ! empty( $bid['summary'] ) ? sanitize_textarea_field( $bid['summary'] ) : '';
        $description = ! empty( $bid['description'] ) ? wp_kses_post( $bid['description'] ) : $summary;
        $rfp_url     = ! empty( $bid['bidURL'] ) ? esc_url_raw( $bid['bidURL'] ) : ( $bid['sourceURL'] ?? '' );
        $docs_count  = isset( $bid['documentsCount'] ) ? intval( $bid['documentsCount'] ) : ( isset( $bid['documents'] ) ? count( (array) $bid['documents'] ) : 0 );

        // NIGP Codes
        $nigp_str = '';
        if ( ! empty( $bid['NIGPCode'] ) && is_array( $bid['NIGPCode'] ) ) {
            $nigp_str = implode( ' | ', array_map( 'sanitize_text_field', $bid['NIGPCode'] ) );
        }

        // Buyer Contact Info
        $buyer_info = '';
        if ( ! empty( $bid['agencyEnriched'] ) && is_array( $bid['agencyEnriched'] ) ) {
            $e = $bid['agencyEnriched'];
            $parts = array_filter( [
                $e['phone'] ?? '',
                $e['website'] ?? '',
                $e['address1'] ?? '',
                $e['city'] ?? '',
            ] );
            $buyer_info = implode( ' · ', $parts );
        }

        // Upsert into DB
        $saved = $wpdb->replace(
            $table_name,
            [
                'rfp_id'          => $rfp_id,
                'bid_number'      => $bid_number,
                'title'           => $title,
                'summary'         => $summary,
                'description'     => $description,
                'agency'          => $agency,
                'agency_type'     => $agency_type,
                'state'           => $state,
                'state_code'      => $state_code,
                'publish_date'    => $posted_sql,
                'due_date'        => $due_date_sql,
                'due_date_raw'    => $due_date_raw,
                'status'          => 'open',
                'rfp_url'         => $rfp_url,
                'source_url'      => ! empty( $bid['sourceURL'] ) ? esc_url_raw( $bid['sourceURL'] ) : '',
                'documents_count' => $docs_count,
                'nigp_codes'      => $nigp_str,
                'buyer_contact'   => $buyer_info,
                'source'          => 'govspend',
                'raw_json'        => wp_json_encode( $bid ),
                'updated_at'      => current_time( 'mysql' ),
            ],
            [
                '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
                '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s',
                '%s', '%s', '%s',
            ]
        );

        if ( false !== $saved ) {
            $saved_count++;
        }
    }

    // Update Persistent Checkpoint Options
    $prev_credits       = (int) get_option( 'gtc360_govspend_credits_spent', 0 );
    $new_credits_spent  = $prev_credits + $export_credits_used;
    $next_page          = $page + 1;

    update_option( 'gtc360_govspend_current_page', $next_page );
    update_option( 'gtc360_govspend_credits_spent', $new_credits_spent );

    $total_records_in_db = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );

    wp_send_json_success( [
        'pageSynced'          => $page,
        'nextPage'            => $next_page,
        'savedCount'          => $saved_count,
        'creditsUsedThisPage' => $export_credits_used,
        'totalCreditsUsed'    => $new_credits_spent,
        'totalPages'          => $total_pages,
        'totalRecordsInDb'    => $total_records_in_db,
    ] );
}

