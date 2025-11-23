<?php
/**
 * مدیریت ساختار منوهای پنل مدیریت و توابع رندر صفحات
 */
 

class BFM_Admin_Menu {
    
public static function custom_admin_title( $admin_title, $title ) {
    global $current_screen;

    // <<<--- ایمن‌سازی: اطمینان از اینکه $admin_title یک رشته است
    $admin_title = (string) $admin_title;

    // چک می‌کنیم که در صفحه ویرایش یا افزودن Resident CPT هستیم
    if ( is_object($current_screen) && isset($current_screen->post_type) && $current_screen->post_type === 'bm_resident' ) {
        $post_id = isset($_GET['post']) ? (int)$_GET['post'] : 0;
        
        if ($post_id) {
            return str_replace( 'ویرایش نوشته', 'ویرایش ساکن', $admin_title );
        } else {
            return str_replace( 'افزودن نوشته جدید', 'افزودن ساکن جدید', $admin_title );
        }
    }
    return $admin_title;
}
    /**
 * 1. تابع به‌روزرسانی نام منو
 */
public static function update_menu_name() {
    global $menu;
        // <<<--- ایمن‌سازی: اطمینان از اینکه $menu یک آرایه است
    if ( !is_array($menu) ) {
        return;
    }
    $options = get_option('bfm_complex_settings', array('complex_name' => ' مدیریت مجتمع'));
        // <<<--- ایمن‌سازی: اطمینان از اینکه نام مجتمع یک رشته است و null نیست
    $new_name = (string) ($options['complex_name'] ?? 'مدیریت مجتمع');
    
    foreach ($menu as $key => $item) {
        // <<<--- ایمن‌سازی: اطمینان از اینکه آیتم منو ساختار درستی دارد
        if (isset($item[2]) && $item[2] === 'bfm-dashboard') {
            $menu[$key][0] = esc_html($new_name);
            break;
        }
    }
}
 
    public static function register_menus() {
    // 1. منوی اصلی: مدیریت مجتمع (داشبورد تنظیمات)
    add_menu_page('تنظیمات مجتمع', 'مجتمع بروجردی', 'bm_super_admin', 'bfm-dashboard', array( 'BFM_Admin_Menu', 'render_dashboard_page' ), 'dashicons-admin-multisite', 30);
    
    
    // ** زیرمنوهای مدیریت بلوک و واحد **
    
    // 1.1. داشبورد اصلی
    add_submenu_page('bfm-dashboard', 'مدیریت مجتمع', 'مدیریت مجتمع', 'bm_super_admin', 'bfm-dashboard', array('BFM_Admin_Menu', 'render_dashboard_page')); 

    // 1.2. افزودن بلوک جدید
    add_submenu_page('bfm-dashboard', 'افزودن بلوک جدید', 'افزودن بلوک جدید', 'bm_super_admin', 'bfm-add-block', array('BFM_Admin_Menu', 'render_add_block_page')); 
    
    // 1.3. لیست بلوک‌ها
    add_submenu_page('bfm-dashboard', 'لیست بلوک‌ها', 'لیست بلوک‌ها', 'bm_super_admin', 'bfm-blocks', array('BFM_Admin_Menu', 'render_blocks_page')); 
    
    // 1.4. افزودن واحد جدید
    add_submenu_page('bfm-dashboard', 'افزودن واحد جدید', 'افزودن واحد جدید', 'bm_super_admin', 'bfm-add-unit', array('BFM_Admin_Menu', 'render_add_unit_page')); 
    
    // 1.5. لیست واحدها
    add_submenu_page('bfm-dashboard', 'لیست واحدها', 'لیست واحدها', 'bm_super_admin', 'bfm-units', array('BFM_Admin_Menu', 'render_all_units_page')); 


    // 2. منوی اصلی: مدیریت مالی (داشبورد)
    add_menu_page('مدیریت مالی', 'مدیریت مالی', 'manage_finance_data', 'bfm-finance', array( 'BFM_Admin_Menu', 'render_finance_dashboard' ), 'dashicons-chart-bar', 31);
    
    // زیرمنوهای مدیریت مالی (فقط ۳ مورد)
    add_submenu_page('bfm-finance', 'مدیریت مالی (داشبورد)', 'مدیریت مالی', 'manage_finance_data', 'bfm-finance', array('BFM_Admin_Menu', 'render_finance_dashboard')); 
    add_submenu_page('bfm-finance', 'گزارش شارژها', 'گزارش شارژها', 'manage_finance_data', 'bfm-finance-charges', array('BFM_Admin_Menu', 'render_finance_charges_page'));
    add_submenu_page('bfm-finance', 'گزارش بدهی واحدها', 'گزارش بدهی', 'manage_finance_data', 'bfm-finance-debtors', array('BFM_Admin_Menu', 'render_debtors_page'));
    
    
    // 3. منوی مدیریت هزینه‌ها 
    add_menu_page('مدیریت هزینه‌ها', 'مدیریت هزینه‌ها', 'manage_finance_data', 'bfm-expenses', array('BFM_Admin_Menu', 'render_expenses_list_page'), 'dashicons-tag', 32); 
    add_submenu_page('bfm-expenses', 'لیست هزینه‌ها', 'لیست هزینه‌ها', 'manage_finance_data', 'bfm-expenses', array('BFM_Admin_Menu', 'render_expenses_list_page'));
    add_submenu_page('bfm-expenses', 'افزودن هزینه جدید', 'افزودن هزینه جدید', 'manage_finance_data', 'bfm-add-expense', array('BFM_Admin_Menu', 'render_add_expense_page'));


    // 6. منوی مدیریت ساکنین (انتقال به 35)
    add_menu_page('مدیریت ساکنین', 'مدیریت ساکنین', 'bm_super_admin', 'bfm-residents-list', array('BFM_Admin_Menu', 'render_residents_list_page'), 'dashicons-groups', 35); 
    add_submenu_page('bfm-residents-list', 'لیست ساکنین', 'لیست ساکنین', 'bm_super_admin', 'bfm-residents-list', array('BFM_Admin_Menu', 'render_residents_list_page'));
    add_submenu_page('bfm-residents-list', 'افزودن ساکن جدید', 'افزودن ساکن جدید', 'bm_super_admin', 'bfm-add-resident', array('BFM_Admin_Menu', 'render_add_resident_page')); 

    // 7. منوی مدیریت شارژها (سال مالی) (انتقال به 37)    // 7. منوی مدیریت شارژها (سال مالی) (انتقال به 37)

add_menu_page('مدیریت شارژها (سال مالی)', 'مدیریت شارژها', 'bm_super_admin', 'bfm-charges', array('BFM_Admin_Menu', 'render_charge_periods_page'), 'dashicons-calendar-alt', 37);
add_submenu_page('bfm-charges', 'لیست شارژها', 'لیست شارژها', 'bm_super_admin', 'bfm-charge-list', array('BFM_Admin_Menu', 'render_charge_periods_page'));
add_submenu_page('bfm-charges', 'لیست نوع شارژ', 'لیست نوع شارژ', 'bm_super_admin', 'bfm-charge-type-list', array('BFM_Admin_Menu', 'render_charge_type_list_page'));
add_submenu_page('bfm-charges', 'افزودن نوع شارژ', 'افزودن نوع شارژ', 'bm_super_admin', 'bfm-add-charge-type', array('BFM_Admin_Menu', 'render_add_charge_type_page'));
add_submenu_page('bfm-charges', 'لیست سال مالی', 'لیست سال مالی', 'bm_super_admin', 'bfm-fiscal-year-list', array('BFM_Admin_Menu', 'render_fiscal_year_list_page'));
add_submenu_page('bfm-charges', 'افزودن سال مالی', 'افزودن سال مالی', 'bm_super_admin', 'bfm-add-fiscal-year', array('BFM_Admin_Menu', 'render_add_fiscal_year_page'));
add_submenu_page('bfm-charges', 'افزودن شارژ', 'افزودن شارژ', 'bm_super_admin', 'bfm-add-charge-period', array('BFM_Admin_Menu', 'render_add_charge_period_page'));

add_submenu_page(
    null, // پنهان از منو
    'ویرایش نوع شارژ', 
    'ویرایش نوع شارژ', 
    'edit_posts', 
    'bfm-edit-charge-type', // اسلاگ یکتا برای این صفحه
    array('BFM_Admin_Menu', 'render_edit_charge_type_page') // تابع رندر جدید
);

    // 8. منوی مدیریت قبوض (انتقال به 38)
    add_menu_page('مدیریت قبوض', 'مدیریت قبوض', 'bm_super_admin', 'bfm-bills', array('BFM_Admin_Menu', 'render_all_bills_page'), 'dashicons-clipboard', 38);
    add_submenu_page('bfm-bills', 'لیست قبوض', 'لیست قبوض', 'bm_super_admin', 'bfm-bills', array('BFM_Admin_Menu', 'render_all_bills_page'));
    add_submenu_page('bfm-bills', 'افزودن قبض', 'افزودن قبض', 'bm_super_admin', 'bfm-add-bill', array('BFM_Admin_Menu', 'render_add_bill_page')); 


    // 9. منوی مدیریت اعلان‌ها (انتقال به 39)
    add_menu_page('مدیریت اعلان‌ها', 'مدیریت اعلان‌ها', 'bm_super_admin', 'bfm-notifications', array('BFM_Admin_Menu', 'render_all_notifications_page'), 'dashicons-bell', 39);
    add_submenu_page('bfm-notifications', 'لیست اعلان‌ها', 'لیست اعلان‌ها', 'bm_super_admin', 'bfm-notifications', array('BFM_Admin_Menu', 'render_all_notifications_page'));
    add_submenu_page('bfm-notifications', 'افزودن اعلان جدید', 'افزودن اعلان جدید', 'bm_super_admin', 'bfm-add-notification', array('BFM_Admin_Menu', 'render_add_notification_page')); // <<-- فرم سفارشی

    // 10. منوی پرداخت شارژ و قبوض (ثبت دستی) (انتقال به 40)
    add_menu_page('ثبت/مشاهده پرداخت', 'پرداخت شارژ و قبوض', 'manage_finance_data', 'bfm-payments', array('BFM_Admin_Menu', 'render_payments_list_page'), 'dashicons-bank', 40);
    add_submenu_page('bfm-payments', 'شارژها و قبوض پرداخت شده', 'شارژها و قبوض پرداخت شده', 'manage_finance_data', 'bfm-payments', array('BFM_Admin_Menu', 'render_payments_list_page'));
    add_submenu_page('bfm-payments', 'ثبت پرداخت جدید', 'پرداخت قبض یا شارژ', 'manage_finance_data', 'bfm-add-payment', array('BFM_Admin_Menu', 'render_add_payment_page'));
    
    // ** ثبت صفحه پنهان وضعیت قبض به روش صحیح **
    add_submenu_page(
        null, 
        'ویرایش ساکن', 
        'ویرایش ساکن', 
        'bm_super_admin', 
        'bfm-edit-resident', 
        array('BFM_Admin_Menu', 'render_edit_resident_page')
    );
    
    add_submenu_page(
    null, // <-- پنهان کردن از منوی اصلی
    'ویرایش عنوان شارژ', 
    'ویرایش عنوان شارژ', 
    'edit_posts', // سطح دسترسی برای ویرایش
    'bfm-edit-charge-period', // اسلاگ جدید و یکتا
    array('BFM_Admin_Menu', 'render_edit_charge_period_page')
);
}
// در فایل admin/class-bm-admin-menu.php
// این تابع جدید را به کلاس اضافه کنید
// در فایل admin/class-bm-admin-menu.php، این تابع جدید را به کلاس اضافه کنید

public static function render_edit_charge_type_page() {
    $post_id = isset($_GET['post_id']) ? intval($_GET['post_id']) : 0;
    if (!$post_id || get_post_type($post_id) !== 'bm_charge_type') {
        wp_die('نوع شارژ نامعتبر است.');
    }
    
    // پردازش فرم آپدیت
    if (isset($_POST['bfm_update_charge_type_nonce']) && wp_verify_nonce($_POST['bfm_update_charge_type_nonce'], 'bfm_update_charge_type_action')) {
        // 1. آپدیت عنوان پست
        $new_title = sanitize_text_field($_POST['charge_type_name']);
        wp_update_post(['ID' => $post_id, 'post_title' => $new_title]);

        // 2. آپدیت متادیتاها
        update_post_meta($post_id, '_bfm_charge_amount', sanitize_text_field($_POST['_bfm_charge_amount']));
        update_post_meta($post_id, '_bfm_block_type_id', intval($_POST['_bfm_block_type_id']));
        
        echo '<div class="notice notice-success is-dismissible"><p>نوع شارژ با موفقیت به‌روزرسانی شد.</p></div>';
    }

    // گرفتن اطلاعات فعلی برای نمایش در فرم
    $post = get_post($post_id);
    $amount = get_post_meta($post_id, '_bfm_charge_amount', true);
    $block_type_id = get_post_meta($post_id, '_bfm_block_type_id', true);
    $block_types = get_posts(['post_type' => 'bm_block_type', 'posts_per_page' => -1]);

    // نمایش فرم ویرایش
    echo '<div class="wrap"><h1>ویرایش نوع شارژ</h1>';
    echo '<form method="post">';
    wp_nonce_field('bfm_update_charge_type_action', 'bfm_update_charge_type_nonce');
    ?>
    <table class="form-table">
        <tr>
            <th><label for="charge_type_name"><?php _e('عنوان نوع شارژ', 'bfm'); ?></label></th>
            <td><input type="text" name="charge_type_name" id="charge_type_name" value="<?php echo esc_attr($post->post_title); ?>" class="regular-text" required></td>
        </tr>
        <tr>
            <th><label for="_bfm_charge_amount"><?php _e('مبلغ شارژ (تومان)', 'bfm'); ?></label></th>
            <td><input type="number" name="_bfm_charge_amount" id="_bfm_charge_amount" value="<?php echo esc_attr($amount); ?>" class="regular-text" required></td>
        </tr>
        <tr>
            <th><label for="_bfm_block_type_id"><?php _e('برای کدام نوع بلوک', 'bfm'); ?></label></th>
            <td>
                <select name="_bfm_block_type_id" id="_bfm_block_type_id" required>
                    <option value=""><?php _e('انتخاب کنید...', 'bfm'); ?></option>
                    <?php foreach ($block_types as $type) : ?>
                        <option value="<?php echo esc_attr($type->ID); ?>" <?php selected($block_type_id, $type->ID); ?>><?php echo esc_html($type->post_title); ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
    </table>
    <?php
    submit_button('به‌روزرسانی');
    echo '</form></div>';
}

public static function render_edit_charge_period_page() {
    // کلاس مربوط به متاباکس شارژ را فراخوانی می‌کنیم تا از توابع آن استفاده کنیم
    require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-charge-period-meta.php';
    
    $post_id = isset($_GET['post_id']) ? intval($_GET['post_id']) : 0;
    if (!$post_id || get_post_type($post_id) !== 'bm_charge_period') {
        wp_die('شارژ نامعتبر است.');
    }
    $post = get_post($post_id);

    // پردازش فرم آپدیت
    if (isset($_POST['bfm_update_charge_period_nonce']) && wp_verify_nonce($_POST['bfm_update_charge_period_nonce'], 'bfm_update_charge_period_action')) {
        $fiscal_year_id = intval($_POST['_bfm_fiscal_year_id']);
        update_post_meta($post_id, '_bfm_fiscal_year_id', $fiscal_year_id);
        
        // نمایش پیام موفقیت
        echo '<div class="notice notice-success is-dismissible"><p>شارژ با موفقیت به‌روزرسانی شد.</p></div>';
    }

    $charge_period_meta = new BFM_Charge_Period_Meta();

    echo '<div class="wrap"><h1>ویرایش عنوان شارژ: ' . esc_html($post->post_title) . '</h1>';
    
    echo '<form method="post">';
    wp_nonce_field('bfm_update_charge_period_action', 'bfm_update_charge_period_nonce');
    
    // از تابع رندر متاباکس که قبلاً اصلاح کردیم، مستقیماً استفاده می‌کنیم
    $charge_period_meta->render_charge_period_metabox($post);
    
    submit_button('به‌روزرسانی شارژ');
    echo '</form></div>';
}

