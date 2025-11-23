<?php
/**
 * مدیریت متا باکس و فیلدهای CPT bm_fiscal_year (سال مالی)
 */
class BFM_Fiscal_Year_Meta {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) );
        add_action( 'save_post_bm_fiscal_year', array( $this, 'save_meta' ), 10, 2 );
        add_filter( 'post_updated_messages', array( $this, 'custom_post_messages' ) );
        add_action( 'admin_post_bfm_create_fiscal_year_post', array( $this, 'process_custom_form' ) ); // <<-- هندلر جدید
    }

    public function custom_post_messages( $messages ) {
        $messages['bm_fiscal_year'] = array(
            0 => '', 1 => __( 'سال مالی به‌روزرسانی شد.', 'bfm' ), 4 => __( 'سال مالی به‌روزرسانی شد.', 'bfm' ), 6 => __( 'سال مالی ایجاد شد.', 'bfm' ),
        );
        return $messages;
    }

    public function add_metabox() {
        add_meta_box(
            'bfm_fiscal_year_details',
            __( 'جزئیات سال مالی', 'bfm' ),
            array( $this, 'render_metabox' ),
            'bm_fiscal_year',
            'normal',
            'high'
        );
    }

    public function render_metabox( $post ) {
        // ** این متد فقط برای صفحه ویرایش CPT استفاده می‌شود **
        echo '<p>' . __('عنوان پست را به عنوان سال مالی (مثلاً ۱۴۰۴) وارد کنید.', 'bfm') . '</p>';
    }

    public function save_meta( $post_id, $post ) {
        // این CPT فقط عنوان پست را ذخیره می‌کند و متای دیگری ندارد.
        // ... (کدهای ذخیره)
    }
    
    // ----------------------------------------------------
    // تابع رندر فرم افزودن سفارشی (New Fiscal Year)
    // ----------------------------------------------------
    public function render_custom_add_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        
        $post_url = admin_url('admin-post.php');

        echo '<div class="wrap"><h1>' . __('افزودن سال مالی جدید', 'bfm') . '</h1>';

        echo '<form method="post" action="' . esc_url($post_url) . '">';
        wp_nonce_field( 'bfm_create_fiscal_year_action', 'bfm_create_fiscal_year_nonce' );
        echo '<input type="hidden" name="action" value="bfm_create_fiscal_year_post" />';

        echo '<table class="form-table"><tbody>';
        
        // 1. نام سال مالی
        echo '<tr><th><label for="fiscal_year_name">' . __( 'عنوان سال مالی', 'bfm' ) . '</label></th><td>';
        echo '<input type="text" name="fiscal_year_name" id="fiscal_year_name" value="" class="regular-text" required />';
        echo '<p class="description">' . __( 'مثلاً ۱۴۰۴ یا ۱۴۰۴-۱۴۰۵.', 'bfm' ) . '</p></td></tr>';

        echo '</tbody></table>';

        submit_button( __( 'ثبت سال مالی جدید', 'bfm' ), 'primary', 'submit', true );
        echo '</form></div>';
    }
    
    /**
     * هندلر پردازش فرم افزودن سال مالی
     */
    public function process_custom_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        check_admin_referer( 'bfm_create_fiscal_year_action', 'bfm_create_fiscal_year_nonce' );
        
        global $wpdb;
        $fiscal_year_name = sanitize_text_field( $_POST['fiscal_year_name'] ?? '' );

        // 1. چک تکراری
        $existing_year = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'bm_fiscal_year' AND post_status NOT IN ('trash', 'auto-draft')", $fiscal_year_name));
        if ($existing_year) wp_die(__('خطا: سال مالی تکراری است.', 'bfm'));
        if (empty($fiscal_year_name)) wp_die(__('خطا: عنوان نمی‌تواند خالی باشد.', 'bfm'));

        // 2. ایجاد CPT
        $new_post_id = wp_insert_post(array('post_title' => $fiscal_year_name, 'post_status' => 'publish', 'post_type' => 'bm_fiscal_year'));
        if ( is_wp_error($new_post_id) ) wp_die(__('خطا در ایجاد سال مالی: ', 'bfm') . $new_post_id->get_error_message());
        
        // 3. ریدایرکت
        $redirect_url = admin_url('admin.php?page=bfm-charges');
        wp_redirect( add_query_arg('message', urlencode(__('سال مالی با موفقیت ایجاد شد.', 'bfm')), $redirect_url) );
        exit;
    }
}