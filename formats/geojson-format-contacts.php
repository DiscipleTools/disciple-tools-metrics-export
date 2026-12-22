<?php
/**
 * Export Format: GEOJSON Export
 *
 * When ABSPATH is defined then WP has loaded, if ABSPATH is not defined then the file is being accessed directly.
 *
 * Direct access is used to generate the CSV from the transient store. It is directly accessed link.
 * By both supplying the format and the export from the same file, this pattern attempt to make adding additional formats
 * simple and self contained.
 */

/**
 * LOAD DATA TYPE FORMAT
 */
if ( defined( 'ABSPATH' ) ) {
    class DT_Metrics_Export_GEOJSON_Contacts
    {
        public $token = 'geojson_contacts';
        public $label = 'GEOJSON (Contacts)';

        public function format( $format ) {
            /* Build base template of a format*/
            $format[$this->token] = get_dt_metrics_export_base_format();

            /* Add key and label for format */
            $format[$this->token]['key'] = $this->token;
            $format[$this->token]['label'] = $this->label;

            // remove raw
            $format[$this->token]['locations'] = [
                'all' => [
                    'admin2' => 'All',
                ],
            ];

            $format[$this->token]['types'] = [
                'contacts' => [
                    'active' => [
                        'key' => 'active',
                        'label' => 'All active contacts with grouping fields. Fields: [name, lng, lat, status, email, phone]'
                    ],
                    'basic' => [
                        'key' => 'basic',
                        'label' => 'All contacts with grouping fields. Fields: [name, lng, lat, status, email, phone]'
                    ]
                ],
            ];
            return $format;
        }

        public function create( $response ) {

            if ( ! isset( $response['type']['contacts'], $response['configuration'], $response['destination'] ) ){
                return false;
            }

            $args = [
                'timestamp' => current_time( 'Y-m-d H:i:s' ),
                'columns' => [],
                'rows' => [],
                'export' => $response,
                'link' => '',
                'key' => '',
            ];

            /**
             * Create results according to selected type
             */
            if ( 'basic' === $response['type']['contacts'] ) {
                $args['rows'] = $this->query_basic();
                $args['columns'] = array_keys( $args['rows'][0] ?? [] );
            }
            else if ( 'active' === $response['type']['contacts'] ) {
                $args['rows'] = $this->query_active();
                $args['columns'] = array_keys( $args['rows'][0] ?? [] );
            }

            // kill if no results
            if ( empty( $args['rows'] ) ) {
                echo '<div class="notice notice-warning is-dismissible">
                     <p>No results found for this configuration. Likely, there are no records for the countries you specified. Could not generate csv file.</p>
                 </div>';
                return $response['configuration'] ?? 0;
            }

            // destination
            $one_time_key = bin2hex( random_bytes( 32 ) );
            $postid = $response['configuration'];
            switch ( $response['destination'] ) {
                case 'expiring48':
                    $args['link'] = esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?expiring48=' . esc_attr( $one_time_key );
                    $args['key'] = $one_time_key;
                    set_transient( 'metrics_exports_' . $one_time_key, $args, 2 * DAY_IN_SECONDS );
                    echo '<div class="notice notice-warning is-dismissible">
                             <p>
                                 Link expiring in 48 hours:<br>
                                 <a href="' . esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?expiring48=' . esc_attr( $one_time_key ) . '"
                                 target="_blank">' . esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?expiring48=' . esc_attr( $one_time_key ) . '
                                 </a>
                             </p>
                         </div>';
                    break;
                case 'expiring360':
                    $args['link'] = esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?expiring360=' . esc_attr( $one_time_key );
                    $args['key'] = $one_time_key;
                    set_transient( 'metrics_exports_' . $one_time_key, $args, 15 * DAY_IN_SECONDS );
                    echo '<div class="notice notice-warning is-dismissible">
                             <p>
                                 Link expiring in 15 days:<br>
                                 <a href="' . esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?expiring360=' . esc_attr( $one_time_key ) . '"
                                 target="_blank">' . esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?expiring360=' . esc_attr( $one_time_key ) . '
                                 </a>
                             </p>
                         </div>';
                    break;
                case 'download':
                    $args['link'] = esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?download=' . esc_attr( $one_time_key );
                    $args['key'] = $one_time_key;
                    update_post_meta( $postid, 'download_' . $one_time_key, $args );
                    echo '<div class="notice notice-warning is-dismissible">
                             <p>
                                 One time download link:<br>
                                 ' . esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?download=' . esc_attr( $one_time_key ) . '
                             </p>
                         </div>';
                    break;
                case 'permanent':
                    $args['link'] = esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?permanent=' . esc_attr( $one_time_key );
                    $args['key'] = $one_time_key;
                    update_post_meta( $postid, 'permanent_' . $one_time_key, $args );
                    echo '<div class="notice notice-warning is-dismissible">
                             <p>
                                 Permanent link (must be deleted manually):<br>
                                 <a href="' . esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?permanent=' . esc_attr( $one_time_key ) . '"
                                 target="_blank">' . esc_url( plugin_dir_url( __FILE__ ) ) . esc_url( basename( __FILE__ ) ) . '?permanent=' . esc_attr( $one_time_key ) . '
                                 </a>
                             </p>
                         </div>';
                    break;
            }

            // return configuration selection from before export
            return $response['configuration'] ?? 0; // return int config id, so ui reloads on same config
        }

        public function update( $key, array $args ) {
            if ( empty( $key ) ){
                return false;
            }
            if ( ! isset( $args['timestamp'], $args['link'], $args['export'], $args['export']['configuration'], $args['export']['destination'], $args['export']['type']['contacts'] ) ) {
                return false;
            }

            $args['timestamp'] = current_time( 'Y-m-d H:i:s' );

            /**
             * Create results according to selected type
             */
            if ( 'active' === $args['export']['type']['contacts'] ) {
                $args['rows'] = $this->query_active();
                $args['columns'] = array_keys( $args['rows'][0] ?? [] );
            }
            else if ( 'basic' === $args['export']['type']['contacts'] ) {
                $args['rows'] = $this->query_basic();
                $args['columns'] = array_keys( $args['rows'][0] ?? [] );
            }

            // update destination
            $postid = $args['export']['configuration'];
            switch ( $args['export']['destination'] ) {
                case 'expiring48':
                    set_transient( 'metrics_exports_' . $key, $args, 2 * DAY_IN_SECONDS );
                    break;
                case 'expiring360':
                    set_transient( 'metrics_exports_' . $key, $args, 15 * DAY_IN_SECONDS );
                    break;
                case 'download':
                    update_post_meta( $postid, 'download_' . $key, $args );
                    break;
                case 'permanent':
                    update_post_meta( $postid, 'permanent_' . $key, $args );
                    break;
            }

            return $args;
        }

        public function query_active() {
            global $wpdb;
            if ( DT_Mapbox_API::get_key() ) {
                $results = $wpdb->get_results("
                    SELECT
                    p.ID,
                    p.post_title as name,
                    IF ( lgm.lng, lgm.lng, NULl ) as lng,
                    IF ( lgm.lng, lgm.lat, NULL ) as lat,
                    pm.meta_value as status,
                    ( SELECT GROUP_CONCAT( pm1.meta_value) FROM  $wpdb->postmeta as pm1 WHERE p.ID=pm1.post_id AND pm1.meta_key LIKE 'contact_phone%' AND pm1.meta_key NOT LIKE '%details' ) as phone,
                    ( SELECT GROUP_CONCAT( pm2.meta_value) FROM  $wpdb->postmeta as pm2 WHERE p.ID=pm2.post_id AND pm2.meta_key LIKE 'contact_email%' AND pm2.meta_key NOT LIKE '%details' ) as email
                    FROM $wpdb->posts as p
                    JOIN $wpdb->postmeta as pmlgm ON p.ID=pmlgm.post_id AND pmlgm.meta_key = 'location_grid_meta'
                    JOIN $wpdb->dt_location_grid_meta as lgm ON pmlgm.meta_value=lgm.grid_meta_id
                    LEFT JOIN $wpdb->postmeta as pm ON p.ID=pm.post_id AND pm.meta_key = 'overall_status'
                    WHERE p.post_type = 'contacts' AND p.post_status = 'publish'
                    AND p.ID NOT IN ( SELECT pmt.post_id FROM $wpdb->postmeta as pmt WHERE pmt.meta_key = 'type' AND pmt.meta_value IN ( 'personal', 'placeholder' ) ) AND pm.meta_value = 'active';
                ", ARRAY_A);
            } else {
                $results = $wpdb->get_results("
                    SELECT
                    p.ID,
                    p.post_title as name,
                    IF ( lg.longitude, lg.longitude, NULL ) as lng,
                    IF ( lg.latitude, lg.latitude, NULL) as lat,
                    pm.meta_value as status,
                    ( SELECT GROUP_CONCAT( pm1.meta_value) FROM  $wpdb->postmeta as pm1 WHERE p.ID=pm1.post_id AND pm1.meta_key LIKE 'contact_phone%' AND pm1.meta_key NOT LIKE '%details' ) as phone,
                    ( SELECT GROUP_CONCAT( pm2.meta_value) FROM  $wpdb->postmeta as pm2 WHERE p.ID=pm2.post_id AND pm2.meta_key LIKE 'contact_email%' AND pm2.meta_key NOT LIKE '%details' ) as email
                    FROM $wpdb->posts as p
                    JOIN $wpdb->postmeta as pmlg ON p.ID=pmlg.post_id AND pmlg.meta_key = 'location_grid'
                    JOIN $wpdb->dt_location_grid as lg ON pmlg.meta_value=lg.grid_id
                    LEFT JOIN $wpdb->postmeta as pm ON p.ID=pm.post_id AND pm.meta_key = 'overall_status'
                    WHERE p.post_type = 'contacts' AND p.post_status = 'publish'
                    AND p.ID NOT IN ( SELECT pmt.post_id FROM $wpdb->postmeta as pmt WHERE pmt.meta_key = 'type' AND pmt.meta_value IN ( 'personal', 'placeholder' ) ) AND pm.meta_value = 'active';
                ", ARRAY_A);
            }
            return $results;
        }

        public function query_basic() {
            global $wpdb;
            if ( DT_Mapbox_API::get_key() ) {
                $results = $wpdb->get_results("
                    SELECT
                    p.ID,
                    p.post_title as name,
                    IF ( lgm.lng, lgm.lng, NULl ) as lng,
                    IF ( lgm.lng, lgm.lat, NULL ) as lat,
                    ( SELECT pm0.meta_value FROM $wpdb->postmeta as pm0 WHERE pm0.post_id = p.ID AND pm0.meta_key = 'overall_status' LIMIT 1) as status,
                    ( SELECT GROUP_CONCAT( pm1.meta_value) FROM  $wpdb->postmeta as pm1 WHERE p.ID=pm1.post_id AND pm1.meta_key LIKE 'contact_phone%' AND pm1.meta_key NOT LIKE '%details' ) as phone,
                    ( SELECT GROUP_CONCAT( pm2.meta_value) FROM  $wpdb->postmeta as pm2 WHERE p.ID=pm2.post_id AND pm2.meta_key LIKE 'contact_email%' AND pm2.meta_key NOT LIKE '%details' ) as email
                    FROM $wpdb->posts as p
                    JOIN $wpdb->postmeta as pmlgm ON p.ID=pmlgm.post_id AND pmlgm.meta_key = 'location_grid_meta'
                    JOIN $wpdb->dt_location_grid_meta as lgm ON pmlgm.meta_value=lgm.grid_meta_id
                    WHERE p.post_type = 'contacts' AND p.post_status = 'publish'
                    AND p.ID NOT IN ( SELECT pmt.post_id FROM $wpdb->postmeta as pmt WHERE pmt.meta_key = 'type' AND pmt.meta_value IN ( 'personal', 'placeholder' ) );
                ", ARRAY_A);
            } else {
                $results = $wpdb->get_results("
                    SELECT
                    p.ID,
                    p.post_title as name,
                    IF ( lg.longitude, lg.longitude, NULL ) as lng,
                    IF ( lg.latitude, lg.latitude, NULL) as lat,
                    ( SELECT pm0.meta_value FROM $wpdb->postmeta as pm0 WHERE pm0.post_id = p.ID AND pm0.meta_key = 'overall_status' LIMIT 1) as status,
                    ( SELECT GROUP_CONCAT( pm1.meta_value) FROM  $wpdb->postmeta as pm1 WHERE p.ID=pm1.post_id AND pm1.meta_key LIKE 'contact_phone%' AND pm1.meta_key NOT LIKE '%details' ) as phone,
                    ( SELECT GROUP_CONCAT( pm2.meta_value) FROM  $wpdb->postmeta as pm2 WHERE p.ID=pm2.post_id AND pm2.meta_key LIKE 'contact_email%' AND pm2.meta_key NOT LIKE '%details' ) as email
                    FROM $wpdb->posts as p
                    JOIN $wpdb->postmeta as pmlg ON p.ID=pmlg.post_id AND pmlg.meta_key = 'location_grid'
                    JOIN $wpdb->dt_location_grid as lg ON pmlg.meta_value=lg.grid_id
                    WHERE p.post_type = 'contacts' AND p.post_status = 'publish'
                    AND p.ID NOT IN ( SELECT pmt.post_id FROM $wpdb->postmeta as pmt WHERE pmt.meta_key = 'type' AND pmt.meta_value IN ( 'personal', 'placeholder' ) );
                ", ARRAY_A);
            }
            return $results;
        }

        public function format_class( $classes ) {
            $classes[$this->token] = __CLASS__;
            return $classes;
        }

        private static $_instance = null;
        public static function instance() {
            if ( is_null( self::$_instance ) ) {
                self::$_instance = new self();
            }
            return self::$_instance;
        }
        public function __construct() {
            add_filter( 'dt_metrics_export_format', [ $this, 'format' ], 10, 1 );
            add_filter( 'dt_metrics_export_register_format_class', [ $this, 'format_class' ], 10, 1 );
        } // End __construct()
    }

    DT_Metrics_Export_GEOJSON_Contacts::instance();
}


/**
 * CREATE JSON FILE
 */
if ( !defined( 'ABSPATH' ) ) {

    $wordpress_root_path = preg_replace( '/wp-content(?!.*wp-content).*/', '', __DIR__ );
    require_once( $wordpress_root_path . 'wp-load.php' ); // loads the wp framework when called
    nocache_headers();
    header( 'X-Robots-Tag: noindex' );
    header( 'X-Content-Type-Options: nosniff' );

    if ( ! class_exists( 'DT_Metrics_Export' ) ) {
        echo 'No link found';
        return;
    }
    require_once( dirname( __DIR__ ) . '/includes/format-utilities.php' );

    if ( isset( $_GET['expiring48'] ) || isset( $_GET['expiring360'] ) ) {

        $token = isset( $_GET['expiring48'] ) ? sanitize_text_field( wp_unslash( $_GET['expiring48'] ) ) : sanitize_text_field( wp_unslash( $_GET['expiring360'] ) );
        $results = get_transient( 'metrics_exports_' . $token );
        if ( ( $results['export']['format'] ?? '' ) !== 'geojson_contacts' ) {
            $results = false;
        }

        header( 'Content-type: application/json' );

        if ( empty( $results ) ) {
            echo json_encode( metrics_export_empty_geojson() );
            return;
        }

        $features = [];
        foreach ( $results['rows'] as $value ) {
            if ( ! isset( $value['lng'] ) && empty( $value['lng'] ) ) {
                continue;
            }

            $properties = [];
            foreach ( $results['columns'] as $column ){
                if ( 'lng' === $column || 'lat' === $column ){
                    continue;
                }
                if ( isset( $value[$column] ) ) {
                    $properties[$column] = $value[$column];
                } else {
                    $properties[$column] = '';
                }
            }

            $features[] = [
                'type' => 'Feature',
                'properties' => $properties,
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [
                        (float) $value['lng'],
                        (float) $value['lat'],
                        1
                    ],
                ],
            ];
        }

        $geojson = [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];

        echo json_encode( $geojson );
        exit;
    }
    else if ( isset( $_GET['download'] ) ) {
        global $wpdb;

        $token = sanitize_text_field( wp_unslash( $_GET['download'] ) );

        $raw = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->postmeta WHERE meta_key = %s LIMIT 1", 'download_' . $token ), ARRAY_A );

        if ( empty( $raw ) ) {
            echo 'No link found';
            return;
        }
        $results = maybe_unserialize( $raw['meta_value'] );
        if ( ( $results['export']['format'] ?? '' ) !== 'geojson_contacts' ) {
            echo 'No link found';
            return;
        }

        // delete after collection
        if ( 1 !== $wpdb->delete( $wpdb->postmeta, [ 'meta_id' => $raw['meta_id'] ] ) ) {
            echo 'No link found';
            return;
        }
        wp_cache_delete( $raw['post_id'], 'post_meta' );

        header( 'Content-type: application/json' );

        if ( empty( $results ) ) {
            echo json_encode( metrics_export_empty_geojson() );
            return;
        }

        $features = [];
        foreach ( $results['rows'] as $value ) {
            if ( ! isset( $value['lng'] ) && empty( $value['lng'] ) ) {
                continue;
            }

            $properties = [];
            foreach ( $results['columns'] as $column ){
                if ( 'lng' === $column || 'lat' === $column ){
                    continue;
                }
                if ( isset( $value[$column] ) ) {
                    $properties[$column] = $value[$column];
                } else {
                    $properties[$column] = '';
                }
            }

            $features[] = [
                'type' => 'Feature',
                'properties' => $properties,
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [
                        (float) $value['lng'],
                        (float) $value['lat'],
                        1
                    ],
                ],
            ];
        }

        $geojson = [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];

        echo json_encode( $geojson );
        exit;
    }
    else if ( isset( $_GET['permanent'] ) ) {
        global $wpdb;

        // test if key exists
        $token = sanitize_text_field( wp_unslash( $_GET['permanent'] ) );
        $raw = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM $wpdb->postmeta WHERE meta_key = %s", 'permanent_' . $token ) );
        if ( empty( $raw ) ) {
            echo 'No link found';
            return;
        }

        // refresh data
        require_once( dirname( __DIR__ ) . '/includes/format-utilities.php' );
        if ( ! class_exists( 'DT_Metrics_Export_GEOJSON_Contacts' ) ) {
            include( __FILE__ );
        }
        $raw = maybe_unserialize( $raw );
        if ( ( $raw['export']['format'] ?? '' ) !== 'geojson_contacts' ) {
            echo 'No link found';
            return;
        }
        if ( strtotime( current_time( 'mysql' ) ) - strtotime( $raw['timestamp'] ?? '' ) < 5 * MINUTE_IN_SECONDS ) {
            $results = $raw;
        } else {
            $results = DT_Metrics_Export_GEOJSON_Contacts::instance()->update( $token, $raw );
        }

        header( 'Content-type: application/json' );

        if ( empty( $results ) ) {
            echo json_encode( metrics_export_empty_geojson() );
            return;
        }

        $features = [];
        foreach ( $results['rows'] as $value ) {
            if ( ! isset( $value['lng'] ) && empty( $value['lng'] ) ) {
                continue;
            }

            $properties = [];
            foreach ( $results['columns'] as $column ){
                if ( 'lng' === $column || 'lat' === $column ){
                    continue;
                }
                if ( isset( $value[$column] ) ) {
                    $properties[$column] = $value[$column];
                } else {
                    $properties[$column] = '';
                }
            }

            $features[] = [
                'type' => 'Feature',
                'properties' => $properties,
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [
                        (float) $value['lng'],
                        (float) $value['lat'],
                        1
                    ],
                ],
            ];
        }

        $geojson = [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];

        echo json_encode( $geojson );
        exit;
    }
    else {
        echo 'parameters not set correctly';
        return;
    }
}