    // ** تابع رندر جدید Admin Page (برای سال مالی) **
    public static function render_add_fiscal_year_page() {
        require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-fiscal-year-meta.php';
        $fiscal_year_meta = new BFM_Fiscal_Year_Meta();
        $fiscal_year_meta->render_custom_add_form();
    }
    
        // ** توابع رندر جدید Admin Page (برای اعلان) **
    public static function render_add_notification_page() {
        require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-notification-meta.php';
        $notification_meta = new BFM_Notification_Meta();
        $notification_meta->render_custom_add_form();
    }
    
    // لیست نوع شارژ
public static function render_charge_type_list_page() {
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; // فایل جدول‌ها (مثل بقیه صفحات)

    $list_table = new BFM_Charge_Types_List_Table();
    $list_table->prepare_items();

    echo '<div class="wrap"><h1>لیست نوع‌های شارژ</h1>';

    echo '<a href="' . admin_url('admin.php?page=bfm-add-charge-type') . '" class="button button-primary" style="margin-bottom:10px;">افزودن نوع شارژ جدید</a>';

    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
    $list_table->display();
    echo '</form></div>';
}

// لیست سال مالی
public static function render_fiscal_year_list_page() {
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';

    $list_table = new BFM_Fiscal_Years_List_Table();
    $list_table->prepare_items();

    echo '<div class="wrap"><h1>لیست سال‌های مالی</h1>';
    echo '<a href="' . admin_url('admin.php?page=bfm-add-fiscal-year') . '" class="button button-primary" style="margin-bottom:10px;">افزودن سال مالی جدید</a>';
    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
    $list_table->display();
    echo '</form></div>';
}


    // ** توابع رندر جدید Admin Page **
    
    public static function render_add_unit_page() {
        require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-unit-meta.php';
        $unit_meta = new BFM_Unit_Meta();
        $unit_meta->render_custom_add_form();
    }
    
    public static function render_add_block_page() {
        require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-block-meta.php';
        $block_meta = new BFM_Block_Meta();
        $block_meta->render_custom_add_form();
    }
    
    public static function render_add_charge_type_page() {
        require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-charge-type-meta.php';
        $charge_type_meta = new BFM_Charge_Type_Meta();
        $charge_type_meta->render_custom_add_form();
    }
    
    public static function render_add_charge_period_page() {
        require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-charge-period-meta.php';
        $charge_period_meta = new BFM_Charge_Period_Meta();
        $charge_period_meta->render_custom_add_form();
    }
    
    public static function render_add_bill_page() {
        require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-bill-meta.php';
        $bill_meta = new BFM_Bill_Meta();
        // ** توجه: این تابع render_custom_add_form را در کلاس Bill فراخوانی می‌کند **
        $bill_meta->render_custom_add_form(); 
    }
    
    // ** تابع رندر جدید برای User Edit (صفحه سفارشی) **
    public static function render_edit_resident_page() {
        require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-resident-meta.php'; 
        
        $user_id = intval($_GET['user_id'] ?? 0);
        if ($user_id === 0 || !get_userdata($user_id)) {
            wp_die(__('شناسه کاربر نامعتبر است.', 'bfm'));
        }
        
        $user = get_userdata($user_id);
        $resident_meta = new BFM_Resident_Meta();

        echo '<div class="wrap">';
        echo '<h1>' . sprintf(__('ویرایش ساکن: %s', 'bfm'), esc_html($user->display_name)) . '</h1>';
        
        // ** نمایش پیام‌های خطا/موفقیت **
        if (isset($_GET['user_update_success']) && $_GET['user_update_success']) {
             echo '<div class="notice notice-success is-dismissible"><p>' . __('ساکن با موفقیت به روز شد.', 'bfm') . '</p></div>';
        } elseif (isset($_GET['user_update_error'])) {
             echo '<div class="notice notice-error is-dismissible"><p>' . esc_html(urldecode($_GET['user_update_error'])) . '</p></div>';
        }
        
        // 1. فرم اصلی و تزریق فیلدها
        // ** مهم: اکشن به admin-post هدایت می‌شود تا بتوانیم ریدایرکت بهتری داشته باشیم **
        echo '<form method="post" id="your-profile" novalidate="novalidate" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        
        // ** فیلدهای حیاتی وردپرس و اکشن سفارشی **
        wp_nonce_field( 'bfm-update-resident_' . $user_id, '_wpnonce' );
        echo '<input type="hidden" name="action" value="bfm_update_resident_user" />'; // <<-- هندلر جدید
        echo '<input type="hidden" name="user_id" id="user_id" value="' . esc_attr($user_id) . '" />';
        
        // 2. تزریق فیلدهای User Profile
        echo '<h2>' . __('اطلاعات کاربر وردپرس', 'bfm') . '</h2>';
        echo '<table class="form-table"><tbody>';
        
        // 2.1. نام کاربری (فقط خواندنی)
        echo '<tr><th><label for="user_login">' . __('نام کاربری (موبایل ثبت شده)', 'bfm') . '</label></th>';
        echo '<td><input type="text" name="user_login_display" id="user_login" value="' . esc_attr($user->user_login) . '" disabled="disabled" class="regular-text" style="background-color:#eee;"/></td></tr>';

        // 2.2. شماره موبایل (قابل ویرایش)
        $mobile = get_user_meta( $user_id, '_bfm_mobile', true );
        echo '<tr><th><label for="user_mobile">' . __('شماره موبایل جدید', 'bfm') . '</label></th>';
        echo '<td><input name="user_mobile" type="text" id="user_mobile" value="' . esc_attr($mobile) . '" class="regular-text" aria-required="true" maxlength="11" /></td></tr>';
        
        // 2.3. نام و نام خانوادگی (قابل ویرایش)
        echo '<tr><th><label for="display_name">' . __('نام و نام خانوادگی', 'bfm') . '</label></th>';
        echo '<td><input name="display_name" type="text" id="display_name" value="' . esc_attr($user->display_name) . '" class="regular-text" aria-required="true" /></td></tr>';

        // 2.4. ایمیل
        echo '<tr><th><label for="email">' . __('ایمیل', 'bfm') . '</label></th>';
        echo '<td><input name="email" type="email" id="email" value="' . esc_attr($user->user_email) . '" class="regular-text" /></td></tr>';
        
        echo '</tbody></table>';

        // 3. فیلدهای سفارشی Resident 
        $resident_meta->render_resident_fields($user);
        
        echo '<p class="submit"><input type="submit" name="submit" id="submit" class="button button-primary" value="' . __('به روزرسانی ساکن', 'bfm') . '"></p>';
        echo '</form>';
        echo '</div>';
    }

