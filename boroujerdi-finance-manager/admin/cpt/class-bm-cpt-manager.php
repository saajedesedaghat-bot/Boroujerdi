<?php
/**
 * مدیریت تعریف تمام Custom Post Types های افزونه
 */
class BFM_CPT_Manager {

    public function __construct() {
        add_action( 'init', array( $this, 'register_all_cpts' ) );
    }

    public function register_all_cpts() {
        $this->register_block_type_cpt(); 
        $this->register_block_cpt();      
        $this->register_unit_cpt();       
        $this->register_resident_cpt(); 
        $this->register_fiscal_year_cpt(); 
        $this->register_charge_type_cpt(); 
        $this->register_charge_period_cpt(); 
        $this->register_bill_cpt(); 
        $this->register_notification_cpt(); 
    }
    
    /**
     * CPT برای تعریف "نوع بلوک"
     */
    private function register_block_type_cpt() {
        $labels = array(
            'name'                  => _x( 'انواع بلوک', 'Post Type General Name', 'bfm' ),
            'singular_name'         => _x( 'نوع بلوک', 'Post Type Singular Name', 'bfm' ),
            'menu_name'             => __( 'انواع بلوک', 'bfm' ),
            'name_admin_bar'        => __( 'نوع بلوک', 'bfm' ),
            'add_new'               => __( 'افزودن نوع بلوک جدید', 'bfm' ),
            'add_new_item'          => __( 'افزودن نوع بلوک جدید', 'bfm' ),
            'edit_item'             => __( 'ویرایش نوع بلوک', 'bfm' ),
            'new_item'              => __( 'نوع بلوک جدید', 'bfm' ),
            'view_item'             => __( 'مشاهده نوع بلوک', 'bfm' ),
            'search_items'          => __( 'جستجوی نوع بلوک', 'bfm' ),
            'not_found'             => __( 'نوع بلوکی یافت نشد', 'bfm' ),
            'not_found_in_trash'    => __( 'نوع بلوکی در زباله‌دان یافت نشد', 'bfm' ),
            'all_items'             => __( 'همه انواع بلوک', 'bfm' ),
        );
        $args = array(
            'labels' => $labels,
            'supports' => array( 'title' ),
            'public' => false, 
            'show_ui' => true,
            'show_in_menu' => false, // منو توسط ماژول admin-menu کنترل می‌شود
            'publicly_queryable' => false,
            'capability_type' => 'post',
        );
        register_post_type( 'bm_block_type', $args );
    }

    /**
     * CPT برای تعریف "بلوک‌ها"
     */
    private function register_block_cpt() {
        $labels = array(
            'name' => _x( 'بلوک‌ها', 'Post Type General Name', 'bfm' ),
            'singular_name' => _x( 'بلوک', 'Post Type Singular Name', 'bfm' ),
            'add_new_item' => __( 'افزودن بلوک جدید', 'bfm' ),
            'edit_item' => __( 'ویرایش بلوک', 'bfm' ),
            'all_items' => __( 'همه بلوک‌ها', 'bfm' ),
            'not_found' => __( 'بلوکی یافت نشد', 'bfm' ),
        );
        $args = array(
            'labels' => $labels,
            'supports' => array( ), // ** حذف پشتیبانی از عنوان **
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'publicly_queryable' => false,
            'capability_type' => 'post',
        );
        register_post_type( 'bm_block', $args );
    }

