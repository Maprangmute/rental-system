<?php

namespace App\Support;

use BackedEnum;

class ThaiLabel
{
    /**
     * @param  BackedEnum|string|null  $value
     */
    public static function enum($value): string
    {
        $key = $value instanceof BackedEnum ? $value->value : $value;

        if ($key === null || $key === '') {
            return '-';
        }

        return [
            'VACANT' => 'ว่าง',
            'OCCUPIED' => 'มีผู้เช่า',
            'CLEANING' => 'รอทำความสะอาด',
            'MAINTENANCE' => 'ซ่อมบำรุง',
            'INACTIVE' => 'ไม่ใช้งาน',
            'DRAFT' => 'ร่าง',
            'RESERVED' => 'จองแล้ว',
            'ACTIVE' => 'ใช้งาน',
            'EXPIRING' => 'ใกล้หมดสัญญา',
            'MOVE_OUT_PENDING' => 'รอย้ายออก',
            'COMPLETED' => 'เสร็จสิ้น',
            'CANCELLED' => 'ยกเลิก',
            'OPEN' => 'เปิดงาน',
            'IN_PROGRESS' => 'กำลังดำเนินการ',
            'METER_ENTRY' => 'กำลังจดมิเตอร์',
            'REVIEW' => 'รอตรวจ',
            'CONFIRMED' => 'ยืนยันแล้ว',
            'CLOSED' => 'ปิดแล้ว',
            'NEEDS_REVIEW' => 'ต้องตรวจสอบ',
            'READY' => 'พร้อมออกบิล',
            'ISSUED' => 'ออกแล้ว',
            'PARTIALLY_PAID' => 'ชำระบางส่วน',
            'PAID' => 'ชำระแล้ว',
            'OVERDUE' => 'เกินกำหนด',
            'VOID' => 'ยกเลิกเอกสาร',
            'PENDING' => 'รอดำเนินการ',
            'PARTIAL' => 'บางส่วน',
            'HELD' => 'ถือไว้',
            'REFUNDED' => 'คืนแล้ว',
            'RECEIVED' => 'รับเงินแล้ว',
            'DEDUCTION' => 'หักเงินประกัน',
            'REFUND' => 'คืนเงิน',
            'ADJUSTMENT' => 'ปรับยอด',
            'ELECTRICITY' => 'ไฟฟ้า',
            'WATER' => 'น้ำ',
            'MONTHLY' => 'รายเดือน',
            'DAILY' => 'รายวัน',
            'FIXED_PACKAGE' => 'เหมารวมค่าน้ำไฟ',
            'DAILY_PLUS_UTILITIES' => 'คิดค่าน้ำไฟตามมิเตอร์',
            'FIXED_30' => 'หาร 30 วัน',
            'CALENDAR_DAYS' => 'ตามวันจริงของเดือน',
            'NO_PRORATE' => 'ไม่คิดเฉลี่ย',
            'SPOUSE' => 'คู่สมรส',
            'CHILD' => 'บุตร',
            'PARENT' => 'พ่อแม่',
            'RELATIVE' => 'ญาติ',
            'FRIEND' => 'เพื่อน',
            'COWORKER' => 'เพื่อนร่วมงาน',
            'OTHER' => 'อื่น ๆ',
            'CASH' => 'เงินสด',
            'BANK_TRANSFER' => 'โอนธนาคาร',
            'PROMPTPAY' => 'PromptPay',
            'VERIFIED' => 'ตรวจสอบแล้ว',
            'MANUAL_VERIFIED' => 'ตรวจสอบด้วยตนเองแล้ว',
            'VERIFYING' => 'กำลังตรวจสอบ',
            'AMOUNT_MISMATCH' => 'ยอดไม่ตรง',
            'DUPLICATE' => 'สลิปซ้ำ',
            'WRONG_RECEIVER' => 'ผู้รับไม่ถูกต้อง',
            'REJECTED' => 'ปฏิเสธ',
            'ERROR' => 'ผิดพลาด',
            'REVERSED' => 'กลับรายการ',
            'FULFILLED' => 'ทำตามนัดแล้ว',
            'BROKEN' => 'ผิดนัด',
            'WAIVED' => 'ยกเว้น',
            'SENT' => 'ส่งแล้ว',
            'FAILED' => 'ส่งไม่สำเร็จ',
            'SKIPPED_CONFIG' => 'ข้ามเพราะยังไม่ได้ตั้งค่า',
            'LINE' => 'LINE',
            'SYSTEM' => 'ระบบ',
        ][$key] ?? str_replace('_', ' ', (string) $key);
    }
}