    // ** تابع رندر لیست ساکنین (استفاده از BFM_Residents_List_Table) **
    public static function render_residents_list_page() {
        require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; 
        $residents_list_table = new BFM_Residents_List_Table(); 
        $residents_list_table->prepare_items(); 
        
        // ** نمایش پیام‌های خطا/موفقیت **
        if (isset($_GET['message'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(urldecode($_GET['message'])) . '</p></div>';
        }
        if (isset($_GET['error_message'])) { // <<-- پیام خطای جدید
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html(urldecode($_GET['error_message'])) . '</p></div>';
        }
        
        // ** URL های دانلود **
        $csv_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_export_data&report_type=residents'), 'bfm_export_nonce' );
        $google_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_google_export&report_type=residents'), 'bfm_google_export_nonce' );

        echo '<div class="wrap"><h1>لیست همه ساکنین مجتمع</h1>';
        echo '<div class="tablenav top"><div class="alignleft actions">';
        echo '<a href="' . esc_url($google_export_url) . '" class="button button-secondary">'. __('ارسال به Google Sheets', 'bfm') .'</a>'; 
        echo '<a href="' . esc_url($csv_export_url) . '" class="button button-primary" style="margin-right: 10px;">'. __('دانلود CSV', 'bfm') .'</a>';
        echo '</div></div>';
        
        echo '<form id="residents-filter" method="get">';
        echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
        $residents_list_table->extra_tablenav('top'); // شامل جستجو و فیلتر
        $residents_list_table->display();
        echo '</form></div>'; 
    }


    // ** تابع جدید: رندر صفحه افزودن ساکن سفارشی **
    public static function render_add_resident_page() {
        require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; // برای ابزارهای کمکی
        require_once BFM_PLUGIN_PATH . 'admin/cpt/class-bm-resident-meta.php'; // برای منطق ساخت فرم
        
        $resident_meta = new BFM_Resident_Meta();

        // 1. پردازش فرم
        if (isset($_POST['bfm_create_resident_nonce']) && wp_verify_nonce($_POST['bfm_create_resident_nonce'], 'bfm_create_resident_action') && current_user_can('create_users')) {
            $user_id = $resident_meta->process_custom_resident_form($_POST);
            
            if ($user_id && !is_wp_error($user_id)) {
                 $success_message = urlencode(__('ساکن و پروفایل کاربری با موفقیت ایجاد شد.', 'bfm'));
                 $redirect_url = admin_url('admin.php?page=bfm-residents-list');
                 wp_redirect( add_query_arg('message', $success_message, $redirect_url) );
                 exit;
            } else {
                 $error_message = is_wp_error($user_id) ? $user_id->get_error_message() : __('خطای ناشناخته در ایجاد کاربر.', 'bfm');
                 echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($error_message) . '</p></div>';
            }
        }
        
        // 2. رندر فرم تمیز
        $resident_meta->render_custom_resident_form();
    }
    
     
/**
 * تابع کمکی: استخراج داده‌های گزارش شارژها برای خروجی CSV/Excel
 */
public static function get_charges_report_data() {
    global $wpdb;
    // <<<--- کد جدید: آماده‌سازی برای فیلتر تاریخ
    $postmeta_table = $wpdb->postmeta;
    $today_date = date('Y-m-d');
    
    // از کوئری موجود در render_finance_charges_page استفاده می‌کنیم
    $query = $wpdb->prepare("
        SELECT 
            pm_block.meta_value AS block_id,
            SUM(CASE WHEN cr.is_paid = 0 THEN 1 ELSE 0 END) AS unpaid_count,
            SUM(CASE WHEN cr.is_paid = 1 THEN 1 ELSE 0 END) AS paid_count,
            SUM(CASE WHEN cr.is_paid = 1 THEN p.amount ELSE 0 END) AS paid_amount
        FROM 
            {$wpdb->posts} AS u
        LEFT JOIN 
            {$wpdb->prefix}bm_charge_records AS cr ON u.ID = cr.unit_id
        -- <<<--- کد جدید: اتصال به postmeta برای فیلتر تاریخ
        LEFT JOIN
            {$postmeta_table} AS pm_charge ON cr.charge_period_id = pm_charge.post_id AND pm_charge.meta_key = '_bfm_activation_date'
        LEFT JOIN 
            {$wpdb->postmeta} AS pm_block ON u.ID = pm_block.post_id AND pm_block.meta_key = '_bfm_block_id'
        LEFT JOIN
            {$wpdb->prefix}bm_payments AS p ON cr.payment_id = p.id AND cr.is_paid = 1
        WHERE 
            u.post_type = 'bm_unit'
            -- <<<--- کد جدید: شرط فیلتر تاریخ
            AND (pm_charge.meta_value IS NULL OR pm_charge.meta_value <= %s)
        GROUP BY 
            pm_block.meta_value
    ", $today_date);
    $results = $wpdb->get_results($query);

    // واکشی مبلغ شارژ از CPT bm_charge_type برای هر نوع بلوک (مانند تابع اصلی)
    $block_type_charge_map = array();
    $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1 ) );
    foreach ($blocks as $block) {
        $block_type_id = get_post_meta($block->ID, '_bfm_block_type_id', true);
        $charge_type = get_posts(array('post_type' => 'bm_charge_type','meta_key' => '_bfm_block_type_id','meta_value' => $block_type_id,'posts_per_page' => 1));
        if (!empty($charge_type)) {
            $amount = get_post_meta($charge_type[0]->ID, '_bfm_charge_amount', true);
            $block_type_charge_map[$block->ID] = intval($amount) ?: 0;
        } else {
            $block_type_charge_map[$block->ID] = 0;
        }
    }

    $export_data = array();
    foreach ($results as $row) {
        if (empty($row->block_id)) continue; 
        
        $block_charge_amount = $block_type_charge_map[$row->block_id] ?? 0; 
        $calculated_debt = $row->unpaid_count * $block_charge_amount;
        
        $export_data[] = array(
            __('نام بلوک', 'bfm') => get_the_title($row->block_id),
            __('مبلغ شارژ (واحد)', 'bfm') => number_format_i18n($block_charge_amount),
            __('تعداد شارژ پرداخت نشده', 'bfm') => number_format_i18n($row->unpaid_count),
            __('جمع بدهی (تومان)', 'bfm') => number_format_i18n($calculated_debt),
            __('تعداد شارژ پرداخت شده', 'bfm') => number_format_i18n($row->paid_count),
            __('جمع مبلغ پرداخت شده (تومان)', 'bfm') => number_format_i18n($row->paid_amount),
        );
    }
    return $export_data;
}


/**
 * تابع کمکی: استخراج داده‌های گزارش بدهی برای خروجی CSV/Excel
 */
public static function get_debtors_report_data() {
    // 1. استخراج داده‌های خام و متاداده‌ها
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';
    $table = new BFM_Debtors_List_Table();
    $results = $table->get_all_raw_data(); // این تابع باید اصلاح شود

    $unit_ids = array_column($results, 'unit_id');
    $all_meta = BFM_Admin_Menu::prefetch_unit_meta($unit_ids);
    $all_titles = BFM_Admin_Menu::prefetch_titles($unit_ids); // برای عنوان واحدها

    // 2. سورت نهایی با PHP (مشابه ساکنین)
    if (!empty($results)) {
        $sortable_results = [];
        foreach ($results as $item) {
            $unit_id = $item->unit_id;
            $block_id = $all_meta[$unit_id]['_bfm_block_id'][0] ?? null;

            // اضافه کردن فیلدهای سورت موقت
            $item->_sort_block_name = get_the_title($block_id) ?: '';
            $item->_sort_unit_name = $all_titles[$unit_id] ?? $item->unit_name;
            $sortable_results[] = $item;
        }

        // اجرای سورت چندگانه: نام بلوک ASC -> نام واحد ASC
        usort($sortable_results, function($a, $b) {
            $block_compare = strcmp($a->_sort_block_name, $b->_sort_block_name);
            if ($block_compare !== 0) {
                return $block_compare; // سورت بر اساس نام بلوک
            }
            return strcmp($a->_sort_unit_name, $b->_sort_unit_name); // سپس سورت بر اساس نام واحد
        });

    } else {
         $sortable_results = [];
    }

    // 3. تولید آرایه خروجی با ترتیب ستون جدید
    $export_data = array();
    foreach ($sortable_results as $item) {
        $unit_id = $item->unit_id;
        $owner_id = $all_meta[$unit_id]['_bfm_unit_owner_id'][0] ?? null;
        $tenant_id = $all_meta[$unit_id]['_bfm_unit_tenant_id'][0] ?? null;
        $block_id = $all_meta[$unit_id]['_bfm_block_id'][0] ?? null;

        $export_data[] = array(
            __('نام بلوک', 'bfm') => bfm_get_safe_title($block_id), // <<-- ستون اول
            __('نام واحد', 'bfm') => $item->_sort_unit_name,        // <<-- ستون دوم
            __('نام مالک', 'bfm') => bfm_get_safe_title($owner_id),
            __('نام مستاجر', 'bfm') => bfm_get_safe_title($tenant_id),
            __('تعداد شارژ پرداخت نشده', 'bfm') => $item->unpaid_count,
            __('جمع بدهی شارژ (تومان)', 'bfm') => $item->debt_amount,
            __('تعداد شارژ پرداخت شده', 'bfm') => $item->paid_count,
            __('جمع مبلغ پرداخت شده (تومان)', 'bfm') => $item->paid_amount,
        );
    }
    return $export_data;
}
    //---------------------------------------------------------
    // توابع رندر صفحات اصلی
    //---------------------------------------------------------

// ... (render_dashboard_page و سایر توابع رندر)

/**
 * رندر صفحه تنظیمات مجتمع (داشبورد)
 */
// ... (کد render_dashboard_page بدون تغییر)
public static function render_dashboard_page() {
    global $wpdb;

    $options_key = 'bfm_complex_settings';
    $default_complex_name = 'مدیریت مجتمع'; 
    
    // ** توجه: اضافه کردن فیلد جدید: eitaa_admin_id **
    $options = get_option($options_key, array(
        'complex_name' => $default_complex_name,
        'admin_name' => '',
        'admin_mobile' => '',
        'bank_card' => '',
        'bank_account' => '',
        'address' => '',
        'phone_fixed' => '',
        'channel_link' => '',
        'eitaa_admin_id' => '', // <<-- فیلد جدید
        'google_sheet_id' => '',
        'google_key_json_path' => '',
    ));

    // 1. منطق ذخیره فرم
    if (isset($_POST['bfm_settings_nonce']) && wp_verify_nonce($_POST['bfm_settings_nonce'], 'bfm_save_settings') && current_user_can('bm_super_admin')) {
        
        $new_options = array(
            'complex_name' => sanitize_text_field($_POST['complex_name'] ?? 'مدیریت مجتمع '),
            'admin_name' => sanitize_text_field($_POST['admin_name'] ?? ''),
            'admin_mobile' => sanitize_text_field($_POST['admin_mobile'] ?? ''),
            'bank_card' => sanitize_text_field($_POST['bank_card'] ?? ''),
            'bank_account' => sanitize_text_field($_POST['bank_account'] ?? ''),
            'address' => sanitize_textarea_field($_POST['address'] ?? ''),
            'phone_fixed' => sanitize_text_field($_POST['phone_fixed'] ?? ''),
            'channel_link' => sanitize_url($_POST['channel_link'] ?? ''),
            'eitaa_admin_id' => sanitize_text_field($_POST['eitaa_admin_id'] ?? ''), // <<-- ذخیره فیلد جدید
            'google_sheet_id' => sanitize_text_field($_POST['google_sheet_id'] ?? ''),
            'google_key_json_path' => $options['google_key_json_path']
        );
        
        // ** مدیریت آپلود فایل JSON (اگر وجود داشته باشد) **
        if (!empty($_FILES['google_key_json']['name'])) {
            
            // نیاز به توابع media وردپرس
            if ( ! function_exists( 'wp_handle_upload' ) ) {
                require_once( ABSPATH . 'wp-admin/includes/file.php' );
            }
            
            $upload_dir = wp_upload_dir();
            $target_dir = $upload_dir['basedir'] . '/bfm-google-keys/';
            
            // ایجاد پوشه اگر وجود نداشت
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            
            $file_info = $_FILES['google_key_json'];
            
            // چک کردن پسوند JSON
            $file_type = wp_check_filetype(basename($file_info['name']), null);
            if ($file_type['ext'] === 'json') {
                $unique_filename = 'service-account-key.json'; // نام ثابت برای سادگی
                $target_file = $target_dir . $unique_filename;
                
                // جابجایی فایل آپلود شده
                if (move_uploaded_file($file_info['tmp_name'], $target_file)) {
                    $new_options['google_key_json_path'] = $target_file; // ذخیره مسیر جدید
                    // حذف فایل قدیمی در صورت وجود
                    if (!empty($options['google_key_json_path']) && $options['google_key_json_path'] !== $target_file && file_exists($options['google_key_json_path'])) {
                         unlink($options['google_key_json_path']);
                    }
                } else {
                    echo '<div class="notice notice-error is-dismissible"><p>' . __('خطا در آپلود فایل JSON کلید گوگل. (خطا در جابجایی فایل)', 'bfm') . '</p></div>';
                }
            } else {
                echo '<div class="notice notice-error is-dismissible"><p>' . __('فایل کلید باید با فرمت JSON باشد. آپلود نشد.', 'bfm') . '</p></div>';
            }
        }
        
        update_option($options_key, $new_options);
        $options = $new_options; // به‌روزرسانی داده‌های نمایش
        echo '<div class="notice notice-success is-dismissible"><p>' . __('تنظیمات مجتمع با موفقیت ذخیره شد.', 'bfm') . '</p></div>';
    }

    // ** 2. استخراج آمارهای واحدها **
    $unit_meta = $wpdb->prefix . 'postmeta';
    $unit_posts = $wpdb->prefix . 'posts';
    
    // 2.1. شمارش وضعیت‌های سکونت (از متاداده واحدها)
    $unit_status_query = $wpdb->get_results("
        SELECT 
            pm.meta_value AS type, 
            COUNT(pm.post_id) AS count
        FROM {$unit_meta} AS pm
        JOIN {$unit_posts} AS p ON pm.post_id = p.ID
        WHERE pm.meta_key = '_bfm_occupancy_type' 
        AND p.post_type = 'bm_unit'
        AND p.post_status = 'publish'
        GROUP BY pm.meta_value
    ");
    
    $unit_stats = [
        'total' => $wpdb->get_var("SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'bm_unit' AND post_status = 'publish'") ?: 0,
        'owner' => 0,
        'tenant' => 0,
        'empty' => 0,
        'unknown' => 0,
    ];
    
    foreach ($unit_status_query as $row) {
        $unit_stats[$row->type] = intval($row->count);
    }
    
    // ** محاسبه واحدهای دارای ساکن (باید برابر با مالک‌نشین + مستأجرنشین باشد) **
    $unit_stats['occupied'] = $unit_stats['owner'] + $unit_stats['tenant']; 
    
    // ** توجه: مجموع owner, tenant, empty, unknown باید برابر با total باشد **
    
    // ** 3. استخراج مدیران بلوک (برای جدول) **
    $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
    $manager_list = [];
    
    foreach ($blocks as $block) {
        $manager_id = get_post_meta($block->ID, '_bfm_block_manager_id', true);
        $manager_info = get_userdata($manager_id);
        $resident_post = $manager_info ? get_posts(array(
            'post_type' => 'bm_resident',
            'meta_key' => '_bfm_linked_user_id',
            'meta_value' => $manager_id,
            'posts_per_page' => 1
        )) : null;

        $full_name = $resident_post ? $resident_post[0]->post_title : ($manager_info ? $manager_info->display_name : '—');
        $mobile = $manager_info ? get_user_meta($manager_id, 'mobile_number', true) : '—';
        
        $manager_list[] = (object) [
            'block_name' => $block->post_title,
            'full_name' => $full_name,
            'mobile' => $mobile,
        ];
    }
    
    // سورت بر اساس نام بلوک (از کم به زیاد - ASC)
    usort($manager_list, function($a, $b) {
        return strcmp($a->block_name, $b->block_name);
    });

    // 3. رندر صفحه
    $options['complex_name'] = esc_html($options['complex_name'] ?? $default_complex_name);
    echo '<div class="wrap"><h1>' . $options['complex_name'] . ' - ' . __('داشبورد مدیریت', 'bfm') . '</h1>';
    
    // دکمه ویرایش
    $is_editing = isset($_GET['action']) && $_GET['action'] === 'edit';
    $edit_url = esc_url(add_query_arg('action', 'edit'));
    $view_url = esc_url(remove_query_arg('action'));
    
    if (!$is_editing) {
        echo '<a href="' . $edit_url . '" class="page-title-action">' . __('ویرایش تنظیمات', 'bfm') . '</a>';
    }
    
    echo '<div class="bfm-settings-container" style="max-width: 100%; margin-top: 20px;">';

    // ** پیام موفقیت پاکسازی **
    if (isset($_GET['data_purged'])) {
         echo '<div class="notice notice-success is-dismissible"><p>' . __('تمام داده‌های افزونه با موفقیت پاکسازی شد.', 'bfm') . '</p></div>';
    }



    if ($is_editing) {
        // ** رندر فرم ویرایش **
        echo '<form method="post" enctype="multipart/form-data">';
        wp_nonce_field('bfm_save_settings', 'bfm_settings_nonce');
        
        echo '<div class="postbox"><h2 class="hndle"><span>' . __('اطلاعات کلی مجتمع', 'bfm') . '</span></h2><div class="inside">';
        
        echo '<table class="form-table">';
        echo '<tbody>';
        
        // 1. نام مجتمع
        echo '<tr><th><label for="complex_name">' . __('نام مجتمع (عنوان منو)', 'bfm') . '</label></th><td><input type="text" name="complex_name" id="complex_name" value="' . esc_attr($options['complex_name'] ?? '') . '" required class="regular-text"></td></tr>';
        
        // 2. اطلاعات مدیر
        echo '<tr><th colspan="2"><h3>' . __('اطلاعات مدیر و تماس', 'bfm') . '</h3></th></tr>';
        echo '<tr><th><label for="admin_name">' . __('نام مدیر مجتمع', 'bfm') . '</label></th><td><input type="text" name="admin_name" id="admin_name" value="' . esc_attr($options['admin_name'] ?? '') . '" class="regular-text"></td></tr>';
        echo '<tr><th><label for="admin_mobile">' . __('شماره موبایل مدیر مجتمع', 'bfm') . '</label></th><td><input type="text" name="admin_mobile" id="admin_mobile" value="' . esc_attr($options['admin_mobile'] ?? '') . '" class="regular-text"></td></tr>';
        
        // 3. اطلاعات مالی
        echo '<tr><th colspan="2"><h3>' . __('اطلاعات مالی (دریافت شارژ)', 'bfm') . '</h3></th></tr>';
        echo '<tr><th><label for="bank_card">' . __('شماره کارت مجتمع', 'bfm') . '</label></th><td><input type="text" name="bank_card" id="bank_card" value="' . esc_attr($options['bank_card'] ?? '') . '" class="regular-text"></td></tr>';
        echo '<tr><th><label for="bank_account">' . __('شماره حساب مجتمع', 'bfm') . '</label></th><td><input type="text" name="bank_account" id="bank_account" value="' . esc_attr($options['bank_account'] ?? '') . '" class="regular-text"></td></tr>';
        
        // 4. اطلاعات ارتباطی
        echo '<tr><th colspan="2"><h3>' . __('اطلاعات ارتباطی', 'bfm') . '</h3></th></tr>';
        echo '<tr><th><label for="phone_fixed">' . __('تلفن ثابت مجتمع', 'bfm') . '</label></th><td><input type="text" name="phone_fixed" id="phone_fixed" value="' . esc_attr($options['phone_fixed'] ?? '') . '" class="regular-text"></td></tr>';
        echo '<tr><th><label for="address">' . __('آدرس پستی مجتمع', 'bfm') . '</label></th><td><textarea name="address" id="address" class="regular-text">' . esc_textarea($options['address'] ?? '') . '</textarea></td></tr>';
        echo '<tr><th><label for="channel_link">' . __('لینک کانال/گروه مجتمع', 'bfm') . '</label></th><td><input type="url" name="channel_link" id="channel_link" value="' . esc_attr($options['channel_link'] ?? '') . '" class="regular-text"></td></tr>';
        echo '<tr><th><label for="eitaa_admin_id">' . __('آیدی مدیر مجتمع در ایتا', 'bfm') . '</label></th><td><input type="text" name="eitaa_admin_id" id="eitaa_admin_id" value="' . esc_attr($options['eitaa_admin_id'] ?? '') . '" class="regular-text"></td></tr>'; // <<-- اصلاح شد


        // 5. تنظیمات گوگل شیت (بازگردانده شده)
        $is_key_active = !empty($options['google_key_json_path']) && file_exists($options['google_key_json_path']);
        
        echo '<tr><th colspan="2"><h2>' . __('تنظیمات Google Sheets API', 'bfm') . '</h2></th></tr>';
        echo '<tr><th><label for="google_sheet_id">' . __('شناسه Google Sheet', 'bfm') . '</label></th><td><input type="text" name="google_sheet_id" id="google_sheet_id" value="' . esc_attr($options['google_sheet_id'] ?? '') . '" class="regular-text"><p class="description">' . __('شناسه شیت از URL است.', 'bfm') . '</p></td></tr>';
        
        echo '<tr><th><label for="google_key_json">' . __('فایل JSON کلید سرویس', 'bfm') . '</label></th><td><input type="file" name="google_key_json" id="google_key_json" accept=".json">';
        if ($is_key_active) {
             echo '<p class="description" style="color:green;">' . __('کلید JSON با موفقیت آپلود شده است.', 'bfm') . '</p>';
        } else {
            echo '<p class="description" style="color:red;">' . __('کلید JSON آپلود نشده است.', 'bfm') . '</p>';
        }
        echo '</td></tr>';

        echo '</tbody></table>';
        
        echo '</div></div>'; // پایان باکس
        
        echo '<p class="submit">';
        submit_button(__('ذخیره تنظیمات', 'bfm'), 'primary', 'submit', false);
        echo '<a href="' . $view_url . '" class="button button-secondary" style="margin-right: 10px;">' . __('انصراف', 'bfm') . '</a>';
        echo '</p>';
        
        echo '</form>';
        
    } else {
        // رندر باکس نمایش اطلاعات        // ** رندر باکس نمایش اطلاعات (طبق ساختار جدید) **
        
        echo '<h2 class="onvan" style="text-align: center;">' . __('  اطلاعات مجتمع', 'bfm') . '</h2>';        
        echo '<div class="postbox"><div class="inside">';
        
        echo '<h3>' . __('نام مجتمع', 'bfm') . '</h3>';
        echo '<p><strong>' . esc_html($options['complex_name']) . '</strong></p><hr>';
        
        echo '<h3>' . __('اطلاعات مدیر', 'bfm') . '</h3>';
        echo '<ul>';
        echo '<li><strong>' . __('نام مدیر:', 'bfm') . '</strong> ' . esc_html($options['admin_name']) . '</li>';
        echo '<li><strong>' . __('موبایل مدیر:', 'bfm') . '</strong> ' . esc_html($options['admin_mobile']) . '</li>';
        echo '</ul><hr>';
        
        echo '<h3>' . __('اطلاعات مالی (جهت پرداخت)', 'bfm') . '</h3>';
        echo '<ul>';
        echo '<li><strong>' . __('شماره کارت:', 'bfm') . '</strong> <code style="font-size: 1.1em;">' . esc_html($options['bank_card']) . '</code></li>';
        echo '<li><strong>' . __('شماره حساب:', 'bfm') . '</strong> <code style="font-size: 1.1em;">' . esc_html($options['bank_account']) . '</code></li>';
        echo '</ul><hr>';
        
        echo '<h3>' . __('اطلاعات ارتباطی', 'bfm') . '</h3>';
        echo '<ul>';
        echo '<li><strong>' . __('تلفن ثابت:', 'bfm') . '</strong> ' . esc_html($options['phone_fixed']) . '</li>';
        echo '<li><strong>' . __('آدرس پستی:', 'bfm') . '</strong> ' . nl2br(esc_html($options['address'])) . '</li>';
        echo '<li><strong>' . __('لینک کانال:', 'bfm') . '</strong> <a href="' . esc_url($options['channel_link']) . '" target="_blank">' . esc_html($options['channel_link']) . '</a></li>';
        echo '<li><strong>' . __('آیدی مدیر در ایتا:', 'bfm') . '</strong> ' . esc_html($options['eitaa_admin_id'] ?? '—') . '</li>'; // <<-- اصلاح شد
        echo '</ul>';
        
        echo '</div></div>'; // پایان باکس اطلاعات کلی
    }
    
    // ** ------------------------------------------------------------- **
    // ** رندر آمارهای واحدها (باکس دوم - بعد از باکس اطلاعات کلی) **
    // ** ------------------------------------------------------------- **
    
    if (!$is_editing) {
        
        echo '<h2 class="onvan" style="text-align: center;">' . __(' وضعیت سکونت', 'bfm') . '</h2>';

        // ** باکس آمار واحدها **
        echo '<div class="postbox"><h2 class="hndle"><span>' . __('آمار سکونت واحدها', 'bfm') . '</span></h2><div class="inside" style="display:flex; flex-wrap: wrap; gap: 20px;">';
        
        $stat_boxes = [
            'total' => ['title' => __('تعداد کل واحدها', 'bfm'), 'value' => $unit_stats['total'], 'color' => '#0073aa'],
            'occupied' => ['title' => __('واحدهای دارای ساکن', 'bfm'), 'value' => $unit_stats['occupied'], 'color' => '#4ab866'],
            'empty' => ['title' => __('واحدهای خالی', 'bfm'), 'value' => $unit_stats['empty'], 'color' => '#d54e21'],
            'owner' => ['title' => __('واحدهای مالک‌نشین', 'bfm'), 'value' => $unit_stats['owner'], 'color' => '#3f9a76'],
            'tenant' => ['title' => __('واحدهای مستأجرنشین', 'bfm'), 'value' => $unit_stats['tenant'], 'color' => '#00a3a7'],
        ];

        foreach ($stat_boxes as $box) {
            echo '<div style="flex: 1 1 180px; padding: 25px; border: 1px solid #eee; border-top: 3px solid ' . $box['color'] . '; background: #fff; border-radius: 8px;">';
            echo '<h3 style="margin: 0 0 10px 0; font-size: 14px; text-align: center; color: #666;">' . $box['title'] . '</h3>';
            echo '<p style="margin: 0; font-size: 24px; text-align: center; font-weight: bold; color: ' . $box['color'] . ';">' . number_format_i18n($box['value']) . '</p>';
            echo '</div>';
        }
        
        echo '</div></div>';
        
        // ** جدول لیست مدیران بلوک **
        echo '<div class="postbox" style="margin-top: 20px;"><h2 class="hndle"><span>' . __('لیست مدیران بلوک', 'bfm') . '</span></h2><div class="inside">';
        
        // 5. رندر جدول
        echo '<table class="wp-list-table widefat striped">';
        echo '<thead><tr>';
        echo '<th>' . __( 'نام بلوک', 'bfm' ) . '</th>';
        echo '<th>' . __( 'نام و نام خانوادگی مدیر', 'bfm' ) . '</th>';
        echo '<th>' . __( 'شماره تماس', 'bfm' ) . '</th>';
        echo '</tr></thead>';
        echo '<tbody>';
        
        if (empty($manager_list)) {
             echo '<tr><td colspan="3">' . __('مدیری برای هیچ بلوکی اختصاص داده نشده است.', 'bfm') . '</td></tr>';
        } else {
            foreach ($manager_list as $item) {
                echo '<tr>';
                echo '<td><strong>' . esc_html($item->block_name) . '</strong></td>';
                echo '<td>' . esc_html($item->full_name) . '</td>';
                echo '<td>' . esc_html($item->mobile) . '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody></table>';
        echo '</div></div>'; // پایان باکس جدول مدیران
    }

    echo '</div>'; // پایان bfm-settings-container
}

    public static function render_all_units_page() { 
        require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; // ** بارگذاری لازم **
        $units_list_table = new BFM_Units_List_Table(); $units_list_table->prepare_items(); 
        
        echo '<div class="wrap"><h1>لیست همه واحدها</h1>';
        
        echo '<form id="units-filter" method="get">';
        echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
        $units_list_table->display();
        echo '</form></div>'; 
    }
public static function render_all_residents_page() { 
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';
    $residents_list_table = new BFM_Residents_List_Table(); $residents_list_table->prepare_items(); 
    
    // ** نمایش پیام‌های خطا/موفقیت **
    if (isset($_GET['message'])) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(urldecode($_GET['message'])) . '</p></div>';
    }
    if (isset($_GET['error_message'])) { // <<-- پیام خطای جدید
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html(urldecode($_GET['error_message'])) . '</p></div>';
    }
    // ** URL های دانلود **
    $csv_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_export_data&report_type=residents'), 'bfm_export_nonce' );
    $google_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_google_export&report_type=residents'), 'bfm_google_export_nonce' );

    echo '<div class="wrap"><h1>لیست همه ساکنین مجتمع</h1>';
    echo '<div class="tablenav top"><div class="alignleft actions">';
    echo '<a href="' . esc_url($google_export_url) . '" class="button button-secondary">'. __('ارسال به Google Sheets', 'bfm') .'</a>'; 
    echo '<a href="' . esc_url($csv_export_url) . '" class="button button-primary" style="margin-right: 10px;">'. __('دانلود CSV', 'bfm') .'</a>';
    echo '</div></div>';
    
    echo '<form id="residents-filter" method="get">';
    echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
    $residents_list_table->display();
    echo '</form></div>'; 
}

/**
 * فیلتر: رفع مشکل تکرار کاربران در خروجی WP_User_Query
 * (برای User هایی که چندین متا دارند و در meta_query هستند)
 */
public static function fix_user_query_duplicates($query) {
    global $wpdb;
    // اضافه کردن GROUP BY به انتهای کوئری
    $query->query_fields .= ", COUNT(DISTINCT {$wpdb->users}.ID)"; 
    $query->query_from .= " GROUP BY {$wpdb->users}.ID";
    return $query;
}
    
    public static function render_all_bills_page() { 
        require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; // ** بارگذاری لازم **
        $bills_list_table = new BFM_Bills_List_Table(); $bills_list_table->prepare_items(); 
        echo '<div class="wrap"><h1>لیست قبوض ثبت شده</h1>';
        echo '<form id="bills-filter" method="get">';
        echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
        $bills_list_table->search_box(__('جستجو', 'bfm'), 'search_id');
        $bills_list_table->display();
        echo '</form></div>'; 
    }
    public static function render_all_notifications_page() { 
        require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; // ** بارگذاری لازم **
        $notifications_list_table = new BFM_Notifications_List_Table(); $notifications_list_table->prepare_items(); 
        echo '<div class="wrap"><h1>لیست اعلان‌های ثبت شده</h1>';
        echo '<form id="notifications-filter" method="get">';
        echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
        $notifications_list_table->search_box(__('جستجو', 'bfm'), 'search_id');
        $notifications_list_table->display();
        echo '</form></div>'; 
    }
    public static function render_payments_list_page() { 
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';
    $payments_list_table = new BFM_Payments_List_Table(); $payments_list_table->prepare_items(); 
    
        // ** URL های دانلود **
    $csv_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_export_data&report_type=payments'), 'bfm_export_nonce' );
    $google_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_google_export&report_type=payments'), 'bfm_google_export_nonce' );
    
    echo '<div class="wrap"><h1>لیست همه پرداخت‌های ثبت شده (شارژها و قبوض)</h1>';
    
    echo '<div class="tablenav top"><div class="alignleft actions">';
    echo '<a href="' . esc_url($google_export_url) . '" class="button button-secondary">'. __('ارسال به Google Sheets', 'bfm') .'</a>'; 
    echo '<a href="' . esc_url($csv_export_url) . '" class="button button-primary" style="margin-right: 10px;">'. __('دانلود CSV', 'bfm') .'</a>';
    echo '</div></div>';
    
    echo '<form id="payments-filter" method="get">';
    echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
    $payments_list_table->search_box(__('جستجو', 'bfm'), 'search_id');
    $payments_list_table->display();
    echo '</form></div>'; 
}

    public static function render_charge_periods_page() { 
        require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; // ** بارگذاری لازم **
        $charge_periods_table = new BFM_Charge_Periods_List_Table(); 
        $charge_periods_table->prepare_items();
        
        echo '<div class="wrap"><h1>' . __( 'لیست عناوین شارژ (سال مالی)', 'bfm' ) . '</h1>'; 
        echo '<form id="charge-periods-filter" method="get">';
        echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
        $charge_periods_table->search_box(__('جستجو', 'bfm'), 'search_id');
        $charge_periods_table->extra_tablenav('top'); // نمایش فیلتر سال مالی
        $charge_periods_table->display();
        echo '</form></div>';
    }


    //---------------------------------------------------------
    // توابع رندر صفحات پیچیده (با منطق اختصاصی)
    //---------------------------------------------------------

    // تابع کمکی (Private) برای رندر جدول گزارش ساده (پرداخت شده/نشده)
    private static function render_simple_report_table($data, $type = 'unpaid') {
        $columns = array(
            'block_name' => __( 'نام بلوک', 'bfm' ),
            'charge_amount' => __( 'مبلغ شارژ (واحد)', 'bfm' ), 
            'count' => $type == 'unpaid' ? __( 'تعداد شارژ پرداخت نشده', 'bfm' ) : __( 'تعداد شارژ پرداخت شده', 'bfm' ),
            'amount' => $type == 'unpaid' ? __( 'جمع بدهی', 'bfm' ) : __( 'جمع مبلغ پرداخت شده', 'bfm' ),
        );
        
        echo '<table class="wp-list-table widefat striped">';
        echo '<thead><tr>';
        foreach ($columns as $label) { echo '<th>' . $label . '</th>'; }
        echo '</tr></thead>';
        echo '<tbody>';
        
        $total_count = 0;
        $total_amount = 0;
        
        foreach ($data as $row) {
            $count = $type == 'unpaid' ? $row->unpaid_count : $row->paid_count;
            $amount = $type == 'unpaid' ? $row->calculated_debt_amount : $row->paid_amount;
            
            $total_count += $count;
            $total_amount += $amount;
            
            echo '<tr>';
            echo '<td>' . $row->block_name . '</td>';
            echo '<td>' . number_format_i18n($row->block_charge_amount) . ' ' . __( 'تومان', 'bfm' ) . '</td>';
            echo '<td>' . number_format_i18n($count) . '</td>';
            echo '<td>' . number_format_i18n($amount) . ' ' . __( 'تومان', 'bfm' ) . '</td>';
            echo '</tr>';
        }
        echo '<tfoot><tr>';
        echo '<th colspan="2">' . __( 'جمع کل', 'bfm' ) . '</th>'; 
        echo '<th>' . number_format_i18n($total_count) . '</th>';
        echo '<th>' . number_format_i18n($total_amount) . ' ' . __( 'تومان', 'bfm' ) . '</th>';
        echo '</tr></tfoot>';
        echo '</tbody>';
        echo '</table>';
    }



/**
 * تابع کمکی برای جمع‌آوری آمار مالی (بدهی/پرداخت شارژ و قبض)
 */
public static function get_finance_summary() {
    global $wpdb;
    
    // <<<--- تعریف صحیح و کامل نام جداول
    $charge_tbl = $wpdb->prefix . 'bm_charge_records';
    $bill_tbl = $wpdb->prefix . 'bm_bill_records';
    $payments_tbl = $wpdb->prefix . 'bm_payments';
    $expenses_tbl = $wpdb->prefix . 'bm_expenses';
    $postmeta_tbl = $wpdb->postmeta;
    $today_date = date('Y-m-d');
    
    // 1. آمار شارژها (با فیلتر تاریخ فعال‌سازی که قبلاً اضافه کردیم)
    $charge_stats = $wpdb->get_row($wpdb->prepare("
        SELECT
            SUM(CASE WHEN cr.is_paid = 0 THEN cr.final_amount ELSE 0 END) AS debt_total,
            SUM(CASE WHEN cr.is_paid = 1 THEN cr.final_amount ELSE 0 END) AS paid_total,
            COUNT(cr.id) AS total_count
        FROM {$charge_tbl} AS cr
        LEFT JOIN {$postmeta_tbl} AS pm ON cr.charge_period_id = pm.post_id AND pm.meta_key = '_bfm_activation_date'
        WHERE (pm.meta_value IS NULL OR pm.meta_value <= %s)
    ", $today_date));

    // 2. آمار قبوض
    // <<<--- اصلاح شد: استفاده از متغیر صحیح $bill_tbl
    $bill_stats = $wpdb->get_row("
        SELECT
            SUM(CASE WHEN is_paid = 0 THEN unit_share ELSE 0 END) AS debt_total,
            SUM(CASE WHEN is_paid = 1 THEN unit_share ELSE 0 END) AS paid_total,
            COUNT(id) AS total_count
        FROM {$bill_tbl}
    ");

    // 3. آمار پرداخت‌های ورودی (از جدول payments)
    // <<<--- اصلاح شد: استفاده از متغیر صحیح $payments_tbl
    $payment_stats = $wpdb->get_row("
        SELECT
            SUM(CASE WHEN YEAR(payment_date) = YEAR(CURDATE()) THEN amount ELSE 0 END) AS year_total,
            SUM(amount) AS grand_total
        FROM {$payments_tbl}
    ");
    
    // 4. آمار هزینه‌های خروجی (از جدول expenses)
    // <<<--- اصلاح شد: استفاده از متغیر صحیح $expenses_tbl
    $expense_stats_out = $wpdb->get_row("
        SELECT
            SUM(CASE WHEN YEAR(expense_date) = YEAR(CURDATE()) THEN amount ELSE 0 END) AS year_total,
            SUM(amount) AS grand_total
        FROM {$expenses_tbl}
    ");

    // ... (بقیه تابع بدون تغییر باقی می‌ماند)
    $charge_total_amount = ($charge_stats->debt_total ?? 0) + ($charge_stats->paid_total ?? 0);
    $bill_total_amount = ($bill_stats->debt_total ?? 0) + ($bill_stats->paid_total ?? 0);

    return (object) array(
        'charge_debt' => intval($charge_stats->debt_total ?? 0),
        'charge_paid' => intval($charge_stats->paid_total ?? 0),
        'charge_percent' => ($charge_total_amount > 0) ? round((intval($charge_stats->paid_total) / $charge_total_amount) * 100) : 0,
        'bill_debt' => intval($bill_stats->debt_total ?? 0),
        'bill_paid' => intval($bill_stats->paid_total ?? 0),
        'bill_percent' => ($bill_total_amount > 0) ? round((intval($bill_stats->paid_total) / $bill_total_amount) * 100) : 0,
        'income_year' => intval($payment_stats->year_total ?? 0),
        'income_grand' => intval($payment_stats->grand_total ?? 0),
        'expense_year' => intval($expense_stats_out->year_total ?? 0),
        'expense_grand' => intval($expense_stats_out->grand_total ?? 0),
    );
}
/**
 * 1. داشبورد مدیریت مالی
 */
public static function render_finance_dashboard() { 
    $stats = self::get_finance_summary();
    
    echo '<div class="wrap"><h1>' . __('داشبورد مدیریت مالی مجتمع', 'bfm') . '</h1>';
    
    echo '<div style="display:flex; gap: 20px; flex-wrap: wrap;">';

    // باکس 1: آمار شارژ
    echo '<div class="postbox" style="flex: 1 1 300px;"><h2 class="hndle"><span>' . __('آمار شارژ ساختمان', 'bfm') . '</span></h2><div class="inside">';
    echo '<p><strong>' . __('جمع بدهی باقی‌مانده:', 'bfm') . '</strong> <span style="color:red;">' . number_format_i18n($stats->charge_debt) . ' ' . __('تومان', 'bfm') . '</span></p>';
    echo '<p><strong>' . __('جمع شارژهای پرداخت شده:', 'bfm') . '</strong> ' . number_format_i18n($stats->charge_paid) . ' ' . __('تومان', 'bfm') . '</p>';
    echo '<p style="margin-top: 15px;">' . __('درصد پرداخت شارژ:', 'bfm') . ' <strong>' . $stats->charge_percent . '%</strong></p>';
    echo '<progress style="width: 100%;" value="' . $stats->charge_percent . '" max="100"></progress>';
    echo '</div></div>';

    // باکس 2: آمار قبوض
    echo '<div class="postbox" style="flex: 1 1 300px;"><h2 class="hndle"><span>' . __('آمار قبوض مشترک', 'bfm') . '</span></h2><div class="inside">';
    echo '<p><strong>' . __('جمع بدهی باقی‌مانده:', 'bfm') . '</strong> <span style="color:red;">' . number_format_i18n($stats->bill_debt) . ' ' . __('تومان', 'bfm') . '</span></p>';
    echo '<p><strong>' . __('جمع قبوض پرداخت شده:', 'bfm') . '</strong> ' . number_format_i18n($stats->bill_paid) . ' ' . __('تومان', 'bfm') . '</p>';
    echo '<p style="margin-top: 15px;">' . __('درصد پرداخت قبوض:', 'bfm') . ' <strong>' . $stats->bill_percent . '%</strong></p>';
    echo '<progress style="width: 100%;" value="' . $stats->bill_percent . '" max="100"></progress>';
    echo '</div></div>';

    // باکس 3: آمار هزینه‌ها (به روز رسانی شده برای نمایش درآمد و هزینه)
    echo '<div class="postbox" style="flex: 1 1 300px;"><h2 class="hndle"><span>' . __('خلاصه درآمد و هزینه', 'bfm') . '</span></h2><div class="inside">';
    echo '<p style="color: green;"><strong>' . __('درآمد سال جاری:', 'bfm') . '</strong> ' . number_format_i18n($stats->income_year) . ' ' . __('تومان', 'bfm') . '</p>';
    echo '<p style="color: red;"><strong>' . __('هزینه سال جاری:', 'bfm') . '</strong> ' . number_format_i18n($stats->expense_year) . ' ' . __('تومان', 'bfm') . '</p>';
    echo '<p style="margin-top: 15px;"><strong>' . __('جمع کل درآمد:', 'bfm') . '</strong> ' . number_format_i18n($stats->income_grand) . ' ' . __('تومان', 'bfm') . '</p>';
    echo '<p><strong>' . __('جمع کل هزینه:', 'bfm') . '</strong> ' . number_format_i18n($stats->expense_grand) . ' ' . __('تومان', 'bfm') . '</p>';
    echo '</div></div>';
    
    echo '</div></div>';
}

/**
 * 2. گزارش شارژها
 */
// ... (render_finance_charges_page بدون تغییر)
public static function render_finance_charges_page() {
    global $wpdb;
    $charge_records_table = $wpdb->prefix . 'bm_charge_records';
    $units_table = $wpdb->posts;
    $postmeta_table = $wpdb->postmeta; 
    $payments_table = $wpdb->prefix . 'bm_payments';
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; // بارگذاری لازم

    echo '<div class="wrap"><h1>' . __('گزارش تجمیعی شارژهای ساختمان', 'bfm') . '</h1>';
    
    // 1. کوئری تجمیعی اصلی برای بدهی و پرداخت‌ها بر اساس بلوک
    $query = "
        SELECT 
            pm.meta_value AS block_id,
            SUM(CASE WHEN cr.is_paid = 0 THEN 1 ELSE 0 END) AS unpaid_count,
            SUM(CASE WHEN cr.is_paid = 1 THEN 1 ELSE 0 END) AS paid_count,
            SUM(CASE WHEN cr.is_paid = 1 THEN p.amount ELSE 0 END) AS paid_amount
        FROM 
            {$units_table} AS u
        LEFT JOIN 
            {$postmeta_table} AS pm ON u.ID = pm.post_id AND pm.meta_key = '_bfm_block_id'
        LEFT JOIN 
            {$charge_records_table} AS cr ON u.ID = cr.unit_id
        LEFT JOIN
            {$payments_table} AS p ON cr.payment_id = p.id AND cr.is_paid = 1
        WHERE 
            u.post_type = 'bm_unit'
        GROUP BY 
            pm.meta_value
    ";
    $results = $wpdb->get_results($query);

    // 2. واکشی مبلغ شارژ از CPT bm_charge_type برای هر نوع بلوک
    $block_type_charge_map = array();
    $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1 ) );
    
    foreach ($blocks as $block) {
        $block_type_id = get_post_meta($block->ID, '_bfm_block_type_id', true);
        if ($block_type_id) {
            $charge_type = get_posts(array(
                'post_type' => 'bm_charge_type',
                'meta_key' => '_bfm_block_type_id',
                'meta_value' => $block_type_id,
                'posts_per_page' => 1
            ));
            if (!empty($charge_type)) {
                $amount = get_post_meta($charge_type[0]->ID, '_bfm_charge_amount', true);
                $block_type_charge_map[$block->ID] = intval($amount) ?: 0;
            } else {
                $block_type_charge_map[$block->ID] = 0;
            }
        } else {
            $block_type_charge_map[$block->ID] = 0;
        }
    }

    // 3. گروه‌بندی و محاسبه جمع بدهی صحیح
    $table_data = array();
    foreach ($results as $row) {
        if (empty($row->block_id)) continue; 
        
        $block_id = $row->block_id;
        $block_charge_amount = $block_type_charge_map[$block_id] ?? 0; 
        
        // ** محاسبه جمع بدهی صحیح (ضرب تعداد * مبلغ شارژ بلوک) **
        $calculated_debt = $row->unpaid_count * $block_charge_amount;
        
        $table_data[] = (object) array(
            'block_name' => get_the_title($block_id),
            'block_charge_amount' => $block_charge_amount, 
            'unpaid_count' => $row->unpaid_count,
            'calculated_debt_amount' => $calculated_debt, 
            'paid_count' => $row->paid_count,
            'paid_amount' => $row->paid_amount, 
        );
    }

    // ** URL های دانلود **
    $csv_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_export_data&report_type=charges'), 'bfm_export_nonce' );
    $google_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_google_export&report_type=charges'), 'bfm_google_export_nonce' );
    
    // 4. نمایش جدول: شارژهای پرداخت نشده (بدهی تا کنون)
    echo '<h2>' . __( 'شارژهای پرداخت نشده (بدهی تجمیعی)', 'bfm' ) . '</h2>';
    
    echo '<div class="tablenav top"><div class="alignleft actions">';
    echo '<a href="' . esc_url($google_export_url) . '" class="button button-secondary">'. __('ارسال به Google Sheets', 'bfm') .'</a>'; 
    echo '<a href="' . esc_url($csv_export_url) . '" class="button button-primary" style="margin-right: 10px;">'. __('دانلود CSV', 'bfm') .'</a>';
    echo '<button class="button button-secondary" onclick="window.print();" style="margin-right: 10px;">' . __('پرینت بدهی', 'bfm') . '</button>';
    echo '</div></div>';
    
    self::render_simple_report_table($table_data, 'unpaid');
    
    // 5. نمایش جدول: شارژهای پرداخت شده (تاریخچه تسویه)
    echo '<h2>' . __( 'شارژهای پرداخت شده (تاریخچه تسویه)', 'bfm' ) . '</h2>';
    self::render_simple_report_table($table_data, 'paid');
    
    echo '</div>';
}

/**
 * 3. گزارش بدهی (محاسبه میزان بدهی واحدها)
 */
// ... (render_debtors_page بدون تغییر)
public static function render_debtors_page() {
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';
    
    $selected_block_id = intval($_GET['block_select'] ?? 0);
    $selected_unit_id = intval($_GET['unit_select'] ?? 0);
    $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1 ) );
    $units = $selected_block_id ? get_posts( array( 'post_type' => 'bm_unit', 'posts_per_page' => -1, 'meta_key' => '_bfm_block_id', 'meta_value' => $selected_block_id ) ) : [];


    // 1. باکس محاسبه میزان بدهی واحدها (باکس اول)
    echo '<div class="wrap"><h1>' . __('گزارش بدهی واحدها', 'bfm') . '</h1>';
    echo '<div class="postbox" style="max-width: 600px; margin-bottom: 20px;"><h2 class="hndle"><span>' . __('محاسبه میزان بدهی واحد', 'bfm') . '</span></h2><div class="inside">';
    
    echo '<form method="get" id="single-debt-form">';
    echo '<input type="hidden" name="page" value="bfm-finance-debtors">';
    
    // فیلد بلوک
    echo '<h4>' . __( 'انتخاب بلوک', 'bfm' ) . '</h4>';
    echo '<select name="block_select" id="debtor-block-select" required style="width:100%;" onchange="this.form.submit()">';
    echo '<option value="0">' . __( 'انتخاب بلوک...', 'bfm' ) . '</option>';
    foreach ($blocks as $block) {
        echo sprintf('<option value="%d" %s>%s</option>', $block->ID, selected($selected_block_id, $block->ID, false), $block->post_title);
    }
    echo '</select>';
    
    // فیلد واحد
    echo '<h4>' . __( 'انتخاب واحد', 'bfm' ) . '</h4>';
    echo '<select name="unit_select" id="debtor-unit-select" required style="width:100%;">';
    echo '<option value="0">' . __( 'انتخاب واحد...', 'bfm' ) . '</option>';
    foreach ($units as $unit) {
        echo sprintf('<option value="%d" %s>%s</option>', $unit->ID, selected($selected_unit_id, $unit->ID, false), $unit->post_title);
    }
    echo '</select>';
    
    submit_button( __('محاسبه بدهی', 'bfm'), 'primary', 'calculate_debt', false );
    echo '</form>';


    // نتیجه محاسبه
if ($selected_unit_id > 0) {
    global $wpdb;
    $charge_debt_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$wpdb->prefix}bm_charge_records WHERE unit_id = %d AND is_paid = 0", $selected_unit_id)) ?? 0; // <<-- تعداد شارژ
    $charge_debt_total = $wpdb->get_var($wpdb->prepare("SELECT SUM(final_amount) FROM {$wpdb->prefix}bm_charge_records WHERE unit_id = %d AND is_paid = 0", $selected_unit_id)) ?? 0; // <<-- مبلغ شارژ
    $bill_debt_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$wpdb->prefix}bm_bill_records WHERE unit_id = %d AND is_paid = 0", $selected_unit_id)) ?? 0; // <<-- تعداد قبض
    $bill_debt_total = $wpdb->get_var($wpdb->prepare("SELECT SUM(unit_share) FROM {$wpdb->prefix}bm_bill_records WHERE unit_id = %d AND is_paid = 0", $selected_unit_id)) ?? 0; // <<-- مبلغ قبض
    $total_debt = intval($charge_debt_total) + intval($bill_debt_total);
    
    // ** واکشی اطلاعات تنظیمات **
    $settings = get_option('bfm_complex_settings', array('complex_name' => 'مجتمع بروجردی', 'bank_card' => ''));

    echo '<hr><p><strong>' . __('جمع کل بدهی واحد', 'bfm') . ' ' . get_the_title($selected_unit_id) . ' (' . get_the_title($selected_block_id) . ')' . ':</strong></p>';
    echo '<h3><span style="color:red;">' . number_format_i18n($total_debt) . ' ' . __('تومان', 'bfm') . '</span></h3>';
    
    // ** دکمه پرینت بدهی (بهبود یافته) **
    $print_data = json_encode([
        'unit_name' => get_the_title($selected_unit_id),
        'block_name' => get_the_title($selected_block_id),
        'total_debt' => number_format_i18n($total_debt),
        'complex_name' => $settings['complex_name'],
        'bank_card' => $settings['bank_card'],
        'charge_count' => intval($charge_debt_count),
        'charge_debt' => number_format_i18n($charge_debt_total),
        'bill_count' => intval($bill_debt_count),
        'bill_debt' => number_format_i18n($bill_debt_total),
    ]);

    echo '<button class="button" onclick=\'bfmPrintDebt(' . esc_attr($print_data) . ')\'>پرینت بدهی</button>';
}

echo '</div></div>';

    
    // ** URL های دانلود **
    $csv_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_export_data&report_type=debtors'), 'bfm_export_nonce' );
    $google_export_url = wp_nonce_url( admin_url('admin-post.php?action=bfm_google_export&report_type=debtors'), 'bfm_google_export_nonce' );
    
    // 2. باکس میزان بدهی بلوک‌ها (باکس دوم)
    echo '<h2>' . __('میزان بدهی واحدهای بلوک', 'bfm') . '</h2>';

    echo '<div class="tablenav top"><div class="alignleft actions">';
    echo '<a href="' . esc_url($google_export_url) . '" class="button button-secondary">'. __('ارسال به Google Sheets', 'bfm') .'</a>'; 
    echo '<a href="' . esc_url($csv_export_url) . '" class="button button-primary" style="margin-right: 10px;">'. __('دانلود CSV', 'bfm') .'</a>';
    echo '</div></div>';
    
    $debtors_table = new BFM_Debtors_List_Table();
    
    $debtors_table->prepare_items();
    
    // نمایش جدول واحدهای بلوک انتخاب شده
    echo '<form method="get" class="tablenav top">';
    echo '<input type="hidden" name="page" value="bfm-finance-debtors">';
    echo '<input type="hidden" name="block_select" value="' . $selected_block_id . '">';
    
    $debtors_table->items = array_filter($debtors_table->items, function($item) use ($selected_block_id) {
        $unit_block_id = get_post_meta($item->unit_id, '_bfm_block_id', true);
        return intval($unit_block_id) === $selected_block_id;
    });

    // نمایش اطلاعات بلوک انتخاب شده
    if ($selected_block_id > 0) {
        $block_info = get_post($selected_block_id);
        $block_total_debt = array_sum(array_column($debtors_table->items, 'debt_amount'));

        echo '<h3 style="margin-top: 10px;">' . sprintf(__('لیست بدهی‌های بلوک %s - جمع بدهی: %s تومان', 'bfm'), $block_info->post_title, number_format_i18n($block_total_debt)) . '</h3>';
    }
    
    $debtors_table->display();
    echo '</form>';
    
    // ** منطق جاوااسکریپت برای فیلتر واحد (برای فرم اول) و پرینت **
echo '<script>
    function bfmPrintDebt(data) {
        const today = new Date().toLocaleDateString("fa-IR", { year: \'numeric\', month: \'long\', day: \'numeric\' });

        const tableHTML = `
            <table style="width: 100%; border-collapse: collapse; margin-top: 20px;"> 
                <thead>
                    <tr style="background-color: #f2f2f2;">
                        <th style="border: 1px solid #000; padding: 8px; text-align: center;">${"ردیف"}</th>
                        <th style="border: 1px solid #000; padding: 8px; text-align: right;">${"عنوان"}</th>
                        <th style="border: 1px solid #000; padding: 8px; text-align: center;">${"تعداد"}</th>
                        <th style="border: 1px solid #000; padding: 8px; text-align: center;">${"جمع بدهی"}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="border: 1px solid #000; padding: 8px; text-align: center;">1</td>
                        <td style="border: 1px solid #000; padding: 8px; text-align: right;">${"شارژها"}</td>
                        <td style="border: 1px solid #000; padding: 8px; text-align: center;">${data.charge_count}</td>
                        <td style="border: 1px solid #000; padding: 8px; text-align: center;">${data.charge_debt} ${"تومان"}</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #000; padding: 8px; text-align: center;">2</td>
                        <td style="border: 1px solid #000; padding: 8px; text-align: right;">${"قبض‌ها"}</td>
                        <td style="border: 1px solid #000; padding: 8px; text-align: center;">${data.bill_count}</td>
                        <td style="border: 1px solid #000; padding: 8px; text-align: center;">${data.bill_debt} ${"تومان"}</td>
                    </tr>
                </tbody>
            </table>
        `;

        const printContent = `
            <div style="font-family: Tahoma; text-align: right; direction: rtl; padding: 30px; font-size: 14px;">
                <h1 style="text-align: center; font-size: 20px;">${"باسمه تعالی"}</h1>
                <h2 style="text-align: center; margin-bottom: 30px; font-size: 18px;">${data.complex_name}</h2>
                
                <p style="margin-bottom: 20px;">جمع بدهی‌های واحد <strong>${data.unit_name}</strong> از  <strong>${data.block_name}</strong> به مجتمع بدین شرح می‌باشد:</p>

                ${tableHTML}

                <p style="margin-top: 30px;">جمع کل بدهی واحد <strong>${data.unit_name}</strong> (${data.block_name}) تا تاریخ <strong>${today}</strong> مبلغ 
                <span style="font-size: 1.2em; font-weight: bold; color: #cc0000;">${data.total_debt} ${"تومان"}</span> می‌باشد.</p>

                <p style="margin-top: 30px;">لطفاً جهت پرداخت به شماره کارت <strong>${data.bank_card || "--- شماره کارت ثبت نشده است ---"}</strong> واریز نمایید.</p>
                
                <p style="margin-top: 50px; text-align: center;"><strong>${"با تشکر"}</strong><br>${"امور مالی مجتمع"}</p>
            </div>
        `;
        
        const originalContents = document.body.innerHTML;
        document.body.innerHTML = printContent;
        window.print();
        document.body.innerHTML = originalContents;
        window.location.reload(); 
    }
    </script>';
    
    echo '</div>';
}

    public static function render_finance_bills_page() { 
        echo '<div class="wrap"><h1>' . __( 'مدیریت قبوض (گزارش وضعیت بلوک‌ها)', 'bfm' ) . '</h1><p>گزارش تجمیعی قبوض پرداخت نشده بر اساس بلوک.</p>';
        echo '<div class="tablenav top"><div class="alignleft actions"><button class="button" onclick="window.print()">'. __('پرینت', 'bfm') .'</button><a href="#" class="button">'. __('دانلود CSV', 'bfm') .'</a></div></div></div>';
    }
    
public static function render_blocks_page() {
    $current_tab = sanitize_key($_GET['tab'] ?? 'all_blocks');
    echo '<div class="wrap"><h1>' . __( 'مدیریت بلوک‌ها', 'bfm' ) . '</h1>';
    echo '<nav class="nav-tab-wrapper">';
    echo '<a href="?page=bfm-blocks&tab=all_blocks" class="nav-tab ' . ( $current_tab == 'all_blocks' ? 'nav-tab-active' : '' ) . '">' . __( 'همه بلوک‌ها', 'bfm' ) . '</a>';
    echo '<a href="?page=bfm-blocks&tab=add_type" class="nav-tab ' . ( $current_tab == 'add_type' ? 'nav-tab-active' : '' ) . '">' . __( 'افزودن نوع بلوک', 'bfm' ) . '</a>';
    echo '<a href="?page=bfm-blocks&tab=add_block" class="nav-tab ' . ( $current_tab == 'add_block' ? 'nav-tab-active' : '' ) . '">' . __( 'افزودن بلوک', 'bfm' ) . '</a>';
    echo '<a href="?page=bfm-blocks&tab=assign_manager" class="nav-tab ' . ( $current_tab == 'assign_manager' ? 'nav-tab-active' : '' ) . '">' . __( 'اختصاص مدیر به بلوک', 'bfm' ) . '</a>'; 
    echo '<a href="?page=bfm-blocks&tab=add_manager_role" class="nav-tab ' . ( $current_tab == 'add_manager_role' ? 'nav-tab-active' : '' ) . '">' . __( 'ارتقا نقش به مدیر', 'bfm' ) . '</a>'; 
    echo '</nav><div class="tab-content">';
    
    // ** استفاده از ساختار switch برای جلوگیری از خطای نحوی **
    switch ($current_tab) {
        case 'all_blocks':
            static::render_all_blocks_page();
            break;
        case 'add_type':
            echo '<h2>' . __( 'مدیریت انواع بلوک', 'bfm' ) . '</h2>';
            // ** توضیحات جدید **
            echo '<p>' . __('مجتمع‌هایی که دارای بلوک‌های با تعداد واحد متفاوت هستند، می‌توانند نوع بلوک‌های خود را در اینجا مشخص کنن. مثلاً بلوک ۱۰ واحدی، بلوک ۲۰ واحدی و...', 'bfm') . '</p>';
            echo '<p><a href="' . admin_url('edit.php?post_type=bm_block_type') . '" class="button button-primary">' . __('مدیریت انواع بلوک ', 'bfm') . '</a></p>';
            break;
        case 'add_block':
            echo '<h2>' . __( 'افزودن بلوک جدید', 'bfm' ) . '</h2>';
            echo '<p><a href="' . admin_url('post-new.php?post_type=bm_block') . '" class="button button-primary">' . __('افزودن بلوک جدید', 'bfm') . '</a></p>';
            break;
        case 'assign_manager':
            static::render_assign_block_manager_page();
            break;
        case 'add_manager_role':
            static::render_add_manager_role_page();
            break;
    }

    echo '</div></div>';
}

    public static function render_all_blocks_page() { 
        require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; 
        $blocks_list_table = new BFM_Blocks_List_Table(); 
        $blocks_list_table->prepare_items(); 
        echo '<form method="get">'; 
        echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
        echo '<input type="hidden" name="tab" value="all_blocks">';
        $blocks_list_table->search_box(__('جستجو در بلوک‌ها', 'bfm'), 'search_block');
        $blocks_list_table->display();
        echo '</form>';
    }

    public static function render_assign_block_manager_page() {
        echo '<h2>' . __( 'اختصاص مدیر به بلوک', 'bfm' ) . '</h2>';
        
        // 1. منطق پردازش فرم (اختصاص CPT بلوک به کاربر مدیر)
        if ( isset($_POST['bfm_assign_manager_nonce']) && wp_verify_nonce($_POST['bfm_assign_manager_nonce'], 'bfm_assign_manager_action') ) {
            $block_id = intval($_POST['block_id']);
            $manager_id = intval($_POST['manager_id']);

            if ($block_id > 0) {
                if ($manager_id > 0) {
                    update_post_meta($block_id, '_bfm_block_manager_id', $manager_id);
                    echo '<div class="notice notice-success is-dismissible"><p>' . __('مدیر بلوک با موفقیت اختصاص داده شد.', 'bfm') . '</p></div>';
                } elseif ($manager_id === 0) {
                    delete_post_meta($block_id, '_bfm_block_manager_id');
                    echo '<div class="notice notice-warning is-dismissible"><p>' . __('مدیر بلوک حذف شد.', 'bfm') . '</p></div>';
                }
            }
        }

        // 2. واکشی داده‌ها برای فرم و جدول
        $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $managers = get_users( array( 'role' => 'bm_block_admin' ) );
        $current_block_managers = array();
        
        foreach ($blocks as $block) {
            $manager_id = get_post_meta($block->ID, '_bfm_block_manager_id', true);
            $manager_info = get_userdata($manager_id);
            // ** استخراج شماره موبایل از User Meta **
            $manager_mobile = $manager_info ? get_user_meta($manager_id, '_bfm_mobile', true) : '—'; // <<-- تغییر برای استفاده از متای User
            
            $current_block_managers[] = (object) array(
                'block_name' => $block->post_title,
                'block_id' => $block->ID,
                'manager_name' => $manager_info ? $manager_info->display_name : '—',
                'manager_id' => $manager_id,
                'manager_mobile' => $manager_mobile, 
            );
        }

        // 3. فرم اختصاص مدیر
        echo '<h3>' . __( 'اختصاص مدیر به بلوک', 'bfm' ) . '</h3>';
        echo '<form method="post" style="max-width: 600px; padding: 20px; border: 1px solid #ccc; background: #fff; margin-bottom: 20px;">';
        wp_nonce_field( 'bfm_assign_manager_action', 'bfm_assign_manager_nonce' );

        echo '<h4>' . __( 'انتخاب بلوک', 'bfm' ) . '</h4>';
        echo '<select name="block_id" required style="width:100%;">
                <option value="">' . __( 'انتخاب بلوک...', 'bfm' ) . '</option>';
        foreach ($blocks as $block) {
            echo "<option value='{$block->ID}'>{$block->post_title}</option>";
        }
        echo '</select>';

        echo '<h4>' . __( 'انتخاب مدیر بلوک', 'bfm' ) . '</h4>';
        echo '<select name="manager_id" required style="width:100%;">';
        echo '<option value="0">' . __( 'حذف مدیر (برای حذف مدیر فعلی)', 'bfm' ) . '</option>';
        foreach ($managers as $user) {
            echo "<option value='{$user->ID}'>{$user->display_name} ({$user->user_login})</option>";
        }
        echo '</select>';

        echo '<p class="description">' . __('شماره موبایل به صورت خودکار از اطلاعات کاربری مدیر خوانده می‌شود.', 'bfm') . '</p>';

        echo '<p class="submit"><input type="submit" name="submit" id="submit" class="button button-primary" value="' . __('ثبت اختصاص', 'bfm') . '"></p>';
        echo '</form>';

        // 4. جدول لیست مدیران اختصاص داده شده
        echo '<h3 style="margin-top: 40px;">' . __( 'لیست بلوک‌های دارای مدیر', 'bfm' ) . '</h3>';
        echo '<table class="wp-list-table widefat striped">';
        echo '<thead><tr><th>' . __( 'نام بلوک', 'bfm' ) . '</th><th>' . __( 'مدیر بلوک', 'bfm' ) . '</th><th>' . __( 'شماره موبایل', 'bfm' ) . '</th></tr></thead>'; // <<-- حذف ستون عملیات
        echo '<tbody>';
        
        foreach ($current_block_managers as $item) {
            echo '<tr>';
            echo '<td><strong>' . $item->block_name . '</strong></td>';
            echo '<td>' . $item->manager_name . '</td>';
            echo '<td>' . $item->manager_mobile . '</td>'; // <<-- نمایش موبایل
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    public static function render_add_manager_role_page() {
        echo '<h2>' . __( 'افزودن مدیر (اعطای نقش)', 'bfm' ) . '</h2>';
        
        // 1. منطق پردازش فرم (اعطای نقش)
        if ( isset($_POST['bfm_assign_role_nonce']) && wp_verify_nonce($_POST['bfm_assign_role_nonce'], 'bfm_assign_role_action') ) {
            $resident_post_id = intval($_POST['resident_post_id']);
            $action = sanitize_key($_POST['role_action']);

            if ($resident_post_id > 0) {
                $user_id = get_post_meta($resident_post_id, '_bfm_linked_user_id', true);
                
                if ($user_id) {
                    $user = get_user_by('id', $user_id);
                    if ($user) {
                        if ($action === 'add') {
                            $user->add_role('bm_block_admin');
                            echo '<div class="notice notice-success is-dismissible"><p>' . sprintf(__('نقش "مدیر بلوک" به %s با موفقیت اضافه شد.', 'bfm'), $user->display_name) . '</p></div>';
                        } elseif ($action === 'remove') {
                            $user->remove_role('bm_block_admin');
                            echo '<div class="notice notice-warning is-dismissible"><p>' . sprintf(__('نقش "مدیر بلوک" از %s با موفقیت حذف شد.', 'bfm'), $user->display_name) . '</p></div>';
                        }
                    } else {
                         echo '<div class="notice notice-error is-dismissible"><p>' . __('خطا: این ساکن به کاربر وردپرسی متصل نیست.', 'bfm') . '</p></div>';
                    }
                } else {
                     echo '<div class="notice notice-error is-dismissible"><p>' . __('خطا: این ساکن به کاربر وردپرسی متصل نیست. لطفا از منوی "مدیریت ساکنین" این اتصال را برقرار کنید.', 'bfm') . '</p></div>';
                }
            }
        }

        // 2. واکشی ساکنین و مدیران فعلی (فقط Users زنده)
        $residents_users = get_users( array( 
            'role__in' => array('bm_resident_role', 'bm_block_admin', 'subscriber'), // شامل نقش‌های ساکن و مدیران
            'orderby' => 'display_name', 
            'order' => 'ASC',
        ) );
        $users_with_role = get_users( array( 'role' => 'bm_block_admin' ) );
        
        // 3. فرم اعطای نقش
        echo '<h3>' . __( 'اعطای نقش "مدیر بلوک" به ساکن', 'bfm' ) . '</h3>';
        echo '<form method="post" style="max-width: 600px; padding: 20px; border: 1px solid #ccc; background: #fff; margin-bottom: 20px;">';
        wp_nonce_field( 'bfm_assign_role_action', 'bfm_assign_role_nonce' );

        echo '<h4>' . __( 'انتخاب ساکن', 'bfm' ) . '</h4>';
        echo '<select name="resident_post_id" id="resident-select-with-search" required style="width:100%;">
                <option value="">' . __( 'جستجو و انتخاب ساکن...', 'bfm' ) . '</option>';
        
        // ** لیست Userها (ساکنین) **
        foreach ($residents_users as $user) {
             $has_role = $user->has_cap('bm_block_admin');
             $status = $has_role ? ' (مدیر فعلی)' : ' (عضو)';
             
             // ما Resident CPT ID را برای ارسال نیاز داریم
             $resident_post_id = get_posts(array('post_type' => 'bm_resident', 'meta_key' => '_bfm_linked_user_id', 'meta_value' => $user->ID, 'posts_per_page' => 1, 'fields' => 'ids'));
             
             if (!empty($resident_post_id)) {
                 $post_id_for_form = $resident_post_id[0];
                 echo "<option value='{$post_id_for_form}'>{$user->display_name} {$status}</option>";
             }
        }
        echo '</select>';

        echo '<h4>' . __( 'عملیات', 'bfm' ) . '</h4>';
        echo '<select name="role_action" required style="width:100%; margin-bottom: 10px;">
                <option value="add">' . __('ارتقا به مدیر بلوک', 'bfm') . '</option>
                <option value="remove">' . __('حذف نقش مدیر بلوک', 'bfm') . '</option>
              </select>';

        echo '<p class="submit"><input type="submit" name="submit" id="submit" class="button button-primary" value="' . __('اجرای عملیات', 'bfm') . '"></p>';
        echo '</form>';
        
        // 4. لیست مدیران فعلی
        echo '<h3 style="margin-top: 40px;">' . __( 'لیست ساکنینی که مدیر بلوک هستند', 'bfm' ) . '</h3>';
        echo '<table class="wp-list-table widefat striped">';
        echo '<thead><tr><th>' . __( 'نام ساکن', 'bfm' ) . '</th><th>' . __( 'نام کاربری وردپرس', 'bfm' ) . '</th><th>' . __( 'شماره موبایل', 'bfm' ) . '</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($users_with_role as $user) {
            $mobile = get_user_meta($user->ID, 'mobile_number', true) ?: '—';
            
            $resident_post = get_posts(array(
                'post_type' => 'bm_resident',
                'meta_key' => '_bfm_linked_user_id',
                'meta_value' => $user->ID,
                'posts_per_page' => 1
            ));
            $resident_name = !empty($resident_post) ? $resident_post[0]->post_title : $user->display_name; 
            
            echo '<tr>';
            echo '<td>' . $resident_name . '</td>';
            echo '<td>' . $user->user_login . '</td>';
            echo '<td>' . $mobile . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        echo '<script>
            // اگر Select2 را به افزونه خود اضافه کرده‌اید، کد فعال‌سازی آن باید اینجا باشد:
            // jQuery(document).ready(function($) {
            //     $("#resident-select-with-search").select2();
            // });
        </script>';
    }
    
    // فایل: admin/class-bm-admin-menu.php - **به انتهای کلاس اضافه شود**

/**
 * تابع کمکی: واکشی رکوردهای بدهی قبض به همراه متادیتای واحد
 */
public static function bfm_get_bill_records_with_meta($bill_id, $block_filter = 0) {
    global $wpdb;
    $bill_records_table = $wpdb->prefix . 'bm_bill_records';
    $unit_meta_table = $wpdb->postmeta;
    
    $query = "
        SELECT 
            b.id AS record_id, 
            b.unit_id, 
            b.unit_share, 
            b.is_paid, 
            pm_block.meta_value AS block_id
        FROM 
            {$bill_records_table} AS b
        LEFT JOIN
            {$unit_meta_table} AS pm_block ON b.unit_id = pm_block.post_id AND pm_block.meta_key = '_bfm_block_id'
        WHERE 
            b.bill_id = %d
    ";
    
    $where = array($bill_id);
    
    if ($block_filter > 0) {
        $query .= " AND pm_block.meta_value = %d";
        $where[] = $block_filter;
    }
    
    return $wpdb->get_results($wpdb->prepare($query, $where));
}


/**
 * تابع رندر صفحه جزئیات وضعیت پرداخت قبض (bfm-bill-status)
 */
public static function render_bill_status_page() {
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';
    
    $bill_id = intval($_GET['bill_id'] ?? 0);
    $current_tab = sanitize_key($_GET['status_tab'] ?? 'debtors'); 
    $selected_block = intval($_GET['block_filter'] ?? 0);
    
    if (!$bill_id || get_post_type($bill_id) !== 'bm_bill') {
        echo '<div class="wrap"><h1>قبض نامعتبر</h1><p>قبض مورد نظر یافت نشد.</p></div>';
        return;
    }

    $bill_title = get_the_title($bill_id);
    $unit_share_amount = get_post_meta($bill_id, '_bfm_bill_amount', true) ?? 0;
    $bill_date = get_post_meta($bill_id, '_bfm_bill_date', true);
    
    // 1. واکشی تمام رکوردهای بدهی قبض (با فیلتر)
    $all_records = self::bfm_get_bill_records_with_meta($bill_id, $selected_block);
    $all_records = is_array($all_records) ? $all_records : []; 
    
    $total_units = count($all_records);
    
    // ** منطق ایمن‌سازی محاسبات آماری **
    $paid_records = array_filter($all_records, function($r) { return $r->is_paid == 1; });
    $debt_records = array_filter($all_records, function($r) { return $r->is_paid == 0; });

    $paid_amount_sum = array_sum(array_column($paid_records, 'unit_share') ?: []);
    $debt_amount_sum = array_sum(array_column($debt_records, 'unit_share') ?: []);
    
    $paid_count = count($paid_records);
    $debt_count = count($debt_records); // <<-- شمارش بدهکاران
    
    // ** محاسبه درصد صحیح **
    $paid_percentage = $total_units > 0 ? round(($paid_count / $total_units) * 100) : 0;
    $debt_percentage = $total_units > 0 ? round(($debt_count / $total_units) * 100) : 0; // <<-- درصد بدهکاران
    
    // ** محاسبه مبلغ کل و سهم نمایش **
    $calc_type = get_post_meta($bill_id, '_bfm_bill_calculation_type', true) ?? 'share';
    
    if ($calc_type === 'total') {
        $total_bill_amount = $unit_share_amount;
        $unit_display_share = $total_units > 0 ? round($total_bill_amount / $total_units) : 0;
    } else {
        $total_bill_amount = $total_units * $unit_share_amount;
        $unit_display_share = $unit_share_amount;
    }
    
    // 2. نمایش هدر و آمار
    echo '<div class="wrap"><h1>' . sprintf(__('وضعیت پرداخت قبض: %s', 'bfm'), esc_html($bill_title)) . '</h1>';
    
    // باکس اطلاعات قبض و آمار
    echo '<div style="display:flex; gap: 20px; margin-bottom: 20px;">';
    
    // باکس 1: اطلاعات اصلی
    echo '<div class="postbox" style="flex: 1;"><h2 class="hndle"><span>' . __('اطلاعات قبض', 'bfm') . '</span></h2><div class="inside">';
    echo '<p><strong>' . __('نحوه محاسبه:', 'bfm') . '</strong> ' . ($calc_type === 'total' ? 'کل قبض تقسیم بر واحدها' : 'سهم ثابت هر واحد') . '</p>'; 
    echo '<p><strong>' . __('سهم هر واحد:', 'bfm') . '</strong> ' . number_format_i18n($unit_display_share) . ' ' . __('تومان', 'bfm') . '</p>'; 
    echo '<p><strong>' . __('مبلغ کل قبض:', 'bfm') . '</strong> ' . number_format_i18n($total_bill_amount) . ' ' . __('تومان', 'bfm') . '</p>'; 
    echo '<p><strong>' . __('تاریخ ثبت:', 'bfm') . '</strong> ' . esc_html($bill_date) . '</p>';
    echo '</div></div>';

    // باکس 2: آمار پرداخت (با درصد اصلاح شده)
    echo '<div class="postbox" style="flex: 1;"><h2 class="hndle"><span>' . __('آمار پرداخت', 'bfm') . '</span></h2><div class="inside">';
    echo '<p style="color:red;"><strong>' . __('واحدهای بدهکار:', 'bfm') . '</strong> ' . $debt_percentage . '% (' . $debt_count . ' واحد)</p>'; // <<-- استفاده از درصد بدهکار
    echo '<p style="color:green;"><strong>' . __('واحدهای پرداخت شده:', 'bfm') . '</strong> ' . $paid_percentage . '% (' . $paid_count . ' واحد)</p>'; // <<-- استفاده از درصد پرداخت شده
    echo '<p><strong>' . __('جمع بدهی باقی‌مانده:', 'bfm') . '</strong> ' . number_format_i18n($debt_amount_sum) . ' ' . __('تومان', 'bfm') . '</p>';
    echo '</div></div>';
    
    echo '</div>'; // پایان flex

    // 3. نمایش تب‌ها و فیلتر بلوک
    $blocks = get_posts(array('post_type' => 'bm_block', 'posts_per_page' => -1));
    
    echo '<h2 class="nav-tab-wrapper">';
    echo '<a class="nav-tab ' . ($current_tab === 'debtors' ? 'nav-tab-active' : '') . '" href="' . esc_url(add_query_arg(array('bill_id' => $bill_id, 'status_tab' => 'debtors', 'block_filter' => $selected_block))) . '">' . __('واحدهای بدهکار', 'bfm') . ' (' . $debt_count . ')</a>';
    echo '<a class="nav-tab ' . ($current_tab === 'paid' ? 'nav-tab-active' : '') . '" href="' . esc_url(add_query_arg(array('bill_id' => $bill_id, 'status_tab' => 'paid', 'block_filter' => $selected_block))) . '">' . __('واحدهای پرداخت کننده', 'bfm') . ' (' . $paid_count . ')</a>';
    echo '</h2>';
    
    // 4. جدول لیست بدهکاران/پرداخت‌کنندگان
    $records_to_display = $current_tab === 'paid' ? $paid_records : $debt_records;
    
    $unit_status_table = new BFM_Bill_Unit_Status_Table($bill_id, $records_to_display);
    
    // فیلتر بلوک برای این جدول
    echo '<form method="get" class="tablenav top">';
    echo '<input type="hidden" name="page" value="bfm-bill-status">';
    echo '<input type="hidden" name="bill_id" value="' . $bill_id . '">';
    echo '<input type="hidden" name="status_tab" value="' . $current_tab . '">';

    echo '<div class="alignleft actions">';
    echo '<select name="block_filter" onchange="this.form.submit()">';
    echo '<option value="0">'.__('فیلتر بر اساس بلوک', 'bfm').'</option>';
    foreach ($blocks as $block) {
        echo sprintf('<option value="%d" %s>%s</option>', $block->ID, selected($selected_block, $block->ID, false), $block->post_title);
    }
    echo '</select>';
    submit_button( __('اعمال فیلتر', 'bfm'), 'secondary', 'filter_action', false );
    echo '</div>';
    echo '</form>';

    $unit_status_table->prepare_items();
    $unit_status_table->display();

    echo '</div>';
}

/**
 *    تابع رندر صفحه پرداخت قبض و شارژ render_add_payment_pageus)
 */
public static function render_add_payment_page() {
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php';

    $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
    $units = get_posts( array( 'post_type' => 'bm_unit', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
    $fiscal_years = get_posts( array( 'post_type' => 'bm_fiscal_year', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'DESC' ) );
    $payment_types = array('cash' => 'نقدی', 'card' => 'کارت به کارت', 'portal' => 'درگاه', 'pos' => 'پوز', 'transfer' => 'انتقال به حساب', 'other' => 'سایر');

    // ** واکشی تنظیمات مجتمع **
    $settings = get_option('bfm_complex_settings', array('bank_card' => '', 'bank_account' => ''));
    
    // 1. واکشی داده‌های JS (همانند قبل)
    $resident_data = array();
    $units_by_block = array(); 
    $charge_periods = get_posts( array( 'post_type' => 'bm_charge_period', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
    $charges_by_year = array();

    foreach ($units as $unit) {
        $owner_id = get_post_meta($unit->ID, '_bfm_unit_owner_id', true);
        $tenant_id = get_post_meta($unit->ID, '_bfm_unit_tenant_id', true);
        $block_id = get_post_meta($unit->ID, '_bfm_block_id', true);

        $resident_data[$unit->ID] = array(
            'owner' => $owner_id ? get_the_title($owner_id) : '',
            'tenant' => $tenant_id ? get_the_title($tenant_id) : '',
        );
        if ($block_id) {
            $units_by_block[$block_id][] = (object) ['id' => $unit->ID, 'name' => $unit->post_title];
        }
    }
    foreach ($charge_periods as $charge) {
        $year_id = get_post_meta($charge->ID, '_bfm_fiscal_year_id', true);
        if ($year_id) {
             $custom_id = get_post_meta( $charge->ID, '_bfm_custom_charge_id', true );
             $charges_by_year[$year_id][] = (object) array(
                 'id' => $charge->ID,
                 'title' => $charge->post_title,
                 'custom_id' => $custom_id ?: $charge->ID
             );
        }
    }
    
    echo '<div class="wrap"><h1>' . __( 'ثبت پرداخت دستی شارژ یا قبض', 'bfm' ) . '</h1>';
    
    // 2. پردازش فرم
    if ( isset($_POST['bfm_add_payment_nonce']) && wp_verify_nonce($_POST['bfm_add_payment_nonce'], 'bfm_add_payment_action') ) {
        BFM_Payment_Processor::process_manual_payment($_POST);
        echo '<div class="notice notice-success is-dismissible"><p>' . __('پرداخت با موفقیت ثبت شد و بدهی‌های مرتبط تسویه شدند.', 'bfm') . '</p></div>';
    }
    
    echo '<script>var bfmResidentData = ' . json_encode($resident_data) . ';</script>';
    echo '<script>var bfmUnitsByBlock = ' . json_encode($units_by_block) . ';</script>'; 
    echo '<script>var bfmChargesByYear = ' . json_encode($charges_by_year) . ';</script>'; 


    // ** 3. فرم ثبت پرداخت **
    echo '<form method="post" enctype="multipart/form-data">';
    wp_nonce_field( 'bfm_add_payment_action', 'bfm_add_payment_nonce' );
    
    // بلوک و واحد (همانند قبل)
    echo '<h4>' . __( 'بلوک', 'bfm' ) . '</h4>';
    echo '<select name="block_select" id="bfm-block-select" required style="width:100%;">
            <option value="">انتخاب بلوک...</option>';
    foreach ($blocks as $block) {
        echo "<option value='{$block->ID}'>{$block->post_title}</option>";
    }
    echo '</select>';

    echo '<h4>' . __( 'واحد', 'bfm' ) . '</h4>';
    echo '<select name="unit_id" id="bfm-unit-select" required style="width:100%;" disabled>
            <option value="">ابتدا بلوک را انتخاب کنید...</option>';
    echo '</select>';
    
    // نام پرداخت کننده
    echo '<h4>' . __( 'نام و نام خانوادگی پرداخت کننده', 'bfm' ) . '</h4>';
    echo '<input type="text" name="payer_name" id="bfm-payer-name-input" required style="width:100%;" placeholder="نام پرداخت کننده">';
    
    // انتخاب نوع بدهی (شارژ یا قبض)
    echo '<hr><h3>' . __( 'جزئیات تسویه حساب', 'bfm' ) . '</h3>';
    echo '<h4>' . __( 'بابت تسویه', 'bfm' ) . '</h4>';
    echo '<select name="payment_for" id="bfm-payment-for-select" required style="width:100%;">
            <option value="charge">شارژ</option>
            <option value="bill">قبض</option>
          </select>';
    
    // باکس بدهی‌های پرداخت نشده (باید از طریق AJAX پر شود)
    echo '<div id="bfm-debt-selection-wrapper" style="margin-top: 15px;">';
    echo '<h4>' . __( 'انتخاب بدهی برای تسویه', 'bfm' ) . '</h4>';
    echo '<div id="debt-options-container">'.__('ابتدا واحد و نوع تسویه را انتخاب کنید.', 'bfm').'</div>';
    echo '<p id="total-selected-debt-display"><strong>'.__('جمع مبلغ انتخابی:', 'bfm').'</strong> <span>0</span> '.__('تومان', 'bfm').'</p>';
    echo '</div>';


    // اطلاعات تراکنش
    echo '<hr><h3>' . __( 'اطلاعات تراکنش', 'bfm' ) . '</h3>';
    echo '<h4>' . __( 'مبلغ پرداختی (تومان)', 'bfm' ) . '</h4>';
    echo '<input type="number" name="amount" id="payment-amount-input" required min="1" style="width:100%;">';

    // تاریخ و ساعت پرداخت
    echo '<h4>' . __( 'تاریخ و ساعت پرداخت', 'bfm' ) . '</h4>';
    echo '<input type="date" name="payment_date" required value="' . date('Y-m-d') . '" style="width:50%;">';
    echo '<input type="time" name="payment_time" value="' . date('H:i') . '" style="width:49%;">';
    
    // ** نوع پرداخت (تغییر جایگاه) **
    echo '<h4>' . __( 'نوع پرداخت', 'bfm' ) . '</h4>';
    echo '<select name="payment_type" required style="width:100%;">';
    foreach ($payment_types as $key => $label) {
        echo "<option value='{$key}'>{$label}</option>";
    }
    echo '</select>';
    
    // ** شماره پیگیری (جدید) **
    echo '<h4>' . __( 'شماره تراکنش پیگیری (اختیاری)', 'bfm' ) . '</h4>';
    echo '<input type="text" name="tracking_code" placeholder="شماره پیگیری تراکنش" style="width:100%;">';
    

    // شماره کارت یا حساب مبدأ
    echo '<h4>' . __( 'شماره کارت یا حساب مبدأ', 'bfm' ) . '</h4>';
    echo '<input type="text" name="source_account" placeholder="شماره کارت/حساب پرداخت کننده" style="width:100%;">';


    // ** شماره کارت یا حساب مقصد (با قابلیت انتخاب/دلخواه) **
    echo '<h4>' . __( 'شماره کارت یا حساب مقصد', 'bfm' ) . '</h4>';
    echo '<select name="destination_account" id="destination-account-select" style="width:100%; margin-bottom: 5px;">';
    echo '<option value="">' . __('انتخاب شماره کارت/حساب مجتمع...', 'bfm') . '</option>';
    
    // شماره کارت ثبت شده
    if (!empty($settings['bank_card'])) {
        echo '<option value="' . esc_attr($settings['bank_card']) . '">کارت: ' . esc_html($settings['bank_card']) . '</option>';
    }
    // شماره حساب ثبت شده
    if (!empty($settings['bank_account'])) {
        echo '<option value="' . esc_attr($settings['bank_account']) . '">حساب: ' . esc_html($settings['bank_account']) . '</option>';
    }
    echo '<option value="other_input">شماره کارت/حساب دلخواه...</option>';
    echo '</select>';
    echo '<input type="text" name="destination_account_other" id="destination-account-other" placeholder="شماره کارت یا حساب دلخواه" style="width:100%; display:none;">';

    echo '<h4>' . __( 'تصویر رسید (اختیاری)', 'bfm' ) . '</h4>';
    echo '<input type="file" name="receipt_image" accept="image/*">';

    echo '<h4>' . __( 'توضیحات (اختیاری)', 'bfm' ) . '</h4>';
    echo '<textarea name="description" style="width:100%;"></textarea>';


    echo '<p class="submit"><input type="submit" name="submit" id="submit" class="button button-primary" value="' . __('ثبت پرداخت و تسویه بدهی', 'bfm') . '"></p>';
    echo '</form>';
    
    
    
    // ** 4. اسکریپت جاوااسکریپت پیشرفته (AJAX for Debts & UI Filter) **
    echo '<script>
        jQuery(document).ready(function($) {
            const blockSelect = $("#bfm-block-select");
            const unitSelect = $("#bfm-unit-select");
            const payerInput = $("#bfm-payer-name-input");
            const paymentForSelect = $("#bfm-payment-for-select");
            const debtSelectionWrapper = $("#bfm-debt-selection-wrapper");
            const debtOptionsContainer = $("#debt-options-container");
            const totalDebtDisplay = $("#total-selected-debt-display span");
            const paymentAmountInput = $("#payment-amount-input");
            const destAccountSelect = $("#destination-account-select");
            const destAccountOther = $("#destination-account-other");
            
            const unitsByBlock = bfmUnitsByBlock;
            const residentData = bfmResidentData;
            const chargesByYear = bfmChargesByYear;
            const nonce = "'.wp_create_nonce('bfm_fetch_debts_nonce').'";

            // F1: منطق فیلتر بلوک/واحد و پر کردن نام
            function updateUnitList() {
                const blockId = blockSelect.val();
                unitSelect.html(\'<option value="">انتخاب واحد...</option>\').prop("disabled", true);
                
                if (blockId && unitsByBlock[blockId]) {
                    unitsByBlock[blockId].forEach(unit => {
                        unitSelect.append($("<option>", { value: unit.id, text: unit.name }));
                    });
                    unitSelect.prop("disabled", false);
                }
            }

            function updatePayerName() {
                const unitId = unitSelect.val();
                payerInput.val("");
                if (unitId && residentData[unitId]) {
                    const residentInfo = residentData[unitId];
                    let defaultName = residentInfo.tenant || residentInfo.owner || "";
                    payerInput.val(defaultName);
                }
                fetchDebts(); // واکشی بدهی‌ها با تغییر واحد
            }
            
            // F2: منطق واکشی بدهی‌های پرداخت نشده (AJAX)
            function fetchDebts() {
                const unitId = unitSelect.val();
                const paymentType = paymentForSelect.val();
                
                debtOptionsContainer.html(\'<p class="bfm-loading">درحال بارگذاری بدهی‌ها...</p>\');
                totalDebtDisplay.text("0");
                paymentAmountInput.val("");
                
                if (!unitId || !paymentType) {
                    debtOptionsContainer.html(\'<p>ابتدا واحد و نوع تسویه را انتخاب کنید.</p>\');
                    return;
                }

                $.post(ajaxurl, {
                    action: "bfm_fetch_unpaid_debts",
                    unit_id: unitId,
                    debt_type: paymentType,
                    nonce: nonce
                }, function(response) {
                    if (response.success && response.data.length > 0) {
                        let html = \'<label style="display: block; margin-bottom: 8px;"><input type="checkbox" id="select-all-debts"> تسویه تمامی بدهی‌های پرداخت نشده</label><hr><div id="debt-list-scroll" style="max-height: 250px; overflow-y: scroll;">\';
                        let allDebt = 0;
                        
                        response.data.forEach(debt => {
                            const debtAmount = parseInt(debt.unit_share || debt.final_amount);
                            allDebt += debtAmount;
                            
                            const title = debt.charge_title || debt.bill_title;
                            
                            html += \'<label style="display: block;">\' +
                                    \'<input type="checkbox" name="debt_ids[]" class="debt-checkbox" data-amount="\' + debtAmount + \'" value="\' + debt.record_id + \'">\'+
                                    title + 
                                    \' (\' + debtAmount.toLocaleString() + \' تومان)\' + 
                                    \'</label>\';
                        });
                        html += \'</div>\';
                        debtOptionsContainer.html(html);
                        
                        // رویدادهای انتخاب بدهی
                        $("#select-all-debts").on("change", function() {
                            $(".debt-checkbox").prop("checked", this.checked);
                            updateSelectedDebtTotal();
                        });
                        $(".debt-checkbox").on("change", updateSelectedDebtTotal);
                        
                        updateSelectedDebtTotal();

                    } else {
                        debtOptionsContainer.html(\'<p style="color:green;">این واحد بدهی پرداخت نشده‌ای ندارد.</p>\');
                        paymentAmountInput.val("");
                    }
                }, "json").fail(function() {
                    debtOptionsContainer.html(\'<p style="color:red;">خطا در بارگذاری بدهی‌ها.</p>\');
                });
            }

            function updateSelectedDebtTotal() {
                let total = 0;
                $(".debt-checkbox:checked").each(function() {
                    total += parseInt($(this).data("amount"));
                });
                totalDebtDisplay.text(total.toLocaleString());
                paymentAmountInput.val(total); // تنظیم مبلغ پرداختی
            }
            
            // F3: منطق فیلد دلخواه شماره حساب
            destAccountSelect.on("change", function() {
                if (this.value === "other_input") {
                    destAccountOther.show().prop("required", true);
                    destAccountOther.focus();
                } else {
                    destAccountOther.hide().prop("required", false);
                    destAccountOther.val("");
                }
            });


            // --- C: اتصال رویدادها ---
            blockSelect.on("change", updateUnitList);
            unitSelect.on("change", updatePayerName);
            paymentForSelect.on("change", fetchDebts);
            
            // اجرای اولیه برای حالت ویرایش
            updateUnitList();
        });
    </script>';

    echo '</div>';
}

// ** ------------------------------------------------------------- **
// ** توابع رندر جدید برای مدیریت هزینه‌ها (شروع) **
// ** ------------------------------------------------------------- **

/**
 * رندر صفحه لیست هزینه‌های ثبت شده (bfm-expenses)
 */
public static function render_expenses_list_page() { 
    require_once BFM_PLUGIN_PATH . 'admin/class-bm-tables.php'; 
    $expenses_list_table = new BFM_Expenses_List_Table(); 
    $expenses_list_table->prepare_items(); 
    
    // ** URL برای ارسال به Google Sheets **
    $google_export_url = wp_nonce_url(
        admin_url('admin-post.php?action=bfm_google_export&report_type=expenses'),
        'bfm_google_export_nonce'
    );
    
    // ** URL برای دانلود CSV **
    $csv_export_url = wp_nonce_url(
        admin_url('admin-post.php?action=bfm_export_data&report_type=expenses'),
        'bfm_export_nonce'
    );
    
    // پیام‌های نتیجه
    if (isset($_GET['google_export_success'])) {
         echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(urldecode($_GET['google_export_success'])) . '</p></div>';
    } elseif (isset($_GET['google_export_error'])) {
         echo '<div class="notice notice-error is-dismissible"><p>' . esc_html(urldecode($_GET['google_export_error'])) . '</p></div>';
    }


    echo '<div class="wrap"><h1>لیست هزینه‌های ثبت شده</h1>';
    
    echo '<div class="tablenav top"><div class="alignleft actions">';
    echo '<a href="' . esc_url($google_export_url) . '" class="button button-secondary">'. __('ارسال به Google Sheets', 'bfm') .'</a>'; 
    echo '<a href="' . esc_url($csv_export_url) . '" class="button button-primary" style="margin-right: 10px;">'. __('دانلود CSV', 'bfm') .'</a>';
    echo '</div></div>';
    
    echo '<form id="expenses-filter" method="get">';
    echo '<input type="hidden" name="page" value="' . esc_attr($_REQUEST['page']) . '">';
    $expenses_list_table->search_box(__('جستجو در هزینه‌ها', 'bfm'), 'expense_search_id');
    $expenses_list_table->display();
    echo '</form></div>'; 
}

/**
 * رندر صفحه افزودن هزینه جدید (bfm-add-expense)
 */
public static function render_add_expense_page() {
    // بارگذاری Processor برای منطق ذخیره‌سازی
    require_once BFM_PLUGIN_PATH . 'includes/class-bm-expense-processor.php';
    
    $fiscal_years = get_posts( array( 'post_type' => 'bm_fiscal_year', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'DESC' ) );
    $settlement_types = array('cash' => 'نقدی', 'card' => 'کارت به کارت', 'transfer' => 'واریز به حساب', 'pos' => 'کارتخوان', 'other' => 'سایر');

    // ** واکشی تنظیمات مجتمع **
    $settings = get_option('bfm_complex_settings', array('bank_card' => '', 'bank_account' => ''));
    
    // 1. پردازش فرم
    if ( isset($_POST['bfm_add_expense_nonce']) && wp_verify_nonce($_POST['bfm_add_expense_nonce'], 'bfm_add_expense_action') && current_user_can('manage_finance_data')) {
        $result = BFM_Expense_Processor::process_expense_submission($_POST, $_FILES); // تابع جدید برای پردازش
        
        if ($result['success']) {
            echo '<div class="notice notice-success is-dismissible"><p>' . __('هزینه با موفقیت ثبت شد.', 'bfm') . '</p></div>';
        } else {
             echo '<div class="notice notice-error is-dismissible"><p>' . __('خطا در ثبت هزینه: ', 'bfm') . esc_html($result['message']) . '</p></div>';
        }
    }
    
    echo '<div class="wrap"><h1>' . __( 'ثبت هزینه جدید مجتمع', 'bfm' ) . '</h1>';
    
    // 2. فرم ثبت هزینه
    echo '<form method="post" enctype="multipart/form-data" style="max-width: 800px;">';
    wp_nonce_field( 'bfm_add_expense_action', 'bfm_add_expense_nonce' );
    
    // سال مالی
    echo '<h4>' . __( 'سال مالی', 'bfm' ) . '</h4>';
    echo '<select name="fiscal_year_id" required style="width:100%;">
            <option value="">انتخاب سال مالی...</option>';
    foreach ($fiscal_years as $year) {
        echo "<option value='{$year->ID}'>{$year->post_title}</option>";
    }
    echo '</select>';
    
    // عنوان هزینه
    echo '<h4>' . __( 'عنوان هزینه', 'bfm' ) . '</h4>';
    echo '<input type="text" name="title" required style="width:100%;" placeholder="مثلاً: خرید تجهیزات نظافتی">';

    // مبلغ هزینه‌کرد
    echo '<h4>' . __( 'مبلغ هزینه‌کرد (تومان)', 'bfm' ) . '</h4>';
    echo '<input type="number" name="amount" required min="1" style="width:100%;">';

    // تاریخ هزینه (زمان وقوع)
    echo '<h4>' . __( 'تاریخ هزینه', 'bfm' ) . '</h4>';
    echo '<input type="date" name="expense_date" required value="' . date('Y-m-d') . '" style="width:100%;">';

    // هزینه کننده و مجری
    echo '<div style="display:flex; gap: 20px;">';
    echo '<div style="flex: 1;"><h4>' . __( 'هزینه کننده', 'bfm' ) . '</h4><input type="text" name="payer_name" style="width:100%;" placeholder="نام پرداخت کننده"></div>';
    echo '<div style="flex: 1;"><h4>' . __( 'مجری/انجام دهنده', 'bfm' ) . '</h4><input type="text" name="executor_name" style="width:100%;" placeholder="نام مجری (اختیاری)"></div>';
    echo '</div>';

    // وضعیت تسویه
    echo '<hr><h3>' . __( 'جزئیات تسویه (پرداخت)', 'bfm' ) . '</h3>';
    echo '<h4>' . __( 'وضعیت تسویه', 'bfm' ) . '</h4>';
    echo '<select name="is_settled" id="expense-settled-select" required style="width:100%;">
            <option value="1">تسویه شده</option>
            <option value="0">تسویه نشده</option>
          </select>';
    
    // باکس جزئیات تسویه (فقط در صورت تسویه شده نمایش داده می‌شود)
    echo '<div id="settlement-details" style="border: 1px solid #ccc; padding: 25px; margin-top: 15px;">';
    
    // تاریخ تسویه
    echo '<h4>' . __( 'تاریخ تسویه', 'bfm' ) . '</h4>';
    echo '<input type="date" name="settlement_date" value="' . date('Y-m-d') . '" style="width:100%;">';

    // نوع تسویه
    echo '<h4>' . __( 'نوع تسویه', 'bfm' ) . '</h4>';
    echo '<select name="settlement_type" style="width:100%;">';
    foreach ($settlement_types as $key => $label) {
        echo "<option value='{$key}'>{$label}</option>";
    }
    echo '</select>';
    
    // ** فیلد مبدأ پرداخت (شماره کارت/حساب مجتمع) - اصلاح شده **
    echo '<h4>' . __( 'مبدأ پرداخت (کارت یا حساب مجتمع)', 'bfm' ) . '</h4>';
    echo '<select name="source_account" id="expense-source-select" style="width:100%; margin-bottom: 5px;">';
    echo '<option value="">انتخاب مبدأ پرداخت مجتمع...</option>';
    if (!empty($settings['bank_card'])) {
        echo '<option value="' . esc_attr($settings['bank_card']) . '">کارت: ' . esc_html($settings['bank_card']) . '</option>';
    }
    if (!empty($settings['bank_account'])) {
        echo '<option value="' . esc_attr($settings['bank_account']) . '">حساب: ' . esc_html($settings['bank_account']) . '</option>';
    }
    echo '<option value="other_input">شماره کارت/حساب دیگر...</option>';
    echo '</select>';
    echo '<input type="text" name="source_account_other" id="expense-source-other" placeholder="شماره کارت یا حساب دلخواه" style="width:100%; display:none;">';
    
    // ** فیلد مقصد پرداخت (شماره کارت/حساب فروشنده/مجری) - اصلاح شده **
    echo '<h4>' . __( 'مقصد پرداخت (کارت یا حساب فروشنده)', 'bfm' ) . '</h4>';
    echo '<input type="text" name="destination_account" placeholder="شماره کارت/حساب مقصد" style="width:100%;">';
    
    echo '</div>'; // پایان settlement-details
    
    // تصویر فاکتور
    echo '<h4>' . __( 'تصویر فاکتور/رسید (اختیاری)', 'bfm' ) . '</h4>';
    echo '<input type="file" name="receipt_image" accept="image/*">';

    // توضیحات
    echo '<h4>' . __( 'توضیحات (اختیاری)', 'bfm' ) . '</h4>';
    echo '<textarea name="description" style="width:100%;"></textarea>';


    echo '<p class="submit"><input type="submit" name="submit" id="submit" class="button button-primary" value="' . __('ثبت هزینه جدید', 'bfm') . '"></p>';
    echo '</form>';
    
    // 3. اسکریپت جاوااسکریپت برای مخفی/نمایش جزئیات تسویه
    echo '<script>
        jQuery(document).ready(function($) {
            const settledSelect = $("#expense-settled-select");
            const detailsBox = $("#settlement-details");
            const sourceSelect = $("#expense-source-select");
            const sourceOther = $("#expense-source-other");

            function toggleSettlementDetails() {
                if (settledSelect.val() === "1") {
                    detailsBox.show();
                    // اگر تسویه شده بود، فیلدهای داخلی را برای ارسال آماده کن
                    if(sourceSelect.val() === "other_input") {
                        sourceOther.prop("required", true);
                    }
                } else {
                    detailsBox.hide();
                    // اگر تسویه نشده بود، فیلدهای داخلی را غیرالزامی کن
                    sourceOther.prop("required", false);
                }
            }
            
            function toggleSourceOther() {
                if (sourceSelect.val() === "other_input") {
                    sourceOther.show();
                    if (settledSelect.val() === "1") {
                        sourceOther.prop("required", true);
                    }
                } else {
                    sourceOther.hide();
                    sourceOther.prop("required", false);
                    sourceOther.val(""); // خالی کردن فیلد دستی
                }
            }

            settledSelect.on("change", toggleSettlementDetails);
            sourceSelect.on("change", toggleSourceOther);
            
            toggleSettlementDetails(); 
            toggleSourceOther();
        });
    </script>';

    echo '</div>';
} 


/**
 * تابع کمکی: پیش واکشی متاداده‌های واحد برای بهینه‌سازی گزارش
 */
public static function prefetch_unit_meta(array $unit_ids): array {
    global $wpdb;
    $unit_ids = array_filter(array_map('intval', $unit_ids)); // پاکسازی و تضمین عدد بودن
    
    if (empty($unit_ids)) { // <<-- چک نهایی برای جلوگیری از خطای SQL
        return [];
    }
    
    $meta_table = $wpdb->postmeta;
    $unit_ids_string = implode(',', $unit_ids);
    
    $meta_query = "SELECT post_id, meta_key, meta_value FROM {$meta_table} WHERE post_id IN ({$unit_ids_string}) AND meta_key IN ('_bfm_unit_owner_id', '_bfm_unit_tenant_id', '_bfm_block_id')";
    $results = $wpdb->get_results($meta_query);

    $meta_by_unit = [];
    foreach ($results as $row) {
        $meta_by_unit[$row->post_id][$row->meta_key][] = $row->meta_value;
    }
    return $meta_by_unit;
}

/**
 * تابع کمکی: پیش واکشی عناوین پست
 */
public static function prefetch_titles(array $post_ids): array {
    global $wpdb;
    $posts_table = $wpdb->posts;
    $post_ids = array_filter(array_map('intval', $post_ids)); // پاکسازی و تضمین عدد بودن
    
    if (empty($post_ids)) { // <<-- چک نهایی برای جلوگیری از خطای SQL
        return [];
    }

    $title_query = "SELECT ID, post_title FROM {$posts_table} WHERE ID IN (" . implode(',', $post_ids) . ")";
    $results = $wpdb->get_results($title_query, ARRAY_A);

    $titles = [];
    foreach ($results as $row) {
        $titles[$row['ID']] = $row['post_title'];
    }
    return $titles;
}

}