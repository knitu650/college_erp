<?php

// Global helper functions for College ERP System

if (!function_exists('generateStudentId')) {
    function generateStudentId($courseCode = 'GEN', $year = null)
    {
        $year = $year ?: date('Y');
        $yearSuffix = substr($year, -2);
        
        // Get next sequence number
        $db = \Core\Classes\Database::getInstance();
        $lastStudent = $db->selectOne(
            "SELECT student_id FROM students WHERE student_id LIKE :pattern ORDER BY id DESC LIMIT 1",
            [':pattern' => $courseCode . $yearSuffix . '%']
        );
        
        $sequence = 1;
        if ($lastStudent) {
            $lastSequence = (int) substr($lastStudent['student_id'], -4);
            $sequence = $lastSequence + 1;
        }
        
        return $courseCode . $yearSuffix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('generateEmployeeId')) {
    function generateEmployeeId($department = 'GEN', $type = 'EMP')
    {
        $year = date('Y');
        $yearSuffix = substr($year, -2);
        
        // Get next sequence number
        $db = \Core\Classes\Database::getInstance();
        $lastEmployee = $db->selectOne(
            "SELECT employee_id FROM faculty WHERE employee_id LIKE :pattern ORDER BY id DESC LIMIT 1",
            [':pattern' => $type . $department . $yearSuffix . '%']
        );
        
        $sequence = 1;
        if ($lastEmployee) {
            $lastSequence = (int) substr($lastEmployee['employee_id'], -3);
            $sequence = $lastSequence + 1;
        }
        
        return $type . $department . $yearSuffix . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('calculateAge')) {
    function calculateAge($birthDate)
    {
        $birth = new DateTime($birthDate);
        $today = new DateTime();
        return $birth->diff($today)->y;
    }
}

if (!function_exists('calculateAttendancePercentage')) {
    function calculateAttendancePercentage($present, $total)
    {
        if ($total == 0) return 0;
        return round(($present / $total) * 100, 2);
    }
}

if (!function_exists('calculateGPA')) {
    function calculateGPA($marks, $credits)
    {
        $totalPoints = 0;
        $totalCredits = 0;
        
        foreach ($marks as $index => $mark) {
            $credit = $credits[$index] ?? 1;
            $gradePoint = getGradePoint($mark);
            
            $totalPoints += $gradePoint * $credit;
            $totalCredits += $credit;
        }
        
        return $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;
    }
}

if (!function_exists('getGradePoint')) {
    function getGradePoint($marks)
    {
        if ($marks >= 90) return 10;
        if ($marks >= 80) return 9;
        if ($marks >= 70) return 8;
        if ($marks >= 60) return 7;
        if ($marks >= 50) return 6;
        if ($marks >= 40) return 5;
        return 0;
    }
}

if (!function_exists('getGradeLetter')) {
    function getGradeLetter($marks)
    {
        if ($marks >= 90) return 'A+';
        if ($marks >= 80) return 'A';
        if ($marks >= 70) return 'B+';
        if ($marks >= 60) return 'B';
        if ($marks >= 50) return 'C+';
        if ($marks >= 40) return 'C';
        return 'F';
    }
}

if (!function_exists('getCurrentAcademicYear')) {
    function getCurrentAcademicYear()
    {
        $cache = \Core\Classes\Cache::getInstance();
        
        return $cache->remember(CACHE_ACADEMIC_YEAR, function() {
            $db = \Core\Classes\Database::getInstance();
            $result = $db->selectOne(
                "SELECT * FROM academic_years WHERE status = 'active' LIMIT 1"
            );
            
            if ($result) {
                return $result;
            }
            
            // Default academic year
            $currentMonth = date('n');
            $currentYear = date('Y');
            
            if ($currentMonth >= ACADEMIC_YEAR_START_MONTH) {
                return [
                    'year' => $currentYear . '-' . ($currentYear + 1),
                    'start_date' => $currentYear . '-07-01',
                    'end_date' => ($currentYear + 1) . '-06-30',
                ];
            } else {
                return [
                    'year' => ($currentYear - 1) . '-' . $currentYear,
                    'start_date' => ($currentYear - 1) . '-07-01',
                    'end_date' => $currentYear . '-06-30',
                ];
            }
        }, CACHE_TTL_EXTENDED);
    }
}

if (!function_exists('getCurrentSemester')) {
    function getCurrentSemester()
    {
        $cache = \Core\Classes\Cache::getInstance();
        
        return $cache->remember(CACHE_SEMESTER, function() {
            $db = \Core\Classes\Database::getInstance();
            $result = $db->selectOne(
                "SELECT * FROM semesters WHERE status = 'active' LIMIT 1"
            );
            
            if ($result) {
                return $result;
            }
            
            // Default semester based on current month
            $currentMonth = date('n');
            
            if (in_array($currentMonth, SEMESTER_1_MONTHS)) {
                return [
                    'semester' => 1,
                    'name' => 'Semester 1',
                    'start_date' => date('Y') . '-07-01',
                    'end_date' => date('Y') . '-12-31',
                ];
            } else {
                return [
                    'semester' => 2,
                    'name' => 'Semester 2',
                    'start_date' => date('Y') . '-01-01',
                    'end_date' => date('Y') . '-06-30',
                ];
            }
        }, CACHE_TTL_EXTENDED);
    }
}

if (!function_exists('formatFileSize')) {
    function formatFileSize($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
}

if (!function_exists('isWorkingDay')) {
    function isWorkingDay($date = null)
    {
        $date = $date ?: date('Y-m-d');
        $dayOfWeek = date('N', strtotime($date));
        
        // Monday = 1, Sunday = 7
        return $dayOfWeek >= 1 && $dayOfWeek <= 6; // Monday to Saturday
    }
}

if (!function_exists('getWorkingDaysBetween')) {
    function getWorkingDaysBetween($startDate, $endDate)
    {
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $workingDays = 0;
        
        while ($start <= $end) {
            if (isWorkingDay($start->format('Y-m-d'))) {
                $workingDays++;
            }
            $start->add(new DateInterval('P1D'));
        }
        
        return $workingDays;
    }
}

if (!function_exists('generateOTP')) {
    function generateOTP($length = 6)
    {
        return str_pad(mt_rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('sendOTP')) {
    function sendOTP($mobile, $otp, $template = 'otp_verification')
    {
        $sms = new \Core\Classes\SMS();
        $message = str_replace('{otp}', $otp, config("sms.templates.$template"));
        
        return $sms->send($mobile, $message);
    }
}

if (!function_exists('verifyOTP')) {
    function verifyOTP($mobile, $otp)
    {
        $cache = \Core\Classes\Cache::getInstance();
        $key = 'otp_' . hash('sha256', $mobile);
        $storedOTP = $cache->get($key);
        
        if ($storedOTP && $storedOTP === $otp) {
            $cache->forget($key);
            return true;
        }
        
        return false;
    }
}

if (!function_exists('storeOTP')) {
    function storeOTP($mobile, $otp, $ttl = 300)
    {
        $cache = \Core\Classes\Cache::getInstance();
        $key = 'otp_' . hash('sha256', $mobile);
        
        return $cache->put($key, $otp, $ttl);
    }
}

if (!function_exists('generateReceiptNumber')) {
    function generateReceiptNumber($prefix = 'REC')
    {
        $year = date('Y');
        $month = date('m');
        
        $db = \Core\Classes\Database::getInstance();
        $lastReceipt = $db->selectOne(
            "SELECT receipt_number FROM payments WHERE receipt_number LIKE :pattern ORDER BY id DESC LIMIT 1",
            [':pattern' => $prefix . $year . $month . '%']
        );
        
        $sequence = 1;
        if ($lastReceipt) {
            $lastSequence = (int) substr($lastReceipt['receipt_number'], -4);
            $sequence = $lastSequence + 1;
        }
        
        return $prefix . $year . $month . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('calculateLateFee')) {
    function calculateLateFee($amount, $dueDate, $paymentDate = null)
    {
        $paymentDate = $paymentDate ?: date('Y-m-d');
        $dueDateTime = new DateTime($dueDate);
        $paymentDateTime = new DateTime($paymentDate);
        
        if ($paymentDateTime <= $dueDateTime) {
            return 0;
        }
        
        $daysLate = $dueDateTime->diff($paymentDateTime)->days;
        $graceDays = config('payment.fees.late_fee_grace_days', 7);
        
        if ($daysLate <= $graceDays) {
            return 0;
        }
        
        $latePercentage = config('payment.fees.late_fee_percentage', 2);
        return ($amount * $latePercentage) / 100;
    }
}

if (!function_exists('getNextWorkingDay')) {
    function getNextWorkingDay($date = null, $days = 1)
    {
        $date = $date ? new DateTime($date) : new DateTime();
        
        while ($days > 0) {
            $date->add(new DateInterval('P1D'));
            if (isWorkingDay($date->format('Y-m-d'))) {
                $days--;
            }
        }
        
        return $date->format('Y-m-d');
    }
}

if (!function_exists('formatIndianCurrency')) {
    function formatIndianCurrency($amount)
    {
        $amount = (float) $amount;
        return '₹' . number_format($amount, 2);
    }
}

if (!function_exists('convertToWords')) {
    function convertToWords($number)
    {
        $ones = [
            0 => 'zero', 1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four',
            5 => 'five', 6 => 'six', 7 => 'seven', 8 => 'eight', 9 => 'nine',
            10 => 'ten', 11 => 'eleven', 12 => 'twelve', 13 => 'thirteen',
            14 => 'fourteen', 15 => 'fifteen', 16 => 'sixteen', 17 => 'seventeen',
            18 => 'eighteen', 19 => 'nineteen'
        ];
        
        $tens = [
            20 => 'twenty', 30 => 'thirty', 40 => 'forty', 50 => 'fifty',
            60 => 'sixty', 70 => 'seventy', 80 => 'eighty', 90 => 'ninety'
        ];
        
        if ($number < 20) {
            return $ones[$number];
        } elseif ($number < 100) {
            return $tens[floor($number / 10) * 10] . ($number % 10 ? ' ' . $ones[$number % 10] : '');
        } elseif ($number < 1000) {
            return $ones[floor($number / 100)] . ' hundred' . ($number % 100 ? ' ' . convertToWords($number % 100) : '');
        } elseif ($number < 100000) {
            return convertToWords(floor($number / 1000)) . ' thousand' . ($number % 1000 ? ' ' . convertToWords($number % 1000) : '');
        } elseif ($number < 10000000) {
            return convertToWords(floor($number / 100000)) . ' lakh' . ($number % 100000 ? ' ' . convertToWords($number % 100000) : '');
        } else {
            return convertToWords(floor($number / 10000000)) . ' crore' . ($number % 10000000 ? ' ' . convertToWords($number % 10000000) : '');
        }
    }
}

if (!function_exists('getAcademicYearFromDate')) {
    function getAcademicYearFromDate($date)
    {
        $year = date('Y', strtotime($date));
        $month = date('n', strtotime($date));
        
        if ($month >= ACADEMIC_YEAR_START_MONTH) {
            return $year . '-' . ($year + 1);
        } else {
            return ($year - 1) . '-' . $year;
        }
    }
}

if (!function_exists('getSemesterFromDate')) {
    function getSemesterFromDate($date)
    {
        $month = date('n', strtotime($date));
        
        if (in_array($month, SEMESTER_1_MONTHS)) {
            return 1;
        } else {
            return 2;
        }
    }
}

if (!function_exists('isValidEmail')) {
    function isValidEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}

if (!function_exists('isValidPhone')) {
    function isValidPhone($phone)
    {
        return preg_match(REGEX_PHONE, $phone);
    }
}

if (!function_exists('formatPhone')) {
    function formatPhone($phone, $countryCode = '+91')
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (strlen($phone) === 10) {
            return $countryCode . $phone;
        }
        
        return $phone;
    }
}

if (!function_exists('maskSensitiveData')) {
    function maskSensitiveData($data, $visibleChars = 4)
    {
        $length = strlen($data);
        
        if ($length <= $visibleChars) {
            return str_repeat('*', $length);
        }
        
        $visible = substr($data, 0, $visibleChars);
        $masked = str_repeat('*', $length - $visibleChars);
        
        return $visible . $masked;
    }
}

if (!function_exists('generateQRCode')) {
    function generateQRCode($data, $size = 200)
    {
        // Simple QR code generation (you might want to use a library like endroid/qr-code)
        $url = "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data=" . urlencode($data);
        return $url;
    }
}

if (!function_exists('validateAadhaar')) {
    function validateAadhaar($aadhaar)
    {
        $aadhaar = preg_replace('/[^0-9]/', '', $aadhaar);
        
        if (strlen($aadhaar) !== 12) {
            return false;
        }
        
        // Luhn algorithm for Aadhaar validation
        $sum = 0;
        for ($i = 0; $i < 11; $i++) {
            $digit = (int) $aadhaar[$i];
            if ($i % 2 === 0) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit = $digit % 10 + 1;
                }
            }
            $sum += $digit;
        }
        
        $checkDigit = (10 - ($sum % 10)) % 10;
        return $checkDigit === (int) $aadhaar[11];
    }
}

if (!function_exists('validatePAN')) {
    function validatePAN($pan)
    {
        $pattern = '/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/';
        return preg_match($pattern, strtoupper($pan));
    }
}

if (!function_exists('getFinancialYear')) {
    function getFinancialYear($date = null)
    {
        $date = $date ?: date('Y-m-d');
        $year = date('Y', strtotime($date));
        $month = date('n', strtotime($date));
        
        if ($month >= 4) {
            return $year . '-' . ($year + 1);
        } else {
            return ($year - 1) . '-' . $year;
        }
    }
}

if (!function_exists('getQuarterFromDate')) {
    function getQuarterFromDate($date = null)
    {
        $month = date('n', strtotime($date ?: date('Y-m-d')));
        
        if ($month >= 4 && $month <= 6) return 'Q1';
        if ($month >= 7 && $month <= 9) return 'Q2';
        if ($month >= 10 && $month <= 12) return 'Q3';
        return 'Q4';
    }
}

if (!function_exists('generateBarcode')) {
    function generateBarcode($data, $type = 'CODE128')
    {
        // Simple barcode generation URL (you might want to use a library)
        return "https://bwipjs-api.metafloor.com/?bcid=" . strtolower($type) . "&text=" . urlencode($data);
    }
}

if (!function_exists('getColorFromString')) {
    function getColorFromString($string)
    {
        $hash = md5($string);
        $colors = [
            '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7',
            '#DDA0DD', '#98D8C8', '#F7DC6F', '#BB8FCE', '#85C1E9'
        ];
        
        $index = hexdec(substr($hash, 0, 2)) % count($colors);
        return $colors[$index];
    }
}

if (!function_exists('getInitials')) {
    function getInitials($name, $limit = 2)
    {
        $words = explode(' ', trim($name));
        $initials = '';
        
        for ($i = 0; $i < min(count($words), $limit); $i++) {
            $initials .= strtoupper(substr($words[$i], 0, 1));
        }
        
        return $initials;
    }
}

if (!function_exists('timeAgo')) {
    function timeAgo($datetime)
    {
        $time = time() - strtotime($datetime);
        
        if ($time < 60) return 'just now';
        if ($time < 3600) return floor($time / 60) . ' minutes ago';
        if ($time < 86400) return floor($time / 3600) . ' hours ago';
        if ($time < 2592000) return floor($time / 86400) . ' days ago';
        if ($time < 31536000) return floor($time / 2592000) . ' months ago';
        
        return floor($time / 31536000) . ' years ago';
    }
}

if (!function_exists('generateSlug')) {
    function generateSlug($text, $separator = '-')
    {
        $text = preg_replace('~[^\pL\d]+~u', $separator, $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, $separator);
        $text = preg_replace('~-+~', $separator, $text);
        $text = strtolower($text);
        
        return empty($text) ? 'n-a' : $text;
    }
}

if (!function_exists('isValidDate')) {
    function isValidDate($date, $format = 'Y-m-d')
    {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
}

if (!function_exists('getRandomColor')) {
    function getRandomColor()
    {
        return sprintf('#%06X', mt_rand(0, 0xFFFFFF));
    }
}

if (!function_exists('truncateText')) {
    function truncateText($text, $length = 100, $suffix = '...')
    {
        if (strlen($text) <= $length) {
            return $text;
        }
        
        return substr($text, 0, $length) . $suffix;
    }
}

if (!function_exists('highlightSearchTerm')) {
    function highlightSearchTerm($text, $term)
    {
        if (empty($term)) {
            return $text;
        }
        
        return preg_replace(
            '/(' . preg_quote($term, '/') . ')/i',
            '<mark>$1</mark>',
            $text
        );
    }
}

if (!function_exists('getClientIP')) {
    function getClientIP()
    {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                return trim($ips[0]);
            }
        }
        
        return 'unknown';
    }
}

if (!function_exists('isValidJSON')) {
    function isValidJSON($string)
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
}

if (!function_exists('arrayToXML')) {
    function arrayToXML($array, $rootElement = 'root')
    {
        $xml = new SimpleXMLElement("<?xml version=\"1.0\"?><{$rootElement}></{$rootElement}>");
        
        function array_to_xml($data, $xml_data) {
            foreach($data as $key => $value) {
                if(is_array($value)) {
                    if(is_numeric($key)){
                        $key = 'item'.$key;
                    }
                    $subnode = $xml_data->addChild($key);
                    array_to_xml($value, $subnode);
                } else {
                    $xml_data->addChild("$key", htmlspecialchars("$value"));
                }
            }
        }
        
        array_to_xml($array, $xml);
        return $xml->asXML();
    }
}

if (!function_exists('parseNameComponents')) {
    function parseNameComponents($fullName)
    {
        $parts = explode(' ', trim($fullName));
        $firstName = $parts[0] ?? '';
        $lastName = end($parts);
        
        if (count($parts) > 2) {
            $middleName = implode(' ', array_slice($parts, 1, -1));
        } else {
            $middleName = count($parts) > 1 ? '' : '';
        }
        
        if (count($parts) === 1) {
            $lastName = '';
        }
        
        return [
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName
        ];
    }
}

if (!function_exists('getBloodGroupOptions')) {
    function getBloodGroupOptions()
    {
        return [
            'A+' => 'A Positive',
            'A-' => 'A Negative',
            'B+' => 'B Positive',
            'B-' => 'B Negative',
            'AB+' => 'AB Positive',
            'AB-' => 'AB Negative',
            'O+' => 'O Positive',
            'O-' => 'O Negative',
        ];
    }
}

if (!function_exists('getGenderOptions')) {
    function getGenderOptions()
    {
        return [
            'male' => 'Male',
            'female' => 'Female',
            'other' => 'Other',
        ];
    }
}

if (!function_exists('getReligionOptions')) {
    function getReligionOptions()
    {
        return [
            'hinduism' => 'Hinduism',
            'islam' => 'Islam',
            'christianity' => 'Christianity',
            'sikhism' => 'Sikhism',
            'buddhism' => 'Buddhism',
            'jainism' => 'Jainism',
            'judaism' => 'Judaism',
            'other' => 'Other',
        ];
    }
}

if (!function_exists('getCategoryOptions')) {
    function getCategoryOptions()
    {
        return [
            'general' => 'General',
            'obc' => 'OBC',
            'sc' => 'SC',
            'st' => 'ST',
            'ews' => 'EWS',
        ];
    }
}

if (!function_exists('getStateOptions')) {
    function getStateOptions()
    {
        return [
            'AP' => 'Andhra Pradesh',
            'AR' => 'Arunachal Pradesh',
            'AS' => 'Assam',
            'BR' => 'Bihar',
            'CG' => 'Chhattisgarh',
            'GA' => 'Goa',
            'GJ' => 'Gujarat',
            'HR' => 'Haryana',
            'HP' => 'Himachal Pradesh',
            'JK' => 'Jammu and Kashmir',
            'JH' => 'Jharkhand',
            'KA' => 'Karnataka',
            'KL' => 'Kerala',
            'MP' => 'Madhya Pradesh',
            'MH' => 'Maharashtra',
            'MN' => 'Manipur',
            'ML' => 'Meghalaya',
            'MZ' => 'Mizoram',
            'NL' => 'Nagaland',
            'OR' => 'Odisha',
            'PB' => 'Punjab',
            'RJ' => 'Rajasthan',
            'SK' => 'Sikkim',
            'TN' => 'Tamil Nadu',
            'TS' => 'Telangana',
            'TR' => 'Tripura',
            'UP' => 'Uttar Pradesh',
            'UK' => 'Uttarakhand',
            'WB' => 'West Bengal',
            'AN' => 'Andaman and Nicobar Islands',
            'CH' => 'Chandigarh',
            'DH' => 'Dadra and Nagar Haveli',
            'DD' => 'Daman and Diu',
            'DL' => 'Delhi',
            'LD' => 'Lakshadweep',
            'PY' => 'Puducherry',
        ];
    }
}

if (!function_exists('getDayName')) {
    function getDayName($date = null)
    {
        return date('l', strtotime($date ?: date('Y-m-d')));
    }
}

if (!function_exists('getMonthName')) {
    function getMonthName($date = null)
    {
        return date('F', strtotime($date ?: date('Y-m-d')));
    }
}

if (!function_exists('isHoliday')) {
    function isHoliday($date = null)
    {
        $date = $date ?: date('Y-m-d');
        
        $db = \Core\Classes\Database::getInstance();
        return $db->exists(
            'holidays',
            'date = :date AND status = :status',
            [':date' => $date, ':status' => 'active']
        );
    }
}

if (!function_exists('getUpcomingHolidays')) {
    function getUpcomingHolidays($limit = 5)
    {
        $db = \Core\Classes\Database::getInstance();
        return $db->select(
            "SELECT * FROM holidays WHERE date >= CURDATE() AND status = 'active' ORDER BY date ASC LIMIT :limit",
            [':limit' => $limit]
        );
    }
}

if (!function_exists('generatePassword')) {
    function generatePassword($length = 12)
    {
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $special = '!@#$%^&*';
        
        $password = '';
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $special[random_int(0, strlen($special) - 1)];
        
        $allChars = $lowercase . $uppercase . $numbers . $special;
        
        for ($i = 4; $i < $length; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }
        
        return str_shuffle($password);
    }
}

if (!function_exists('isStrongPassword')) {
    function isStrongPassword($password)
    {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password);
    }
}

if (!function_exists('getPasswordStrength')) {
    function getPasswordStrength($password)
    {
        $score = 0;
        
        if (strlen($password) >= 8) $score++;
        if (preg_match('/[a-z]/', $password)) $score++;
        if (preg_match('/[A-Z]/', $password)) $score++;
        if (preg_match('/[0-9]/', $password)) $score++;
        if (preg_match('/[^A-Za-z0-9]/', $password)) $score++;
        
        switch ($score) {
            case 0:
            case 1: return 'Very Weak';
            case 2: return 'Weak';
            case 3: return 'Medium';
            case 4: return 'Strong';
            case 5: return 'Very Strong';
            default: return 'Unknown';
        }
    }
}

if (!function_exists('getTimeDifference')) {
    function getTimeDifference($startTime, $endTime)
    {
        $start = new DateTime($startTime);
        $end = new DateTime($endTime);
        $diff = $start->diff($end);
        
        return [
            'hours' => $diff->h + ($diff->days * 24),
            'minutes' => $diff->i,
            'seconds' => $diff->s,
            'total_minutes' => ($diff->h * 60) + $diff->i + ($diff->days * 24 * 60),
            'formatted' => $diff->format('%H:%I:%S')
        ];
    }
}

if (!function_exists('isValidURL')) {
    function isValidURL($url)
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}

if (!function_exists('getFileIcon')) {
    function getFileIcon($filename)
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        $icons = [
            'pdf' => 'fa-file-pdf',
            'doc' => 'fa-file-word',
            'docx' => 'fa-file-word',
            'xls' => 'fa-file-excel',
            'xlsx' => 'fa-file-excel',
            'ppt' => 'fa-file-powerpoint',
            'pptx' => 'fa-file-powerpoint',
            'jpg' => 'fa-file-image',
            'jpeg' => 'fa-file-image',
            'png' => 'fa-file-image',
            'gif' => 'fa-file-image',
            'mp4' => 'fa-file-video',
            'avi' => 'fa-file-video',
            'mp3' => 'fa-file-audio',
            'wav' => 'fa-file-audio',
            'zip' => 'fa-file-archive',
            'rar' => 'fa-file-archive',
            'txt' => 'fa-file-alt',
        ];
        
        return $icons[$extension] ?? 'fa-file';
    }
}

if (!function_exists('generateUUID')) {
    function generateUUID()
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}