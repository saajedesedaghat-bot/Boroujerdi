<?php
/**
 * مدیریت کلاس‌های WP_List_Table برای نمایش داده‌ها در پنل مدیریت
 */
if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}

/* --------------------------
   BFM_Blocks_List_Table
   -------------------------- */
class BFM_Blocks_List_Table extends WP_List_Table {

    public function __construct() {
        parent::__construct( array('singular' => 'بلوک', 'plural' => 'بلوک‌ها', 'ajax' => false) );
    }

    public function get_columns() {
        return array(
            'cb'               => '<input type="checkbox" />',
            'name_block'       => __( 'نام بلوک', 'bfm' ),
            'block_manager'    => __( 'مدیر بلوک', 'bfm' ),
            'manager_mobile'   => __( 'موبایل مدیر', 'bfm' ), 
        );
    }
    
    public function column_default( $item, $column_name ) {
        $block_manager_id = get_post_meta( $item->ID, '_bfm_block_manager_id', true ) ?: 0;

        switch ( $column_name ) {
            case 'block_manager':
                $user_info = get_userdata( $block_manager_id );
                return $user_info ? (string)$user_info->display_name : '—';
            case 'manager_mobile':
                if ($block_manager_id) {
                    $mobile = get_user_meta( $block_manager_id, '_bfm_mobile', true ) ?: ''; 
                    return $mobile ?: '—';
                }
                return '—';
            default:
                return '—';
        }
    }

    public function column_name_block( $item ) {
        $delete_url = wp_nonce_url(admin_url('admin-post.php?action=bfm_delete_block&post_id=' . $item->ID), 'bfm_delete_block_' . $item->ID);
        $actions = array(
            'edit'   => sprintf( '<a href="%s">%s</a>', get_edit_post_link( $item->ID ), __('ویرایش', 'bfm') ),
            'delete' => sprintf( '<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>', $delete_url, __('آیا مطمئن هستید که می‌خواهید این بلوک را حذف کنید؟', 'bfm'), __( 'حذف', 'bfm' ) )
        );
        return sprintf( '<strong><a class="row-title" href="%s">%s</a></strong>%s', get_edit_post_link( $item->ID ), $item->post_title, $this->row_actions( $actions ) );
    }

    public function column_cb( $item ) {
        return sprintf( '<input type="checkbox" name="%1$s[]" value="%2$s" />', $this->_args['singular'], $item->ID );
    }

    public function prepare_items() {
        $args = array('post_type' => 'bm_block', 'posts_per_page' => 20, 'paged' => $this->get_pagenum(), 's' => sanitize_text_field($_REQUEST['s'] ?? ''));
        $query = new WP_Query( $args );
        $this->items = $query->posts;
        $this->set_pagination_args( array('total_items' => $query->found_posts, 'per_page' => 20, 'total_pages' => $query->max_num_pages) );
        $this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
    }
    
    public function search_box( $text, $input_id ) {
        if ( empty( $_REQUEST['s'] ) && ! $this->has_items() ) return;
        parent::search_box($text, $input_id);
    }
}

/**
 * جدول لیست واحدها
 */
