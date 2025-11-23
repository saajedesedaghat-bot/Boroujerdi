<?php
/**
 * مدیریت متا باکس و فیلدهای CPT bm_charge_type (انواع شارژ)
 */
class BFM_Charge_Type_Meta {
    public function __construct() {
        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        add_action('save_post_bm_charge_type', array($this, 'save_meta_data'));
}
/**
 * هندلر اکشن ایجاد بلوک جدید (Admin Page)
 */
function bfm_handle_create_block_post() {
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-block-meta.php';
    $block_meta = new BFM_Block_Meta();
    $block_meta->process_custom_form();
}

    public function custom_post_messages( $messages ) {
        global $post;
        $messages['bm_block_type'] = array(
            0 => '', 
            1 => __( 'نوع بلوک با موفقیت به‌روزرسانی شد.', 'bfm' ),
            2 => __( 'فیلد سفارشی به‌روزرسانی شد.', 'bfm' ),
            3 => __( 'فیلد سفارشی حذف شد.', 'bfm' ),
            4 => __( 'نوع بلوک با موفقیت به‌روزرسانی شد.', 'bfm' ),
            /* translators: %s: Date and time of the revision. */
            5 => isset( $_GET['revision'] ) ? sprintf( __( 'نوع بلوک به تاریخ %s بازگردانده شد.', 'bfm' ), wp_post_revision_title( (int) $_GET['revision'], false ) ) : false,
            6 => __( 'نوع بلوک با موفقیت ایجاد شد.', 'bfm' ), 
            7 => __( 'نوع بلوک ذخیره شد.', 'bfm' ),
            8 => __( 'نوع بلوک ارسال شد.', 'bfm' ),
            9 => __( 'نوع بلوک برای انتشار زمان‌بندی شد.', 'bfm' ),
            10 => __( 'پیش‌نویس نوع بلوک به‌روزرسانی شد.', 'bfm' ),
        );
        return $messages;
    }

    /**
     * تعریف متا باکس
     */
    public function add_meta_box() {
        add_meta_box(
            'bfm_charge_type_details',
            'جزئیات نوع شارژ',
            array($this, 'render_meta_box_content'),
            'bm_charge_type', // برای این CPT
            'normal',
            'high'
        );
    }