    /**
     * CPT برای تعریف "واحدها"
     */
    private function register_unit_cpt() {
        $labels = array(
            'name'                  => _x( 'واحدها', 'Post Type General Name', 'bfm' ),
            'singular_name'         => _x( 'واحد', 'Post Type Singular Name', 'bfm' ),
            'add_new_item'          => __( 'افزودن واحد جدید', 'bfm' ),
            'edit_item'             => __( 'ویرایش واحد', 'bfm' ),
            'all_items'             => __( 'همه واحدها', 'bfm' ),
            'uploaded_to_this_item' => __( 'متصل به این واحد', 'bfm' ),
            'not_found'             => __( 'واحدی یافت نشد', 'bfm' ),
            'new_item'              => __( 'افزودن واحد جدید', 'bfm' ),
            'view_item'             => __( 'مشاهده واحد', 'bfm' ),
        );
        $args = array(
            'labels' => $labels,
            'supports' => array( ), // <<-- حذف پشتیبانی از عنوان
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'publicly_queryable' => false,
            'capability_type' => 'post',
        );
        register_post_type( 'bm_unit', $args );
    }
    
    
    /**
     * CPT برای تعریف "ساکنین" (هدف: فقط برای پیوند به User و Unit)
     */
    private function register_resident_cpt() {
        $labels = array(
            'name'                  => _x( 'پروفایل ساکنین', 'Post Type General Name', 'bfm' ),
            'singular_name'         => _x( 'پروفایل ساکن', 'Post Type Singular Name', 'bfm' ),
            'menu_name'             => __( 'پروفایل‌های ساکن', 'bfm' ),
            'name_admin_bar'        => __( 'پروفایل ساکن', 'bfm' ),
            'add_new'               => __( 'افزودن پروفایل جدید', 'bfm' ),
            'add_new_item'          => __( 'افزودن ساکن جدید', 'bfm' ), // <<-- مهم
            'edit_item'             => __( 'ویرایش ساکن', 'bfm' ), // <<-- مهم
            'new_item'              => __( 'ساکن جدید', 'bfm' ),
            'view_item'             => __( 'مشاهده پروفایل', 'bfm' ),
            'search_items'          => __( 'جستجوی ساکن', 'bfm' ),
            'not_found'             => __( 'ساکنی یافت نشد', 'bfm' ),
            'not_found_in_trash'    => __( 'ساکنی در زباله‌دان یافت نشد', 'bfm' ),
            'all_items'             => __( 'همه پروفایل‌ها', 'bfm' ),
        );
        $args = array(
            'labels' => $labels,
            'supports' => array( ), 
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false, 
            'publicly_queryable' => false,
            'capability_type' => 'post',
        );
        register_post_type( 'bm_resident', $args );
    }
      
    /**
     * CPT برای تعریف "سال مالی"
     */
    private function register_fiscal_year_cpt() {
        $labels = array(
            'name' => _x( 'سال‌های مالی', 'Post Type General Name', 'bfm' ),
            'singular_name' => _x( 'سال مالی', 'Post Type Singular Name', 'bfm' ),
            'add_new_item' => __( 'افزودن سال مالی جدید', 'bfm' ),
            'edit_item' => __( 'ویرایش سال مالی', 'bfm' ),
            'all_items' => __( 'همه سال‌های مالی', 'bfm' ),
        );
        $args = array(
            'labels' => $labels,
            'supports' => array( 'title' ),
            'public' => false, 
            'show_ui' => true, 
            'show_in_menu' => false,
            'publicly_queryable' => false,
        );
        register_post_type( 'bm_fiscal_year', $args );
    }

    /**
     * CPT برای تعریف "نوع شارژ" (مبلغ شارژ + تخفیف)
     */
    private function register_charge_type_cpt() {
        $labels = array(
            'name' => _x( 'انواع شارژ', 'Post Type General Name', 'bfm' ),
            'singular_name' => _x( 'نوع شارژ', 'Post Type Singular Name', 'bfm' ),
            'add_new_item' => __( 'افزودن نوع شارژ جدید', 'bfm' ),
            'edit_item' => __( 'ویرایش نوع شارژ', 'bfm' ),
            'all_items' => __( 'همه انواع شارژ', 'bfm' ),
        );
        $args = array(
            'labels' => $labels,
            'supports' => array( 'title' ),
            'public' => false, 
            'show_ui' => true, 
            'show_in_menu' => false,
            'publicly_queryable' => false,
        );
        register_post_type( 'bm_charge_type', $args );
    }