class BFM_Units_List_Table extends WP_List_Table {
    private $meta_cache = [];
    private $title_cache = [];
    public function __construct() {
        parent::__construct( array('singular' => 'واحد', 'plural' => 'واحدها', 'ajax' => false) );
    }
    public function get_columns() {
        return array('cb' => '<input type="checkbox" />', 'block_name' => __( 'نام بلوک', 'bfm' ), 'unit_name' => __( 'شماره واحد', 'bfm' ), 'occupancy' => __( 'نوع سکونت', 'bfm' ), 'owner_name' => __( 'نام مالک', 'bfm' ), 'tenant_name' => __( 'نام مستاجر', 'bfm' ), 'owner_mobile' => __( 'موبایل مالک', 'bfm' ), 'tenant_mobile' => __( 'موبایل مستاجر', 'bfm' ));
    }
    private function get_cached_meta($post_id, $key, $single = true) {
        if (isset($this->meta_cache[$post_id][$key])) return $this->meta_cache[$post_id][$key][0];
        return null;
    }
    private function get_cached_title($post_id) {
        if (!$post_id) return '—';
        return $this->title_cache[$post_id] ?? '—';
    }
    private function get_cached_resident_mobile($resident_post_id) {
        if (!$resident_post_id) return '—';
        $user_id = $this->get_cached_meta($resident_post_id, '_bfm_linked_user_id');
        if (!$user_id) return '—';
        return get_user_meta($user_id, '_bfm_mobile', true) ?: '—';
    }
    public function column_default( $item, $column_name ) {
        $block_id = $this->get_cached_meta($item->ID, '_bfm_block_id');
        $owner_id = $this->get_cached_meta($item->ID, '_bfm_unit_owner_id');
        $tenant_id = $this->get_cached_meta($item->ID, '_bfm_unit_tenant_id');
        $type = $this->get_cached_meta($item->ID, '_bfm_occupancy_type');
        switch ($column_name) {
            case 'block_name': return $this->get_cached_title($block_id);
            case 'occupancy': $types_map = ['unknown' => 'نامشخص', 'owner' => 'مالک', 'tenant' => 'مستاجر', 'empty' => 'خالی']; return $types_map[$type] ?? '—';
            case 'owner_name': return $this->get_cached_title($owner_id);
            case 'tenant_name': return $this->get_cached_title($tenant_id);
            case 'owner_mobile': return $this->get_cached_resident_mobile($owner_id);
            case 'tenant_mobile': return $this->get_cached_resident_mobile($tenant_id);
            default: return '—';
        }
    }
    public function column_unit_name( $item ) {
        $delete_url = wp_nonce_url(admin_url('admin-post.php?action=bfm_delete_unit&post_id=' . $item->ID), 'bfm_delete_unit_' . $item->ID);
        $actions = ['edit' => sprintf('<a href="%s">%s</a>', get_edit_post_link($item->ID), __('ویرایش', 'bfm')), 'delete' => sprintf('<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>', $delete_url, __('آیا مطمئن هستید که می‌خواهید این واحد را حذف کنید؟', 'bfm'), __('حذف', 'bfm'))];
        return sprintf('<strong><a class="row-title" href="%s">%s</a></strong>%s', get_edit_post_link($item->ID), $item->post_title, $this->row_actions($actions));
    }
    public function column_cb($item) {
        return sprintf('<input type="checkbox" name="unit[]" value="%s" />', $item->ID);
    }
    public function prepare_items() {
        global $wpdb;
        $per_page = 20;
        $current_page = $this->get_pagenum();
        $args = ['post_type' => 'bm_unit', 'posts_per_page' => $per_page, 'paged' => $current_page, 's' => sanitize_text_field($_REQUEST['s'] ?? ''), 'meta_query' => []];
        $selected_block = intval($_REQUEST['block_filter'] ?? 0);
        if ($selected_block > 0) $args['meta_query'][] = ['key' => '_bfm_block_id', 'value' => $selected_block];
        $query = new WP_Query($args);
        $this->items = $query->posts;
        if (empty($this->items)) {
            $this->set_pagination_args(['total_items' => 0, 'per_page' => $per_page]);
            $this->_column_headers = [$this->get_columns(), [], []];
            return;
        }
        $unit_ids = wp_list_pluck($this->items, 'ID');
        update_meta_cache('post', $unit_ids);
        $all_related_ids = [];
        foreach ($this->items as $unit) {
            $all_related_ids[] = get_post_meta($unit->ID, '_bfm_block_id', true);
            $all_related_ids[] = get_post_meta($unit->ID, '_bfm_unit_owner_id', true);
            $all_related_ids[] = get_post_meta($unit->ID, '_bfm_unit_tenant_id', true);
        }
        $this->meta_cache = $this->prefetch_meta($unit_ids);
        $post_ids_for_titles = array_filter(array_unique($all_related_ids));
        $this->title_cache = $this->prefetch_titles($post_ids_for_titles);
        $this->set_pagination_args(['total_items' => $query->found_posts, 'per_page' => $per_page]);
        $this->_column_headers = [$this->get_columns(), [], []];
    }
    private function prefetch_meta(array $post_ids) {
        global $wpdb; if (empty($post_ids)) return [];
        $ids_string = implode(',', array_map('intval', $post_ids));
        $results = $wpdb->get_results("SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ({$ids_string})", ARRAY_A);
        $cache = []; foreach ($results as $row) $cache[$row['post_id']][$row['meta_key']][] = $row['meta_value'];
        return $cache;
    }
    private function prefetch_titles(array $post_ids) {
        global $wpdb; if (empty($post_ids)) return [];
        $ids_string = implode(',', array_map('intval', $post_ids));
        $results = $wpdb->get_results("SELECT ID, post_title FROM {$wpdb->posts} WHERE ID IN ({$ids_string})", OBJECT_K);
        $cache = []; foreach ($results as $id => $post) $cache[$id] = $post->post_title;
        return $cache;
    }
    public function extra_tablenav($which) {
        if ($which === 'top') {
            $selected_block = intval($_GET['block_filter'] ?? 0);
            $blocks = get_posts(['post_type' => 'bm_block', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);
            echo '<div class="alignleft actions"><select name="block_filter" onchange="this.form.submit()"><option value="0">' . __('فیلتر بر اساس بلوک', 'bfm') . '</option>';
            foreach ($blocks as $block) echo sprintf('<option value="%d" %s>%s</option>', $block->ID, selected($selected_block, $block->ID, false), $block->post_title);
            echo '</select>';
            submit_button(__('اعمال فیلتر', 'bfm'), 'secondary', 'filter_action', false);
            echo '</div>';
        }
    }
    public function search_box($text, $input_id) {
        if (empty($_REQUEST['s']) && !$this->has_items()) return;
        parent::search_box(__('جستجو در واحدها', 'bfm'), $input_id);
    }
}

/**
 * جدول لیست نوع شارژها
 */
class BFM_Charge_Types_List_Table extends WP_List_Table {
    public function __construct() {
        parent::__construct(['singular' => 'نوع شارژ', 'plural' => 'نوع‌های شارژ', 'ajax' => false]);
    }
    public function get_columns() {
        return ['cb' => '<input type="checkbox" />', 'title' => __('عنوان نوع شارژ', 'bfm'), 'amount' => __('مبلغ شارژ (تومان)', 'bfm'), 'block_type' => __('برای نوع بلوک', 'bfm'), 'description' => __('توضیحات', 'bfm'), 'id' => __('آیدی', 'bfm')];
    }
    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'description': return esc_html($item->post_content ?: '—');
            case 'id': return $item->ID;
            case 'amount': $amount = get_post_meta($item->ID, '_bfm_charge_amount', true); return $amount ? number_format_i18n($amount) : '—';
            case 'block_type': $block_type_id = get_post_meta($item->ID, '_bfm_block_type_id', true); return $block_type_id ? get_the_title($block_type_id) : '—';
            default: return '—';
        }
    }
public function column_title($item) {
    // <<<--- ساخت لینک ویرایش سفارشی
    $edit_url = admin_url('admin.php?page=bfm-edit-charge-type&post_id=' . $item->ID);

    $actions = array(
        'edit'   => sprintf('<a href="%s">%s</a>', esc_url($edit_url), __('ویرایش', 'bfm')),
        'delete' => sprintf('<a href="%s" onclick="return confirm(\'آیا از حذف این نوع شارژ مطمئن هستید؟\');">%s</a>',
            wp_nonce_url(admin_url('admin-post.php?action=bfm_delete_charge_type&post_id=' . $item->ID), 'bfm_delete_charge_type_' . $item->ID),
            __('حذف', 'bfm')
        ),
    );

    return sprintf('<strong><a class="row-title" href="%s">%s</a></strong> %s', esc_url($edit_url), $item->post_title, $this->row_actions($actions));
}
    public function column_cb($item) {
        return sprintf('<input type="checkbox" name="charge_type[]" value="%s" />', $item->ID);
    }
    public function prepare_items() {
        $query = new WP_Query(['post_type' => 'bm_charge_type', 'posts_per_page' => 20, 'paged' => $this->get_pagenum(), 'orderby' => 'title', 'order' => 'ASC']);
        $this->items = $query->posts;
        $this->_column_headers = [$this->get_columns(), [], []];
        $this->set_pagination_args(['total_items' => $query->found_posts, 'per_page' => 20]);
    }
}

/**
 * جدول لیست سال‌های مالی
 */
class BFM_Fiscal_Years_List_Table extends WP_List_Table {
    public function __construct() {
        parent::__construct(['singular' => 'سال مالی', 'plural' => 'سال‌های مالی', 'ajax' => false]);
    }
    public function get_columns() {
        return ['cb' => '<input type="checkbox" />', 'title' => __('عنوان سال مالی', 'bfm'), 'start_date' => __('تاریخ شروع', 'bfm'), 'end_date' => __('تاریخ پایان', 'bfm'), 'id' => __('آیدی', 'bfm')];
    }
    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'start_date': return esc_html(get_post_meta($item->ID, '_bfm_start_date', true));
            case 'end_date': return esc_html(get_post_meta($item->ID, '_bfm_end_date', true));
            case 'id': return $item->ID;
            default: return '—';
        }
    }
    public function column_title($item) {
        $actions = ['edit' => sprintf('<a href="%s">%s</a>', get_edit_post_link($item->ID), __('ویرایش', 'bfm')), 'delete' => sprintf('<a href="%s" onclick="return confirm(\'آیا از حذف این سال مالی مطمئن هستید؟\');">%s</a>', wp_nonce_url(admin_url('admin-post.php?action=bfm_delete_fiscal_year&post_id=' . $item->ID), 'bfm_delete_fiscal_year_' . $item->ID), __('حذف', 'bfm'))];
        return sprintf('<strong>%s</strong> %s', $item->post_title, $this->row_actions($actions));
    }
    public function column_cb($item) {
        return sprintf('<input type="checkbox" name="fiscal_year[]" value="%s" />', $item->ID);
    }
    public function prepare_items() {
        $query = new WP_Query(['post_type' => 'bm_fiscal_year', 'posts_per_page' => 20, 'paged' => $this->get_pagenum(), 'orderby' => 'title', 'order' => 'DESC']);
        $this->items = $query->posts;
        $this->_column_headers = [$this->get_columns(), [], []];
        $this->set_pagination_args(['total_items' => $query->found_posts, 'per_page' => 20]);
    }
}

