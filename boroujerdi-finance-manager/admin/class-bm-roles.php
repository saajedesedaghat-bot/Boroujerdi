<?php
/**
 * مدیریت نقش‌های کاربری سفارشی برای افزونه
 */

class BFM_Roles_Manager {

    public function add_custom_roles() {
        // قابلیت‌های پایه برای همه نقش‌های مدیریتی ما
        $finance_caps = array(
            'read'                   => true,
            'upload_files'           => true,
        );

        // 1. نقش مدیر کل مجتمع
        add_role(
            'bm_super_admin',
            __( 'مدیر کل مجتمع', 'bfm' ),
            array_merge( get_role('administrator')->capabilities, $finance_caps, array(
                'manage_bfm_settings'    => true, // دسترسی به تنظیمات اصلی
                'manage_all_data'        => true, // دسترسی کامل به همه داده‌ها
                'manage_finance_data'    => true, // دسترسی مالی کامل
                'manage_users'           => true, // دسترسی به مدیریت کاربران
            ) )
        );

        // 2. نقش مدیر بلوک (نیاز به فیلتر داده‌ها در کد دارد) 
        add_role(
            'bm_block_admin',
            __( 'مدیر بلوک', 'bfm' ),
            array_merge( $finance_caps, array(
                'read_bfm_admin_pages'   => true, // دسترسی به منوهای اصلی افزونه (بدون قابلیت ویرایش)
                'manage_block_data'      => true, // قابلیت ویرایش داده‌های بلوک خودش
                'manage_finance_data'    => true, // مشاهده گزارشات مالی
                'edit_notifications'     => true, // ویرایش/ایجاد اعلان
            ) )
        );
        
        // 3. نقش مدیر مالی
        add_role(
            'bm_finance_manager',
            __( 'مدیر مالی', 'bfm' ),
            array_merge( $finance_caps, array(
                'manage_finance_data'    => true, // مشاهده گزارشات مالی
                'manage_bills_charges'   => true, // دسترسی به مدیریت قبوض و شارژ
                'edit_payments'          => true, // ویرایش/حذف پرداخت‌ها
            ) )
        );
        
        // 4. نقش ساکن مجتمع
        add_role(
            'bm_resident_role',
            __( 'ساکن مجتمع', 'bfm' ),
            array(
                'read'                   => true, 
            )
        );
        
        // ** تنظیم قابلیت‌های پایه وردپرس برای نقش‌های جدید **
        $editor = get_role('editor');
        if ($editor) {
             // به Editor هم دسترسی مالی می‌دهیم تا بتواند صفحات ما را ببیند
             $editor->add_cap('manage_finance_data'); 
        }
    }

    public function remove_custom_roles() {
        remove_role( 'bm_super_admin' );
        remove_role( 'bm_block_admin' );
        remove_role( 'bm_finance_manager' );
        remove_role( 'bm_resident_role' );
        
        // حذف قابلیت‌ها از نقش‌های پیش‌فرض
        $editor = get_role('editor');
        if ($editor) {
             $editor->remove_cap('manage_finance_data');
        }
    }
}