    /**
     * رندر فیلدهای داخل متا باکس
     */
    public function render_metabox( $post ) {
        wp_nonce_field( 'bfm_charge_type_meta_box', 'bfm_charge_type_nonce' ); // <<-- nonce به روز شده

        // واکشی داده‌ها
        $block_type_id = get_post_meta( $post->ID, '_bfm_block_type_id', true );
        $amount = get_post_meta( $post->ID, '_bfm_charge_amount', true );
        $discount_qamari = get_post_meta( $post->ID, '_bfm_discount_qamari', true );
        $discount_shamsi = get_post_meta( $post->ID, '_bfm_discount_shamsi', true );
        
        $block_types = get_posts( array( 'post_type' => 'bm_block_type', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );

        echo '<table class="form-table">';
        echo '<tbody>';
        
        // 1. نوع بلوک متصل
        echo '<tr><th><label for="_bfm_block_type_id">' . __( 'نوع بلوک متصل', 'bfm' ) . '</label></th><td>';
        echo '<select name="_bfm_block_type_id" id="_bfm_block_type_id" required>';
        echo '<option value="">' . __( 'انتخاب نوع بلوک...', 'bfm' ) . '</option>';
        foreach ($block_types as $type) {
            echo sprintf('<option value="%d" %s>%s</option>', $type->ID, selected($block_type_id, $type->ID, false), $type->post_title);
        }
        echo '<p class="description">' . __('این شارژ برای کدام نوع بلوک اعمال می‌شود.', 'bfm') . '</p>';
        echo '</select></td></tr>';
        
        // 2. مبلغ شارژ
        echo '<tr><th><label for="_bfm_charge_amount">' . __( 'مبلغ شارژ (تومان)', 'bfm' ) . '</label></th><td>';
        echo '<input type="number" name="_bfm_charge_amount" id="_bfm_charge_amount" value="' . esc_attr( $amount ) . '" min="0" style="width:100%;" required>';
        echo '</td></tr>';

        // 3. مبلغ تخفیف قمری
        echo '<tr><th><label for="_bfm_discount_qamari">' . __( 'مبلغ تخفیف 1 تا 7 هر ماه قمری (تومان)', 'bfm' ) . '</label></th><td>';
        echo '<input type="number" name="_bfm_discount_qamari" id="_bfm_discount_qamari" value="' . esc_attr( $discount_qamari ) . '" min="0" style="width:100%;">';
        echo '</td></tr>';

        // 4. مبلغ تخفیف شمسی
        echo '<tr><th><label for="_bfm_discount_shamsi">' . __( 'مبلغ تخفیف 1 تا 7 هر ماه شمسی (تومان)', 'bfm' ) . '</label></th><td>';
        echo '<input type="number" name="_bfm_discount_shamsi" id="_bfm_discount_shamsi" value="' . esc_attr( $discount_shamsi ) . '" min="0" style="width:100%;">';
        echo '</td></tr>';
        
        echo '</tbody></table>';
    }

    /**
     * ذخیره داده‌های متا باکس 
     */
    public function save_meta( $post_id, $post ) {
        // ** چک nonce به روز شده **
        if ( ! isset( $_POST['bfm_charge_type_nonce'] ) || ! wp_verify_nonce( $_POST['bfm_charge_type_nonce'], 'bfm_charge_type_meta_box' ) ) return; 
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;
        if ( $post->post_type !== 'bm_charge_type' ) return;
        
        // ** جلوگیری از حلقه بی‌پایان **
        remove_action( 'save_post', array( $this, 'save_meta' ), 10 );

        // 1. ذخیره متاها (با چک‌های امنیتی)
        update_post_meta( $post_id, '_bfm_block_type_id', intval( $_POST['_bfm_block_type_id'] ?? 0 ) );
        update_post_meta( $post_id, '_bfm_charge_amount', intval( $_POST['_bfm_charge_amount'] ?? 0 ) );
        update_post_meta( $post_id, '_bfm_discount_qamari', intval( $_POST['_bfm_discount_qamari'] ?? 0 ) );
        update_post_meta( $post_id, '_bfm_discount_shamsi', intval( $_POST['_bfm_discount_shamsi'] ?? 0 ) );

        // ** بازگرداندن هوک **
        add_action( 'save_post', array( $this, 'save_meta' ), 10, 2 );
    }

    /**
     * تابع رندر فرم افزودن سفارشی (New Charge Type)
     */
    public function render_custom_add_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        
        $block_types = get_posts( array( 'post_type' => 'bm_block_type', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $post_url = admin_url('admin-post.php');

        echo '<div class="wrap"><h1>' . __('افزودن نوع شارژ جدید', 'bfm') . '</h1>';

        echo '<form method="post" action="' . esc_url($post_url) . '">';
        wp_nonce_field( 'bfm_create_charge_type_action', 'bfm_create_charge_type_nonce' );
        echo '<input type="hidden" name="action" value="bfm_create_charge_type_post" />';

        echo '<table class="form-table"><tbody>';
        
        // 1. عنوان شارژ
        echo '<tr><th><label for="charge_type_name">' . __( 'عنوان نوع شارژ', 'bfm' ) . '</label></th><td>';
        echo '<input type="text" name="charge_type_name" id="charge_type_name" value="" class="regular-text" required />';
        echo '<p class="description">' . __( 'مثلاً شارژ ۱۰ واحدی، شارژ تجاری.', 'bfm' ) . '</p></td></tr>';
        
        // 2. نوع بلوک متصل
        echo '<tr><th><label for="_bfm_block_type_id">' . __( 'نوع بلوک متصل', 'bfm' ) . '</label></th><td>';
        echo '<select name="_bfm_block_type_id" id="_bfm_block_type_id" required>';
        echo '<option value="">' . __( 'انتخاب نوع بلوک...', 'bfm' ) . '</option>';
        foreach ($block_types as $block_type) {
            echo sprintf('<option value="%d">%s</option>', $block_type->ID, $block_type->post_title);
        }
        echo '<p class="description">' . __('این شارژ برای کدام نوع بلوک اعمال می‌شود.', 'bfm') . '</p>';
        echo '</select></td></tr>';
        
        // 3. مبلغ شارژ
        echo '<tr><th><label for="_bfm_charge_amount">' . __( 'مبلغ شارژ (تومان)', 'bfm' ) . '</label></th><td>';
        echo '<input type="number" name="_bfm_charge_amount" id="_bfm_charge_amount" value="0" min="0" style="width:100%;" required>';
        echo '</td></tr>';

        // 4. مبلغ تخفیف قمری
        echo '<tr><th><label for="_bfm_discount_qamari">' . __( 'مبلغ تخفیف 1 تا 7 هر ماه قمری (تومان)', 'bfm' ) . '</label></th><td>';
        echo '<input type="number" name="_bfm_discount_qamari" id="_bfm_discount_qamari" value="0" min="0" style="width:100%;">';
        echo '</td></tr>';

        // 5. مبلغ تخفیف شمسی
        echo '<tr><th><label for="_bfm_discount_shamsi">' . __( 'مبلغ تخفیف 1 تا 7 هر ماه شمسی (تومان)', 'bfm' ) . '</label></th><td>';
        echo '<input type="number" name="_bfm_discount_shamsi" id="_bfm_discount_shamsi" value="0" min="0" style="width:100%;">';
        echo '</td></tr>';

        echo '</tbody></table>';
        submit_button( __( 'ثبت نوع شارژ جدید', 'bfm' ), 'primary', 'submit', true );
        echo '</form></div>';
    }
    
    /**
     * هندلر پردازش فرم افزودن نوع شارژ
     */
    public function process_custom_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        check_admin_referer( 'bfm_create_charge_type_action', 'bfm_create_charge_type_nonce' );
        
        global $wpdb;
        $charge_type_name = sanitize_text_field( $_POST['charge_type_name'] ?? '' );
        $block_type_id = intval( $_POST['_bfm_block_type_id'] ?? 0 );
        $charge_amount = intval( $_POST['_bfm_charge_amount'] ?? 0 );
        $discount_qamari = intval( $_POST['_bfm_discount_qamari'] ?? 0 );
        $discount_shamsi = intval( $_POST['_bfm_discount_shamsi'] ?? 0 );

        // 1. چک تکراری
        $existing_type = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'bm_charge_type' AND post_status NOT IN ('trash', 'auto-draft')", $charge_type_name));
        if ($existing_type) wp_die(__('خطا: عنوان نوع شارژ تکراری است.', 'bfm'));
        if (empty($charge_type_name)) wp_die(__('خطا: عنوان نمی‌تواند خالی باشد.', 'bfm'));

        // 2. ایجاد CPT
        $new_post_id = wp_insert_post(array('post_title' => $charge_type_name, 'post_status' => 'publish', 'post_type' => 'bm_charge_type'));
        if ( is_wp_error($new_post_id) ) wp_die(__('خطا در ایجاد نوع شارژ: ', 'bfm') . $new_post_id->get_error_message());
        
        // 3. ذخیره متاها
        update_post_meta( $new_post_id, '_bfm_block_type_id', $block_type_id );
        update_post_meta( $new_post_id, '_bfm_charge_amount', $charge_amount );
        update_post_meta( $new_post_id, '_bfm_discount_qamari', $discount_qamari );
        update_post_meta( $new_post_id, '_bfm_discount_shamsi', $discount_shamsi );

        // 4. ریدایرکت
        $redirect_url = admin_url('admin.php?page=bfm-charges');
        wp_redirect( add_query_arg('message', urlencode(__('نوع شارژ با موفقیت ایجاد شد.', 'bfm')), $redirect_url) );
        exit;
    }
}