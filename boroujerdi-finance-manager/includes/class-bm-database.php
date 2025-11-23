<?php
/**
 * مدیریت ایجاد جداول سفارشی دیتابیس و وظایف زمان‌بندی شده
 */

if ( ! class_exists( 'BFM_Database_Manager' ) ) {

    class BFM_Database_Manager {

        /**
         * ایجاد یا به‌روزرسانی جداول اختصاصی افزونه
         */
        public function create_custom_tables() {
            global $wpdb;

            if ( ! is_object($wpdb) ) {
                return;
            }

            $charset_collate = $wpdb->get_charset_collate();

            // 🔹 جدول رکوردهای شارژ
            $charge_records_table = $wpdb->prefix . 'bm_charge_records';
            $sql_charge_records = "CREATE TABLE {$charge_records_table} (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                charge_period_id mediumint(9) NOT NULL,
                unit_id mediumint(9) NOT NULL,
                fiscal_year_id mediumint(9) NOT NULL,
                original_amount bigint(20) NOT NULL,
                final_amount bigint(20) NOT NULL,
                is_paid tinyint(1) NOT NULL DEFAULT 0,
                paid_date datetime NULL,
                payment_id mediumint(9) NULL,
                due_date datetime NOT NULL,
                PRIMARY KEY  (id)
            ) {$charset_collate};";

            // 🔹 جدول ثبت پرداخت‌ها
            $payments_table = $wpdb->prefix . 'bm_payments';
            $sql_payments = "CREATE TABLE {$payments_table} (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                unit_id mediumint(9) NOT NULL,
                payer_name varchar(255) NOT NULL,
                amount bigint(20) NOT NULL,
                payment_for ENUM('charge','bill') NOT NULL DEFAULT 'charge',
                payment_type varchar(50) NOT NULL,
                payment_date datetime NOT NULL,
                description text NULL,
                manager_user_id mediumint(9) NOT NULL,
                PRIMARY KEY  (id)
            ) {$charset_collate};";

            // 🔹 جدول بدهی قبوض
            $bill_records_table = $wpdb->prefix . 'bm_bill_records';
            $sql_bill_records = "CREATE TABLE {$bill_records_table} (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                bill_id mediumint(9) NOT NULL,
                unit_id mediumint(9) NOT NULL,
                unit_share bigint(20) NOT NULL,
                is_paid tinyint(1) NOT NULL DEFAULT 0,
                paid_date datetime NULL,
                payment_id mediumint(9) NULL,
                PRIMARY KEY  (id)
            ) {$charset_collate};";

            // 🔹 جدول ثبت هزینه‌ها
            $expenses_table = $wpdb->prefix . 'bm_expenses';
            $sql_expenses = "CREATE TABLE {$expenses_table} (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                fiscal_year_id mediumint(9) NOT NULL,
                title varchar(255) NOT NULL,
                amount bigint(20) NOT NULL,
                expense_date datetime NOT NULL,
                executor_name varchar(255) NULL,
                payer_name varchar(255) NULL,
                is_settled tinyint(1) NOT NULL DEFAULT 0,
                settlement_date datetime NULL,
                settlement_type varchar(50) NULL,
                source_account varchar(50) NULL,
                destination_account varchar(50) NULL,
                receipt_image_url varchar(255) NULL,
                description text NULL,
                manager_user_id mediumint(9) NOT NULL,
                PRIMARY KEY  (id)
            ) {$charset_collate};";

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta( $sql_charge_records );
            dbDelta( $sql_payments );
            dbDelta( $sql_bill_records );
            dbDelta( $sql_expenses );
        }

        /**
         * وظیفه روزانه WP-Cron برای ایجاد رکوردهای بدهی شارژهای فعال شده.
         */
        public static function create_charge_records_for_activated_periods() {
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
                    [
                        'key'     => '_bfm_activation_date',
                        'value'   => $today,
                        'compare' => '<=',
                        'type'    => 'DATE',
                    ],
                    [
                        'key'     => '_bfm_charge_records_created',
                        'compare' => 'NOT EXISTS',
                    ],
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
                    $charge_amount = self::get_charge_amount_by_unit_static($unit_id);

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

        /**
         * تابع کمکی استاتیک برای واکشی مبلغ شارژ بر اساس واحد.
         */
        private static function get_charge_amount_by_unit_static($unit_id) {
            $block_id = get_post_meta($unit_id, '_bfm_block_id', true);
            if (!$block_id) return 0;
            
            $block_type_id = get_post_meta($block_id, '_bfm_block_type_id', true);
            if (!$block_type_id) return 0;

            $charge_type = get_posts([
                'post_type' => 'bm_charge_type',
                'meta_key' => '_bfm_block_type_id',
                'meta_value' => $block_type_id,
                'posts_per_page' => 1
            ]);

            if (!empty($charge_type)) {
                return intval(get_post_meta($charge_type[0]->ID, '_bfm_charge_amount', true));
            }
            return 0;
        }
    } // <- انتهای کلاس BFM_Database_Manager
} // <- انتهای if ( ! class_exists ... )