/**
 * جدول لیست ساکنین
 */
class BFM_Residents_List_Table extends WP_List_Table {
    // ... (کد این کلاس بدون تغییر)
}

/**
 * جدول لیست عناوین شارژ
 */
class BFM_Charge_Periods_List_Table extends WP_List_Table {

    public function __construct() {
        parent::__construct( array( 'singular' => 'عنوان شارژ', 'plural' => 'عناوین شارژ', 'ajax' => false ) );
    }

    public function get_columns() {
        return array('cb' => '<input type="checkbox" />', 'charge_title' => __( 'عنوان شارژ', 'bfm' ), 'fiscal_year' => __( 'سال مالی', 'bfm' ), 'activation_date' => __( 'تاریخ فعال‌سازی', 'bfm' ), 'status' => __( 'وضعیت', 'bfm' ));
    }

    public function column_default( $item, $column_name ) {
        switch ($column_name) {
            case 'fiscal_year': $year_id = get_post_meta($item->ID, '_bfm_fiscal_year_id', true); return $year_id ? get_the_title($year_id) : '—';
            case 'activation_date': $date = get_post_meta($item->ID, '_bfm_activation_date', true); return !empty($date) ? date_i18n('Y/m/d', strtotime($date)) : '—';
            case 'status': $activation_date = get_post_meta($item->ID, '_bfm_activation_date', true); if (empty($activation_date) || strtotime($activation_date) <= current_time('timestamp')) { return '<span style="color:green;">' . __('فعال', 'bfm') . '</span>'; } else { return '<span style="color:orange;">' . __('در انتظار', 'bfm') . '</span>'; }
            default: return '—';
        }
    }
    
    public function column_charge_title( $item ) {
        $delete_url = wp_nonce_url(admin_url('admin-post.php?action=bfm_delete_charge_period&post_id=' . $item->ID), 'bfm_delete_charge_period_' . $item->ID);
        $edit_url = admin_url('admin.php?page=bfm-edit-charge-period&post_id=' . $item->ID);
        $actions = ['edit' => sprintf('<a href="%s">%s</a>', esc_url($edit_url), __('ویرایش', 'bfm')), 'delete' => sprintf('<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>', esc_url($delete_url), __('آیا مطمئن هستید؟ این شارژ و تمام بدهی‌های مرتبط با آن برای همیشه حذف خواهند شد!', 'bfm'), __('حذف دائمی', 'bfm'))];
        return sprintf('<strong><a class="row-title" href="%s">%s</a></strong>%s', esc_url($edit_url), $item->post_title, $this->row_actions($actions));
    }

    public function prepare_items() {
        $args = ['post_type' => 'bm_charge_period', 'posts_per_page' => 12, 'paged' => $this->get_pagenum(), 's' => sanitize_text_field($_REQUEST['s'] ?? ''), 'orderby' => 'meta_value_num', 'meta_key' => '_bfm_custom_charge_id', 'order' => 'DESC'];
        if (($selected_year = intval($_REQUEST['fiscal_year_filter'] ?? 0)) > 0) $args['meta_query'] = [['key' => '_bfm_fiscal_year_id', 'value' => $selected_year]];
        $query = new WP_Query($args);
        $this->items = $query->posts;
        $this->set_pagination_args(['total_items' => $query->found_posts, 'per_page' => 12]);
        $this->_column_headers = [$this->get_columns(), [], $this->get_sortable_columns()];
    }

    public function extra_tablenav( $which ) {
        if ($which === 'top') {
            $fiscal_years = get_posts(['post_type' => 'bm_fiscal_year', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'DESC']);
            echo '<div class="alignleft actions"><select name="fiscal_year_filter" onchange="this.form.submit()"><option value="0">' . __('نمایش همه سال‌های مالی', 'bfm') . '</option>';
            foreach ($fiscal_years as $year) echo sprintf('<option value="%d" %s>%s</option>', $year->ID, selected(intval($_GET['fiscal_year_filter'] ?? 0), $year->ID, false), $year->post_title);
            echo '</select>';
            submit_button(__('اعمال فیلتر', 'bfm'), 'secondary', false, false);
            echo '</div>';
            if (($trashed_count = (int)wp_count_posts('bm_charge_period')->trash) > 0) {
                $empty_trash_url = wp_nonce_url(admin_url('admin-post.php?action=bfm_empty_trash&post_type=bm_charge_period&page=bfm-charges'), 'bfm_empty_trash_bm_charge_period');
                echo '<div class="alignleft actions" style="margin-left: 10px;"><a href="' . esc_url($empty_trash_url) . '" class="button button-primary">' . sprintf('خالی کردن زباله‌دان (%d)', $trashed_count) . '</a></div>';
            }
        }
    }
}

/**
 * جدول لیست قبوض
 */
