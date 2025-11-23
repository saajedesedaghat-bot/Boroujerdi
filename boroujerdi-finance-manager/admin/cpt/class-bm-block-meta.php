<?php
/**
 * مدیریت متا باکس و فیلدهای CPT bm_block (بلوک‌ها)
 */

class BFM_Block_Meta {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_block_metabox' ) );
        add_action( 'save_post', array( $this, 'save_block_meta' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_filter( 'post_updated_messages', array( $this, 'custom_post_messages' ) );
        add_action( 'admin_post_bfm_create_block_post', array( $this, 'process_custom_form' ) ); // <<-- هندلر
    }
    
    public function custom_post_messages( $messages ) {
        global $post;
        $messages['bm_block'] = array(
            0 => '', // Unused. Messages start at index 1.
            1 => __( 'بلوک با موفقیت به‌روزرسانی شد.', 'bfm' ),
            4 => __( 'بلوک با موفقیت به‌روزرسانی شد.', 'bfm' ),
            6 => __( 'بلوک با موفقیت ایجاد شد.', 'bfm' ), // پیام انتشار
            10 => __( 'بلوک با موفقیت ایجاد شد.', 'bfm' ),
        );
        return $messages;
    }

    public function enqueue_scripts() {
        global $post_type;
        if ( $post_type === 'bm_block' ) {
            // ** پنهان کردن باکس‌های پیش‌فرض وردپرس **
            echo '<style type="text/css">
                #titlediv, #postdivrich, #minor-publishing-actions, #visibility, #submitdiv .misc-pub-section:not(.misc-pub-curtime), #wp-content-editor-tools, #post-status-info {
                    display: none !important;
                }
            </style>';
        }
    }

    /**
     * تعریف متا باکس "جزئیات بلوک"
     */
    public function add_block_metabox() {
        add_meta_box(
            'bfm_block_details',
            __( 'جزئیات بلوک', 'bfm' ),
            array( $this, 'render_block_metabox' ),
            'bm_block',
            'normal',
            'high'
        );
    }

