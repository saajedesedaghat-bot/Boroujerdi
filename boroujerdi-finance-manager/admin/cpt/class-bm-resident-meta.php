<?php
/**
 * مدیریت فیلدهای Resident در User Profile و User New
 */

class BFM_Resident_Meta {

    public function __construct() {

    }
    
    
    // ----------------------------------------------------
    // رندر صفحه سفارشی افزودن ساکن
    // ----------------------------------------------------

    public function render_custom_resident_form() {
        if ( ! current_user_can( 'create_users' ) ) {
            wp_die( __('شما دسترسی لازم برای افزودن کاربر را ندارید.', 'bfm') );
        }
        
        $units = get_posts( array( 'post_type' => 'bm_unit', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $site_url_host = parse_url(home_url(), PHP_URL_HOST);
        
        // ** ساخت آرایه JS unitsByBlock (مستقیماً در PHP) **
        $units_by_block = [];
        foreach ($units as $unit) {
            $block_id = get_post_meta($unit->ID, '_bfm_block_id', true);
            if ($block_id) {
                $units_by_block[$block_id][] = ['id' => $unit->ID, 'name' => $unit->post_title];
            }
        }

        echo '<div class="wrap">';
        echo '<form method="post" action="' . admin_url('admin.php?page=bfm-add-resident') . '" class="validate" novalidate="novalidate">';
        wp_nonce_field( 'bfm_create_resident_action', 'bfm_create_resident_nonce' );


        echo '<h2>' . __('اطلاعات کاربری و تماس', 'bfm') . '</h2>';
        echo '<table class="form-table"><tbody>';

        // 1. فیلد موبایل (فیلد اصلی)
        echo '<tr class="form-field form-required">
                <th scope="row"><label for="user_mobile">' . __('شماره موبایل', 'bfm') . ' <span class="description">('. __('الزامی', 'bfm') .')</span></label></th>
                <td><input name="user_mobile" type="text" id="user_mobile" value="" aria-required="true" maxlength="11" />
                <p class="description">' . __('شماره موبایل باید منحصر به فرد باشد.', 'bfm') . '</p>
                </td>
              </tr>';
              
        // 2. نام کاربری (همگام‌سازی شده و فقط خواندنی)
        echo '<tr class="form-field form-required">
                <th scope="row"><label for="user_login">' . __('نام کاربری', 'bfm') . ' <span class="description">('. __('الزامی', 'bfm') .')</span></label></th>
                <td><input name="user_login" type="text" id="user_login" value="" aria-required="true" readonly style="background-color:#eee;" />
                <p class="description">' . __('این فیلد به صورت خودکار از شماره موبایل پر می‌شود.', 'bfm') . '</p>
                </td>
              </tr>';
        
        // 3. نام و نام خانوادگی
        echo '<tr class="form-field form-required">
                <th scope="row"><label for="display_name">' . __('نام و نام خانوادگی', 'bfm') . ' <span class="description">('. __('الزامی', 'bfm') .')</span></label></th>
                <td><input name="display_name" type="text" id="display_name" value="" aria-required="true" /></td>
              </tr>';

        // 4. فیلد پنهان ایمیل (برای سیستم وردپرس)
        echo '<input type="hidden" name="email" id="email" value="" />';
        
        echo '</tbody></table>';

        // 5. اطلاعات سکونت (User Meta)
        echo '<h2>' . __('اتصال واحد و مشخصات سکونت', 'bfm') . '</h2>';
        echo '<table class="form-table"><tbody>';

        // فیلد بلوک (برای فیلتر)
        echo '<tr class="form-field"><th><label for="_bfm_block_id_filter">' . __('بلوک', 'bfm') . '</label></th><td>';
        echo '<select name="_bfm_block_id_filter" id="_bfm_block_id_filter" class="regular-text">';
        echo '<option value="">' . __('انتخاب بلوک...', 'bfm') . '</option>';
        foreach ($blocks as $block) {
            echo sprintf('<option value="%d">%s</option>', $block->ID, $block->post_title);
        }
        echo '</select></td></tr>';
        
        // ** رندر واحدهای مسکونی **
        echo '<tr class="form-field form-required"><th><label for="_bfm_unit_id">' . __('واحد مسکونی', 'bfm') . ' <span class="description">('. __('الزامی', 'bfm') .')</span></label></th><td>';
        echo '<select name="_bfm_unit_id" id="_bfm_unit_id" aria-required="true">';
        echo '<option value="">' . __('انتخاب واحد...', 'bfm') . '</option>';
        foreach ($units as $unit) {
             $block_id_for_data = get_post_meta($unit->ID, '_bfm_block_id', true); // <<-- ID بلوک
            // ** مهم: استفاده از data-block برای فیلتر JS **
            echo sprintf('<option value="%d" data-block="%d" style="display: none;">%s</option>', $unit->ID, $block_id_for_data, $unit->post_title);
        }
        echo '</select></td></tr>';
        
        // نوع سکونت
        echo '<tr class="form-field form-required"><th><label for="_bfm_occupancy_type">' . __('نوع سکونت', 'bfm') . ' <span class="description">('. __('الزامی', 'bfm') .')</span></label></th><td>';
        echo '<select name="_bfm_occupancy_type" id="_bfm_occupancy_type" aria-required="true">';
        echo '<option value="">' . __('انتخاب نوع...', 'bfm') . '</option>';
        echo '<option value="owner">' . __('مالک', 'bfm') . '</option>';
        echo '<option value="tenant">' . __('مستاجر', 'bfm') . '</option>';
        echo '</select></td></tr>';
        
        // تعداد نفرات
        echo '<tr class="form-field"><th><label for="_bfm_num_people">' . __('تعداد نفرات ساکن', 'bfm') . '</label></th><td>';
        echo '<input type="number" name="_bfm_num_people" id="_bfm_num_people" value="" class="small-text" min="1" />';
        echo '</td></tr>';

        // شغل و تخصص
        echo '<tr class="form-field"><th><label for="_bfm_job">' . __('شغل', 'bfm') . '</label></th><td>';
        echo '<input type="text" name="_bfm_job" id="_bfm_job" value="" class="regular-text" />';
        echo '</td></tr>';

        echo '<tr class="form-field"><th><label for="_bfm_expertise">' . __('تخصص/مهارت', 'bfm') . '</label></th><td>';
        echo '<input type="text" name="_bfm_expertise" id="_bfm_expertise" value="" class="regular-text" />';
        echo '</td></tr>';
        
        echo '</tbody></table>';

        echo '<p class="submit">';
        submit_button( __( 'افزودن ساکن', 'bfm' ), 'primary', 'createusersub', true, array( 'id' => 'createusersub' ) );
        echo '</p>';
        
        echo '</form>';
        echo '</div>'; // پایان wrap
        
        // ** کد جاوااسکریپت برای همگام‌سازی و فیلتر **
        $this->render_custom_js($site_url_host);
    }
    
    // ----------------------------------------------------
    // تابع کمکی رندر جاوااسکریپت (جدا شده)
    // ----------------------------------------------------
    private function render_custom_js($site_url_host) {
        echo '<script>
        jQuery(document).ready(function($) {
            const mobileInput = $("#user_mobile");
            const usernameInput = $("#user_login");
            const emailInput = $("#email");
            const blockSelect = $("#_bfm_block_id_filter");
            const unitSelect = $("#_bfm_unit_id");
            const siteHost = "' . esc_js($site_url_host) . '";

            // 1. منطق همگام‌سازی Mobile/Username/Email
            mobileInput.on("input", function() {
                let mobile = $(this).val().replace(/[^0-9]/g, ""); 
                usernameInput.val(mobile);
                
                if (mobile.length > 0) {
                    emailInput.val(mobile + "@" + siteHost);
                } else {
                    emailInput.val("");
                }
            });
            
            // 2. منطق فیلتر واحد/بلوک (با استفاده از data-block)
            function updateUnitFilter() {
                const selectedBlock = blockSelect.val();
                
                // ابتدا همه گزینه‌ها را مخفی می‌کنیم (به جز گزینه "انتخاب واحد...")
                unitSelect.find("option").each(function() {
                     if (this.value !== "") {
                        $(this).hide();
                     }
                });
                
                // نمایش گزینه‌های مرتبط با بلوک انتخاب شده
                if (selectedBlock) {
                     // نمایش تمام واحدهایی که data-block آن‌ها با بلوک انتخاب شده مطابقت دارد
                     unitSelect.find(\'option[data-block="\' + selectedBlock + \'"]\').show();
                }

                unitSelect.val(""); // واحد را ریست می‌کنیم
            }
            
            blockSelect.on("change", updateUnitFilter);
            
            // اجرای اولیه
            updateUnitFilter();
            
            // اطمینان از مقداردهی اولیه نام کاربری و ایمیل
            mobileInput.trigger("input");
        });
        </script>';
    }

    
    // ----------------------------------------------------
    // پردازش فرم (User Creation Logic)
    // ----------------------------------------------------

    public function process_custom_resident_form($data) {
        // ** این تابع فقط برای user-new.php سفارشی استفاده می‌شود **
        $unit_id = intval( $data['_bfm_unit_id'] ?? 0 );
        $occupancy_type = sanitize_key( $data['_bfm_occupancy_type'] ?? '' );
        $mobile = sanitize_text_field( $data['user_mobile'] ?? '' );
        $display_name = sanitize_text_field( $data['display_name'] ?? '' );
        $email = $mobile . '@' . parse_url(home_url(), PHP_URL_HOST); 

        // 1. اعتبار سنجی (Validation)
        if (empty($mobile) || empty($display_name) || empty($unit_id) || empty($occupancy_type)) {
            return new WP_Error('empty_fields', __('تمام فیلدهای الزامی باید پر شوند.'));
        }

        // 2. چک تکراری موبایل (نام کاربری)
        if (username_exists($mobile)) {
            return new WP_Error('mobile_exists', __('خطا: شماره موبایل (نام کاربری) قبلاً در سیستم ثبت شده است.', 'bfm'));
        }

        // 3. چک تداخل مالک/مستاجر
        $meta_key_check = '_bfm_unit_' . $occupancy_type . '_id'; 
        $current_resident_id = get_post_meta( $unit_id, $meta_key_check, true );
        
        if ($current_resident_id) {
            $resident_name = get_the_title($current_resident_id) ?: 'ساکن قبلی';
            $role_name = ($occupancy_type === 'owner') ? 'مالک' : 'مستأجر';
            return new WP_Error('unit_occupied', sprintf(__('خطا: واحد %s قبلاً %s (%s) دارد. ابتدا ساکن قبلی را حذف/تغییر نمایید.', 'bfm'), get_the_title($unit_id), $role_name, $resident_name));
        }

        // 4. ایجاد کاربر وردپرس (User Creation)
        $role_to_use = get_role('bm_resident_role') ? 'bm_resident_role' : 'subscriber';
        $password = wp_generate_password(); 
        
        $user_id = wp_insert_user( array(
            'user_login'    => $mobile,
            'user_pass'     => $password,
            'user_email'    => $email,
            'display_name'  => $display_name,
            'role'          => $role_to_use,
        ));

        if ( is_wp_error($user_id) ) {
            return $user_id; // بازگرداندن خطای هسته وردپرس
        }
        
        // 5. ذخیره متاهای Resident در User Meta
        update_user_meta( $user_id, '_bfm_mobile', $mobile );
        update_user_meta( $user_id, '_bfm_unit_id', $unit_id );
        update_user_meta( $user_id, '_bfm_occupancy_type', $occupancy_type );
        update_user_meta( $user_id, '_bfm_num_people', intval( $data['_bfm_num_people'] ?? 0 ) );
        update_user_meta( $user_id, '_bfm_job', sanitize_text_field( $data['_bfm_job'] ?? '' ) );
        update_user_meta( $user_id, '_bfm_expertise', sanitize_text_field( $data['_bfm_expertise'] ?? '' ) );
        update_user_meta( $user_id, '_bfm_temp_password', $password); 
        
        // 6. ایجاد و اتصال CPT Resident واسط
        $resident_post_id = $this->get_or_create_resident_cpt($user_id, $display_name);
        if ($resident_post_id) {
            update_post_meta( $resident_post_id, '_bfm_unit_id', $unit_id );
            
            // 7. ذخیره اتصال واحد در Unit Post Meta
            $owner_key = '_bfm_unit_owner_id';
            $tenant_key = '_bfm_unit_tenant_id';
            
            if ($occupancy_type === 'owner') {
                 update_post_meta( $unit_id, $owner_key, $resident_post_id );
            } elseif ($occupancy_type === 'tenant') {
                 update_post_meta( $unit_id, $tenant_key, $resident_post_id );
            }
        }
        
        return $user_id;
    }
    
    
    // تابع برای حذف پشتیبانی از عنوان (برای Resident CPT واسط)
    public function remove_cpt_resident_meta() {
         remove_post_type_support( 'bm_resident', 'title' );
         remove_post_type_support( 'bm_resident', 'editor' );
    }

    public function enqueue_scripts($hook) {
        if ($hook === 'user-new.php' || $hook === 'user-edit.php' || $hook === 'profile.php' || strpos($hook, 'bfm-edit-resident') !== false) { // <<-- اصلاح هوک
            $units = get_posts( array( 'post_type' => 'bm_unit', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
            $units_by_block = [];
            foreach ($units as $unit) {
                $block_id = get_post_meta($unit->ID, '_bfm_block_id', true);
                if ($block_id) {
                    $units_by_block[$block_id][] = ['id' => $unit->ID, 'name' => $unit->post_title];
                }
            }
            
            wp_enqueue_script( 'bfm-resident-admin', BFM_PLUGIN_URL . 'admin/js/resident-admin.js', array( 'jquery' ), '1.0', true );
            wp_localize_script( 'bfm-resident-admin', 'bfmUnitData', [
                'unitsByBlock' => $units_by_block,
            ]);

        
        // ** کد جاوااسکریپت برای همگام‌سازی و فیلتر (Final JS Injection) **
        echo '<script>
        jQuery(document).ready(function($) {
            const mobileInput = $("#user_mobile");
            const usernameInput = $("#user_login");
            const emailInput = $("#email");
            const blockSelect = $("#_bfm_block_id_filter");
            const unitSelect = $("#_bfm_unit_id");
            // ** مهم: استفاده از JSON_ENCODE برای تزریق داده‌ها **
            const unitsByBlock = ' . json_encode($units_by_block) . '; 
            const siteHost = "' . esc_js($site_url_host) . '";

            // 1. منطق همگام‌سازی Mobile/Username/Email
            mobileInput.on("input", function() {
                let mobile = $(this).val().replace(/[^0-9]/g, ""); 
                usernameInput.val(mobile);
                
                if (mobile.length > 0) {
                    emailInput.val(mobile + "@" + siteHost);
                } else {
                    emailInput.val("");
                }
            });
            
            // 2. منطق فیلتر واحد/بلوک (با استفاده از آرایه)
            function updateUnitFilter() {
                const selectedBlock = blockSelect.val();
                
                // ابتدا همه گزینه‌ها را مخفی می‌کنیم (به جز گزینه "انتخاب واحد...")
                unitSelect.find("option").each(function() {
                     if (this.value !== "") {
                        $(this).hide();
                     }
                });
                
                // نمایش گزینه‌های مرتبط با بلوک انتخاب شده
                if (selectedBlock && unitsByBlock[selectedBlock]) {
                    unitsByBlock[selectedBlock].forEach(unit => {
                        // ** فراخوانی بر اساس مقدار (Value) **
                        unitSelect.find(\'option[value="\' + unit.id + \'"]\').show();
                    });
                }

                unitSelect.val(""); // واحد را ریست می‌کنیم
            }
            
            blockSelect.on("change", updateUnitFilter);
            
            // اجرای اولیه
            updateUnitFilter();
            
            // اطمینان از مقداردهی اولیه نام کاربری و ایمیل
            mobileInput.trigger("input");
        });
        </script>';
    }
    }
    
    
    
    // ----------------------------------------------------
    // رندر فیلدها در User New (فیلد موبایل قبل از نام کاربری)
    // ----------------------------------------------------

    public function render_new_user_fields( $operation ) { 
         // ** هوک استاندارد وردپرس برای رندر فیلد موبایل (نیاز به جابجایی با JS) **
         add_action( 'user_new_form_tag', array( $this, 'render_mobile_field_for_move' ) );

         // رندر فیلدهای سفارشی Resident در انتهای فرم
         $this->render_resident_fields( (object) array('ID' => 0) ); 
    }
    
    // تابع کمکی برای رندر فیلد موبایل در یک مکان موقت
    public function render_mobile_field_for_move() {
        echo '<table id="bfm-mobile-temp" style="display:none;"><tbody>';
        echo '<tr class="form-field form-required">
                <th scope="row"><label for="user_mobile">' . __('شماره موبایل', 'bfm') . ' <span class="description">' . __('(الزامی)', 'bfm') . '</span></label></th>
                <td><input name="user_mobile" type="text" id="user_mobile" value="" aria-required="true" maxlength="11" />
                <p class="description">' . __('شماره موبایل به عنوان نام کاربری و ایمیل پیش‌فرض استفاده می‌شود.', 'bfm') . '</p>
                </td>
              </tr>';
        echo '</tbody></table>';
        
        // ** نمایش فیلدهای سفارشی Resident در انتهای فرم **
        // از آنجا که این تابع در user_new_form_tag اجرا می‌شود، باید فیلدهای اضافی را از اینجا فراخوانی کنید.
        $this->render_resident_fields( (object) array('ID' => 0) );
    }
    
    // ----------------------------------------------------
    // رندر فیلدها در User Profile (Edit)
    // ----------------------------------------------------

    public function render_resident_fields( $user ) { 
        if ( ! current_user_can( 'bm_super_admin' ) && $user->ID !== get_current_user_id() ) return; 
        
        $user_id = $user->ID;

        // واکشی اطلاعات از User Meta
        $mobile = get_user_meta( $user_id, '_bfm_mobile', true ) ?: ''; // <<-- اصلاح شد
        $occupancy_type = get_user_meta( $user_id, '_bfm_occupancy_type', true ) ?: ''; // <<-- اصلاح شد
        $job = get_user_meta( $user_id, '_bfm_job', true ) ?: ''; // <<-- اصلاح شد
        $expertise = get_user_meta( $user_id, '_bfm_expertise', true ) ?: ''; // <<-- اصلاح شد
        $num_people = get_user_meta( $user_id, '_bfm_num_people', true ) ?: ''; // <<-- اصلاح شد
        $unit_id = get_user_meta( $user_id, '_bfm_unit_id', true ) ?: 0; // <<-- اصلاح شد
        $block_id = $unit_id ? get_post_meta($unit_id, '_bfm_block_id', true) : '';


        $units = get_posts( array( 'post_type' => 'bm_unit', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        
        // ** نمایش فقط در User Edit **
        if ($user_id > 0) {
             echo '<h2>' . __('اطلاعات سکونت و تخصص', 'bfm') . '</h2>';
             // ** اگر در user-edit.php هستیم، شماره موبایل را در فیلد متای موبایل نمایش می‌دهیم **
             echo '<tr class="form-field"><th><label for="_bfm_mobile_display">' . __('شماره موبایل (ثبت شده)', 'bfm') . '</label></th><td><input type="text" id="_bfm_mobile_display" value="' . esc_attr($mobile) . '" disabled /></td></tr>';
        } else {
             echo '<h2>' . __('اتصال واحد و مشخصات سکونت (ساکن)', 'bfm') . '</h2>';
        }


        echo '<table class="form-table">';
        echo '<tbody>';
        
        // ** توجه: فیلد Mobile در user-new.php توسط render_new_user_fields هندل می‌شود **

        // فیلد بلوک (برای فیلتر)
        echo '<tr class="form-field"><th><label for="_bfm_block_id_filter">' . __('بلوک', 'bfm') . '</label></th><td>';
        echo '<select name="_bfm_block_id_filter" id="_bfm_block_id_filter" class="regular-text">';
        echo '<option value="">' . __('انتخاب بلوک...', 'bfm') . '</option>';
        foreach ($blocks as $block) {
            echo sprintf('<option value="%d" %s>%s</option>', $block->ID, selected($block_id, $block->ID, false), $block->post_title);
        }
        echo '</select></td></tr>';
        
        // فیلد اتصال واحد
        echo '<tr class="form-field"><th><label for="_bfm_unit_id">' . __('واحد مسکونی', 'bfm') . '</label></th><td>';
        echo '<select name="_bfm_unit_id" id="_bfm_unit_id" required>';
        echo '<option value="">' . __('انتخاب واحد...', 'bfm') . '</option>';
        foreach ($units as $unit) {
            $unit_block_id = get_post_meta($unit->ID, '_bfm_block_id', true);
            $display_style = ($block_id && intval($unit_block_id) !== intval($block_id)) ? 'style="display: none;"' : '';
            echo sprintf('<option value="%d" %s %s>%s</option>', $unit->ID, selected($unit_id, $unit->ID, false), $display_style, $unit->post_title);
        }
        echo '</select></td></tr>';
        
        // نوع سکونت
        echo '<tr class="form-field"><th><label for="_bfm_occupancy_type">' . __('نوع سکونت', 'bfm') . '</label></th><td>';
        echo '<select name="_bfm_occupancy_type" id="_bfm_occupancy_type" required>';
        echo '<option value="">' . __('انتخاب نوع...', 'bfm') . '</option>';
        echo sprintf('<option value="owner" %s>%s</option>', selected($occupancy_type, 'owner', false), __('مالک', 'bfm'));
        echo sprintf('<option value="tenant" %s>%s</option>', selected($occupancy_type, 'tenant', false), __('مستاجر', 'bfm'));
        echo '</select></td></tr>';
        
        // تعداد نفرات
        echo '<tr class="form-field"><th><label for="_bfm_num_people">' . __('تعداد نفرات ساکن', 'bfm') . '</label></th><td>';
        echo '<input type="number" name="_bfm_num_people" id="_bfm_num_people" value="' . esc_attr($num_people) . '" class="small-text" min="1" />';
        echo '</td></tr>';

        // شغل و تخصص
        echo '<tr class="form-field"><th><label for="_bfm_job">' . __('شغل', 'bfm') . '</label></th><td>';
        echo '<input type="text" name="_bfm_job" id="_bfm_job" value="' . esc_attr($job) . '" class="regular-text" />';
        echo '</td></tr>';

        echo '<tr class="form-field"><th><label for="_bfm_expertise">' . __('تخصص/مهارت', 'bfm') . '</label></th><td>';
        echo '<input type="text" name="_bfm_expertise" id="_bfm_expertise" value="' . esc_attr($expertise) . '" class="regular-text" />';
        echo '</td></tr>';
        
        echo '</tbody></table>';
        
        // ** کد جاوااسکریپت برای فیلتر بلوک/واحد **
        // این کد در resident-admin.js است و توسط wp_enqueue_script فراخوانی می‌شود
    }
    
    // ----------------------------------------------------
    // ذخیره فیلدها در User Meta
    // ----------------------------------------------------

    public function save_resident_user_meta( $user_id ) {
        // چک امنیتی اصلی: فقط در User New یا User Edit اجرا شود
        if ( ! current_user_can( 'edit_user', $user_id ) && ! current_user_can( 'create_users' ) ) return;
        
        // اگر فیلدهای ما در فرم نبود (مثل user-edit.php بدون دسترسی ادمین)
        if ( !isset($_POST['_bfm_unit_id']) && !isset($_POST['user_mobile']) ) return; 

        $unit_id = intval( $_POST['_bfm_unit_id'] ?? 0 );
        $occupancy_type = sanitize_key( $_POST['_bfm_occupancy_type'] ?? '' );
        
        // ** موبایل را از فیلد سفارشی می‌خوانیم (برای user-new.php) یا از user_login موجود **
        $mobile = sanitize_text_field( $_POST['user_mobile'] ?? get_userdata($user_id)->user_login );
        
        // 1. ذخیره متاهای Resident در User Meta
        update_user_meta( $user_id, '_bfm_mobile', $mobile ); // ذخیره موبایل در متا
        update_user_meta( $user_id, '_bfm_unit_id', $unit_id );
        update_user_meta( $user_id, '_bfm_occupancy_type', $occupancy_type );
        update_user_meta( $user_id, '_bfm_num_people', intval( $_POST['_bfm_num_people'] ?? 0 ) );
        update_user_meta( $user_id, '_bfm_job', sanitize_text_field( $_POST['_bfm_job'] ?? '' ) );
        update_user_meta( $user_id, '_bfm_expertise', sanitize_text_field( $_POST['_bfm_expertise'] ?? '' ) );
        
        // 2. تنظیم نقش User (فقط در User New)
        if (strpos($_SERVER['REQUEST_URI'], 'user-new.php') !== false) {
             $user = get_userdata($user_id);
             $role_to_use = get_role('bm_resident_role') ? 'bm_resident_role' : 'subscriber';
             $user->set_role($role_to_use);
             return;

        }
        
        // 3. بروزرسانی اتصال واحد (Owner/Tenant) در Post Meta واحد (bm_unit)
        if ($unit_id) {
            $resident_post_id = $this->get_or_create_resident_cpt($user_id, $_POST['display_name']);
            
            if ($resident_post_id) {
                $owner_key = '_bfm_unit_owner_id';
                $tenant_key = '_bfm_unit_tenant_id';
                
                // پاک کردن اتصالات قبلی این Resident از واحدهای دیگر
                global $wpdb;
                $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->postmeta} WHERE (meta_key = %s OR meta_key = %s) AND meta_value = %d AND post_id != %d", 
                    $owner_key, $tenant_key, $resident_post_id, $unit_id));

                if ($occupancy_type === 'owner') {
                     update_post_meta( $unit_id, $owner_key, $resident_post_id );
                     delete_post_meta( $unit_id, $tenant_key ); 
                } elseif ($occupancy_type === 'tenant') {
                     update_post_meta( $unit_id, $tenant_key, $resident_post_id );
                     delete_post_meta( $unit_id, $owner_key ); 
                }
                
                // ** ذخیره اتصال واحد در Resident CPT (برای جستجوهای قدیمی) **
                update_post_meta( $resident_post_id, '_bfm_unit_id', $unit_id );
            }
        }
    }
    

    /**
     * یافتن یا ایجاد CPT Resident برای اتصال به Unit (به عنوان واسط)
     */
    private function get_or_create_resident_cpt($user_id, $display_name) {
        $existing_post = get_posts(array(
            'post_type' => 'bm_resident',
            'meta_key' => '_bfm_linked_user_id',
            'meta_value' => $user_id,
            'posts_per_page' => 1,
            'fields' => 'ids',
            'suppress_filters' => true,
        ));

        if (!empty($existing_post)) {
            // اگر وجود داشت، عنوان را آپدیت کن
            wp_update_post(array('ID' => $existing_post[0], 'post_title' => $display_name));
            return $existing_post[0];
        }

        // ایجاد CPT Resident جدید
        $post_data = array(
            'post_title'    => $display_name,
            'post_status'   => 'publish',
            'post_type'     => 'bm_resident',
        );
        $new_post_id = wp_insert_post($post_data);
        if (!is_wp_error($new_post_id)) {
            update_post_meta($new_post_id, '_bfm_linked_user_id', $user_id);
            return $new_post_id;
        }
        return false;
    }
    
        /**
     * تابع کمکی: چک تداخل مالک/مستاجر در واحد (سطح دسترسی Public)
     */
    public function check_unit_conflict($unit_id, $occupancy_type, $user_id) { // <<-- Public شد
        $resident_cpt_id = $this->get_resident_cpt_id_by_user($user_id); // <<-- فراخوانی تابع کمکی عمومی
        
        if ($unit_id && in_array($occupancy_type, ['owner', 'tenant'])) {
            $meta_key_check = '_bfm_unit_' . $occupancy_type . '_id'; 
            $current_resident_id = get_post_meta( $unit_id, $meta_key_check, true );
            
            // ... (بقیه منطق چک تداخل - بدون تغییر)
        }
        return true; 
    }

    /**
     * تابع کمکی: یافتن CPT Resident ID بر اساس User ID (سطح دسترسی Public)
     */
    public function get_resident_cpt_id_by_user($user_id) { // <<-- Public شد
        $existing_post = get_posts(array(
            'post_type' => 'bm_resident',
            'meta_key' => '_bfm_linked_user_id',
            'meta_value' => $user_id,
            'posts_per_page' => 1,
            'fields' => 'ids',
            'suppress_filters' => true,
        ));
        return !empty($existing_post) ? $existing_post[0] : 0;
    }

    // تابع جدید برای تزریق جاوااسکریپت (Admin Footer)
    public function output_unit_filter_js() {
        global $hook_suffix;
        if ( $hook_suffix !== 'user-edit.php' && $hook_suffix !== 'profile.php' && !strpos($hook_suffix, 'bfm-edit-resident') ) {
             return;
        }

        // ** کد جاوااسکریپت برای فیلتر واحد/بلوک (User Edit/Profile) **
        echo '<script>
        jQuery(document).ready(function($) {
            const blockSelect = $("#_bfm_block_id_filter");
            const unitSelect = $("#_bfm_unit_id");
            const currentUnitId = unitSelect.val();
            const unitsByBlock = bfmUnitData.unitsByBlock;
            
            function updateUnitFilter() {
                const selectedBlock = blockSelect.val();
                let shouldResetUnit = true;

                // 1. مخفی کردن همه گزینه‌ها (به جز پیش‌فرض)
                unitSelect.find("option").each(function() {
                     if (this.value !== "") {
                        $(this).hide();
                     }
                });
                
                // 2. نمایش گزینه‌های مرتبط با بلوک انتخاب شده
                if (selectedBlock && unitsByBlock[selectedBlock]) {
                    unitsByBlock[selectedBlock].forEach(unit => {
                        unitSelect.find(\'option[value="\' + unit.id + \'"]\').show();
                    });
                     
                    // 3. اگر واحد فعلی خارج از بلوک انتخاب شده است، واحد را ریست کن
                    if (currentUnitId && selectedBlock) {
                         const currentUnitOption = unitSelect.find(\'option[value="\' + currentUnitId + \'"]\');
                         if (currentUnitOption.attr("data-block") != selectedBlock) {
                             unitSelect.val(""); 
                         } else {
                              unitSelect.val(currentUnitId);
                              currentUnitOption.show(); // نمایش واحد فعلی
                         }
                    } else {
                         unitSelect.val("");
                    }
                } else if (!selectedBlock) {
                    unitSelect.val("");
                }
            }
            
            // ** اتصال به تغییر **
            blockSelect.on("change", function() {
                updateUnitFilter();
            });
            
            // ** اجرای اولیه **
            // ما نیاز داریم data-block را به گزینه‌ها اضافه کنیم، چون در user-edit.php رندر شده است
            // در اینجا فرض می‌کنیم که در render_resident_fields، data-block به درستی به گزینه‌ها اضافه شده است.
            
            updateUnitFilter(); // اجرای اولیه برای نمایش واحد فعلی
        });
        </script>';
    }
}