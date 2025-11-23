<?php
/**
 * مدیریت متا باکس و فرم سفارشی CPT Unit (واحدها)
 */

class BFM_Unit_Meta {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_unit_metabox' ) );
        add_action( 'save_post', array( $this, 'save_unit_meta' ), 10, 2 );
        add_filter( 'post_updated_messages', array( $this, 'custom_post_messages' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

        // ✅ فعال‌سازی هوک‌های فرم سفارشی
        add_action( 'admin_post_bfm_create_unit_post', array( $this, 'process_custom_form' ) );
        add_action( 'admin_post_nopriv_bfm_create_unit_post', array( $this, 'process_custom_form' ) );
    }

    /** پیام‌های سفارشی برای ذخیره واحد */
    public function custom_post_messages( $messages ) {
        $messages['bm_unit'] = array(
            0 => '',
            1 => __( 'واحد با موفقیت به‌روزرسانی شد.', 'bfm' ),
        );
        return $messages;
    }

    /** حذف بخش‌های غیرضروری از ویرایشگر */
    public function enqueue_scripts() {
        global $post_type;
        if ( $post_type === 'bm_unit' ) {
            echo '<style>
                #titlediv, #postdivrich, #minor-publishing-actions, #visibility, 
                #submitdiv .misc-pub-section:not(.misc-pub-curtime), #wp-content-editor-tools {
                    display: none !important;
                }
            </style>';
        }
    }

    /** افزودن متاباکس اصلی واحد */
    public function add_unit_metabox() {
        add_meta_box(
            'bfm_unit_details',
            __( 'اطلاعات واحد و اتصال بلوک', 'bfm' ),
            array( $this, 'render_unit_metabox' ),
            'bm_unit',
            'normal',
            'high'
        );
    }

    /** رندر متاباکس */
    public function render_unit_metabox( $post ) {
        wp_nonce_field( 'bfm_unit_meta_box', 'bfm_unit_nonce' );

        $blocks = get_posts( array(
            'post_type' => 'bm_block',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ) );

        $unit_number   = $post->post_title;
        $block_id      = get_post_meta( $post->ID, '_bfm_block_id', true );
        $occupancy_type = get_post_meta( $post->ID, '_bfm_occupancy_type', true );
        $owner_id_cpt  = get_post_meta( $post->ID, '_bfm_unit_owner_id', true );
        $tenant_id_cpt = get_post_meta( $post->ID, '_bfm_unit_tenant_id', true );

        $owner_name  = bfm_get_safe_title( $owner_id_cpt );
        $tenant_name = bfm_get_safe_title( $tenant_id_cpt );

        echo '<table class="form-table"><tbody>';

        echo '<tr><th><label for="unit_number">' . __('شماره واحد', 'bfm') . '</label></th><td>';
        echo '<input type="text" name="unit_number" id="unit_number" value="' . esc_attr($unit_number) . '" class="regular-text" required />';
        echo '<p class="description">' . __('شماره واحد (عنوان اصلی واحد) را وارد کنید.', 'bfm') . '</p></td></tr>';

        echo '<tr><th><label for="_bfm_block_id">' . __('بلوک متصل', 'bfm') . '</label></th><td>';
        echo '<select name="_bfm_block_id" id="_bfm_block_id" required>';
        echo '<option value="">' . __( 'انتخاب بلوک...', 'bfm' ) . '</option>';
        foreach ( $blocks as $block ) {
            echo sprintf('<option value="%d" %s>%s</option>', $block->ID, selected($block_id, $block->ID, false), $block->post_title);
        }
        echo '</select></td></tr>';

        echo '<tr><th>' . __( 'نوع سکونت واحد', 'bfm' ) . '</th><td>';
        $types = array(
            'unknown' => __( 'نامشخص', 'bfm' ),
            'owner'   => __( 'مالک', 'bfm' ),
            'tenant'  => __( 'مستاجر', 'bfm' ),
            'empty'   => __( 'خالی', 'bfm' ),
        );
        echo '<select name="_bfm_occupancy_type" id="_bfm_occupancy_type">';
        foreach ( $types as $key => $label ) {
            echo sprintf('<option value="%s" %s>%s</option>', $key, selected($occupancy_type, $key, false), $label);
        }
        echo '</select></td></tr>';

        echo '<tr><th colspan="2"><h2>' . __('اتصالات ساکنین', 'bfm') . '</h2></th></tr>';
        echo '<tr><th>' . __('مالک', 'bfm') . '</th><td><strong>' . esc_html($owner_name) . '</strong> (' . ($owner_id_cpt ?: '—') . ')</td></tr>';
        echo '<tr><th>' . __('مستأجر', 'bfm') . '</th><td><strong>' . esc_html($tenant_name) . '</strong> (' . ($tenant_id_cpt ?: '—') . ')</td></tr>';

        echo '</tbody></table>';
    }