class BFM_Bills_List_Table extends WP_List_Table {
    public function __construct() {
        parent::__construct(['singular' => 'قبض', 'plural' => 'قبوض', 'ajax' => false]);
    }
    public function get_columns() {
        return ['cb' => '<input type="checkbox" />', 'bill_name' => __('نام قبض', 'bfm'), 'bill_date' => __('تاریخ', 'bfm'), 'unit_share_amount' => __('سهم هر واحد', 'bfm'), 'total_bill_calculated' => __('مبلغ کل قبض', 'bfm'), 'assigned_blocks' => __('بلوک‌های مشمول', 'bfm'), 'assigned_units' => __('واحدهای خاص', 'bfm'), 'payment_status_btn' => __('وضعیت پرداخت واحدها', 'bfm')];
    }
    public function column_default( $item, $column_name ) {
        global $wpdb;
        $bill_records_table = $wpdb->prefix . 'bm_bill_records';
        $item_id = $item->ID;
        switch ($column_name) {
            case 'bill_date': return get_post_meta($item_id, '_bfm_bill_date', true) ?: '—';
            case 'unit_share_amount':
                $unit_share = get_post_meta($item_id, '_bfm_bill_amount', true) ?: 0;
                $calc_type = get_post_meta($item_id, '_bfm_bill_calculation_type', true) ?: 'share';
                $total_units = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$bill_records_table} WHERE bill_id = %d", $item_id)) ?: 1;
                $unit_display_share = ($calc_type === 'total') ? round(intval($unit_share) / $total_units) : intval($unit_share);
                return number_format_i18n($unit_display_share) . ' ' . __('تومان', 'bfm');
            case 'total_bill_calculated':
                $unit_share = get_post_meta($item_id, '_bfm_bill_amount', true) ?: 0;
                $calc_type = get_post_meta($item_id, '_bfm_bill_calculation_type', true) ?: 'share';
                $total_units = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$bill_records_table} WHERE bill_id = %d", $item_id)) ?: 1;
                $total_amount = ($calc_type === 'total') ? intval($unit_share) : $total_units * intval($unit_share);
                return number_format_i18n($total_amount) . ' ' . __('تومان', 'bfm');
            case 'assigned_blocks': $ids = get_post_meta($item_id, '_bfm_assigned_blocks', true); if (empty($ids)) return 'همه بلوک‌ها'; $titles = array_map('bfm_get_safe_title', (array)$ids); return empty($titles) ? '—' : implode(', ', $titles);
            case 'assigned_units': $ids = get_post_meta($item_id, '_bfm_assigned_units', true); if (empty($ids)) return 'همه واحدها'; $titles = array_map('bfm_get_safe_title', (array)$ids); return empty($titles) ? '—' : implode(', ', $titles);
            case 'payment_status_btn':
                $total_units = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$bill_records_table} WHERE bill_id = %d", $item_id)) ?: 0;
                $paid_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$bill_records_table} WHERE bill_id = %d AND is_paid = 1", $item_id)) ?: 0;
                return sprintf('<a href="%s" class="button button-secondary">%s</a>', add_query_arg(['page' => 'bfm-bill-status', 'bill_id' => $item_id], admin_url('admin.php')), sprintf(__('مشاهده وضعیت (%d/%d)', 'bfm'), $paid_count, $total_units));
            default: return '—';
        }
    }
    public function column_bill_name( $item ) {
        $delete_url = wp_nonce_url(admin_url('admin-post.php?action=bfm_delete_bill&post_id=' . $item->ID), 'bfm_delete_bill_' . $item->ID);
        $actions = ['edit' => sprintf('<a href="%s">%s</a>', get_edit_post_link($item->ID), __('ویرایش', 'bfm')), 'delete' => sprintf('<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>', $delete_url, __('آیا مطمئن هستید که می‌خواهید این قبض و بدهی‌های مرتبط را حذف کنید؟', 'bfm'), __('حذف', 'bfm'))];
        return sprintf('<strong><a class="row-title" href="%s">%s</a></strong>%s', get_edit_post_link($item->ID), $item->post_title, $this->row_actions($actions));
    }
    public function prepare_items() {
        $query = new WP_Query(['post_type' => 'bm_bill', 'posts_per_page' => 20, 'paged' => $this->get_pagenum(), 's' => sanitize_text_field($_REQUEST['s'] ?? '')]);
        $this->items = $query->posts;
        $this->set_pagination_args(['total_items' => $query->found_posts, 'per_page' => 20]);
        $this->_column_headers = [$this->get_columns(), [], []];
    }
}

// ... (بقیه کلاس‌ها بدون تغییر)

/**
 * جدول لیست اعلان‌ها
 */
class BFM_Notifications_List_Table extends WP_List_Table {

    public function __construct() {
        parent::__construct( array( 'singular' => 'اعلان', 'plural' => 'اعلان‌ها', 'ajax' => false ) );
    }

    public function get_columns() {
        return array(
            'cb'            => '<input type="checkbox" />',
            'notification_title' => __( 'عنوان اعلان', 'bfm' ),
            'send_date'     => __( 'تاریخ ثبت', 'bfm' ), // <<-- ستون جدید
            'assigned_blocks' => __( 'بلوک‌های مشمول', 'bfm' ),
            'assigned_units'  => __( 'واحدهای خاص', 'bfm' ),
        );
    }

    public function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'send_date':
                return get_post_meta( $item->ID, '_bfm_notification_send_date', true ) ?? '—';
            case 'assigned_blocks':
                $ids = get_post_meta( $item->ID, '_bfm_assigned_blocks', true );
                if (empty($ids)) return 'همه بلوک‌ها'; // اگر خالی بود و واحد خاصی نبود، یعنی همه مشمول هستند
                $titles = array_map('bfm_get_safe_title', (array)$ids); 
                $titles = array_filter($titles, function($t) { return $t !== '—'; });
                return empty($titles) ? '—' : implode(', ', $titles);

            case 'assigned_units':
                $ids = get_post_meta( $item->ID, '_bfm_assigned_units', true );
                if (empty($ids) && !empty(get_post_meta($item->ID, '_bfm_assigned_blocks', true))) return 'واحدهای همه بلوک‌های مشمول';
                if (empty($ids)) return '—';
                $titles = array_map('bfm_get_safe_title', (array)$ids); 
                $titles = array_filter($titles, function($t) { return $t !== '—'; });
                return empty($titles) ? '—' : implode(', ', $titles);
            default:
                return '—';
        }
    }

    public function column_notification_title( $item ) {
        $actions = array(
            'edit'   => sprintf( '<a href="%s">%s</a>', get_edit_post_link($item->ID), __('ویرایش', 'bfm') ),
            'delete' => sprintf(
                '<a href="?post_type=%s&action=%s&post=%s" class="submitdelete" aria-label="%s">%s</a>',
                $item->post_type,
                'trash',
                $item->ID,
                esc_attr( sprintf( __( 'حذف "%s"', 'bfm' ), $item->post_title ) ),
                __( 'حذف', 'bfm' )
            )
        );
        return sprintf( '<strong><a class="row-title" href="%s">%s</a></strong>%s', get_edit_post_link($item->ID), $item->post_title, $this->row_actions( $actions ) );
    }

    public function prepare_items() {
        $query = new WP_Query( array( 'post_type' => 'bm_notification', 'posts_per_page' => 20, 'paged' => $this->get_pagenum(), 's' => sanitize_text_field($_REQUEST['s'] ?? '') ) );
        $this->items = $query->posts;
        $this->set_pagination_args( array( 'total_items' => $query->found_posts, 'per_page' => 20 ) );
        $this->_column_headers = array( $this->get_columns(), array(), array() );
    }

    public function search_box( $text, $input_id ) {
        if ( empty( $_REQUEST['s'] ) && ! $this->has_items() ) return;
        parent::search_box(__('جستجو در اعلان‌ها', 'bfm'), $input_id);
    }
}

/**
 * جدول لیست واحدهای بدهکار ( برای گزارش مالی)
 */
class BFM_Debtors_List_Table extends WP_List_Table {

    public $items_for_block = array(); 

    public function __construct() {
        parent::__construct( array('singular' => 'بدهکار', 'plural' => 'بدهکاران', 'ajax' => false) );
    }

    public function get_columns() {
        return array(
            'unit_name'       => __( 'واحد', 'bfm' ),
            'owner_name'      => __( 'نام مالک', 'bfm' ),
            'tenant_name'     => __( 'نام مستاجر', 'bfm' ),
            'paid_count'      => __( 'تعداد شارژ پرداخت شده', 'bfm' ),
            'paid_amount'     => __( 'جمع مبلغ پرداخت شده', 'bfm' ),
            'unpaid_count'    => __( 'تعداد شارژ پرداخت نشده', 'bfm' ),
            'debt_amount'     => __( 'جمع بدهی', 'bfm' ), 
        );
    }
    
