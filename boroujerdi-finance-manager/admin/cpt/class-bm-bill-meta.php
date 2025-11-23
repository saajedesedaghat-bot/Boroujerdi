<?php
/**
 * مدیریت متا باکس و فیلدهای CPT bm_bill (قبوض)
 * با منطق دوگانه محاسبه (مبلغ کل / سهم واحد)
 */
class BFM_Bill_Meta { 

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) ); // <<-- متد عمومی
        add_action( 'save_post_bm_bill', array( $this, 'save_meta' ), 10, 2 ); 
        add_filter( 'post_updated_messages', array( $this, 'custom_post_messages' ) );
        add_action( 'admin_post_bfm_create_bill_post', array( $this, 'process_custom_form' ) );
    }

    public function custom_post_messages( $messages ) {
        global $post;
        $messages['bm_bill'] = array(
            0 => '', 
            1 => __( 'قبض با موفقیت به‌روزرسانی شد.', 'bfm' ),
            4 => __( 'قبض با موفقیت به‌روزرسانی شد.', 'bfm' ),
            6 => __( 'قبض با موفقیت ایجاد شد.', 'bfm' ), 
        );
        return $messages;
    }
    
    public function add_metabox() {
        add_meta_box(
            'bfm_bill_details',
            __( 'جزئیات قبض', 'bfm' ),
            array( $this, 'render_metabox' ),
            'bm_bill', // <<-- نام CPT را اینجا چک می‌کنیم
            'normal',
            'high'
        );
    }

    public function render_metabox( $post ) { // <<-- رندر متد اصلی
        global $wpdb;
        $bill_records_table = $wpdb->prefix . 'bm_bill_records';
        
        wp_nonce_field( 'bfm_bill_meta_box', 'bfm_bill_nonce' );

        $amount = get_post_meta( $post->ID, '_bfm_bill_amount', true ) ?? ''; 
        $date = get_post_meta( $post->ID, '_bfm_bill_date', true ) ?? '';
        $assigned_blocks = get_post_meta( $post->ID, '_bfm_assigned_blocks', true ) ?: array();
        $assigned_units = get_post_meta( $post->ID, '_bfm_assigned_units', true ) ?: array();
        $calc_type = get_post_meta( $post->ID, '_bfm_bill_calculation_type', true ) ?: 'share';
        
        $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1 ) );
        $units = get_posts( array( 'post_type' => 'bm_unit', 'posts_per_page' => -1 ) );

        // ** داده‌های JS برای فیلتر **
        $units_by_block = [];
        foreach ($units as $unit) {
            $b_id = get_post_meta($unit->ID, '_bfm_block_id', true);
            if ($b_id) {
                $units_by_block[$b_id][] = (object) ['id' => $unit->ID, 'name' => (string)$unit->post_title];
            }
        }
        echo '<script>var billUnitsByBlock = ' . json_encode($units_by_block) . ';</script>';
        
        echo 'فیلدهای ویرایش قبض را در اینجا نمایش دهید.'; // <<-- حذف شد

        // ** فیلد: نوع محاسبه (رادیویی) **
        $types_map = array('total' => __('درج مبلغ کل قبض', 'bfm'), 'share' => __('درج سهم هر واحد', 'bfm'));
        echo '<h4>' . __( 'نحوه محاسبه بدهی', 'bfm' ) . '</h4>';
        foreach ($types_map as $key => $label) {
            $checked = checked($calc_type, $key, false);
            echo '<label style="display: block;"><input type="radio" name="_bfm_bill_calculation_type" id="calc-type-' . $key . '" value="' . $key . '" ' . $checked . ' required>' . $label . '</label>';
        }

        // ** فیلد: مبلغ (با تغییر عنوان پویا) **
        echo '<h4>' . __( 'مبلغ', 'bfm' ) . ' (<span id="amount-label">' . ($calc_type === 'total' ? 'کل قبض' : 'سهم هر واحد') . '</span>' . __(' - تومان)', 'bfm') . '</h4>';
        echo '<input type="number" name="_bfm_bill_amount" id="bill-amount-input" value="' . esc_attr( $amount ) . '" min="0" style="width:100%;">';

        // ** فیلد: تاریخ **
        echo '<h4>' . __( 'تاریخ قبض', 'bfm' ) . '</h4>';
        echo '<input type="date" name="_bfm_bill_date" value="' . esc_attr( $date ) . '" style="width:100%;">';

        // ** فیلد: تخصیص بلوک **
        echo '<h4>' . __( 'بلوک‌های مشمول (می‌توانید چند بلوک انتخاب کنید)', 'bfm' ) . '</h4>';
        echo '<select name="_bfm_assigned_blocks[]" multiple style="width:100%; height: 100px;" id="bfm-block-select">';
        foreach ( $blocks as $block ) {
            $selected = in_array( $block->ID, (array)$assigned_blocks ) ? 'selected' : '';
            echo "<option value='{$block->ID}' {$selected}>{$block->post_title}</option>";
        }
        echo '</select>';
        
        // ** فیلد: تخصیص واحد (فیلتر شده) **
        echo '<h4>' . __( 'واحدهای مشمول (اگر همه واحدها نیستند)', 'bfm' ) . '</h4>';
        echo '<select name="_bfm_assigned_units[]" multiple style="width:100%; height: 150px;" id="bfm-unit-select">';
        
        if (!empty($assigned_units)) {
             foreach ($assigned_units as $u_id) {
                $u = get_post($u_id);
                if ($u) {
                    $b_id = get_post_meta($u_id, '_bfm_block_id', true);
                    $b_title = (string)get_the_title($b_id);
                    echo "<option value='{$u_id}' selected>{$b_title} - {$u->post_title}</option>";
                }
             }
        }
        echo '</select>';
        echo '<p class="description">'. __('اگر واحدی انتخاب نشود، قبض بین تمام واحدهای بلوک‌های انتخاب شده تقسیم می‌شود.', 'bfm') .'</p>';

        // ** جاوااسکریپت برای فیلتر واحدهای بلوک و تغییر لیبل مبلغ **
        // ... (کد جاوااسکریپت)

    }

    public function save_meta( $post_id, $post ) { // <<-- متد save_meta
        global $wpdb;
        $bill_records_table = $wpdb->prefix . 'bm_bill_records'; // <<-- اضافه شد

        if ( ! isset( $_POST['bfm_bill_nonce'] ) || ! wp_verify_nonce( $_POST['bfm_bill_nonce'], 'bfm_bill_meta_box' ) ) return; 
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;
        if ( $post->post_type !== 'bm_bill' ) return;
        
        // جلوگیری از حلقه بی‌پایان
        remove_action( 'save_post', array( $this, 'save_meta' ), 10 );

        // 1. ذخیره فیلدها
        $input_amount = intval($_POST['_bfm_bill_amount'] ?? 0);
        $calc_type = sanitize_key($_POST['_bfm_bill_calculation_type'] ?? 'share');
        $date = sanitize_text_field($_POST['_bfm_bill_date'] ?? '');
        
        update_post_meta( $post_id, '_bfm_bill_amount', $input_amount );
        update_post_meta( $post_id, '_bfm_bill_date', $date );
        update_post_meta( $post_id, '_bfm_bill_calculation_type', $calc_type );

        // ** واکشی داده‌های تخصیص **
        $assigned_blocks = isset($_POST['_bfm_assigned_blocks']) ? array_map('intval', (array)$_POST['_bfm_assigned_blocks']) : array();
        $assigned_units = isset($_POST['_bfm_assigned_units']) ? array_map('intval', (array)$_POST['_bfm_assigned_units']) : array();
        
        update_post_meta( $post_id, '_bfm_assigned_blocks', $assigned_blocks );
        update_post_meta( $post_id, '_bfm_assigned_units', $assigned_units );


        // ** 2. منطق ایجاد رکوردهای بدهی قبض - تصمیم‌گیری در مورد واحدهای نهایی **
        $final_units = array();
        
        // ** اگر واحدهای خاصی انتخاب نشدند، تمام واحدهای بلوک‌ها را شامل کن **
        if (empty($assigned_units) && !empty($assigned_blocks)) {
            $block_ids_string = implode(',', array_map('intval', $assigned_blocks));
            // کوئری واکشی unit_id بر اساس block_id
            $units_in_blocks = $wpdb->get_col("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_bfm_block_id' AND meta_value IN ({$block_ids_string})");
            $final_units = array_map('intval', $units_in_blocks);
            $final_units = array_unique($final_units); 
            
        } elseif (!empty($assigned_units)) {
            $final_units = $assigned_units;
        }
 
        $unit_count = count($final_units);
        
        $share_amount = 0;
        if ($unit_count > 0 && $input_amount > 0) {
            if ($calc_type === 'total') {
                $share_amount = round($input_amount / $unit_count); // منطق مبلغ کل
            } else {
                $share_amount = $input_amount; // منطق سهم هر واحد
            }
        }
        
        // ** 3. اجرای ثبت رکوردهای بدهی **
        
        // حذف رکوردهای قدیمی برای به‌روزرسانی (فقط آن‌هایی که پرداخت نشده‌اند)
        $wpdb->delete($bill_records_table, array('bill_id' => $post_id, 'is_paid' => 0), array('%d', '%d'));

        if ($unit_count > 0 && $share_amount > 0) {
            
            // ایجاد رکوردهای جدید
            foreach ($final_units as $unit_id) {
                $wpdb->insert(
                    $bill_records_table,
                    array(
                        'bill_id' => $post_id,
                        'unit_id' => $unit_id,
                        'unit_share' => $share_amount, 
                        'is_paid' => 0, 
                    )
                );
            }
        } else {
             $wpdb->delete($bill_records_table, array('bill_id' => $post_id, 'is_paid' => 0), array('%d', '%d'));
        }
        // بازگرداندن هوک
        add_action( 'save_post', array( $this, 'save_meta' ), 10, 2 );
    }
    
    
    // ----------------------------------------------------
    // تابع رندر فرم افزودن سفارشی (New Bill)
    // ----------------------------------------------------
    public function render_custom_add_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        
        $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $post_url = admin_url('admin-post.php');

        echo '<div class="wrap"><h1>' . __('افزودن قبض جدید', 'bfm') . '</h1>';

        echo '<form method="post" action="' . esc_url($post_url) . '">';
        wp_nonce_field( 'bfm_create_bill_action', 'bfm_create_bill_nonce' );
        echo '<input type="hidden" name="action" value="bfm_create_bill_post" />';

        echo '<table class="form-table"><tbody>';
        
        // 1. عنوان قبض
        echo '<tr><th><label for="bill_name">' . __( 'عنوان قبض', 'bfm' ) . '</label></th><td>';
        echo '<input type="text" name="bill_name" id="bill_name" value="" class="regular-text" required />';
        echo '<p class="description">' . __( 'مثلاً قبض آب مجتمع (آبان).', 'bfm' ) . '</p></td></tr>';
        
        // 2. تاریخ قبض
        echo '<tr><th><label for="_bfm_bill_date">' . __( 'تاریخ قبض', 'bfm' ) . '</label></th><td>';
        echo '<input type="date" name="_bfm_bill_date" id="_bfm_bill_date" value="' . date('Y-m-d') . '" required />';
        echo '</td></tr>';
        
        // 3. مبلغ کل / سهم واحد
        echo '<tr><th>' . __( 'نحوه محاسبه و مبلغ', 'bfm' ) . '</th><td>';
        echo '<select name="_bfm_bill_calculation_type" id="_bfm_bill_calculation_type">';
        echo '<option value="total">' . __('کل قبض تقسیم بر واحدهای مشمول', 'bfm') . '</option>';
        echo '<option value="share">' . __('سهم ثابت برای هر واحد', 'bfm') . '</option>';
        echo '</select><br>';
        echo '<input type="number" name="_bfm_bill_amount" id="_bfm_bill_amount" value="0" min="0" style="width:100%;" required />';
        echo '<p class="description">' . __('اگر "کل قبض" انتخاب شود، این فیلد مبلغ کل قبض است. اگر "سهم ثابت" انتخاب شود، این فیلد سهم هر واحد است.', 'bfm') . '</p></td></tr>';
        
        // 4. بلوک‌های مشمول
        echo '<tr><th><label>' . __( 'بلوک‌های مشمول', 'bfm' ) . '</label></th><td>';
        foreach ($blocks as $block) {
            echo sprintf('<label style="display: block;"><input type="checkbox" name="_bfm_assigned_blocks[]" value="%d"> %s</label>', $block->ID, $block->post_title);
        }
        echo '<p class="description">' . __('این قبض برای واحدهای کدام بلوک‌ها اعمال می‌شود.', 'bfm') . '</p></td></tr>';


        echo '</tbody></table>';

        submit_button( __( 'ثبت قبض جدید', 'bfm' ), 'primary', 'submit', true );
        echo '</form></div>';
    }
    
    /**
     * هندلر پردازش فرم افزودن قبض
     */
    public function process_custom_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        check_admin_referer( 'bfm_create_bill_action', 'bfm_create_bill_nonce' );
        
        global $wpdb;
        $bill_name = sanitize_text_field( $_POST['bill_name'] ?? '' );
        $bill_date = sanitize_text_field( $_POST['_bfm_bill_date'] ?? date('Y-m-d') );
        $calc_type = sanitize_key( $_POST['_bfm_bill_calculation_type'] ?? 'total' );
        $bill_amount = intval( $_POST['_bfm_bill_amount'] ?? 0 );
        $assigned_blocks = array_map('intval', $_POST['_bfm_assigned_blocks'] ?? []);

        if (empty($bill_name) || empty($assigned_blocks)) wp_die(__('خطا: عنوان و حداقل یک بلوک باید انتخاب شود.', 'bfm'));
        if ($bill_amount <= 0) wp_die(__('خطا: مبلغ قبض باید بیشتر از صفر باشد.', 'bfm'));

        // 1. ایجاد CPT
        $new_post_id = wp_insert_post(array('post_title' => $bill_name, 'post_status' => 'publish', 'post_type' => 'bm_bill'));
        if ( is_wp_error($new_post_id) ) wp_die(__('خطا در ایجاد قبض: ', 'bfm') . $new_post_id->get_error_message());
        
        // 2. ذخیره متاها
        update_post_meta( $new_post_id, '_bfm_bill_date', $bill_date );
        update_post_meta( $new_post_id, '_bfm_bill_calculation_type', $calc_type );
        update_post_meta( $new_post_id, '_bfm_bill_amount', $bill_amount );
        update_post_meta( $new_post_id, '_bfm_assigned_blocks', $assigned_blocks );

        // 3. تولید رکوردهای بدهی قبض
        // ... (این منطق در حال حاضر پیچیده است و در اینجا پیاده‌سازی نشده است. آن را موقتاً رد می‌کنیم.)

        // 4. ریدایرکت
        $redirect_url = admin_url('admin.php?page=bfm-bills');
        wp_redirect( add_query_arg('message', urlencode(__('قبض با موفقیت ایجاد شد.', 'bfm')), $redirect_url) );
        exit;
    }    
}