    /** ذخیره اطلاعات واحد */
    public function save_unit_meta( $post_id, $post ) {
        if ( ! isset( $_POST['bfm_unit_nonce'] ) || ! wp_verify_nonce( $_POST['bfm_unit_nonce'], 'bfm_unit_meta_box' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;
        if ( $post->post_type !== 'bm_unit' ) return;

        remove_action( 'save_post', array( $this, 'save_unit_meta' ), 10 );

        $unit_number = sanitize_text_field( $_POST['unit_number'] ?? '' );
        $block_id    = intval( $_POST['_bfm_block_id'] ?? 0 );
        $occupancy_type = sanitize_key( $_POST['_bfm_occupancy_type'] ?? 'unknown' );

        if ( empty( $unit_number ) ) {
            wp_die(__('خطا: شماره واحد نمی‌تواند خالی باشد.', 'bfm'));
        }

        global $wpdb;
// بررسی تکراری بودن شماره واحد فقط در همان بلوک
$existing_unit = $wpdb->get_var( $wpdb->prepare("
    SELECT p.ID
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} m_block ON (p.ID = m_block.post_id AND m_block.meta_key = '_bfm_block_id')
    WHERE p.post_type = 'bm_unit'
      AND p.post_status NOT IN ('trash','auto-draft')
      AND p.post_title = %s
      AND m_block.meta_value = %d
    LIMIT 1
", $unit_number, $block_id ) );

if ( $existing_unit ) {
    wp_die( __('خطا: در این بلوک واحدی با همین شماره وجود دارد. لطفاً شماره دیگری انتخاب کنید.', 'bfm') );
}


        if ( $post->post_title !== $unit_number ) {
            wp_update_post( array( 'ID' => $post_id, 'post_title' => $unit_number ) );
        }

        update_post_meta( $post_id, '_bfm_block_id', $block_id );
        update_post_meta( $post_id, '_bfm_occupancy_type', $occupancy_type );

        add_action( 'save_post', array( $this, 'save_unit_meta' ), 10, 2 );
    }

    /** رندر فرم افزودن واحد جدید */
    public function render_custom_add_form() {
        if ( ! current_user_can( 'edit_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );

        $blocks = get_posts( array(
            'post_type' => 'bm_block',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ) );

        $post_url = admin_url( 'admin-post.php' );

        echo '<div class="wrap">';
        echo '<h1>' . __('افزودن واحد جدید', 'bfm') . '</h1>';

        if ( isset($_GET['message']) && $_GET['message'] === 'success' ) {
            echo '<div class="notice notice-success is-dismissible"><p>واحد با موفقیت ایجاد شد.</p></div>';
        }

        echo '<form method="post" action="' . esc_url($post_url) . '">';
        wp_nonce_field( 'bfm_create_unit_action', 'bfm_create_unit_nonce' );
        echo '<input type="hidden" name="action" value="bfm_create_unit_post" />';

        echo '<table class="form-table"><tbody>';

        echo '<tr><th><label for="unit_number">' . __('شماره واحد', 'bfm') . '</label></th><td>';
        echo '<input type="text" name="unit_number" id="unit_number" class="regular-text" required />';
        echo '</td></tr>';

        echo '<tr><th><label for="_bfm_block_id">' . __('بلوک متصل', 'bfm') . '</label></th><td>';
        echo '<select name="_bfm_block_id" id="_bfm_block_id" required>';
        echo '<option value="">' . __( 'انتخاب بلوک...', 'bfm' ) . '</option>';
        foreach ( $blocks as $block ) {
            echo sprintf('<option value="%d">%s</option>', $block->ID, $block->post_title);
        }
        echo '</select></td></tr>';

        echo '<tr><th>' . __( 'نوع سکونت واحد', 'bfm' ) . '</th><td>';
        $types = array(
            'unknown' => __( 'نامشخص', 'bfm' ),
            'owner'   => __( 'مالک', 'bfm' ),
            'tenant'  => __( 'مستاجر', 'bfm' ),
            'empty'   => __( 'خالی', 'bfm' ),
        );
        echo '<select name="_bfm_occupancy_type" id="_bfm_occupancy_type">';
        foreach ( $types as $key => $label ) {
            echo sprintf('<option value="%s">%s</option>', $key, $label);
        }
        echo '</select></td></tr>';

        echo '</tbody></table>';
        submit_button( __( 'ثبت واحد جدید', 'bfm' ) );
        echo '</form></div>';
    }

    /** پردازش فرم افزودن واحد */
    public function process_custom_form() {
        if ( ! isset( $_POST['bfm_create_unit_nonce'] ) || ! wp_verify_nonce( $_POST['bfm_create_unit_nonce'], 'bfm_create_unit_action' ) ) {
            wp_die( __('پیوند شما منقضی شده است. لطفاً دوباره تلاش کنید.', 'bfm') );
        }

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_die( __('شما دسترسی لازم برای ایجاد واحد را ندارید.', 'bfm') );
        }

        $unit_number = sanitize_text_field( $_POST['unit_number'] ?? '' );
        $block_id = intval( $_POST['_bfm_block_id'] ?? 0 );
        $occupancy_type = sanitize_key( $_POST['_bfm_occupancy_type'] ?? 'unknown' );

        if ( empty( $unit_number ) ) wp_die( __('شماره واحد نمی‌تواند خالی باشد.', 'bfm') );
        if ( $block_id === 0 ) wp_die( __('لطفاً یک بلوک را انتخاب کنید.', 'bfm') );

        global $wpdb;
        // بررسی تکراری بودن شماره واحد فقط در همان بلوک
$existing_unit = $wpdb->get_var( $wpdb->prepare("
    SELECT p.ID
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} m_num ON (p.ID = m_num.post_id AND m_num.meta_key = '_bfm_block_id')
    WHERE p.post_type = 'bm_unit'
      AND p.ID != %d
      AND p.post_status NOT IN ('trash','auto-draft')
      AND p.post_title = %s
      AND m_num.meta_value = %d
    LIMIT 1
", $post_id, $unit_number, $block_id ) );

if ( $existing_unit ) {
    wp_die(__('خطا: در این بلوک واحدی با همین شماره وجود دارد. لطفاً شماره دیگری انتخاب کنید.', 'bfm'));
}

        $new_unit_post_id = wp_insert_post( array(
            'post_title'  => $unit_number,
            'post_type'   => 'bm_unit',
            'post_status' => 'publish',
            'post_author' => get_current_user_id(),
        ), true );

        if ( is_wp_error( $new_unit_post_id ) ) {
            wp_die( __('خطا در ایجاد واحد جدید: ', 'bfm') . $new_unit_post_id->get_error_message() );
        }

        update_post_meta( $new_unit_post_id, '_bfm_block_id', $block_id );
        update_post_meta( $new_unit_post_id, '_bfm_occupancy_type', $occupancy_type );

// ریدایرکت به صفحه افزودن واحد (بدون post_type در URL)
wp_redirect( add_query_arg( array(
    'page'    => 'bfm-add-unit',
    'message' => 'success'
), admin_url( 'admin.php' ) ) );
exit;

    }
}