    public function prepare_items() {
        global $wpdb;
        $charge_records_table = $wpdb->prefix . 'bm_charge_records';
        $units_table = $wpdb->posts;
        $payments_table = $wpdb->prefix . 'bm_payments';

        $query = "
            SELECT 
                u.ID AS unit_id, 
                u.post_title AS unit_name,
                SUM(CASE WHEN cr.is_paid = 1 THEN 1 ELSE 0 END) AS paid_count,
                SUM(CASE WHEN cr.is_paid = 0 THEN 1 ELSE 0 END) AS unpaid_count,
                SUM(CASE WHEN cr.is_paid = 0 THEN cr.final_amount ELSE 0 END) AS debt_amount,
                SUM(CASE WHEN cr.is_paid = 1 THEN p.amount ELSE 0 END) AS paid_amount
            FROM 
                {$units_table} AS u
            LEFT JOIN 
                {$charge_records_table} AS cr ON u.ID = cr.unit_id
            LEFT JOIN
                {$payments_table} AS p ON cr.payment_id = p.id AND cr.is_paid = 1
            WHERE 
                u.post_type = 'bm_unit'
            GROUP BY 
                u.ID
            HAVING 
                debt_amount > 0 OR paid_amount > 0;
        ";
        $results = $wpdb->get_results( $query );

        $this->items = $results;
        $this->_column_headers = array( $this->get_columns(), array(), array() );
    }
    
        // ** متد جدید برای استفاده در گزارش‌های بهینه‌سازی شده (جلوگیری از Fatal Error) **
    public function get_all_raw_data() {
        global $wpdb;
        $charge_records_table = $wpdb->prefix . 'bm_charge_records';
        $units_table = $wpdb->posts;
        $payments_table = $wpdb->prefix . 'bm_payments';

        $query = "
            SELECT 
                u.ID AS unit_id, 
                u.post_title AS unit_name,
                SUM(CASE WHEN cr.is_paid = 1 THEN 1 ELSE 0 END) AS paid_count,
                SUM(CASE WHEN cr.is_paid = 0 THEN 1 ELSE 0 END) AS unpaid_count,
                SUM(CASE WHEN cr.is_paid = 0 THEN cr.final_amount ELSE 0 END) AS debt_amount,
                SUM(CASE WHEN cr.is_paid = 1 THEN p.amount ELSE 0 END) AS paid_amount
            FROM 
                {$units_table} AS u
            LEFT JOIN 
                {$charge_records_table} AS cr ON u.ID = cr.unit_id
            LEFT JOIN
                {$payments_table} AS p ON cr.payment_id = p.id AND cr.is_paid = 1
            WHERE 
                u.post_type = 'bm_unit'
            GROUP BY 
                u.ID
            HAVING 
                debt_amount > 0 OR paid_amount > 0;
        ";
        return $wpdb->get_results( $query );
    }
    
    public function get_all_items() {
        global $wpdb;
        $charge_records_table = $wpdb->prefix . 'bm_charge_records';
        $units_table = $wpdb->posts;
        $payments_table = $wpdb->prefix . 'bm_payments';
        
        $query = "
            SELECT 
                u.ID AS unit_id, 
                u.post_title AS unit_name,
                SUM(CASE WHEN cr.is_paid = 1 THEN 1 ELSE 0 END) AS paid_count,
                SUM(CASE WHEN cr.is_paid = 0 THEN 1 ELSE 0 END) AS unpaid_count,
                SUM(CASE WHEN cr.is_paid = 0 THEN cr.final_amount ELSE 0 END) AS debt_amount,
                SUM(CASE WHEN cr.is_paid = 1 THEN p.amount ELSE 0 END) AS paid_amount
            FROM 
                {$units_table} AS u
            LEFT JOIN 
                {$charge_records_table} AS cr ON u.ID = cr.unit_id
            LEFT JOIN
                {$payments_table} AS p ON cr.payment_id = p.id AND cr.is_paid = 1
            WHERE 
                u.post_type = 'bm_unit'
            GROUP BY 
                u.ID
            HAVING 
                debt_amount > 0 OR paid_amount > 0;
        ";
        $results = $wpdb->get_results( $query );

        $export_data = array();
        foreach ($results as $item) {
            $owner_id = get_post_meta( $item->unit_id, '_bfm_unit_owner_id', true );
            $tenant_id = get_post_meta( $item->unit_id, '_bfm_unit_tenant_id', true );
            $block_id = get_post_meta( $item->unit_id, '_bfm_block_id', true );
            
            $export_data[] = array(
                __('نام واحد', 'bfm') => $item->unit_name,
                __('نام بلوک', 'bfm') => bfm_get_safe_title($block_id),
                __('نام مالک', 'bfm') => bfm_get_safe_title($owner_id),
                __('نام مستاجر', 'bfm') => bfm_get_safe_title($tenant_id),
                __('تعداد شارژ پرداخت نشده', 'bfm') => number_format_i18n($item->unpaid_count),
                __('جمع بدهی شارژ (تومان)', 'bfm') => number_format_i18n($item->debt_amount),
                __('تعداد شارژ پرداخت شده', 'bfm') => number_format_i18n($item->paid_count),
                __('جمع مبلغ پرداخت شده (تومان)', 'bfm') => number_format_i18n($item->paid_amount),
            );
        }
        return $export_data;
    }
    
    public function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'unit_name':
                return $item->unit_name;
            case 'paid_count':
                return number_format_i18n($item->paid_count);
            case 'paid_amount':
                $amount = intval($item->paid_amount); // ** تبدیل صریح به عدد **
                return number_format_i18n($amount) . ' ' . __( 'تومان', 'bfm' );
            case 'unpaid_count':
                return number_format_i18n($item->unpaid_count);
            case 'debt_amount':
                $amount = intval($item->debt_amount); // ** تبدیل صریح به عدد **
                return number_format_i18n($amount) . ' ' . __( 'تومان', 'bfm' );
            case 'owner_name':
                $owner_id = get_post_meta( $item->unit_id, '_bfm_unit_owner_id', true );
                return $owner_id ? get_the_title( $owner_id ) : '—';
            case 'tenant_name':
                $tenant_id = get_post_meta( $item->unit_id, '_bfm_unit_tenant_id', true );
                return $tenant_id ? get_the_title( $tenant_id ) : '—';
            default:
                return '—';
        }
    }

    public function search_box( $text, $input_id ) {
        if ( empty( $_REQUEST['s'] ) && ! $this->has_items() ) return;
        parent::search_box($text, $input_id);
    }
}

/**
 * جدول لیست پرداخت‌های ثبت شده
 */
class BFM_Payments_List_Table extends WP_List_Table {

