<?php
/**
 * مدیریت متا باکس و فیلدهای CPT bm_block_type (انواع بلوک)
 */
class BFM_Block_Type_Meta {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) );
        add_action( 'save_post', array( $this, 'save_meta' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) ); 
        add_filter( 'post_updated_messages', array( $this, 'custom_post_messages' ) ); 
    }
    
    public function custom_post_messages( $messages ) {
        global $post;
        $messages['bm_block_type'] = array(
            0 => '', 
            1 => __( 'نوع بلوک با موفقیت به‌روزرسانی شد.', 'bfm' ),
            4 => __( 'نوع بلوک با موفقیت به‌روزرسانی شد.', 'bfm' ),
            6 => __( 'نوع بلوک با موفقیت ایجاد شد.', 'bfm' ), 
        );
        return $messages;
    }

    public function enqueue_scripts() {
        global $post_type;
        if ( $post_type === 'bm_block_type' ) {
            // ** پنهان کردن باکس‌های پیش‌فرض وردپرس (فقط عنوان را نگه می‌داریم) **
            echo '<style type="text/css">
                #postdivrich, #minor-publishing-actions, #visibility, #submitdiv .misc-pub-section:not(.misc-pub-curtime), #wp-content-editor-tools, #post-status-info {
                    display: none !important;
                }
            </style>';
        }
    }

    /**
     * تعریف متا باکس (بدون فیلد، فقط برای حذف عنوان پیش‌فرض)
     */
    public function add_metabox() {
        // این متا باکس را حذف می‌کنیم، چون تنها فیلد title است که توسط وردپرس هندل می‌شود.
        // ما فقط باید مطمئن شویم که save_meta به درستی کار می‌کند.
    }

    /**
     * رندر فیلدهای داخل متا باکس (حذف شد)
     */
    public function render_metabox( $post ) {
        // این تابع دیگر لازم نیست، چون فقط عنوان باقی مانده است.
    }

    /**
     * ذخیره داده‌های متا باکس (فقط برای چک‌های امنیتی)
     */
    public function save_meta( $post_id, $post ) {
        // ** توجه: هیچ فیلد سفارشی برای ذخیره وجود ندارد، اما چک‌های امنیتی را نگه می‌داریم **
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;
        if ( $post->post_type !== 'bm_block_type' ) return;
        
        // جلوگیری از حلقه بی‌پایان
        remove_action( 'save_post', array( $this, 'save_meta' ), 10 );
        
        // ** هیچ متایی ذخیره نمی‌شود **

        // بازگرداندن هوک
        add_action( 'save_post', array( $this, 'save_meta' ), 10, 2 );
    }
}