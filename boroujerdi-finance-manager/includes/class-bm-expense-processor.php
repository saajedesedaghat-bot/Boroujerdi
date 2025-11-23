<?php
/**
 * مدیریت منطق ذخیره‌سازی هزینه‌ها
 */
class BFM_Expense_Processor {

    /**
     * آپلود تصویر فاکتور با محدودیت نوع فایل
     */
    private static function handle_receipt_upload($file_data) {
        if (empty($file_data['name'])) {
            return array('success' => true, 'url' => null);
        }

        // بررسی نوع فایل
        $filetype = wp_check_filetype($file_data['name']);
        $allowed = array('jpg','jpeg','png','pdf');
        if (!in_array($filetype['ext'], $allowed)) {
            return ['success'=>false, 'message'=>'فرمت فایل مجاز نیست'];
        }

        // نیاز به توابع media وردپرس
        if (!function_exists('wp_handle_upload')) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
        }

        $upload_overrides = array('test_form' => false);
        $move_file = wp_handle_upload($file_data, $upload_overrides);

        if ($move_file && !isset($move_file['error'])) {
            return ['success'=>true, 'url'=>esc_url_raw($move_file['url'])];
        } else {
            return ['success'=>false, 'message'=>$move_file['error']];
        }
    }

    /**
     * پردازش داده‌های ارسالی فرم ثبت هزینه
     */
    public static function process_expense_submission($data, $files) {
        global $wpdb;
        $expenses_table = $wpdb->prefix . 'bm_expenses';

        // 1. آپلود فایل رسید
        $upload_result = self::handle_receipt_upload($files['receipt_image'] ?? []);
        if (!$upload_result['success']) {
            return ['success'=>false, 'message'=>$upload_result['message']];
        }
        $receipt_url = $upload_result['url'];

        // 2. پاکسازی و آماده‌سازی داده‌ها
        $is_settled = intval($data['is_settled'] ?? 0);

        $settlement_date = null;
        if ($is_settled && !empty($data['settlement_date'])) {
            $settlement_date = sanitize_text_field($data['settlement_date']) . ' ' . current_time('H:i:s'); 
        }

        $source_account_select = sanitize_text_field($data['source_account'] ?? '');
        $source_account_other  = sanitize_text_field($data['source_account_other'] ?? '');
        $source_account = ($source_account_select === 'other_input' && !empty($source_account_other))
                            ? $source_account_other 
                            : $source_account_select;

        $insert_data = array(
            'fiscal_year_id'      => intval($data['fiscal_year_id'] ?? 0),
            'title'               => sanitize_text_field($data['title'] ?? ''),
            'amount'              => intval($data['amount'] ?? 0),
            'expense_date'        => sanitize_text_field($data['expense_date'] ?? current_time('Y-m-d')) . ' ' . current_time('H:i:s'),
            'executor_name'       => sanitize_text_field($data['executor_name'] ?? ''),
            'payer_name'          => sanitize_text_field($data['payer_name'] ?? ''),
            'is_settled'          => $is_settled,
            'settlement_date'     => $settlement_date,
            'settlement_type'     => $is_settled ? sanitize_key($data['settlement_type'] ?? 'cash') : null,
            'source_account'      => $is_settled ? $source_account : null,
            'destination_account' => $is_settled ? sanitize_text_field($data['destination_account'] ?? '') : null,
            'receipt_image_url'   => $receipt_url,
            'description'         => sanitize_textarea_field($data['description'] ?? ''),
            'manager_user_id'     => get_current_user_id(),
        );

        // 3. ثبت در دیتابیس با تراکنش
        $wpdb->query('START TRANSACTION');
        $wpdb->insert($expenses_table, $insert_data);
        $expense_id = $wpdb->insert_id;
        $wpdb->query('COMMIT');

        return ['success'=>true, 'id'=>$expense_id];
    }

    /**
     * حذف رکورد هزینه و فایل رسید مرتبط
     */
    public static function delete_expense($expense_id) {
        global $wpdb;
        $expenses_table = $wpdb->prefix . 'bm_expenses';

        $expense = $wpdb->get_row($wpdb->prepare("SELECT receipt_image_url FROM {$expenses_table} WHERE id = %d", $expense_id));
        if (!$expense) return false;

        $wpdb->query('START TRANSACTION');

        // حذف فایل رسید
        if (!empty($expense->receipt_image_url)) {
            $upload_dir = wp_upload_dir();
            $path_to_file = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $expense->receipt_image_url);
            if (file_exists($path_to_file)) {
                @unlink($path_to_file);
            }
        }

        // حذف رکورد هزینه
        $deleted = $wpdb->delete($expenses_table, array('id'=>$expense_id));
        $wpdb->query('COMMIT');

        return $deleted > 0;
    }
}