    public function __construct() {
        parent::__construct( array( 'singular' => 'پرداخت', 'plural' => 'پرداخت‌ها', 'ajax' => false ) );
    }

    public function get_columns() {
        return array(
            'cb'            => '<input type="checkbox" />',
            'block_name'    => __( 'نام بلوک', 'bfm' ),
            'unit_name'     => __( 'نام واحد', 'bfm' ),
            'payer_name'    => __( 'نام پرداخت کننده', 'bfm' ),
            'amount'        => __( 'مبلغ', 'bfm' ),
            'payment_for'   => __( 'بابت', 'bfm' ),
            'payment_date'  => __( 'تاریخ پرداخت', 'bfm' ),
            'payment_type'  => __( 'نوع پرداخت', 'bfm' ),
        );
    }

    public function column_payer_name( $item ) {
        $edit_url = add_query_arg(array('page' => 'bfm-add-payment', 'action' => 'edit', 'payment_id' => $item->id), admin_url('admin.php'));
        
        $delete_url = wp_nonce_url(
            admin_url('admin-post.php?action=bfm_delete_payment&payment_id=' . $item->id),
            'bfm_delete_payment_' . $item->id
        );

        $actions = array(
            'edit'   => sprintf( '<a href="%s">%s</a>', $edit_url, __('ویرایش', 'bfm') ),
            'delete' => sprintf( '<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>', $delete_url, __('آیا مطمئن هستید که می‌خواهید این پرداخت را حذف کنید؟ این عملیات بدهی تسویه‌شده را برمی‌گرداند!', 'bfm'), __('حذف', 'bfm') ),
        );

        return sprintf( '<strong>%s</strong>%s', $item->payer_name, $this->row_actions( $actions ) );
    }

    public function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'block_name':
                $block_id = get_post_meta( $item->unit_id, '_bfm_block_id', true );
                return $block_id ? get_the_title($block_id) : '—';
            case 'unit_name':
                return get_the_title($item->unit_id);
            case 'payer_name':
                return $this->column_payer_name($item);
            case 'amount':
                $amount = intval($item->amount); // ** تبدیل صریح به عدد **
                return number_format_i18n($amount) . ' ' . __( 'تومان', 'bfm' );
            case 'payment_for':
                return $item->payment_for === 'charge' ? 'شارژ' : 'قبض';        case 'payment_date':
            // ایمن‌سازی کامل: چک می‌کنیم که تاریخ معتبر و بزرگتر از صفر باشد
            if (!empty($item->payment_date) && strtotime($item->payment_date) > 0) {
                return date_i18n('Y/m/d H:i', strtotime($item->payment_date));
            } return '—';
            case 'payment_type':
                $types = array('cash' => 'نقدی', 'card' => 'کارت به کارت', 'portal' => 'درگاه', 'pos' => 'پوز', 'transfer' => 'انتقال به حساب', 'other' => 'سایر');
                return isset($types[$item->payment_type]) ? $types[$item->payment_type] : '—';
            default:
                return '—';
        }
    }

    public function extra_tablenav( $which ) {
        if ( $which === 'top' ) {
            $selected_block = intval($_GET['block_filter'] ?? 0);
            $selected_unit = intval($_GET['unit_filter'] ?? 0);
            
            $blocks = get_posts( array( 'post_type' => 'bm_block', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
            $units = get_posts( array( 'post_type' => 'bm_unit', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );

            echo '<div class="alignleft actions">';

            echo '<select name="block_filter" id="block_filter" onchange="this.form.submit()">';
            echo '<option value="0">'.__('نمایش همه بلوک‌ها', 'bfm').'</option>';
            foreach ($blocks as $block) {
                echo sprintf('<option value="%d" %s>%s</option>', $block->ID, selected($selected_block, $block->ID, false), $block->post_title);
            }
            echo '</select>';

            echo '<select name="unit_filter" id="unit_filter">';
            echo '<option value="0">'.__('نمایش همه واحدها', 'bfm').'</option>';
            foreach ($units as $unit) {
                $block_id = get_post_meta( $unit->ID, '_bfm_block_id', true );
                if ($selected_block > 0 && intval($block_id) !== $selected_block) continue;
                
                echo sprintf('<option value="%d" %s>%s (%s)</option>', $unit->ID, selected($selected_unit, $unit->ID, false), $unit->post_title, get_the_title($block_id));
            }
            echo '</select>';

            submit_button( __('فیلتر', 'bfm'), 'secondary', 'filter_action', false );
            echo '</div>';
        }
    }

    public function prepare_items() {
        global $wpdb;
        $payments_table = $wpdb->prefix . 'bm_payments';
        $items_per_page = 20;
        $paged = $this->get_pagenum();
        $offset = ($paged - 1) * $items_per_page;

        $where = array('1=1');

        if (isset($_REQUEST['s']) && !empty($_REQUEST['s'])) {
            $search = $wpdb->esc_like(sanitize_text_field($_REQUEST['s']));
            $where[] = $wpdb->prepare("(payer_name LIKE '%%%s%%' OR description LIKE '%%%s%%')", $search, $search);
        }

        if (isset($_REQUEST['unit_filter']) && intval($_REQUEST['unit_filter']) > 0) {
            $where[] = $wpdb->prepare("unit_id = %d", intval($_REQUEST['unit_filter']));
        }
        elseif (isset($_REQUEST['block_filter']) && intval($_REQUEST['block_filter']) > 0) {
            $unit_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_bfm_block_id' AND meta_value = %d",
                intval($_REQUEST['block_filter'])
            ));
            if (!empty($unit_ids)) {
                $unit_ids_string = implode(',', array_map('intval', $unit_ids));
                $where[] = "unit_id IN ({$unit_ids_string})";
            } else {
                $where[] = "1=0";
            }
        }

        $where_clause = implode(' AND ', $where);

        $total_items = $wpdb->get_var("SELECT COUNT(id) FROM {$payments_table} WHERE {$where_clause}");

        $query = "SELECT * FROM {$payments_table} WHERE {$where_clause} ORDER BY payment_date DESC LIMIT %d OFFSET %d";
        $this->items = $wpdb->get_results( $wpdb->prepare($query, $items_per_page, $offset) );

        $this->set_pagination_args( array( 'total_items' => $total_items, 'per_page' => $items_per_page ) );
        $this->_column_headers = array( $this->get_columns(), array(), array() );
    }

    public function get_all_items() {
        global $wpdb;
        $payments_table = $wpdb->prefix . 'bm_payments';
        $where = array('1=1');

        if (isset($_REQUEST['s']) && !empty($_REQUEST['s'])) {
            $search = $wpdb->esc_like(sanitize_text_field($_REQUEST['s']));
            $where[] = $wpdb->prepare("(payer_name LIKE '%%%s%%' OR description LIKE '%%%s%%')", $search, $search);
        }
        if (isset($_REQUEST['unit_filter']) && intval($_REQUEST['unit_filter']) > 0) {
            $where[] = $wpdb->prepare("unit_id = %d", intval($_REQUEST['unit_filter']));
        } elseif (isset($_REQUEST['block_filter']) && intval($_REQUEST['block_filter']) > 0) {
            $unit_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_bfm_block_id' AND meta_value = %d",
                intval($_REQUEST['block_filter'])
            ));
            if (!empty($unit_ids)) {
                $unit_ids_string = implode(',', array_map('intval', $unit_ids));
                $where[] = "unit_id IN ({$unit_ids_string})";
            } else {
                $where[] = "1=0";
            }
        }
        $where_clause = implode(' AND ', $where);

        $query = "SELECT * FROM {$payments_table} WHERE {$where_clause} ORDER BY payment_date DESC";
        $results = $wpdb->get_results( $query );
        
        $types = array('cash' => 'نقدی', 'card' => 'کارت به کارت', 'portal' => 'درگاه', 'pos' => 'پوز', 'transfer' => 'انتقال به حساب', 'other' => 'سایر');

        $export_data = array();
