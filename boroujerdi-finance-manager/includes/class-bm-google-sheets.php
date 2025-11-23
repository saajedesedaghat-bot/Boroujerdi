<?php
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;

/**
 * مدیریت اتصال و ارسال داده به Google Sheets API
 * (فرض بر این است که Google Client Library از طریق Composer در vendor/autoload.php بارگذاری می‌شود)
 */
class BFM_Google_Sheets {
    
    private $client;
    private $service;
    private $spreadsheet_id;

    public function __construct() {
        $settings = get_option('bfm_complex_settings', []);
        $key_path = $settings['google_key_json_path'] ?? '';
        $this->spreadsheet_id = $settings['google_sheet_id'] ?? '';
        
        // اگر کلید API یا Sheet ID تعریف نشده است، ادامه ندهید
        if (empty($key_path) || !file_exists($key_path) || empty($this->spreadsheet_id)) {
            return;
        }

        try {
            $this->client = new Client();
            $this->client->setApplicationName('Boroujerdi Finance Manager');
            $this->client->setScopes([Sheets::SPREADSHEETS]); // دسترسی فقط به Sheets
            $this->client->setAuthConfig($key_path); // استفاده از Service Account Key
            
            $this->service = new Sheets($this->client);
            
        } catch (\Exception $e) {
            // ثبت خطا در لاگ وردپرس
            if (function_exists('bfm_log_error')) {
                 bfm_log_error('Google Sheets API Error', $e->getMessage());
            } else {
                 error_log("Google Sheets API Error: " . $e->getMessage());
            }
            $this->client = null;
        }
    }

    /**
     * بررسی می‌کند که آیا سرویس Google Sheets به درستی مقداردهی شده است یا خیر
     * @return bool
     */
    public function is_ready() {
        return $this->client !== null;
    }

    /**
     * ارسال داده‌های گزارش به یک شیت خاص در Google Sheets
     * @param array $data آرایه داده‌ها (شامل سرستون و سطرها)
     * @param string $sheet_name نام شیت (Tab) مقصد
     * @return array نتیجه عملیات
     */
    public function export_data(array $data, string $sheet_name): array {
        if (!$this->is_ready()) {
            return ['success' => false, 'message' => __('Google Sheets API آماده نیست (کلید یا شناسه شیت نامعتبر).', 'bfm')];
        }

        if (empty($data)) {
            return ['success' => false, 'message' => __('آرایه داده‌ها برای ارسال خالی است.', 'bfm')];
        }
        
        // ** چک و تبدیل نهایی داده‌ها به رشته‌های ایمن (برای جلوگیری از خطای API) **
        $rows_to_send = [];
        try {
            $header = array_keys($data[0]);
            $rows_to_send[] = $header;
            
            foreach ($data as $item) {
                // تبدیل همه مقادیر به رشته ایمن و حذف تگ‌های HTML
                $safe_row = array_map(function($value) {
                    $str_value = is_scalar($value) ? (string)$value : print_r($value, true);
                    return strip_tags($str_value);
                }, array_values($item));
                $rows_to_send[] = $safe_row;
            }

            $range = "'" . str_replace("'", "''", $sheet_name) . "'!A1"; 
            
            $body = new ValueRange([
                'values' => $rows_to_send
            ]);
            $params = [
                'valueInputOption' => 'USER_ENTERED'
            ];

            // ارسال داده‌ها (بازنویسی کامل شیت)
            $result = $this->service->spreadsheets_values->update(
                $this->spreadsheet_id,
                $range,
                $body,
                $params
            );

            if ($result->getUpdatedCells() > 0) {
                return ['success' => true, 'message' => sprintf(__('با موفقیت %s سلول در گوگل شیت به‌روزرسانی شد.', 'bfm'), $result->getUpdatedCells())];
            }
            
            return ['success' => false, 'message' => __('ارسال داده به گوگل شیت موفق نبود.', 'bfm')];

        } catch (\Exception $e) {
            // ثبت خطا و بازگرداندن پیام خطا به کاربر
            if (function_exists('bfm_log_error')) {
                 bfm_log_error('Google Sheets Export Error', $e->getMessage());
            }
            return ['success' => false, 'message' => "خطای API گوگل: " . $e->getMessage()];
        }
    }
}