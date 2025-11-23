<?php
/**
 * صفحه افزودن واحد جدید در افزونه مدیریت مالی مجتمع
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class BFM_Add_Unit_Page {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_add_unit_page' ) );
        add_action( 'admin_post_bfm_save_unit', array( $this, 'handle_form_submit' ) );
    }

    /**
     * افزودن صفحه به منوی مدیریت
     */
    public function register_add_unit_page() {
        add_submenu_page(
            'bfm-dashboard',                 // زیرمنو برای داشبورد اصلی افزونه
            __( 'افزودن واحد', 'bfm' ),     // عنوان صفحه
            __( 'افزودن واحد', 'bfm' ),     // عنوان منو
            'manage_options',                // سطح دسترسی
            'bfm-add-unit',                  // slug صفحه
            array( $this, 'render_add_unit_page' ) // تابع رندر صفحه
        );
    }

    /**
     * نمایش فرم افزودن واحد
     */
    public function render_add_unit_page() {
        ?>
        <div class="wrap">
            <h1><?php _e( 'افزودن واحد جدید', 'bfm' ); ?></h1>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="bfm_save_unit">
                <?php wp_nonce_field( 'bfm_save_unit_nonce', 'bfm_save_unit_nonce_field' ); ?>

                <table class="form-table">
                    <tr>
                        <th><label for="unit_number"><?php _e( 'شماره واحد', 'bfm' ); ?></label></th>
                        <td><input type="text" id="unit_number" name="unit_number" required></td>
                    </tr>

                    <tr>
                        <th><label for="block_id"><?php _e( 'بلوک مربوطه', 'bfm' ); ?></label></th>
                        <td>
                            <select name="block_id" id="block_id">
                                <option value=""><?php _e( 'انتخاب کنید...', 'bfm' ); ?></option>
                                <?php
                                $blocks = get_posts( array(
                                    'post_type' => 'bm_block',
                                    'numberposts' => -1,
                                ) );
                                foreach ( $blocks as $block ) {
                                    echo '<option value="' . esc_attr( $block->ID ) . '">' . esc_html( get_post_meta( $block->ID, '_bm_block_name', true ) ?: 'بدون نام' ) . '</option>';
                                }
                                ?>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th><label for="floor_number"><?php _e( 'طبقه', 'bfm' ); ?></label></th>
                        <td><input type="number" id="floor_number" name="floor_number" min="0"></td>
                    </tr>

                    <tr>
                        <th><label for="owner_name"><?php _e( 'نام مالک', 'bfm' ); ?></label></th>
                        <td><input type="text" id="owner_name" name="owner_name"></td>
                    </tr>
                </table>

                <?php submit_button( __( 'ذخیره واحد', 'bfm' ) ); ?>
            </form>
        </div>
        <?php
    }

    /**
     * ذخیره اطلاعات فرم
     */
    public function handle_form_submit() {
        if ( ! isset( $_POST['bfm_save_unit_nonce_field'] ) ||
             ! wp_verify_nonce( $_POST['bfm_save_unit_nonce_field'], 'bfm_save_unit_nonce' ) ) {
            wp_die( __( 'درخواست نامعتبر است.', 'bfm' ) );
        }

        $unit_number = sanitize_text_field( $_POST['unit_number'] ?? '' );
        $block_id = intval( $_POST['block_id'] ?? 0 );
        $floor_number = intval( $_POST['floor_number'] ?? 0 );
        $owner_name = sanitize_text_field( $_POST['owner_name'] ?? '' );

        // ایجاد پست جدید از نوع "bm_unit"
        $unit_id = wp_insert_post( array(
            'post_type' => 'bm_unit',
            'post_status' => 'publish',
            'post_title' => 'واحد ' . $unit_number,
        ) );

        if ( $unit_id ) {
            update_post_meta( $unit_id, '_bm_unit_number', $unit_number );
            update_post_meta( $unit_id, '_bm_unit_block', $block_id );
            update_post_meta( $unit_id, '_bm_unit_floor', $floor_number );
            update_post_meta( $unit_id, '_bm_unit_owner', $owner_name );
        }

        wp_redirect( admin_url( 'admin.php?page=bfm-units&message=success' ) );
        exit;
    }
}
new BFM_Add_Unit_Page();