    /**
     * CPT برای تعریف "عنوان شارژ" (مثلا شارژ فروردین 1404)
     */
    private function register_charge_period_cpt() {
        $labels = array(
            'name' => _x( 'عناوین شارژ', 'Post Type General Name', 'bfm' ),
            'singular_name' => _x( 'عنوان شارژ', 'Post Type Singular Name', 'bfm' ),
            'add_new_item' => __( 'افزودن عنوان شارژ جدید', 'bfm' ),
            'edit_item' => __( 'ویرایش عنوان شارژ', 'bfm' ),
            'all_items' => __( 'همه عناوین شارژ', 'bfm' ),
        );
    $args = array(
        'labels' => $labels,
        'supports' => array( 'title' ),
        'public' => false, 
        'show_ui' => true, 
        'show_in_menu' => false,
        'publicly_queryable' => false,
        'capabilities' => array(
            'delete_post' => 'delete_bm_charge_period', // استفاده از یک قابلیت سفارشی
        ),
        'map_meta_cap' => true, // این برای کار کردن صحیح قابلیت‌های سفارشی لازم است
    );
    register_post_type( 'bm_charge_period', $args );
}

    /**
     * CPT برای تعریف "قبوض" (مشترک ساختمان)
     */
    private function register_bill_cpt() {
        $labels = array(
            'name' => _x( 'قبوض مجتمع', 'Post Type General Name', 'bfm' ),
            'singular_name' => _x( 'قبض', 'Post Type Singular Name', 'bfm' ),
            'add_new_item' => __( 'افزودن قبض جدید', 'bfm' ),
            'edit_item' => __( 'ویرایش قبض', 'bfm' ),
            'all_items' => __( 'همه قبوض', 'bfm' ),
        );
        $args = array(
            'labels' => $labels,
            'supports' => array( 'title', 'editor' ), // عنوان، متن: توضیحات
            'public' => false, 
            'show_ui' => true, 
            'show_in_menu' => false,
            'publicly_queryable' => false,
        );
        register_post_type( 'bm_bill', $args );
    }

    /**
     * CPT برای تعریف "اعلان‌ها"
     */
    private function register_notification_cpt() {
        $labels = array(
            'name' => _x( 'اعلان‌ها', 'Post Type General Name', 'bfm' ),
            'singular_name' => _x( 'اعلان', 'Post Type Singular Name', 'bfm' ),
            'add_new_item' => __( 'افزودن اعلان جدید', 'bfm' ),
            'edit_item' => __( 'ویرایش اعلان', 'bfm' ),
            'all_items' => __( 'همه اعلان‌ها', 'bfm' ),
        );
        $args = array(
            'labels' => $labels,
            'supports' => array( 'title', 'editor', 'custom-fields' ), // عنوان، متن اعلان
            'supports' => array( 'title', 'editor', 'custom-fields', 'thumbnail' ), // <<-- اضافه شدن thumbnail
            'public' => false, 
            'show_ui' => true, 
            'show_in_menu' => false,
            'publicly_queryable' => false,
        );
        register_post_type( 'bm_notification', $args );
    }
        /**
     * CPT: لاگ خطاها (پنهان)
     */
    private function register_error_log_cpt() { // <<-- متد جدید
        register_post_type( 'bm_error_log',
            array(
                'labels' => array(
                    'name' => __( 'لاگ خطاها', 'bfm' ),
                    'singular_name' => __( 'لاگ خطا', 'bfm' ),
                ),
                'public' => false, 
                'show_ui' => true, 
                'show_in_menu' => 'bfm-dashboard', 
                'capability_type' => 'post',
                'capabilities' => array(
                    'create_posts' => 'do_not_allow', 
                    'delete_posts' => 'bm_super_admin',
                ),
                'map_meta_cap' => true, // <<-- حیاتی برای رفع Notice
                'supports' => array( 'title', 'editor' ),
            )
        );
    }
}