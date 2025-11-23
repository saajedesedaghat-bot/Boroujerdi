<?php
/**
 * مدیریت منطق ذخیره‌سازی پرداخت‌ها و به‌روزرسانی بدهی‌ها
 */
class BFM_Payment_Processor {

    /**
     * پردازش پرداخت دستی و به‌روزرسانی بدهی‌ها
     * @param array $data اطلاعات پرداخت
     * @param array|null $file $_FILES['receipt_image'] یا null
     */
    public static function process_manual_payment( $data, $file = null ) {
        global $wpdb;

        $payments_table = $wpdb->prefix . 'bm_payments';
        $charge_records_table = $wpdb->prefix . 'bm_charge_records';
        $bill_records_table = $wpdb->prefix . 'bm_bill_records';

        $unit_id     = intval( $data['unit_id'] ?? 0 );
        $amount      = intval( $data['amount'] ?? 0 );
        $payment_for = sanitize_key( $data['payment_for'] ?? '' );
        $debt_ids    = isset( $data['debt_ids'] ) ? array_map( 'intval', (array) $data['debt_ids'] ) : [];

        $payment_datetime = sanitize_text_field( $data['payment_date'] ?? current_time('mysql') ) . ' ' . sanitize_text_field( $data['payment_time'] ?? current_time('H:i:s') );

        // شروع تراکنش
        $wpdb->query('START TRANSACTION');

        // 1. ذخیره تصویر رسید (در صورت ارسال)
        $receipt_url = null;
        if ( $file && isset($file['tmp_name']) && is_uploaded_file($file['tmp_name']) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';

            $overrides = array('test_form' => false);
            $uploaded_file = wp_handle_upload($file, $overrides);

            if ( ! isset($uploaded_file['error']) ) {
                $receipt_url = esc_url_raw( $uploaded_file['url'] );
            }
        }

        // 2. ثبت پرداخت
        $wpdb->insert(
            $payments_table,
            array(
                'unit_id'        => $unit_id,
                'payer_name'     => sanitize_text_field( $data['payer_name'] ?? 'ناشناس' ),
                'amount'         => $amount,
                'payment_for'    => $payment_for,
                'payment_type'   => sanitize_key( $data['payment_type'] ?? 'other' ),
                'payment_date'   => $payment_datetime,
                'description'    => sanitize_textarea_field( $data['description'] ?? '' ),
                'receipt_url'    => $receipt_url,
                'manager_user_id'=> get_current_user_id(),
            )
        );

        $payment_id = $wpdb->insert_id;

        // 3. به‌روزرسانی وضعیت بدهی‌ها
        if ( ! empty( $debt_ids ) ) {

            if ( $payment_for === 'charge' ) {
                $table = $charge_records_table;
            } elseif ( $payment_for === 'bill' ) {
                $table = $bill_records_table;
            } else {
                $table = null;
            }

            if ( $table ) {
                $placeholders = implode(',', array_fill(0, count($debt_ids), '%d'));
                $query_args   = array_merge([ current_time('mysql'), $payment_id ], $debt_ids);

                $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$table} 
                         SET is_paid = 1, paid_date = %s, payment_id = %d
                         WHERE id IN ($placeholders) AND is_paid = 0",
                        $query_args
                    )
                );
            }
        }

        // پایان تراکنش
        $wpdb->query('COMMIT');

        return $payment_id;
    }

    /**
     * حذف پرداخت و بازگرداندن وضعیت بدهی‌ها
     */
    public static function delete_payment( $payment_id ) {
        global $wpdb;

        $payments_table       = $wpdb->prefix . 'bm_payments';
        $charge_records_table = $wpdb->prefix . 'bm_charge_records';
        $bill_records_table   = $wpdb->prefix . 'bm_bill_records';

        $payment = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$payments_table} WHERE id = %d", $payment_id ) );
        if ( ! $payment ) return false;

        // شروع تراکنش
        $wpdb->query('START TRANSACTION');

        // 1. بازگرداندن وضعیت بدهی‌ها
        if ( $payment->payment_for === 'charge' ) {
            $table = $charge_records_table;
        } elseif ( $payment->payment_for === 'bill' ) {
            $table = $bill_records_table;
        } else {
            $table = null;
        }

        if ( $table ) {
            $wpdb->update(
                $table,
                array(
                    'is_paid'    => 0,
                    'paid_date'  => null,
                    'payment_id' => null
                ),
                array( 'payment_id' => $payment_id )
            );
        }

        // 2. حذف فایل رسید (اختیاری، اگر ذخیره شده باشد)
        if ( ! empty( $payment->receipt_url ) ) {
            $file_path = str_replace( wp_get_upload_dir()['baseurl'], wp_get_upload_dir()['basedir'], $payment->receipt_url );
            if ( file_exists($file_path) ) {
                @unlink($file_path);
            }
        }

        // 3. حذف رکورد پرداخت
        $wpdb->delete( $payments_table, array( 'id' => $payment_id ) );

        // پایان تراکنش
        $wpdb->query('COMMIT');

        return true;
    }
}
