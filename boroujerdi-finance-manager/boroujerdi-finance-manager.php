<?php
/**
 * Plugin Name: 0 مدیریت مجتمع
 * Description: مدیریت امور مالی و اطلاع رسانی مجتمع
 * Version: 1.4
 * Author: MohSed
 */

if (!defined('ABSPATH')) {
    exit; // امنیت
}

// ===================================================================
// بارگذاری Composer Autoloader
// ===================================================================
if (file_exists(plugin_dir_path(__FILE__) . 'vendor/autoload.php')) {
    require_once plugin_dir_path(__FILE__) . 'vendor/autoload.php';
}

// ===================================================================
// 1. تعریف ثابت‌ها
// ===================================================================
define('BFM_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('BFM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BFM_DAILY_CHARGE_EVENT', 'bfm_create_daily_charge_records');

// ===================================================================
// 2. بارگذاری فایل‌های ضروری برای هوک‌ها
// ===================================================================
require_once BFM_PLUGIN_PATH . 'admin/class-bm-roles.php';
require_once BFM_PLUGIN_PATH . 'includes/class-bm-database.php';

// ===================================================================
// 3. ثبت هوک‌های اصلی افزونه (فعال‌سازی، غیرفعال‌سازی، کران)
// ===================================================================
register_activation_hook(__FILE__, 'bfm_plugin_activation_handler');
register_deactivation_hook(__FILE__, 'bfm_plugin_deactivation_handler');
add_action(BFM_DAILY_CHARGE_EVENT, 'bfm_create_charge_records_for_activated_periods');

/**
 * تابع اصلی برای اجرا هنگام فعال‌سازی افزونه.
 */
function bfm_plugin_activation_handler() {
    $roles = new BFM_Roles_Manager();
    $roles->add_custom_roles();
    $database = new BFM_Database_Manager();
    $database->create_custom_tables();
    if (!wp_next_scheduled(BFM_DAILY_CHARGE_EVENT)) {
        wp_schedule_event(strtotime('tomorrow midnight'), 'daily', BFM_DAILY_CHARGE_EVENT);
    }
}

/**
 * تابع اصلی برای اجرا هنگام غیرفعال‌سازی افزونه.
 */
function bfm_plugin_deactivation_handler() {
    $roles = new BFM_Roles_Manager();
    $roles->remove_custom_roles();
    wp_clear_scheduled_hook(BFM_DAILY_CHARGE_EVENT);
}

// ===================================================================
// 4. بارگذاری هسته اصلی افزونه
// ===================================================================
add_action('plugins_loaded', 'bfm_run_plugin_core');

function bfm_run_plugin_core() {
    // بارگذاری سایر کلاس‌ها
    require_once BFM_PLUGIN_PATH . 'includes/class-bm-payment-processor.php';
    require_once BFM_PLUGIN_PATH . 'includes/class-bm-expense-processor.php';
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-admin-menu.php';
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';
    require_once BFM_PLUGIN_PATH . 'includes/class-bm-google-sheets.php';
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-cpt-manager.php';
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-block-meta.php';
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-unit-meta.php';
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-resident-meta.php';
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-charge-type-meta.php';
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-charge-period-meta.php';
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-bill-meta.php';
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-notification-meta.php';
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-block-type-meta.php';

    // ایجاد نمونه از کلاس‌ها
    new BFM_CPT_Manager();
    new BFM_Block_Meta();
    new BFM_Unit_Meta();
    new BFM_Resident_Meta();
    new BFM_Charge_Type_Meta();
    new BFM_Charge_Period_Meta();
    new BFM_Bill_Meta();
    new BFM_Notification_Meta();
    new BFM_Block_Type_Meta();

    // ثبت هوک‌های مربوط به پنل مدیریت
    add_action('admin_menu', ['BFM_Admin_Menu', 'register_menus']);
    add_action('admin_menu', 'BFM_Admin_Menu::update_menu_name');
    add_action('admin_enqueue_scripts', 'bfm_enqueue_admin_assets');
    add_filter('admin_title', ['BFM_Admin_Menu', 'custom_admin_title'], 10, 2);
    
    // ثبت سایر هوک‌ها و فیلترها
    add_filter('upload_mimes', 'bfm_allow_json_mime_type');
    
    // ثبت هوک‌های admin-post
    add_action('admin_post_bfm_delete_payment', 'bfm_handle_delete_payment');
    add_action('admin_post_bfm_delete_charge_period', 'bfm_handle_delete_charge_period');
    add_action('admin_post_bfm_delete_bill', 'bfm_handle_delete_bill');
    add_action('admin_post_bfm_delete_resident', 'bfm_handle_delete_resident');
    add_action('admin_post_bfm_delete_expense', 'bfm_handle_delete_expense');
    add_action('admin_post_bfm_update_resident_user', 'bfm_handle_update_resident_user');
    add_action('admin_post_bfm_delete_unit', 'bfm_handle_delete_unit');
    add_action('admin_post_bfm_delete_block', 'bfm_handle_delete_block');
    add_action('admin_post_bfm_export_data', 'bfm_handle_export_data');
    add_action('admin_post_bfm_google_export', 'bfm_handle_google_export');
    add_action('admin_post_bfm_purge_data', 'bfm_handle_purge_data');
    add_action('admin_post_bfm_create_unit_post', 'bfm_handle_create_unit_post');
    add_action('admin_post_bfm_create_block_post', 'bfm_handle_create_block_post');
    add_action('admin_post_bfm_create_charge_type_post', 'bfm_handle_create_charge_type_post');
    add_action('admin_post_bfm_create_charge_period_post', 'bfm_handle_create_charge_period_post');
    add_action('admin_post_bfm_create_bill_post', 'bfm_handle_create_bill_post');
    add_action('admin_post_bfm_create_fiscal_year_post', 'bfm_handle_create_fiscal_year_post');
    add_action('admin_post_bfm_create_notification_post', 'bfm_handle_create_notification_post');

    // هوک AJAX
    add_action('wp_ajax_bfm_fetch_unpaid_debts', 'bfm_fetch_unpaid_debts_ajax_handler');
    add_action('admin_post_bfm_empty_trash', 'bfm_handle_empty_trash');

}

// ===================================================================
// 5. تعریف توابع کمکی و هندلرها
// ===================================================================

function bfm_allow_json_mime_type($mimes) {
    $mimes['json'] = 'application/json';
    return $mimes;
}

if (!function_exists('bfm_get_safe_title')) {
    function bfm_get_safe_title($post_id) {
        if (is_null($post_id) || (int)$post_id === 0) return '—';
        $title = get_the_title((int)$post_id);
        return (string)$title ?: '—';
    }
}

function bfm_enqueue_admin_assets() {
    wp_enqueue_style('bfm-admin-style', BFM_PLUGIN_URL . 'css/style.css', [], '1.4');
}

// === تمام توابع هندلر شما در اینجا قرار می‌گیرند ===

function bfm_handle_create_unit_post() {
    if ( ! current_user_can( 'bm_super_admin' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
    check_admin_referer( 'bfm_create_unit_action' );
    global $wpdb;
    $unit_number = sanitize_text_field( $_POST['unit_number'] ?? '' );
    $block_id = intval( $_POST['_bfm_block_id'] ?? 0 );
    $occupancy_type = sanitize_key( $_POST['_bfm_occupancy_type'] ?? 'unknown' );
    if (!empty($unit_number)) {
        $existing_unit = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'bm_unit' AND post_status NOT IN ('trash', 'auto-draft')", $unit_number));
        if ($existing_unit) wp_die(__('خطا: شماره واحد تکراری است. لطفاً به صفحه قبل بازگردید.', 'bfm'));
    } else {
        wp_die(__('خطا: شماره واحد نمی‌تواند خالی باشد. لطفاً به صفحه قبل بازگردید.', 'bfm'));
    }
    $post_data = ['post_title' => $unit_number, 'post_status' => 'publish', 'post_type' => 'bm_unit'];
    $new_post_id = wp_insert_post($post_data);
    if (is_wp_error($new_post_id)) wp_die(__('خطا در ایجاد واحد: ', 'bfm') . $new_post_id->get_error_message());
    update_post_meta($new_post_id, '_bfm_block_id', $block_id);
    update_post_meta($new_post_id, '_bfm_occupancy_type', $occupancy_type);
    wp_redirect(add_query_arg('message', urlencode(__('واحد با موفقیت ایجاد شد.', 'bfm')), admin_url('admin.php?page=bfm-units')));
    exit;
}

function bfm_handle_create_block_post() {
    $block_meta = new BFM_Block_Meta();
    $block_meta->process_custom_form();
}

function bfm_handle_create_charge_type_post() { 
    $charge_type_meta = new BFM_Charge_Type_Meta();
    $charge_type_meta->process_custom_form();
}

function bfm_handle_create_charge_period_post() {
    $charge_period_meta = new BFM_Charge_Period_Meta();
    $charge_period_meta->process_custom_form();
}

function bfm_handle_create_bill_post() { 
    $bill_meta = new BFM_Bill_Meta();
    $bill_meta->process_custom_form();
}

function bfm_handle_create_fiscal_year_post() { 
    $fiscal_year_meta = new BFM_Fiscal_Year_Meta();
    $fiscal_year_meta->process_custom_form();
}

function bfm_handle_create_notification_post() {
    $notification_meta = new BFM_Notification_Meta();
    $notification_meta->process_custom_form();
}

function bfm_handle_purge_data() {
    if (!current_user_can('bm_super_admin')) wp_die(__('شما دسترسی لازم برای این عملیات را ندارید.', 'bfm'));
    check_admin_referer('bfm_purge_nonce');
    global $wpdb;
    $cpts_to_purge = ['bm_unit', 'bm_block', 'bm_charge_period', 'bm_bill', 'bm_error_log', 'bm_resident', 'bm_charge_type', 'bm_block_type', 'bm_fiscal_year', 'bm_notification'];
    $custom_tables = ['bm_charge_records', 'bm_bill_records', 'bm_payments', 'bm_expenses'];
    $roles_to_clean = ['bm_resident_role', 'bm_block_admin'];
    $user_ids_to_clean = [];
    foreach ($roles_to_clean as $role) {
        $users = get_users(['role' => $role, 'fields' => 'ID']);
        $user_ids_to_clean = array_merge($user_ids_to_clean, $users);
    }
    require_once(ABSPATH . 'wp-admin/includes/user.php');
    foreach (array_unique($user_ids_to_clean) as $user_id) wp_delete_user($user_id);
    foreach ($cpts_to_purge as $cpt) {
        $posts_to_delete = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", $cpt));
        foreach ($posts_to_delete as $post_id) wp_delete_post($post_id, true);
    }
    foreach ($custom_tables as $table) $wpdb->query("TRUNCATE TABLE {$wpdb->prefix}{$table}");
    wp_redirect(add_query_arg('data_purged', 1, admin_url('admin.php?page=bfm-dashboard')));
    exit;
}

function bfm_handle_delete_payment() { 
    $payment_id = intval($_REQUEST['payment_id'] ?? 0);
    if (!current_user_can('manage_finance_data') || $payment_id === 0) wp_die(__('شما دسترسی لازم برای این عملیات را ندارید.', 'bfm'));
    check_admin_referer('bfm_delete_payment_' . $payment_id);
    $deleted = BFM_Payment_Processor::delete_payment($payment_id);
    wp_redirect(add_query_arg('deleted', $deleted ? 1 : 0, admin_url('admin.php?page=bfm-payments')));
    exit;
}

function bfm_handle_delete_block() { 
    $post_id = intval($_REQUEST['post_id'] ?? 0);
    if (!current_user_can('bm_super_admin') || $post_id === 0) wp_die(__('شما دسترسی لازم برای حذف بلوک را ندارید.', 'bfm'));
    check_admin_referer('bfm_delete_block_' . $post_id);
    global $wpdb;
    $wpdb->delete($wpdb->postmeta, ['meta_key' => '_bfm_block_id', 'meta_value' => $post_id], ['%s', '%d']);
    $deleted = wp_delete_post($post_id);
    wp_redirect(add_query_arg('deleted', $deleted ? 1 : 0, admin_url('admin.php?page=bfm-blocks')));
    exit;
}

function bfm_handle_delete_unit() {
    $post_id = intval($_REQUEST['post_id'] ?? 0);
    if (!current_user_can('bm_super_admin') || $post_id === 0) wp_die(__('شما دسترسی لازم برای حذف واحد را ندارید.', 'bfm'));
    check_admin_referer('bfm_delete_unit_' . $post_id);
    global $wpdb;
    $wpdb->delete($wpdb->usermeta, ['meta_key' => '_bfm_unit_id', 'meta_value' => $post_id], ['%s', '%d']);
    $deleted = wp_delete_post($post_id, true);
    wp_redirect(add_query_arg('deleted', $deleted ? 1 : 0, admin_url('admin.php?page=bfm-units')));
    exit;
}

function bfm_handle_delete_charge_period() {
    $post_id = intval($_REQUEST['post_id'] ?? 0);
    if (!current_user_can('bm_super_admin') || $post_id === 0) wp_die(__('شما دسترسی لازم برای حذف شارژ را ندارید.', 'bfm'));
    check_admin_referer('bfm_delete_charge_period_' . $post_id);
    global $wpdb;
    $wpdb->delete($wpdb->prefix . 'bm_charge_records', ['charge_period_id' => $post_id], ['%d']);
    $deleted = wp_delete_post($post_id, true);
    wp_redirect(add_query_arg('deleted', $deleted ? 1 : 0, admin_url('admin.php?page=bfm-charges')));
    exit;
}

function bfm_handle_delete_bill() {
    $post_id = intval($_REQUEST['post_id'] ?? 0);
    if (!current_user_can('bm_super_admin') || $post_id === 0) wp_die(__('شما دسترسی لازم برای حذف قبض را ندارید.', 'bfm'));
    check_admin_referer('bfm_delete_bill_' . $post_id);
    global $wpdb;
    $wpdb->delete($wpdb->prefix . 'bm_bill_records', ['bill_id' => $post_id], ['%d']);
    $deleted = wp_delete_post($post_id, true);
    wp_redirect(add_query_arg('deleted', $deleted ? 1 : 0, admin_url('admin.php?page=bfm-bills')));
    exit;
}

function bfm_handle_delete_resident() {
    $user_id_to_delete = intval($_REQUEST['user_id'] ?? 0);
    if (!current_user_can('bm_super_admin') || $user_id_to_delete === 0) wp_die(__('شما دسترسی لازم برای حذف ساکن را ندارید.', 'bfm'));
    check_admin_referer('delete_resident_user_' . $user_id_to_delete);
    global $wpdb;
    $linked_resident_post = get_posts(['post_type' => 'bm_resident', 'meta_key' => '_bfm_linked_user_id', 'meta_value' => $user_id_to_delete, 'posts_per_page' => 1, 'fields' => 'ids']);
    $resident_post_id = !empty($linked_resident_post) ? $linked_resident_post[0] : 0;
    if ($resident_post_id > 0) {
        $wpdb->delete($wpdb->postmeta, ['meta_key' => '_bfm_unit_owner_id', 'meta_value' => $resident_post_id]);
        $wpdb->delete($wpdb->postmeta, ['meta_key' => '_bfm_unit_tenant_id', 'meta_value' => $resident_post_id]);
        wp_delete_post($resident_post_id, true);
    }
    $wpdb->delete($wpdb->usermeta, ['user_id' => $user_id_to_delete, 'meta_key' => '_bfm_unit_id']);
    $wpdb->delete($wpdb->usermeta, ['user_id' => $user_id_to_delete, 'meta_key' => '_bfm_occupancy_type']);
    require_once(ABSPATH . 'wp-admin/includes/user.php');
    $deleted = !is_wp_error(wp_delete_user($user_id_to_delete));
    wp_redirect(add_query_arg('deleted', $deleted ? 1 : 0, admin_url('admin.php?page=bfm-residents-list')));
    exit;
}

function bfm_handle_update_resident_user() {
    $user_id = intval($_POST['user_id'] ?? 0);
    if (!current_user_can('edit_user', $user_id) || $user_id === 0) wp_die(__('شما دسترسی لازم برای به روزرسانی این کاربر را ندارید.', 'bfm'));
    check_admin_referer('bfm-update-resident_' . $user_id);
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-resident-meta.php';
    $resident_meta = new BFM_Resident_Meta();
    $new_mobile = sanitize_text_field($_POST['user_mobile'] ?? '');
    $display_name = sanitize_text_field($_POST['display_name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $unit_id = intval($_POST['_bfm_unit_id'] ?? 0);
    $occupancy_type = sanitize_key($_POST['_bfm_occupancy_type'] ?? '');
    $conflict_check = $resident_meta->check_unit_conflict($unit_id, $occupancy_type, $user_id);
    if (is_wp_error($conflict_check)) {
        wp_redirect(add_query_arg('user_update_error', urlencode($conflict_check->get_error_message()), admin_url('admin.php?page=bfm-edit-resident&user_id=' . $user_id)));
        exit;
    }
    $user_data_update = ['ID' => $user_id, 'user_email' => $email, 'display_name' => $display_name, 'first_name' => $display_name];
    $user_object = get_userdata($user_id);
    if ($user_object && $user_object->user_login !== $new_mobile) $user_data_update['user_login'] = $new_mobile;
    $updated_user_id = wp_update_user($user_data_update);
    if (is_wp_error($updated_user_id)) {
        wp_redirect(add_query_arg('user_update_error', urlencode(__('خطا در به روزرسانی کاربر: ', 'bfm') . $updated_user_id->get_error_message()), admin_url('admin.php?page=bfm-edit-resident&user_id=' . $user_id)));
        exit;
    }
    $resident_meta->save_resident_user_meta($user_id);
    wp_redirect(admin_url('admin.php?page=bfm-residents-list&user_update_success=1'));
    exit;
}

function bfm_handle_delete_expense() { 
    $expense_id = intval($_REQUEST['expense_id'] ?? 0);
    if (!current_user_can('manage_finance_data') || $expense_id === 0) wp_die(__('شما دسترسی لازم برای حذف هزینه را ندارید.', 'bfm'));
    check_admin_referer('bfm_delete_expense_' . $expense_id);
    $deleted = BFM_Expense_Processor::delete_expense($expense_id);
    wp_redirect(add_query_arg('deleted', $deleted ? 1 : 0, admin_url('admin.php?page=bfm-expenses')));
    exit;
}

function bfm_fetch_unpaid_debts_ajax_handler() {
    check_ajax_referer('bfm_fetch_debts_nonce', 'nonce');
    if (!current_user_can('manage_finance_data')) wp_send_json_error('دسترسی لازم نیست');
    global $wpdb;
    $unit_id = intval($_POST['unit_id'] ?? 0);
    $debt_type = sanitize_key($_POST['debt_type'] ?? 'charge');
    if (!$unit_id) wp_send_json_error('شناسه واحد نامعتبر');
    $table = $debt_type === 'charge' ? $wpdb->prefix . 'bm_charge_records' : $wpdb->prefix . 'bm_bill_records';
    $post_table = $wpdb->posts;
    $query = $wpdb->prepare("SELECT r.id AS record_id, IF(p.post_title IS NOT NULL, p.post_title, 'N/A') as title, IF(r.final_amount IS NOT NULL, r.final_amount, r.unit_share) as amount FROM {$table} AS r JOIN {$post_table} AS p ON (r.charge_period_id = p.ID OR r.bill_id = p.ID) WHERE r.unit_id = %d AND r.is_paid = 0 ORDER BY p.post_title ASC", $unit_id);
    $debts = $wpdb->get_results($query);
    wp_send_json_success($debts);
}

function bfm_handle_export_data() {
    if (!current_user_can('manage_finance_data')) wp_die(__('شما دسترسی لازم برای این عملیات را ندارید.', 'bfm'));
    if (!isset($_REQUEST['_wpnonce']) || !wp_verify_nonce($_REQUEST['_wpnonce'], 'bfm_export_nonce')) wp_die(__('لینک امنیتی نامعتبر یا منقضی شده است.', 'bfm'));
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-admin-menu.php';
    $report_type = strtolower($_REQUEST['report_type'] ?? '');
    switch ($report_type) {
        case 'charges': $data_to_export = BFM_Admin_Menu::get_charges_report_data(); break;
        case 'debtors': $data_to_export = BFM_Admin_Menu::get_debtors_report_data(); break;
        case 'expenses': $data_to_export = (new BFM_Expenses_List_Table())->get_all_items(); break;
        case 'residents': $data_to_export = (new BFM_Residents_List_Table())->get_all_items(); break;
        case 'payments': $data_to_export = (new BFM_Payments_List_Table())->get_all_items(); break;
        default: wp_redirect(add_query_arg('export_error', 'invalid_type', admin_url('admin.php?page=bfm-finance'))); exit;
    }
    if (empty($data_to_export)) {
        wp_redirect(add_query_arg('export_error', 'no_data', admin_url('admin.php?page=bfm-finance'))); exit;
    }
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="export-' . $report_type . '-' . date('Ymd-His') . '.csv"');
    $output = fopen('php://output', 'w');
    fprintf($output, "\xEF\xBB\xBF");
    fputcsv($output, array_keys($data_to_export[0]));
    foreach ($data_to_export as $row) fputcsv($output, array_map(fn($v) => is_scalar($v) ? (string)$v : '', $row));
    fclose($output);
    exit;
}


/**
 * هندلر برای خالی کردن زباله‌دان یک نوع پست خاص (CPT).
 */
function bfm_handle_empty_trash() {
    // 1. بررسی دسترسی و امنیت
    if ( ! current_user_can('edit_others_posts') ) {
        wp_die('شما دسترسی لازم برای این کار را ندارید.');
    }

    // 2. گرفتن نوع پست از URL و اعتبارسنجی آن
    $post_type = isset($_GET['post_type']) ? sanitize_key($_GET['post_type']) : '';
    if ( empty($post_type) || !post_type_exists($post_type) ) {
        wp_die('نوع پست نامعتبر است.');
    }
    
    // 3. چک کردن Nonce برای امنیت
    check_admin_referer('bfm_empty_trash_' . $post_type);

    // 4. پیدا کردن تمام پست‌های داخل زباله‌دان برای این نوع پست
    $trashed_posts = get_posts([
        'post_type' => $post_type,
        'post_status' => 'trash',
        'posts_per_page' => -1,
        'fields' => 'ids', // فقط به ID ها نیاز داریم
    ]);

    $deleted_count = 0;
    if ( !empty($trashed_posts) ) {
        foreach ($trashed_posts as $post_id) {
            // حذف دائمی هر پست
            wp_delete_post($post_id, true);
            $deleted_count++;
        }
    }

    // 5. بازگشت به صفحه قبل با یک پیام موفقیت
    $redirect_url = admin_url('edit.php?post_type=' . $post_type); // آدرس پیش‌فرض
    // اگر از صفحه سفارشی آمده‌ایم، به همانجا برمی‌گردیم
    if (isset($_GET['page'])) {
        $redirect_url = admin_url('admin.php?page=' . sanitize_key($_GET['page']));
    }
    
    $message = sprintf('%d آیتم برای همیشه حذف شد.', $deleted_count);
    wp_redirect( add_query_arg('message', urlencode($message), $redirect_url) );
    exit;
}
function bfm_handle_google_export() { 
    if (!current_user_can('manage_finance_data')) wp_die(__('شما دسترسی لازم برای این عملیات را ندارید.', 'bfm'));
    if (!isset($_REQUEST['_wpnonce']) || !wp_verify_nonce($_REQUEST['_wpnonce'], 'bfm_google_export_nonce')) wp_die(__('لینک امنیتی نامعتبر یا منقضی شده است.', 'bfm'));
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-admin-menu.php';
    require_once BFM_PLUGIN_PATH . 'includes/class-bm-google-sheets.php';
    $report_type = strtolower($_REQUEST['report_type'] ?? '');
    $redirect_page = 'bfm-finance';
    switch ($report_type) {
        // ... (کد سوییچ شما)
    }
    if (empty($data_to_export)) {
        $result = ['success' => false, 'message' => __('داده‌ای برای ارسال یافت نشد.', 'bfm')];
    } else {
        $sheets_api = new BFM_Google_Sheets();
        $result = !$sheets_api->is_ready() ? ['success' => false, 'message' => __('خطا: API گوگل آماده نیست.', 'bfm')] : $sheets_api->export_data($data_to_export, $sheet_name);
    }
    $redirect_url = admin_url("admin.php?page={$redirect_page}");
    $query_arg = $result['success'] ? 'google_export_success' : 'google_export_error';
    wp_redirect(add_query_arg($query_arg, urlencode($result['message']), $redirect_url));
    exit;
}
// ===================================================================
// 6. توابع مربوط به WP-Cron
// ===================================================================

function bfm_create_charge_records_for_activated_periods() {
    global $wpdb;
    $log = [];
    $log[] = 'Cron Job Started at: ' . current_time('mysql');
    $today = current_time('Y-m-d'); 
    $args = [
        'post_type'      => 'bm_charge_period',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'meta_query'     => [
            'relation' => 'AND',
            ['key' => '_bfm_activation_date', 'value' => $today, 'compare' => '<=', 'type' => 'DATE'],
            ['key' => '_bfm_charge_records_created', 'compare' => 'NOT EXISTS'],
        ],
    ];
    $charge_periods_to_activate = get_posts($args);
    if (empty($charge_periods_to_activate)) {
        $log[] = 'No new charge periods found to activate for date <= ' . $today;
        update_option('bfm_cron_last_run_log', $log);
        return; 
    }
    $log[] = 'Found ' . count($charge_periods_to_activate) . ' charge periods to process.';
    $units = get_posts(['post_type' => 'bm_unit', 'posts_per_page' => -1, 'post_status' => 'publish']);
    if (empty($units)) {
        $log[] = 'No units found. Aborting.';
        update_option('bfm_cron_last_run_log', $log);
        return; 
    }
    $log[] = 'Found ' . count($units) . ' units to create records for.';
    $charge_records_table = $wpdb->prefix . 'bm_charge_records';
    foreach ($charge_periods_to_activate as $charge_period) {
        $charge_period_id = $charge_period->ID;
        $log[] = 'Processing Charge Period ID: ' . $charge_period_id . ' (' . $charge_period->post_title . ')';
        $fiscal_year_id = get_post_meta($charge_period_id, '_bfm_fiscal_year_id', true);
        $due_date = date('Y-m-d H:i:s', strtotime('+30 days', current_time('timestamp')));
        foreach ($units as $unit) {
            $unit_id = $unit->ID;
            $charge_amount = bfm_get_charge_amount_by_unit_static($unit_id);
            if ($charge_amount > 0) {
                $wpdb->insert(
                    $charge_records_table,
                    [ 'charge_period_id' => $charge_period_id, 'unit_id' => $unit_id, 'fiscal_year_id' => $fiscal_year_id, 'original_amount' => $charge_amount, 'final_amount' => $charge_amount, 'due_date' => $due_date, 'is_paid' => 0 ]
                );
            }
        }
        update_post_meta($charge_period_id, '_bfm_charge_records_created', 'yes');
        $log[] = 'Finished processing and marked Charge Period ID: ' . $charge_period_id;
    }
    $log[] = 'Cron Job Finished Successfully.';
    update_option('bfm_cron_last_run_log', $log);
}

function bfm_get_charge_amount_by_unit_static($unit_id) {
    $block_id = get_post_meta($unit_id, '_bfm_block_id', true);
    if (!$block_id) return 0;
    $block_type_id = get_post_meta($block_id, '_bfm_block_type_id', true);
    if (!$block_type_id) return 0;
    $charge_type_posts = get_posts(['post_type' => 'bm_charge_type', 'meta_key' => '_bfm_block_type_id', 'meta_value' => $block_type_id, 'posts_per_page' => 1, 'fields' => 'ids']);
    if (!empty($charge_type_posts)) {
        $charge_type_id = $charge_type_posts[0];
        return intval(get_post_meta($charge_type_id, '_bfm_charge_amount', true));
    }
    return 0;
}