$export_data = array();
        foreach ($results as $item) {
            $block_id = get_post_meta( $item->unit_id, '_bfm_block_id', true );
            
            // <<<--- ایمن‌سازی تاریخ پرداخت ---<<<
            $payment_date_formatted = '—'; // مقدار پیش‌فرض
            if (!empty($item->payment_date) && strtotime($item->payment_date) > 0) {
                $payment_date_formatted = date_i18n('Y/m/d H:i', strtotime($item->payment_date));
            }

            $export_data[] = array(
                __('نام بلوک', 'bfm') => bfm_get_safe_title($block_id),
                __('نام واحد', 'bfm') => bfm_get_safe_title($item->unit_id),
                __('نام پرداخت کننده', 'bfm') => $item->payer_name,
                __('مبلغ (تومان)', 'bfm') => number_format_i18n($item->amount),
                __('بابت', 'bfm') => $item->payment_for === 'charge' ? 'شارژ' : 'قبض',
                
                // <<<--- استفاده از متغیر ایمن شده
                __('تاریخ پرداخت', 'bfm') => $payment_date_formatted,
                
                __('نوع پرداخت', 'bfm') => $types[$item->payment_type] ?? '—',
                __('حساب/کارت مبدأ', 'bfm') => $item->source_account,
                __('حساب/کارت مقصد', 'bfm') => $item->destination_account,
                __('کد پیگیری', 'bfm') => $item->tracking_code,
                __('توضیحات', 'bfm') => $item->description,
            );
        }
        return $export_data;
    }
    public function search_box( $text, $input_id ) {
        if ( empty( $_REQUEST['s'] ) && ! $this->has_items() ) return;

        $input_id = $input_id . '-search-input';

        echo '<p class="search-box">';
        printf( '<label class="screen-reader-text" for="%s">%s:</label>', $input_id, $text );
        printf( '<input type="search" id="%s" name="s" value="%s" />', $input_id, esc_attr( $_REQUEST['s'] ?? '' ) );
        submit_button( $text, 'button', '', false, array( 'id' => 'search-submit' ) );
        echo '</p>';
    }
}
/**
 * جدول وضعیت پرداخت قبض برای هر واحد
 */

/**
 * جدول وضعیت پرداخت قبض برای هر واحد
 */
class BFM_Bill_Unit_Status_Table extends WP_List_Table {

    private $all_records; 
    public $bill_id; // نیاز به public برای جلوگیری از خطای Deprecated

    public function __construct($bill_id, $records) {
        parent::__construct( array('singular' => 'رکورد قبض', 'plural' => 'رکوردهای قبض', 'ajax' => false) );
        $this->all_records = $records;
        $this->bill_id = $bill_id;
    }

    public function get_columns() {
        return array(
            'unit_name'        => __( 'شماره واحد', 'bfm' ),
            'block_name'       => __( 'نام بلوک', 'bfm' ),
            'owner_tenant'     => __( 'مالک/مستأجر', 'bfm' ),
            'unit_share'       => __( 'سهم واحد', 'bfm' ),
            'actions'          => __( 'عملیات', 'bfm' ),
        );
    }
    
    public function prepare_items() {
        $items_per_page = 20;
        $paged = $this->get_pagenum();
        
        $total_items = count($this->all_records);
        $offset = ($paged - 1) * $items_per_page;
        
        $this->items = array_slice($this->all_records, $offset, $items_per_page);
        
        $this->set_pagination_args( array(
            'total_items' => $total_items, 
            'per_page' => $items_per_page,
        ) );
        $this->_column_headers = array( $this->get_columns(), array(), array() );
    }
    
