<?php
/**
 * مدیریت متا باکس و فیلدهای CPT bm_charge_period (عنوان شارژ)
 * نسخه نهایی با جداسازی کامل مسئولیت‌ها برای رفع تداخل
 */
class BFM_Charge_Period_Meta {

    public function __construct() {
        // هوک‌ها برای نمایش فرم‌ها و پردازش فرم افزودن
        add_action( 'add_meta_boxes', array( $this, 'add_charge_period_metabox' ) );
        add_action( 'admin_post_bfm_create_charge_period_post', array( $this, 'process_custom_form' ) );
        
        // هوک برای پردازش‌های بعد از ذخیره (فقط برای ساخت آیدی سفارشی)
        add_action( 'save_post_bm_charge_period', array( $this, 'generate_custom_id_on_save' ), 10, 2 ); 
        
        add_filter( 'post_updated_messages', array( $this, 'custom_post_messages' ) );
    }

    public function custom_post_messages( $messages ) {
        $messages['bm_charge_period'] = [
            1 => __( 'عنوان شارژ با موفقیت به‌روزرسانی شد.', 'bfm' ),
            6 => __( 'عنوان شارژ با موفقیت ایجاد شد.', 'bfm' ), 
        ];
        return $messages;
    }
    
    // فرم ویرایش (فقط نمایش اطلاعات)
    public function add_charge_period_metabox() { 
        add_meta_box('bfm_charge_period_details', __( 'جزئیات عنوان شارژ', 'bfm' ), array( $this, 'render_charge_period_metabox' ), 'bm_charge_period', 'normal', 'high');
    }
    
    public function render_charge_period_metabox( $post ) {
        $fiscal_year_id = get_post_meta( $post->ID, '_bfm_fiscal_year_id', true );
        $activation_date = get_post_meta( $post->ID, '_bfm_activation_date', true );
        ?>
        <table class="form-table">
            <tr><th><label><?php _e( 'سال مالی', 'bfm' ); ?></label></th><td><input type="text" value="<?php echo esc_attr(get_the_title($fiscal_year_id)); ?>" disabled></td></tr>
            <tr><th><label><?php _e( 'تاریخ فعال شدن شارژ', 'bfm' ); ?></label></th><td><input type="text" value="<?php echo esc_attr($activation_date); ?>" disabled></td></tr>
        </table>
        <p class="description"><?php _e('این اطلاعات پس از ایجاد قابل تغییر نیستند.', 'bfm'); ?></p>
        <?php
    }
    