    /**
     * رندر فیلدهای داخل متا باکس
     */
    public function render_block_metabox( $post ) {
        wp_nonce_field( 'bfm_block_meta_box', 'bfm_block_nonce' );

        // واکشی داده‌ها
        $block_number = $post->post_title; // نام بلوک فعلاً از عنوان پست می‌آید
        // $custom_id = get_post_meta( $post->ID, '_bfm_custom_block_id', true ); // <<-- حذف شد
        $block_type_id = get_post_meta( $post->ID, '_bfm_block_type_id', true );
        
        $block_types = get_posts( array( 'post_type' => 'bm_block_type', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );

        echo '<table class="form-table">';
        echo '<tbody>';
        
        // 1. نام بلوک (به جای عنوان)
        echo '<tr><th><label for="block_name">' . __( 'نام بلوک', 'bfm' ) . '</label></th><td>';
        echo '<input type="text" name="block_name" id="block_name" value="' . esc_attr($block_number) . '" class="regular-text" required />';
        echo '<p class="description">' . __( 'نام بلوک را وارد کنید. (مثلاً بلوک A یا بلوک 1)', 'bfm' ) . '</p></td></tr>';
        
        // ** فیلد 2. آیدی سفارشی حذف شد **
        
        // 3. نوع بلوک
        echo '<tr><th><label for="_bfm_block_type_id">' . __( 'نوع بلوک', 'bfm' ) . '</label></th><td>';
        echo '<select name="_bfm_block_type_id" id="_bfm_block_type_id">';
        echo '<option value="">' . __( 'انتخاب نوع بلوک...', 'bfm' ) . '</option>';
        foreach ($block_types as $block_type) {
            echo sprintf('<option value="%d" %s>%s</option>', $block_type->ID, selected($block_type_id, $block_type->ID, false), $block_type->post_title);
        }
        echo '</select></td></tr>';
        
        echo '</tbody></table>';
    }

    /**
     * ذخیره داده‌های متا باکس
     */
    public function save_block_meta( $post_id, $post ) {
        if ( ! isset( $_POST['bfm_block_nonce'] ) || ! wp_verify_nonce( $_POST['bfm_block_nonce'], 'bfm_block_meta_box' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;
        if ( $post->post_type !== 'bm_block' ) return;
        
        // ** جلوگیری از حلقه بی‌پایان **
        remove_action( 'save_post', array( $this, 'save_block_meta' ), 10 );

        $block_name = sanitize_text_field( $_POST['block_name'] ?? '' );
        $block_type_id = intval( $_POST['_bfm_block_type_id'] ?? 0 );
        
        // 1. ذخیره نام بلوک به عنوان عنوان پست
        if (!empty($block_name) && $post->post_title !== $block_name) {
            wp_update_post(array('ID' => $post_id, 'post_title' => $block_name));
        }
        
        // ** 2. تولید خودکار آیدی سفارشی (فقط اگر قبلاً وجود ندارد) **
        $custom_id = get_post_meta( $post_id, '_bfm_custom_block_id', true );
        if (empty($custom_id)) {
            global $wpdb;
            $max_id = $wpdb->get_var("SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} WHERE meta_key = '_bfm_custom_block_id'") ?: 0;
            $new_custom_id = $max_id + 1;
            update_post_meta( $post_id, '_bfm_custom_block_id', $new_custom_id );
        }
        
        // 3. ذخیره متاها
        update_post_meta( $post_id, '_bfm_block_type_id', $block_type_id );

        // ** بازگرداندن هوک **
        add_action( 'save_post', array( $this, 'save_block_meta' ), 10, 2 );
    }
    
    // ----------------------------------------------------
    // تابع رندر فرم افزودن سفارشی (New Block)
    // ----------------------------------------------------
    public function render_custom_add_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        
        $block_types = get_posts( array( 'post_type' => 'bm_block_type', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $post_url = admin_url('admin-post.php');

        echo '<div class="wrap"><h1>' . __('افزودن بلوک جدید', 'bfm') . '</h1>';

        echo '<form method="post" action="' . esc_url($post_url) . '">';
        wp_nonce_field( 'bfm_create_block_action', 'bfm_create_block_nonce' );
        echo '<input type="hidden" name="action" value="bfm_create_block_post" />'; // <<-- اکشن جدید

        echo '<table class="form-table"><tbody>';
        
        // 1. نام بلوک
        echo '<tr><th><label for="block_name">' . __( 'نام بلوک', 'bfm' ) . '</label></th><td>';
        echo '<input type="text" name="block_name" id="block_name" value="" class="regular-text" required />';
        echo '<p class="description">' . __( 'نام بلوک (مثلاً بلوک A) را وارد کنید.', 'bfm' ) . '</p></td></tr>';
        
        // 2. نوع بلوک
        echo '<tr><th><label for="_bfm_block_type_id">' . __( 'نوع بلوک', 'bfm' ) . '</label></th><td>';
        echo '<select name="_bfm_block_type_id" id="_bfm_block_type_id">';
        echo '<option value="">' . __( 'انتخاب نوع بلوک...', 'bfm' ) . '</option>';
        foreach ($block_types as $block_type) {
            echo sprintf('<option value="%d">%s</option>', $block_type->ID, $block_type->post_title);
        }
        echo '</select></td></tr>';

        echo '</tbody></table>';

        submit_button( __( 'ثبت بلوک جدید', 'bfm' ), 'primary', 'submit', true );
        echo '</form></div>';
    }
    
    /**
     * هندلر پردازش فرم افزودن بلوک
     */
    public function process_custom_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        check_admin_referer( 'bfm_create_block_action', 'bfm_create_block_nonce' );
        
        global $wpdb;
        $block_name = sanitize_text_field( $_POST['block_name'] ?? '' );
        $block_type_id = intval( $_POST['_bfm_block_type_id'] ?? 0 );
        
        // 1. چک تکراری
        $existing_block = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'bm_block' AND post_status NOT IN ('trash', 'auto-draft')", $block_name));
        if ($existing_block) {
             wp_die(__('خطا: نام بلوک تکراری است. لطفاً نام دیگری را انتخاب کنید.', 'bfm'));
        }
        if (empty($block_name)) wp_die(__('خطا: نام بلوک نمی‌تواند خالی باشد.', 'bfm'));

        // 2. ایجاد CPT Block
        $post_data = array('post_title' => $block_name, 'post_status' => 'publish', 'post_type' => 'bm_block');
        $new_post_id = wp_insert_post($post_data);

        if ( is_wp_error($new_post_id) ) wp_die(__('خطا در ایجاد بلوک: ', 'bfm') . $new_post_id->get_error_message());
        
        // 3. تولید آیدی سفارشی
        $max_id = $wpdb->get_var("SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} WHERE meta_key = '_bfm_custom_block_id'") ?: 0;
        update_post_meta( $new_post_id, '_bfm_custom_block_id', $max_id + 1 );
        
        // 4. ذخیره متاها
        update_post_meta( $new_post_id, '_bfm_block_type_id', $block_type_id );

        // 5. ریدایرکت
        $redirect_url = admin_url('admin.php?page=bfm-blocks');
        wp_redirect( add_query_arg('message', urlencode(__('بلوک با موفقیت ایجاد شد.', 'bfm')), $redirect_url) );
        exit;
    }
}