    public function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'unit_name':
                return bfm_get_safe_title($item->unit_id);
            case 'block_name':
                return bfm_get_safe_title($item->block_id);
            case 'unit_share':
                return number_format_i18n($item->unit_share) . ' ' . __( 'تومان', 'bfm' );
            case 'owner_tenant':
                $owner_id = get_post_meta($item->unit_id, '_bfm_unit_owner_id', true) ?? '';
                $tenant_id = get_post_meta($item->unit_id, '_bfm_unit_tenant_id', true) ?? '';
                $text = '';
                if ($owner_id) $text .= 'مالک: ' . bfm_get_safe_title($owner_id);
                if ($tenant_id) $text .= ($owner_id ? '<br>' : '') . 'مستأجر: ' . bfm_get_safe_title($tenant_id);
                return $text ?: '—';
            case 'actions':
                if (!$item->is_paid) {
                     return sprintf('<a href="%s" class="button button-primary button-small">%s</a>', 
                        add_query_arg(array('page' => 'bfm-add-payment', 'unit_id' => $item->unit_id, 'payment_for' => 'bill', 'bill_id' => $this->bill_id), admin_url('admin.php')),
                        __('ثبت پرداخت', 'bfm')
                     );
                } else {
                     return '—';
                }
            default:
                return '—';
        }
    }
}
 
    class BFM_Expenses_List_Table extends WP_List_Table {

    public function __construct() {
        parent::__construct( array( 'singular' => 'هزینه', 'plural' => 'هزینه‌ها', 'ajax' => false ) );
    }

    public function get_columns() {
        return array(
            'cb'                => '<input type="checkbox" />',
            'title'             => __( 'عنوان هزینه', 'bfm' ),
            'amount'            => __( 'مبلغ', 'bfm' ),
            'expense_date'      => __( 'تاریخ وقوع', 'bfm' ),
            'fiscal_year'       => __( 'سال مالی', 'bfm' ),
            'is_settled'        => __( 'وضعیت تسویه', 'bfm' ),
            'executor_name'     => __( 'مجری', 'bfm' ),
            'actions'           => __( 'عملیات', 'bfm' ), // برای نمایش رسید
        );
    }
    
    public function column_title( $item ) {
        // لینک حذف: استفاده از admin-post.php برای حذف ایمن
        $delete_url = wp_nonce_url(
            admin_url('admin-post.php?action=bfm_delete_expense&expense_id=' . $item->id),
            'bfm_delete_expense_' . $item->id
        );

        $actions = array(
            // 'edit'   => sprintf( '<a href="%s">%s</a>', add_query_arg(array('page' => 'bfm-add-expense', 'action' => 'edit', 'expense_id' => $item->id), admin_url('admin.php')), __('ویرایش', 'bfm') ),
            'delete' => sprintf( 
                '<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>', 
                $delete_url, 
                __('آیا مطمئن هستید که می‌خواهید این هزینه را حذف کنید؟', 'bfm'), 
                __( 'حذف', 'bfm' )
            )
        );
        return sprintf( '<strong>%s</strong>%s', esc_html($item->title), $this->row_actions( $actions ) );
    }

// این نسخه از column_default را جایگزین کنید

    public function column_default( $item, $column_name ) {
        switch ($column_name) {
            case 'amount': return number_format_i18n(intval($item->amount)) . ' ' . __('تومان', 'bfm');
        case 'expense_date':
            if (!empty($item->expense_date) && strtotime($item->expense_date) > 0) {
                return date_i18n('Y/m/d', strtotime($item->expense_date));
            }
            return '—';
            case 'fiscal_year': return bfm_get_safe_title($item->fiscal_year_id);
            case 'is_settled': $color = $item->is_settled ? 'green' : 'red'; return sprintf('<span style="color: %s;">%s</span>', $color, $item->is_settled ? 'تسویه شده' : 'تسویه نشده');
            case 'executor_name': return esc_html($item->executor_name ?: '—');
            case 'actions': if ($item->receipt_image_url) return sprintf('<a href="%s" target="_blank" class="button button-small">%s</a>', esc_url($item->receipt_image_url), __('مشاهده رسید', 'bfm')); return '—';
            default: return '—';
        }
    }

    public function get_sortable_columns() {
        return array(
            'amount' => array('amount', false),
            'expense_date' => array('expense_date', true),
        );
    }
    
    public function extra_tablenav( $which ) {
        if ( $which === 'top' ) {
            $selected_year = intval($_GET['fiscal_year_filter'] ?? 0);
            $fiscal_years = get_posts( array( 'post_type' => 'bm_fiscal_year', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'DESC' ) );
            
            echo '<div class="alignleft actions">';
            echo '<select name="fiscal_year_filter" id="fiscal_year_filter" onchange="this.form.submit()">';
            echo '<option value="0">'.__('نمایش همه سال‌های مالی', 'bfm').'</option>';
            
            foreach ($fiscal_years as $year) {
                echo sprintf('<option value="%d" %s>%s</option>', $year->ID, selected($selected_year, $year->ID, false), $year->post_title);
            }
            echo '</select>';
            submit_button( __('اعمال فیلتر', 'bfm'), 'secondary', 'filter_action', false ); 
            echo '</div>';
        }
    }

    public function prepare_items() {
        global $wpdb;
        $expenses_table = $wpdb->prefix . 'bm_expenses';
        $items_per_page = 20; // ** طبق درخواست شما: ۲ مورد در هر صفحه **
        $paged = $this->get_pagenum();
        $offset = ($paged - 1) * $items_per_page;
        
        $orderby = sanitize_key($_GET['orderby'] ?? 'expense_date');
        $order = sanitize_key($_GET['order'] ?? 'DESC');
        
        $where = array('1=1');

        if (isset($_REQUEST['s']) && !empty($_REQUEST['s'])) {
            $search = $wpdb->esc_like(sanitize_text_field($_REQUEST['s']));
            // جستجو در عنوان، توضیحات، مجری و هزینه کننده
            $where[] = $wpdb->prepare("(title LIKE '%%%s%%' OR description LIKE '%%%s%%' OR executor_name LIKE '%%%s%%' OR payer_name LIKE '%%%s%%')", $search, $search, $search, $search);
        }
        
        // فیلتر سال مالی
        if (isset($_REQUEST['fiscal_year_filter']) && intval($_REQUEST['fiscal_year_filter']) > 0) {
            $where[] = $wpdb->prepare("fiscal_year_id = %d", intval($_REQUEST['fiscal_year_filter']));
        }

        $where_clause = implode(' AND ', $where);

        $total_items = $wpdb->get_var("SELECT COUNT(id) FROM {$expenses_table} WHERE {$where_clause}");

        // ساخت کوئری
        $query = "SELECT * FROM {$expenses_table} WHERE {$where_clause} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
        $this->items = $wpdb->get_results( $wpdb->prepare($query, $items_per_page, $offset) );

        $this->set_pagination_args( array( 'total_items' => $total_items, 'per_page' => $items_per_page ) );
        $this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
    }
    
// این نسخه از get_all_items را جایگزین کنید

    public function get_all_items() {
        global $wpdb;
        $expenses_table = $wpdb->prefix . 'bm_expenses';
        $where = ['1=1'];
        if (!empty($_REQUEST['s'])) $where[] = $wpdb->prepare("(title LIKE '%%%s%%' OR description LIKE '%%%s%%')", $wpdb->esc_like(sanitize_text_field($_REQUEST['s'])), $wpdb->esc_like(sanitize_text_field($_REQUEST['s'])));
        if (!empty($_REQUEST['fiscal_year_filter'])) $where[] = $wpdb->prepare("fiscal_year_id = %d", intval($_REQUEST['fiscal_year_filter']));
        $results = $wpdb->get_results("SELECT * FROM {$expenses_table} WHERE " . implode(' AND ', $where) . " ORDER BY expense_date DESC");
        $export_data = [];
        $settlement_types = ['cash' => 'نقدی', 'card' => 'کارت به کارت', 'transfer' => 'واریز به حساب', 'pos' => 'کارتخوان', 'other' => 'سایر'];
foreach ($results as $item) {
    $export_data[] = [
                __('عنوان هزینه', 'bfm') => $item->title,
                __('مبلغ (تومان)', 'bfm') => number_format_i18n($item->amount),
                __('تاریخ وقوع', 'bfm') => !empty($item->expense_date) ? date_i18n('Y/m/d', strtotime($item->expense_date)) : '—',
                __('سال مالی', 'bfm') => bfm_get_safe_title($item->fiscal_year_id),
                __('وضعیت تسویه', 'bfm') => $item->is_settled ? 'تسویه شده' : 'تسویه نشده',
                __('تاریخ تسویه', 'bfm') => !empty($item->settlement_date) ? date_i18n('Y/m/d', strtotime($item->settlement_date)) : '—',
                __('نوع تسویه', 'bfm') => $item->settlement_type ? ($settlement_types[$item->settlement_type] ?? 'سایر') : '—',
                __('مجری', 'bfm') => $item->executor_name,
                __('هزینه کننده', 'bfm') => $item->payer_name,
                __('مبدأ پرداخت (مجتمع)', 'bfm') => $item->source_account,
                __('مقصد پرداخت (فروشنده)', 'bfm') => $item->destination_account,
                __('توضیحات', 'bfm') => $item->description,
            ];
        }
        return $export_data;
    }
}