    // فرم افزودن (همراه با جاوا اسکریپت)
    public function render_custom_add_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( 'شما دسترسی لازم را ندارید.' );
        $fiscal_years = get_posts(['post_type' => 'bm_fiscal_year', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'DESC']);
        ?>
        <div class="wrap"><h1><?php _e( 'افزودن عنوان شارژ جدید', 'bfm' ); ?></h1>
            <form method="post" id="bfm-add-charge-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field( 'bfm_create_charge_period_action', 'bfm_create_charge_period_nonce' ); ?>
                <input type="hidden" name="action" value="bfm_create_charge_period_post" />
                <table class="form-table"><tbody>
                    <tr><th><label for="charge_period_name"><?php _e( 'عنوان شارژ', 'bfm' ); ?></label></th><td><input type="text" name="charge_period_name" id="charge_period_name" class="regular-text" required /><p class="description"><?php _e( 'مثلاً شارژ فروردین.', 'bfm' ); ?></p></td></tr>
                    <tr><th><label for="_bfm_fiscal_year_id"><?php _e( 'سال مالی', 'bfm' ); ?></label></th><td><select name="_bfm_fiscal_year_id" id="_bfm_fiscal_year_id" required><option value=""><?php _e( 'انتخاب سال مالی...', 'bfm' ); ?></option><?php foreach ($fiscal_years as $year) echo sprintf('<option value="%d">%s</option>', $year->ID, $year->post_title); ?></select></td></tr>
                    <tr><th><label for="_bfm_activation_date"><?php _e( 'تاریخ فعال شدن شارژ', 'bfm' ); ?></label></th><td><input type="date" name="_bfm_activation_date" id="_bfm_activation_date" value="<?php echo date('Y-m-d'); ?>" required /><p class="description"><?php _e('بدهی این شارژ از این تاریخ محاسبه خواهد شد.', 'bfm'); ?></p></td></tr>
                </tbody></table>
                <?php submit_button( __( 'ثبت عنوان شارژ جدید', 'bfm' ), 'primary' ); ?>
            </form>
        </div>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                $('#bfm-add-charge-form').submit(function() {
                    var dateField = $('#_bfm_activation_date');
                    if (dateField.val() === '') {
                        var today = new Date(), yyyy = today.getFullYear(), mm = String(today.getMonth() + 1).padStart(2, '0'), dd = String(today.getDate()).padStart(2, '0');
                        dateField.val(yyyy + '-' + mm + '-' + dd);
                    }
                });
            });
        </script>
        <?php
    }
    
    /**
     * تابع پردازش فرم افزودن - بسیار ساده شده
     * فقط پست را با متادیتاهای اولیه ایجاد می‌کند.
     */
    public function process_custom_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( 'شما دسترسی لازم را ندارید.' );
        check_admin_referer( 'bfm_create_charge_period_action', 'bfm_create_charge_period_nonce' );
        
        $charge_period_name = sanitize_text_field( $_POST['charge_period_name'] ?? '' );
        if (empty($charge_period_name)) wp_die('خطا: عنوان نمی‌تواند خالی باشد.');

        global $wpdb;
        $existing = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'bm_charge_period' AND post_status NOT IN ('trash', 'auto-draft')", $charge_period_name));
        if ($existing) wp_die('خطا: عنوان شارژ تکراری است.');

        $post_data = [
            'post_title' => $charge_period_name, 'post_status' => 'publish', 'post_type' => 'bm_charge_period',
            'meta_input' => [
                '_bfm_fiscal_year_id'  => intval( $_POST['_bfm_fiscal_year_id'] ?? 0 ),
                '_bfm_activation_date' => sanitize_text_field( $_POST['_bfm_activation_date'] ?? date('Y-m-d') ),
            ]
        ];
        
        $new_post_id = wp_insert_post($post_data, true);
        if (is_wp_error($new_post_id)) wp_die('خطا در ایجاد عنوان شارژ: ' . $new_post_id->get_error_message());
        
        wp_redirect( add_query_arg('message', urlencode('عنوان شارژ با موفقیت ایجاد شد.'), admin_url('admin.php?page=bfm-charges')) );
        exit;
    }

    /**
     * تابع جدید که بعد از ذخیره شدن پست اجرا می‌شود
     * فقط مسئول ساخت آیدی سفارشی است.
     */
    public function generate_custom_id_on_save( $post_id, $post ) {
        // اگر این یک ذخیره خودکار است، کاری نکن
        if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
        // اگر متادیتا از قبل وجود دارد، کاری نکن (فقط یک بار ساخته شود)
        if ( get_post_meta($post_id, '_bfm_custom_charge_id', true) ) return;

        $fiscal_year_id = get_post_meta($post_id, '_bfm_fiscal_year_id', true);
        $activation_date = get_post_meta($post_id, '_bfm_activation_date', true);

        if ($fiscal_year_id && $activation_date) {
            $year_title = get_the_title($fiscal_year_id);
            $year_number = preg_replace('/[^0-9]/', '', $year_title);
            $month_number = date('m', strtotime($activation_date));
            if ($year_number) {
                update_post_meta( $post_id, '_bfm_custom_charge_id', $year_number . $month_number );
            }
        }
    }

    /**
     * تابع save_post قدیمی حذف شد.
     */
}