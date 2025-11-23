<?php
/**
 * مدیریت متا باکس و فیلدهای CPT bm_notification (اعلان‌ها)
 */
class BFM_Notification_Meta {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_notification_metabox' ) );
        add_action( 'save_post_bm_notification', array( $this, 'save_notification_meta' ), 10, 2 ); 
        add_filter( 'post_updated_messages', array( $this, 'custom_post_messages' ) );
        add_action( 'admin_post_bfm_create_notification_post', array( $this, 'process_custom_form' ) );
    }

    public function custom_post_messages( $messages ) {
        global $post;
        $messages['bm_notification'] = array(
            0 => '', 
            1 => __( 'اعلان با موفقیت به‌روزرسانی شد.', 'bfm' ),
            4 => __( 'اعلان با موفقیت به‌روزرسانی شد.', 'bfm' ),
            6 => __( 'اعلان با موفقیت ایجاد شد.', 'bfm' ), 
        );
        return $messages;
    }

    public function add_notification_metabox() {
        add_meta_box(
            'bfm_notification_details',
            __( 'تنظیمات گیرنده اعلان', 'bfm' ),
            array( $this, 'render_notification_metabox' ),
            'bm_notification',
            'normal',
            'high'
        );
    }

    public function render_notification_metabox( $post ) {
        wp_nonce_field( 'bfm_notification_meta_box', 'bfm_notification_nonce' ); // <<-- nonce به روز شده

        $send_date = get_post_meta( $post->ID, '_bfm_notification_send_date', true ) ?? date('Y-m-d');
        $expiry_date = get_post_meta( $post->ID, '_bfm_notification_expiry_date', true ) ?? ''; 
        $is_active = get_post_meta( $post->ID, '_bfm_notification_is_active', true ) ?? '1'; 
        $assigned_blocks = get_post_meta( $post->ID, '_bfm_assigned_blocks', true ) ?: array();
        $assigned_units = get_post_meta( $post->ID, '_bfm_assigned_units', true ) ?: array();
        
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
        echo '<script>var notifUnitsByBlock = ' . json_encode($units_by_block) . ';</script>';


        // ** فیلد: وضعیت فعال/غیرفعال **
        echo '<h4>' . __( 'وضعیت اعلان', 'bfm' ) . '</h4>';
        echo '<select name="_bfm_notification_is_active" style="width:100%; margin-bottom: 15px;">';
        echo '<option value="1" ' . selected($is_active, '1', false) . '>' . __('فعال (قابل نمایش)', 'bfm') . '</option>';
        echo '<option value="0" ' . selected($is_active, '0', false) . '>' . __('غیرفعال (ذخیره پیش‌نویس)', 'bfm') . '</option>';
        echo '</select>';

        // ** فیلد: تاریخ ثبت **
        echo '<h4>' . __( 'تاریخ ثبت/ارسال اعلان', 'bfm' ) . '</h4>';
        echo '<input type="date" name="_bfm_notification_send_date" value="' . esc_attr( $send_date ) . '" required style="width:100%;">';

        // ** فیلد: تاریخ انقضا **
        echo '<h4>' . __( 'تاریخ انقضای اعلان (اختیاری)', 'bfm' ) . '</h4>';
        echo '<input type="date" name="_bfm_notification_expiry_date" value="' . esc_attr( $expiry_date ) . '" style="width:100%;">';


        // ** فیلد: تخصیص بلوک **
        echo '<h4>' . __( 'بلوک‌های مشمول (گیرنده)', 'bfm' ) . '</h4>';
        echo '<select name="_bfm_assigned_blocks[]" multiple style="width:100%; height: 100px;" id="bfm-block-select-notif">';
        foreach ( $blocks as $block ) {
            $selected = in_array( $block->ID, (array)$assigned_blocks ) ? 'selected' : '';
            echo "<option value='{$block->ID}' {$selected}>{$block->post_title}</option>";
        }
        echo '</select>';
        
        // ** فیلد: تخصیص واحد (فیلتر شده) **
        echo '<h4>' . __( 'واحدهای مشمول (اگر همه واحدها نیستند)', 'bfm' ) . '</h4>';
        echo '<select name="_bfm_assigned_units[]" multiple style="width:100%; height: 150px;" id="bfm-unit-select-notif">';
        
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
        echo '<p class="description">'. __('اگر واحدی انتخاب نشود، اعلان به تمام واحدهای بلوک‌های انتخاب شده نمایش داده می‌شود.', 'bfm') .'</p>';

        // ** جاوااسکریپت برای فیلتر واحدهای بلوک **
        echo '<script>
            document.addEventListener("DOMContentLoaded", function() {
                const blockSelect = document.getElementById("bfm-block-select-notif");
                const unitSelect = document.getElementById("bfm-unit-select-notif");
                const unitsData = billUnitsByBlock;

                function filterUnitsAndKeepSelection() {
                    const selectedBlocks = Array.from(blockSelect.selectedOptions).map(option => option.value);
                    const currentUnits = Array.from(unitSelect.selectedOptions).map(option => option.value);
                    
                    unitSelect.innerHTML = \'\';

                    selectedBlocks.forEach(blockId => {
                        if (unitsData[blockId]) {
                            unitsData[blockId].forEach(unit => {
                                const option = document.createElement("option");
                                option.value = unit.id;
                                option.textContent = \'[\' + (document.querySelector(\'#bfm-block-select-notif option[value="\' + blockId + \'"]\').textContent || blockId) + \'] \' + unit.name;
                                
                                if (currentUnits.includes(unit.id.toString())) {
                                    option.selected = true;
                                }
                                unitSelect.appendChild(option);
                            });
                        }
                    });
                }
                
                blockSelect.addEventListener("change", filterUnitsAndKeepSelection);
                filterUnitsAndKeepSelection();
            });
        </script>';
    }

    public function save_notification_meta( $post_id, $post ) {
        global $wpdb;

        if ( ! isset( $_POST['bfm_notification_nonce'] ) || ! wp_verify_nonce( $_POST['bfm_notification_nonce'], 'bfm_notification_meta_box' ) ) return; 
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;
        if ( $post->post_type !== 'bm_notification' ) return;
        
        remove_action( 'save_post', array( $this, 'save_notification_meta' ), 10 );

        $send_date = sanitize_text_field($_POST['_bfm_notification_send_date'] ?? date('Y-m-d'));
        $expiry_date = sanitize_text_field($_POST['_bfm_notification_expiry_date'] ?? '');
        $is_active = sanitize_key($_POST['_bfm_notification_is_active'] ?? '1');
        $assigned_blocks = array_map('intval', $_POST['_bfm_assigned_blocks'] ?? []);
        $assigned_units = array_map('intval', $_POST['_bfm_assigned_units'] ?? []);
        
        update_post_meta( $post_id, '_bfm_notification_send_date', $send_date );
        update_post_meta( $post_id, '_bfm_notification_expiry_date', $expiry_date ); 
        update_post_meta( $post_id, '_bfm_notification_is_active', $is_active ); 
        update_post_meta( $post_id, '_bfm_assigned_blocks', $assigned_blocks );
        update_post_meta( $post_id, '_bfm_assigned_units', $assigned_units );
        
        add_action( 'save_post', array( $this, 'save_notification_meta' ), 10, 2 );
    }

    // ----------------------------------------------------
    // تابع رندر فرم افزودن سفارشی (New Notification)
    // ----------------------------------------------------
    public function render_custom_add_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        
        $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $units = get_posts( array( 'post_type' => 'bm_unit', 'posts_per_page' => -1 ) );
        $post_url = admin_url('admin-post.php');
        
        // ** داده‌های JS برای فیلتر **
        $units_by_block = [];
        foreach ($units as $unit) {
            $b_id = get_post_meta($unit->ID, '_bfm_block_id', true);
            if ($b_id) {
                $units_by_block[$b_id][] = (object) ['id' => $unit->ID, 'name' => (string)$unit->post_title];
            }
        }

        echo '<div class="wrap"><h1>' . __('افزودن اعلان جدید', 'bfm') . '</h1>';

        echo '<form method="post" action="' . esc_url($post_url) . '">';
        wp_nonce_field( 'bfm_create_notification_action', 'bfm_create_notification_nonce' );
        echo '<input type="hidden" name="action" value="bfm_create_notification_post" />';

        echo '<table class="form-table"><tbody>';
        
        // 1. عنوان اعلان
        echo '<tr><th><label for="notification_title">' . __( 'عنوان اعلان', 'bfm' ) . '</label></th><td>';
        echo '<input type="text" name="notification_title" id="notification_title" value="" class="regular-text" required />';
        echo '</td></tr>';
        
        // 2. محتوای اعلان
        echo '<tr><th><label for="notification_content">' . __( 'محتوای اعلان', 'bfm' ) . '</label></th><td>';
        echo '<textarea name="notification_content" id="notification_content" rows="5" class="regular-text"></textarea>';
        echo '</td></tr>';
        
        // 3. تاریخ ارسال
        echo '<tr><th><label for="_bfm_notification_send_date">' . __( 'تاریخ ثبت/ارسال اعلان', 'bfm' ) . '</label></th><td>';
        echo '<input type="date" name="_bfm_notification_send_date" id="_bfm_notification_send_date" value="' . date('Y-m-d') . '" required style="width:100%;">';
        echo '</td></tr>';
        
        // 4. تاریخ انقضا
        echo '<tr><th><label for="_bfm_notification_expiry_date">' . __( 'تاریخ انقضای اعلان (اختیاری)', 'bfm' ) . '</label></th><td>';
        echo '<input type="date" name="_bfm_notification_expiry_date" id="_bfm_notification_expiry_date" value="" style="width:100%;">';
        echo '</td></tr>';

        // 5. بلوک‌های مشمول
        echo '<tr><th><label>' . __( 'بلوک‌های مشمول (گیرنده)', 'bfm' ) . '</label></th><td>';
        echo '<select name="_bfm_assigned_blocks[]" multiple style="width:100%; height: 100px;" id="bfm-block-select-notif">';
        foreach ( $blocks as $block ) {
            echo sprintf('<option value="%d"> %s</option>', $block->ID, $block->post_title);
        }
        echo '</select>';
        echo '</td></tr>';
        
        // 6. واحدهای مشمول
        echo '<tr><th><label>' . __( 'واحدهای مشمول (اگر همه واحدها نیستند)', 'bfm' ) . '</label></th><td>';
        echo '<select name="_bfm_assigned_units[]" multiple style="width:100%; height: 150px;" id="bfm-unit-select-notif">';
        echo '</select>';
        echo '</td></tr>';

        echo '</tbody></table>';

        submit_button( __( 'ثبت اعلان جدید', 'bfm' ), 'primary', 'submit', true );
        echo '</form></div>';
        
        // ** جاوااسکریپت برای فیلتر واحدهای بلوک **
        echo '<script>
            document.addEventListener("DOMContentLoaded", function() {
                const blockSelect = document.getElementById("bfm-block-select-notif");
                const unitSelect = document.getElementById("bfm-unit-select-notif");
                const unitsData = ' . json_encode($units_by_block) . ';

                function filterUnits() {
                    const selectedBlocks = Array.from(blockSelect.selectedOptions).map(option => option.value);
                    unitSelect.innerHTML = \'\'; // ریست

                    selectedBlocks.forEach(blockId => {
                        if (unitsData[blockId]) {
                            unitsData[blockId].forEach(unit => {
                                const option = document.createElement("option");
                                option.value = unit.id;
                                // استفاده از ID برای نام بلوک (برای سادگی)
                                option.textContent = \'[\' + (document.querySelector(\'#bfm-block-select-notif option[value="\' + blockId + \'"]\').textContent.trim() || blockId) + \'] \' + unit.name;
                                unitSelect.appendChild(option);
                            });
                        }
                    });
                }
                
                blockSelect.addEventListener("change", filterUnits);
            });
        </script>';
    }

    /**
     * هندلر پردازش فرم افزودن اعلان
     */
    public function process_custom_form() {
        if ( ! current_user_can( 'create_posts' ) ) wp_die( __('شما دسترسی لازم را ندارید.', 'bfm') );
        check_admin_referer( 'bfm_create_notification_action', 'bfm_create_notification_nonce' );
        
        $notification_title = sanitize_text_field( $_POST['notification_title'] ?? '' );
        $notification_content = sanitize_textarea_field( $_POST['notification_content'] ?? '' );
        $send_date = sanitize_text_field($_POST['_bfm_notification_send_date'] ?? date('Y-m-d'));
        $expiry_date = sanitize_text_field($_POST['_bfm_notification_expiry_date'] ?? '');
        $assigned_blocks = array_map('intval', $_POST['_bfm_assigned_blocks'] ?? []);
        $assigned_units = array_map('intval', $_POST['_bfm_assigned_units'] ?? []);

        if (empty($notification_title) || empty($assigned_blocks)) wp_die(__('خطا: عنوان و حداقل یک بلوک باید انتخاب شود.', 'bfm'));

        // 1. ایجاد CPT
        $new_post_id = wp_insert_post(array('post_title' => $notification_title, 'post_content' => $notification_content, 'post_status' => 'publish', 'post_type' => 'bm_notification'));
        if ( is_wp_error($new_post_id) ) wp_die(__('خطا در ایجاد اعلان: ', 'bfm') . $new_post_id->get_error_message());
        
        // 2. ذخیره متاها
        update_post_meta( $new_post_id, '_bfm_notification_send_date', $send_date );
        update_post_meta( $new_post_id, '_bfm_notification_expiry_date', $expiry_date );
        update_post_meta( $new_post_id, '_bfm_notification_is_active', '1' ); // فعال به صورت پیش‌فرض
        update_post_meta( $new_post_id, '_bfm_assigned_blocks', $assigned_blocks );
        update_post_meta( $new_post_id, '_bfm_assigned_units', $assigned_units );

        // 3. ریدایرکت
        $redirect_url = admin_url('admin.php?page=bfm-notifications');
        wp_redirect( add_query_arg('message', urlencode(__('اعلان با موفقیت ایجاد شد.', 'bfm')), $redirect_url) );
        exit;
    }
}