<?php
    require_once 'includes/auth_checkadmin.php';
    require_once 'includes/header.php';
    require_once 'includes/AuditLogger.php';
    require_once 'includes/sidebaradmin.php';

    // Retrieve session variables    
    $google_loggedin = $_SESSION['google_loggedin'];
    $google_email = $_SESSION['google_email'];
    $google_name = $_SESSION['google_name'];
    $google_picture = $_SESSION['google_picture'];

    // Developer-friendly error output for local debugging
    if (!headers_sent()) {
        @ini_set('display_errors', '1');
        @ini_set('display_startup_errors', '1');
    }
    error_reporting(E_ALL);
    set_error_handler(function($severity, $message, $file, $line){
        $styles = 'padding:16px;margin:20px;border:2px solid #dc3545;color:#721c24;background:#f8d7da;font-family:Arial,Helvetica,sans-serif;border-radius:8px;';
        echo "<div style=\"$styles\"><strong>PHP Error:</strong> " . htmlspecialchars($message) . "<br><small>in " . htmlspecialchars($file) . ":" . (int)$line . "</small></div>";
        return true;
    });
    set_exception_handler(function($ex){
        $styles = 'padding:16px;margin:20px;border:2px solid #dc3545;color:#721c24;background:#f8d7da;font-family:Arial,Helvetica,sans-serif;border-radius:8px;';
        echo "<div style=\"$styles\"><strong>Uncaught Exception:</strong> " . htmlspecialchars($ex->getMessage()) . "<br><small>in " . htmlspecialchars($ex->getFile()) . ":" . (int)$ex->getLine() . "</small></div>";
    });
    register_shutdown_function(function(){
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $styles = 'padding:16px;margin:20px;border:2px solid #dc3545;color:#721c24;background:#f8d7da;font-family:Arial,Helvetica,sans-serif;border-radius:8px;';
            echo "<div style=\"$styles\"><strong>Fatal Error:</strong> " . htmlspecialchars($err['message']) . "<br><small>in " . htmlspecialchars($err['file']) . ":" . (int)$err['line'] . "</small></div>";
        }
    });

// Define validation rules in PHP
$fieldsToValidate = [
    'complainant_first_name' => ['required' => true, 'lettersOnly' => true, 'label' => 'This Field'],
    'complainant_middle_name' => ['lettersOnly' => true, 'label' => 'This Field'],
    'complainant_last_name' => ['required' => true, 'lettersOnly' => true, 'label' => 'This Field'],
    'complainant_age' => ['required' => true, 'min' => 18, 'max' => 120, 'label' => 'This Field'],
    'complainant_gender' => ['required' => true, 'label' => 'This Field'],
    'complainant_phone' => ['phone' => true, 'label' => 'This Field'], 
    'complainant_region' => ['required' => true, 'label' => 'Region'],
    'complainant_city' => ['required' => true, 'label' => 'City/Municipality'],
    'complainant_barangay' => ['required' => true, 'label' => 'Barangay'],
    'complainant_street_address' => ['required' => true, 'label' => 'Street Address'],
    'victim_first_name' => ['required' => true, 'lettersOnly' => true, 'label' => 'This Field'],
    'victim_middle_name' => ['lettersOnly' => true, 'label' => 'This Field'],
    'victim_last_name' => ['required' => true, 'lettersOnly' => true, 'label' => 'This Field'],
    'victim_age' => ['required' => true, 'min' => 1, 'max' => 120, 'label' => 'This Field'],
    'victim_gender' => ['required' => true, 'label' => 'This Field'],
    'victim_phone' => ['phone' => true, 'label' => 'This Field'],
    'victim_region' => ['required' => true, 'label' => 'Region'],
    'victim_city' => ['required' => true, 'label' => 'City/Municipality'],
    'victim_barangay' => ['required' => true, 'label' => 'Barangay'],
    'victim_street_address' => ['required' => true, 'label' => 'Street Address'],
    'witness_first_name' => ['lettersOnly' => true, 'label' => 'This Field'],
    'witness_middle_name' => ['lettersOnly' => true, 'label' => 'This Field'],
    'witness_last_name' => ['lettersOnly' => true, 'label' => 'This Field'],
    'witness_age' => ['min' => 1, 'max' => 120, 'label' => 'This Field'],
    'witness_phone' => ['phone' => true, 'label' => 'This Field'],
    'respondent_first_name' => ['lettersOnly' => true, 'label' => 'This Field'],
    'respondent_middle_name' => ['lettersOnly' => true, 'label' => 'This Field'],
    'respondent_last_name' => ['lettersOnly' => true, 'label' => 'This Field'],
    'respondent_age' => ['min' => 1, 'max' => 120, 'label' => 'This Field'],
    'respondent_phone' => ['phone' => true, 'label' => 'This Field']
];


function validate_input($data, $rules) {
    $errors = [];
    foreach ($rules as $field => $rule) {
        $value = isset($data[$field]) ? trim($data[$field]) : '';
        $label = $rule['label'];

        if (isset($rule['required']) && $rule['required'] && $value === '') {
            $errors[$field] = "$label is required.";
            continue; // No need for further checks if it's empty
        }

        // Skip non-required empty fields
        if ($value === '') {
            continue;
        }

        if (isset($rule['lettersOnly']) && $rule['lettersOnly'] && !preg_match("/^[a-zA-Z\sñÑ-]*$/", $value)) {
            $errors[$field] = "$label must contain letters and spaces only.";
        }

        if (isset($rule['min']) && !filter_var($value, FILTER_VALIDATE_INT, ["options" => ["min_range" => $rule['min']]])) {
            $errors[$field] = "$label must be at least {$rule['min']}.";
        }

        if (isset($rule['max']) && !filter_var($value, FILTER_VALIDATE_INT, ["options" => ["max_range" => $rule['max']]])) {
            $errors[$field] = "$label must be no more than {$rule['max']}.";
        }

        if (isset($rule['phone']) && $rule['phone'] && !preg_match("/^0\d{3}-\d{3}-\d{4}$/", $value)) {
            $errors[$field] = "$label must be in the format 0xxx-xxx-xxxx.";
        }
    }
    return $errors;
}


// Check if the form has been submitted
if (isset($_POST['submit_complaint'])) {

    // #FIX: Handle case where complainant is the victim.
    // This ensures victim data is present for validation even if fields were disabled client-side.
    if (isset($_POST['complainant_is_victim']) && $_POST['complainant_is_victim'] == '1') {
        $fields_to_copy = ['first_name', 'middle_name', 'last_name', 'age', 'gender', 'phone', 'region', 'city', 'barangay', 'postal_code', 'street_address'];
        foreach ($fields_to_copy as $field) {
            if (isset($_POST['complainant_' . $field])) {
                $_POST['victim_' . $field] = $_POST['complainant_' . $field];
            }
        }
    }
    
    // --- NEW: Adjust validation rules based on checkboxes ---
    if (isset($_POST['no_witness']) && $_POST['no_witness'] == '1') {
        unset($fieldsToValidate['witness_first_name']);
        unset($fieldsToValidate['witness_middle_name']);
        unset($fieldsToValidate['witness_last_name']);
        unset($fieldsToValidate['witness_age']);
        unset($fieldsToValidate['witness_phone']);
    }

    if (isset($_POST['no_respondent']) && $_POST['no_respondent'] == '1') {
        unset($fieldsToValidate['respondent_first_name']);
        unset($fieldsToValidate['respondent_middle_name']);
        unset($fieldsToValidate['respondent_last_name']);
        unset($fieldsToValidate['respondent_age']);
        unset($fieldsToValidate['respondent_phone']);
    }

    // Perform validation
    $validation_errors = validate_input($_POST, $fieldsToValidate);

    if (!empty($validation_errors)) {
        // Store errors in session and redirect back to the form
        $_SESSION['status'] = 'validation_error';
        $_SESSION['errors'] = $validation_errors;
        $_SESSION['form_data'] = $_POST; // Persist form data
        header("Location: blotteradmin.php");
        exit();
    }
    
    // --- If validation passes, proceed to database insertion ---

    // Database connection details
    $db_server = "localhost";
    $db_user = "root";
    $db_pass = "";
    $db_name = "p2";
    $conn = null;

    try {
        $conn = mysqli_connect($db_server, $db_user, $db_pass, $db_name);
    } catch (mysqli_sql_exception) {
        die("Database connection failed.");
    }

    // --- START: Generate Custom Case Number ---
    $date_for_case_no = date('Y-d-m'); 

    // CORRECTED QUERY: This query no longer depends on a primary key named 'id'.
    // It intelligently extracts the number after the last hyphen in 'case_no' and sorts by that number.
    $sql_get_last_no = "SELECT case_no FROM complaints 
                        WHERE case_no LIKE ? 
                        ORDER BY CAST(SUBSTRING_INDEX(case_no, '-', -1) AS UNSIGNED) DESC 
                        LIMIT 1";

    $stmt_get_no = $conn->prepare($sql_get_last_no);

    // The rest of the logic remains the same
    $search_pattern = $date_for_case_no . '-%';
    $stmt_get_no->bind_param("s", $search_pattern);
    $stmt_get_no->execute();
    $result = $stmt_get_no->get_result();
    $next_no = 1;

    if ($row = $result->fetch_assoc()) {
        $last_case_no = $row['case_no'];
        // This logic is still correct for extracting the number
        $last_no = intval(substr($last_case_no, strrpos($last_case_no, '-') + 1));
        $next_no = $last_no + 1;
    }
    $stmt_get_no->close();
    $case_no = $date_for_case_no . '-' . $next_no;
    // --- END: Generate Custom Case Number ---

    // --- Data Processing ---
    // Combine date and time fields for incident_datetime
    $incident_date = $_POST['incident_date'];
    $hour = intval($_POST['incident_hour']);
    $minute = $_POST['incident_minute'];
    $period = $_POST['incident_period'];

    if ($period == 'PM' && $hour < 12) {
        $hour += 12;
    }
    if ($period == 'AM' && $hour == 12) {
        $hour = 0;
    }
    $hour_formatted = str_pad($hour, 2, '0', STR_PAD_LEFT);
    $incident_datetime = "$incident_date $hour_formatted:$minute:00";

    // Get complaint description (handle 'Others')
    $complaint_description = $_POST['complaint_description'];
    // AI recommended barangay action (optional hidden field)
    $complaint_recommendation = isset($_POST['complaint_recommendation']) ? $_POST['complaint_recommendation'] : null;

    // Function to combine address fields
    function combineAddress($region, $city, $barangay, $postalCode, $streetAddress) {
        $address = '';
        if ($streetAddress) $address .= $streetAddress;
        if ($barangay) $address .= ($address ? ', ' : '') . $barangay;
        if ($city) $address .= ($address ? ', ' : '') . $city;
        if ($region) $address .= ($address ? ', ' : '') . $region;
        if ($postalCode) $address .= ($address ? ' ' : '') . $postalCode;
        return $address;
    }

    // Combine address fields
    $complainant_address = combineAddress(
        $_POST['complainant_region'] ?? '',
        $_POST['complainant_city'] ?? '',
        $_POST['complainant_barangay'] ?? '',
        $_POST['complainant_postal_code'] ?? '',
        $_POST['complainant_street_address'] ?? ''
    );

    $victim_address = combineAddress(
        $_POST['victim_region'] ?? '',
        $_POST['victim_city'] ?? '',
        $_POST['victim_barangay'] ?? '',
        $_POST['victim_postal_code'] ?? '',
        $_POST['victim_street_address'] ?? ''
    );

    $witness_address = combineAddress(
        $_POST['witness_region'] ?? '',
        $_POST['witness_city'] ?? '',
        $_POST['witness_barangay'] ?? '',
        $_POST['witness_postal_code'] ?? '',
        $_POST['witness_street_address'] ?? ''
    );

    $respondent_address = combineAddress(
        $_POST['respondent_region'] ?? '',
        $_POST['respondent_city'] ?? '',
        $_POST['respondent_barangay'] ?? '',
        $_POST['respondent_postal_code'] ?? '',
        $_POST['respondent_street_address'] ?? ''
    );

    // Preflight: make sure required column exists; give clear guidance instead of blank page
    $colCheck = $conn->query("SHOW COLUMNS FROM complaints LIKE 'complaint_recommendation'");
    if ($colCheck === false || $colCheck->num_rows === 0) {
        echo '<div style="padding:16px;margin:20px;border:2px solid #dc3545;color:#721c24;background:#f8d7da;font-family:Arial,Helvetica,sans-serif;border-radius:8px;">'
           . '<strong>Database setup required:</strong> Missing column <code>complaint_recommendation</code> in table <code>complaints</code>.<br>'
           . 'Run this SQL, then submit again:<br>'
           . '<pre style="white-space:pre-wrap;background:#fff;border:1px solid #f5c6cb;padding:10px;border-radius:6px;">ALTER TABLE complaints\n  ADD COLUMN complaint_recommendation TEXT NULL AFTER desk_officer_name;</pre>'
           . '</div>';
        exit();
    }

    // Use prepared statements to prevent SQL injection - ADDED case_no
    $stmt = $conn->prepare("INSERT INTO complaints (
        case_no, incident_datetime, complaint_description, complainant_first_name, complainant_middle_name, complainant_last_name, complainant_age, complainant_gender, complainant_phone, complainant_region, complainant_city, complainant_barangay, complainant_postal_code, complainant_street_address, complainant_address, incident_location, incident_latitude, incident_longitude, incident_address, victim_first_name, victim_middle_name, victim_last_name, victim_age, victim_gender, victim_phone, victim_region, victim_city, victim_barangay, victim_postal_code, victim_street_address, victim_address, witness_first_name, witness_middle_name, witness_last_name, witness_age, witness_gender, witness_phone, witness_region, witness_city, witness_barangay, witness_postal_code, witness_street_address, witness_address, respondent_first_name, respondent_middle_name, respondent_last_name, respondent_age, respondent_gender, respondent_phone, respondent_region, respondent_city, respondent_barangay, respondent_postal_code, respondent_street_address, respondent_address, complaint_statement, reported_by, is_affirmed, desk_officer_name, complaint_recommendation
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    // Early guard: if prepare failed, surface error inline to avoid blank page
    if ($stmt === false) {
        echo '<div style="padding:16px;margin:20px;border:2px solid #dc3545;color:#721c24;background:#f8d7da;font-family:Arial,Helvetica,sans-serif;border-radius:8px;">'
           . '<strong>Database error (prepare failed):</strong><br>'
           . htmlspecialchars($conn->error) . '</div>';
        exit();
    }


    // Set values for fields not in the form
    $desk_officer_name = $google_name; // As seen in the HTML, or can be dynamic
    $reported_by = isset($_POST['reported_by']) ? 1 : 0;
    $is_affirmed = isset($_POST['is_affirmed']) ? 1 : 0;
    
    // Validate gender fields to prevent data truncation
    $validGenders = ['Male', 'Female'];
    
    // Validate complainant_gender
    if (isset($_POST['complainant_gender']) && $_POST['complainant_gender'] !== '') {
        if (!in_array($_POST['complainant_gender'], $validGenders)) {
            die("Error: Invalid complainant gender value. Must be 'Male' or 'Female'.");
        }
    }
    
    // Validate victim_gender
    if (isset($_POST['victim_gender']) && $_POST['victim_gender'] !== '') {
        if (!in_array($_POST['victim_gender'], $validGenders)) {
            die("Error: Invalid victim gender value. Must be 'Male' or 'Female'.");
        }
    }
    
    // Validate witness_gender
    if (isset($_POST['witness_gender']) && $_POST['witness_gender'] !== '') {
        if (!in_array($_POST['witness_gender'], $validGenders)) {
            die("Error: Invalid witness gender value. Must be 'Male' or 'Female'.");
        }
    }
    
    // Validate respondent_gender
    if (isset($_POST['respondent_gender']) && $_POST['respondent_gender'] !== '') {
        if (!in_array($_POST['respondent_gender'], $validGenders)) {
            die("Error: Invalid respondent gender value. Must be 'Male' or 'Female'.");
        }
    }
    
    // To handle optional fields, set them to null if empty - ADDED $case_no at the beginning
    $params = [
        $case_no,                                                                       // 0. case_no
        $incident_datetime,                                                             // 1. incident_datetime
        $complaint_description,                                                         // 2. complaint_description
        empty($_POST['complainant_first_name']) ? null : $_POST['complainant_first_name'],   // 3. complainant_first_name
        empty($_POST['complainant_middle_name']) ? null : $_POST['complainant_middle_name'],  // 4. complainant_middle_name
        empty($_POST['complainant_last_name']) ? null : $_POST['complainant_last_name'],    // 5. complainant_last_name
        empty($_POST['complainant_age']) ? null : $_POST['complainant_age'],               // 6. complainant_age
        (!isset($_POST['complainant_gender']) || $_POST['complainant_gender'] === '') ? null : trim(htmlspecialchars($_POST['complainant_gender'])), // 7. complainant_gender
        empty($_POST['complainant_phone']) ? null : $_POST['complainant_phone'],           // 8. complainant_phone
        empty($_POST['complainant_region']) ? null : $_POST['complainant_region'],         // 9. complainant_region
        empty($_POST['complainant_city']) ? null : $_POST['complainant_city'],            // 10. complainant_city
        empty($_POST['complainant_barangay']) ? null : $_POST['complainant_barangay'],    // 11. complainant_barangay
        empty($_POST['complainant_postal_code']) ? null : $_POST['complainant_postal_code'],  // 12. complainant_postal_code
        empty($_POST['complainant_street_address']) ? null : $_POST['complainant_street_address'], // 13. complainant_street_address
        empty($complainant_address) ? null : $complainant_address,                        // 14. complainant_address
        empty($_POST['incident_address']) ? null : $_POST['incident_address'],            // 15. incident_location
        empty($_POST['incident_latitude']) ? null : $_POST['incident_latitude'],          // 16. incident_latitude
        empty($_POST['incident_longitude']) ? null : $_POST['incident_longitude'],        // 17. incident_longitude
        empty($_POST['incident_address']) ? null : $_POST['incident_address'],            // 18. incident_address
        empty($_POST['victim_first_name']) ? null : $_POST['victim_first_name'],          // 19. victim_first_name
        empty($_POST['victim_middle_name']) ? null : $_POST['victim_middle_name'],        // 20. victim_middle_name
        empty($_POST['victim_last_name']) ? null : $_POST['victim_last_name'],            // 21. victim_last_name
        empty($_POST['victim_age']) ? null : $_POST['victim_age'],                        // 22. victim_age
        (!isset($_POST['victim_gender']) || $_POST['victim_gender'] === '') ? null : trim(htmlspecialchars($_POST['victim_gender'])), // 23. victim_gender
        empty($_POST['victim_phone']) ? null : $_POST['victim_phone'],                   // 24. victim_phone
        empty($_POST['victim_region']) ? null : $_POST['victim_region'],                 // 25. victim_region
        empty($_POST['victim_city']) ? null : $_POST['victim_city'],                     // 26. victim_city
        empty($_POST['victim_barangay']) ? null : $_POST['victim_barangay'],             // 27. victim_barangay
        empty($_POST['victim_postal_code']) ? null : $_POST['victim_postal_code'],       // 28. victim_postal_code
        empty($_POST['victim_street_address']) ? null : $_POST['victim_street_address'],  // 29. victim_street_address
        empty($victim_address) ? null : $victim_address,                                  // 30. victim_address
        empty($_POST['witness_first_name']) ? null : $_POST['witness_first_name'],        // 31. witness_first_name
        empty($_POST['witness_middle_name']) ? null : $_POST['witness_middle_name'],      // 32. witness_middle_name
        empty($_POST['witness_last_name']) ? null : $_POST['witness_last_name'],         // 33. witness_last_name
        empty($_POST['witness_age']) ? null : $_POST['witness_age'],                     // 34. witness_age
        (!isset($_POST['witness_gender']) || $_POST['witness_gender'] === '') ? null : trim(htmlspecialchars($_POST['witness_gender'])), // 35. witness_gender
        empty($_POST['witness_phone']) ? null : $_POST['witness_phone'],                 // 36. witness_phone
        empty($_POST['witness_region']) ? null : $_POST['witness_region'],               // 37. witness_region
        empty($_POST['witness_city']) ? null : $_POST['witness_city'],                   // 38. witness_city
        empty($_POST['witness_barangay']) ? null : $_POST['witness_barangay'],           // 39. witness_barangay
        empty($_POST['witness_postal_code']) ? null : $_POST['witness_postal_code'],     // 40. witness_postal_code
        empty($_POST['witness_street_address']) ? null : $_POST['witness_street_address'], // 41. witness_street_address
        empty($witness_address) ? null : $witness_address,                               // 42. witness_address
        empty($_POST['respondent_first_name']) ? null : $_POST['respondent_first_name'],  // 43. respondent_first_name
        empty($_POST['respondent_middle_name']) ? null : $_POST['respondent_middle_name'], // 44. respondent_middle_name
        empty($_POST['respondent_last_name']) ? null : $_POST['respondent_last_name'],   // 45. respondent_last_name
        empty($_POST['respondent_age']) ? null : $_POST['respondent_age'],               // 46. respondent_age
        (!isset($_POST['respondent_gender']) || $_POST['respondent_gender'] === '') ? null : trim(htmlspecialchars($_POST['respondent_gender'])), // 47. respondent_gender
        empty($_POST['respondent_phone']) ? null : $_POST['respondent_phone'],           // 48. respondent_phone
        empty($_POST['respondent_region']) ? null : $_POST['respondent_region'],         // 49. respondent_region
        empty($_POST['respondent_city']) ? null : $_POST['respondent_city'],             // 50. respondent_city
        empty($_POST['respondent_barangay']) ? null : $_POST['respondent_barangay'],     // 51. respondent_barangay
        empty($_POST['respondent_postal_code']) ? null : $_POST['respondent_postal_code'],  // 52. respondent_postal_code
        empty($_POST['respondent_street_address']) ? null : $_POST['respondent_street_address'], // 53. respondent_street_address
        empty($respondent_address) ? null : $respondent_address,                         // 54. respondent_address
        empty($_POST['complaint_statement']) ? null : $_POST['complaint_statement'],     // 55. complaint_statement
        $reported_by,                                                                    // 56. reported_by
        $is_affirmed,                                                                    // 57. is_affirmed
        $desk_officer_name,                                                              // 58. desk_officer_name
        (function() use ($complaint_recommendation, $complaint_description) {
            $rec = trim((string)$complaint_recommendation);
            if ($rec === '') {
                $cat = strtolower(trim((string)$complaint_description));
                $map = [
                    'threat' => 'I-document ang specific na pananakot at i-summon for Mediation. Kung may banta sa buhay (grave threat), i-advise mag-file din ng police blotter at i-endorse sa PNP.',
                    'public disturbance' => 'I-dispatch ang Barangay Tanod para i-verify ang gulo at pakalmahin ang sitwasyon. Kung kailangan, i-summon ang mga involved for a hearing.',
                    'vandalism/property damage' => 'I-document ang pinsala, kunan ng litrato. I-summon ang respondent for a Mediation hearing para pag-usapan ang bayad-pinsala (damages).',
                    'minor physical altercation' => 'Pagharapin ang dalawang panig sa barangay. I-schedule for a Mediation/Conciliation hearing. Kung may sugat, i-advise na kumuha ng medical certificate.',
                    'petty theft' => 'I-record ang detalye ng ninakaw na gamit. I-check kung may CCTV sa area. I-summon ang suspek kung kilala. Kung hindi, i-endorse sa PNP for investigation.',
                    'missing person' => "Kunin ang kumpletong detalye at litrato ng nawawala. I-blotter for official record. I-endorse agad sa PNP Women and Children's Desk (kung minor/babae) o investigation unit.",
                    'boundary dispute' => 'I-schedule for a Mediation hearing with the Lupon Tagapamayapa. I-advise both parties na dalhin ang kani-kanilang titulo ng lupa o anumang patunay.',
                    'unlawful occupancy' => 'I-summon ang parehong panig (may-ari at umookupa) for a hearing. Kung walang kasunduan, i-advise ang may-ari sa proseso ng ejectment case.',
                    'alarm and scandal' => 'Ipadala agad ang mga Tanod para rumesponde at patigilin ang iskandalo. I-blotter ang insidente at kung malala, i-coordinate sa PNP.',
                    'defamation (tsismis)' => 'I-summon ang inirereklamo para sa isang Mediation hearing. Layunin ay pagbatiin sila at patigilin ang paninira.',
                    'family/domestic dispute' => 'I-refer agad sa VAW Desk Officer. Mag-offer ng safe space. Kung may violence, i-assist ang biktima sa pagkuha ng Barangay Protection Order (BPO) at i-endorse sa PNP.',
                    'debt dispute (utang)' => 'Pagharapin ang may utang at naniningil sa isang Mediation hearing para gumawa ng kasulatan sa paraan ng pagbabayad (payment scheme).',
                    'verbal dispute' => 'Pagharapin ang mga sangkot sa isang Mediation/Conciliation session para magka-aregluhan at maiwasan ang paglala ng away.',
                    'harassment' => 'I-document ang mga insidente ng harassment. I-summon ang respondent for Mediation. Kung paulit-ulit, i-assist ang biktima sa pag-apply ng BPO.',
                    'lost item' => 'I-record sa blotter ang detalye ng nawawalang gamit, petsa, at lugar. Bigyan ang complainant ng kopya (blotter extract) para sa requirements sa pagkuha ng bago.',
                    'curfew violation' => 'I-record ang pangalan ng lumabag (kung minor, pati pangalan ng magulang). Bigyan ng warning. Kung paulit-ulit, ipatawag ang mga magulang sa barangay.',
                    'illegal dumping' => 'Ipadala ang tanod para i-verify at kung mahuhuli sa akto, bigyan ng warning o ticket (base sa ordinansa). I-coordinate sa Solid Waste Management para sa cleanup.',
                    'noise complaint' => 'Ipadala ang tanod para pakiusapan na hinaan ang ingay. Kung paulit-ulit, i-summon ang may-ari ng bahay for a Mediation hearing.',
                    'unregistered vendor' => 'I-verify kung may business permit. Kung wala, i-advise na kumuha muna bago magtinda. I-refer sa BPLO ng munisipyo.',
                    'improper parking' => 'Sitahin ng tanod at pakiusapan na i-park nang maayos. Kung sagabal talaga sa daan, i-issue-han ng violation ticket base sa ordinansa.',
                    'open burning' => 'Puntahan at sitahin ang nagsisiga. Ipaalala na bawal ito sa ilalim ng R.A. 9003. Bigyan ng warning.',
                    'illegal gambling' => 'I-verify ang report. Kung kumpirmado, i-report at i-coordinate sa PNP para sa operasyon.',
                    'public intoxication/drinking' => 'Puntahan ng tanod at pakiusapan na sa loob na lang ng bahay uminom o umuwi na. Kung nanggugulo, dalhin sa barangay hall.',
                    'road obstruction' => 'Pakiusapan ang may-ari na alisin ang sagabal. Kung hindi sumunod, padalhan ng official notice to clear.',
                    'unattended construction' => 'I-verify kung may building permit. I-secure ang lugar. I-report sa Engineering Office kung delikado.',
                    'stray animal/pet issue' => 'I-remind ang pet owner sa responsibilidad. Para sa stray, i-coordinate sa City Veterinary Office.',
                    'water leakage' => 'I-document at i-report sa water provider. Tulungan sa follow up ng repair.',
                    'power outage' => 'I-report sa local electric company at i-update ang mga residente sa status.',
                    'contractual dispute' => 'Kung sakop ng KP Law, i-schedule for Mediation para pag-usapan ang hindi pagkakaunawaan.',
                    'labor dispute (e.g., kasambahay)' => 'I-schedule for Mediation. Kung walang areglo, i-advise sa DOLE.',
                    'public service issue' => 'I-record ang reklamo at i-forward sa tamang departamento ng munisipyo o city hall.'
                ];
                if (isset($map[$cat])) { $rec = $map[$cat]; }
                if ($rec === '') { $rec = 'Recommendation required'; }
            }
            return $rec;
        })(), // 59. complaint_recommendation ensured non-empty
    ];

    // Type string must match number of placeholders (60)
    $types = "ssssssssssssssssssssssssssssssssssssssssssssssssssssssssssss";
    
    // Bind parameters dynamically
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        // Get the ID of the newly created complaint
        $new_complaint_id = $conn->insert_id;
        
        // Log the blotter entry creation
        try {
            $auditLogger = new AuditLogger($db_server, $db_user, $db_pass, $db_name);
            $log_result = $auditLogger->logBlotterEntryCreated(
                $google_email, 
                $google_name, 
                $new_complaint_id, 
                $complaint_description
            );
            
            // Debug: Log to error log if audit logging fails
            if (!$log_result) {
                error_log("Failed to log blotter entry creation for complaint ID: $new_complaint_id");
            }
        } catch (Exception $e) {
            error_log("Exception during audit logging: " . $e->getMessage());
        }
        
        $_SESSION['status'] = 'success';
    } else {
        // Enhanced error handling for database execution failures
        $error_message = $stmt->error;
        $error_code = $stmt->errno;
        
        // Provide specific guidance based on error type
        if (strpos($error_message, 'Data truncated') !== false) {
            $_SESSION['status'] = 'error: Data truncation detected. This usually means gender fields are too small. Please run the database fix script.';
            $_SESSION['error_details'] = "Error Code: $error_code | Message: $error_message";
        } else {
            $_SESSION['status'] = 'error: ' . $error_message; 
        }
        
        // Log the error for debugging
        error_log("Database execution failed: " . $error_message . " | Error Code: " . $error_code);
    }

    $stmt->close();
    $conn->close();

    // Redirect to the same page to prevent form resubmission
    header("Location: blotteradmin.php");
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Blotter Form</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Leaflet.js for interactive maps -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" 
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" 
          crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'primary': '#0E2F65',
                        'secondary': '#1D4ED8',
                        'light-gray': '#F3F4F6',
                        'active-blue': '#BFDBFE',
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/main.css">
    <script src="js/philippine-address-component.js" defer></script>
    <style>
        body { font-family: 'Poppins', sans-serif; }

        /* Initial state for REQUIRED, EMPTY fields (Red) */
        input:required:invalid, select:required:invalid, textarea:required:invalid {
            border-left: 3px solid #EF4444; /* Red */
        }

        /* FIXED: Initial state for OPTIONAL fields (Green) */
        input:not(:required), select:not(:required), textarea:not(:required) {
            border-left: 3px solid #22C55E; /* Green */
        }

        /* This class is added by JS for fields that are ACTIVELY invalid (e.g., wrong pattern) */
        .invalid {
            border-left: 3px solid #EF4444 !important; /* Red */
        }

        /* This class is added by JS for fields that are filled out correctly */
        .valid {
            border-left: 3px solid #22C55E !important; /* Green */
        }
        
        .error-message {
            color: #EF4444; /* Red */
            font-size: 0.875rem; /* 14px */
            margin-top: 0.25rem; /* 4px */
            display: block;
            height: 1rem; /* Reserve space */
        }
        
        /* Page Indicator Styles */
        .page-indicator {
            transition: all 0.3s ease-in-out;
            cursor: pointer;
            /* #FIX: Make buttons distribute space evenly and center content */
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .page-indicator.unvisited {
            background-color: #D1D5DB; /* Gray */
            color: #4B5563;
        }
        .page-indicator.current {
            background-color: #EF4444; /* Red */
            color: white;
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .page-indicator.completed {
            background-color: #22C55E; /* Green */
            color: white;
        }
        
        /* --- END: Sidebar CSS Fix --- */
        
        /* Map container styling to prevent overlap */
        #incidentMap {
            position: relative !important;
            z-index: 10 !important;
            overflow: hidden;
            contain: layout;
            isolation: isolate;
            background-color: #f0f0f0 !important;
            border: 2px solid #e74c3c !important;
            min-height: 320px !important;
            height: 320px !important;
            transition: all 0.3s ease;
        }
        
        /* Expanded map state */
        #incidentMap.expanded {
            height: 600px !important;
        }
        
        /* Map toggle button */
        .map-toggle-btn {
            margin-top: 10px;
            padding: 8px 16px;
            background-color: #e74c3c;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: background-color 0.2s;
        }
        
        .map-toggle-btn:hover {
            background-color: #c0392b;
        }
        
        /* Ensure form elements have proper z-index */
        .form-page {
            position: relative;
            z-index: 1;
        }
        
        /* Map error message positioning */
        #barangay-error-message {
            position: absolute !important;
            top: 10px !important;
            left: 10px !important;
            right: 10px !important;
            z-index: 1000 !important;
        }
        
        /* Ensure form content doesn't get overlapped */
        .form-content {
            position: relative;
            z-index: 1;
        }
        
        /* Map section specific styling */
        .map-section {
            position: relative;
            z-index: 10;
            margin-bottom: 1.5rem;
        }

        .invalid {
            border-left: 3px solid #EF4444 !important; /* Red */
        }

        /* NEW: Add this class to force the invalid style on disabled elements */
        .force-invalid {
            border-left: 3px solid #EF4444 !important; /* Red */
        }

        /* This class is added by JS for fields that are filled out correctly */
        .valid {
            border-left: 3px solid #22C55E !important; /* Green */
        }
    </style>
</head>
<body class="bg-light-gray">

    <?php
    echo '<script>';
    echo 'if (localStorage.getItem(\'sidebarState\') === \'collapsed\') {';
    echo '    document.documentElement.classList.add(\'js-sidebar-initial-collapsed\');';
    echo '}';
    echo '</script>';
    ?>
    
    <div class="flex h-screen overflow-hidden">
        <?php
            // Call the function to render the sidebar
            sidepanel($google_picture);
        ?>

        <!-- Main Content -->
        <div id="mainContent" class="flex-1 ml-64 flex flex-col">
            <!-- Top Header -->
            <header class="bg-primary text-white p-4 flex justify-between items-center shadow-md z-10">
                <div class="flex items-center">
                    <button id="sidebarToggle" class="mr-4 text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-3xl font-bold">Blotter Form</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <img src="pics/Pasig.png" alt="Pasig Logo" class="h-12 object-contain">
                    <img src="pics/Pasig circle.png" alt="Pasig Circle Logo" class="h-12 object-contain">
                </div>
            </header>

            <!-- Form Content -->
            <main class="p-6 flex-1 overflow-y-auto">

                <!-- NEW: Initial Options View -->
                <div id="initialOptions" class="bg-white p-8 rounded-xl shadow-lg max-w-3xl mx-auto">
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Paunang mga Katanungan</h2>
                    <p class="text-gray-600 mb-6">Pumili ng mga angkop na pagpipilian bago magpatuloy.</p>
                    <div class="space-y-4">
                        <div class="flex items-start bg-gray-50 p-4 rounded-lg border border-gray-200">
                            <input type="checkbox" id="complainantIsVictim" name="complainant_is_victim" value="1" class="h-5 w-5 mt-0.5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <label for="complainantIsVictim" class="ml-3 text-sm font-medium text-gray-800">Ang Nagrereklamo ay ang Biktima rin</label>
                        </div>
                        <div class="flex items-start bg-gray-50 p-4 rounded-lg border border-gray-200">
                            <input type="checkbox" id="noWitness" name="no_witness" value="1" class="h-5 w-5 mt-0.5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <label for="noWitness" class="ml-3 text-sm font-medium text-gray-800">Walang Saksi</label>
                        </div>
                        <div class="flex items-start bg-gray-50 p-4 rounded-lg border border-gray-200">
                            <input type="checkbox" id="noRespondent" name="no_respondent" value="1" class="h-5 w-5 mt-0.5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <label for="noRespondent" class="ml-3 text-sm font-medium text-gray-800">Walang Inireklamo</label>
                        </div>
                    </div>
                    <div class="mt-8 flex justify-end">
                        <button type="button" id="startFormBtn" class="px-8 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Magpatuloy</button>
                    </div>
                </div>

                <!-- NEW: Main Form Container (Initially Hidden) -->
                <div id="mainFormContainer" style="display: none;">
                    <!-- #FIX: Page Indicator Navigation - Switched to flexbox for centering and removed numbers -->
                    <div id="pageIndicatorNav" class="flex flex-row flex-wrap justify-center gap-2 mb-6">
                        <button data-page="1" class="page-indicator text-sm font-semibold py-2 px-3 rounded-lg shadow">Pinangyarihan</button>
                        <button data-page="2" class="page-indicator text-sm font-semibold py-2 px-3 rounded-lg shadow">Nagrereklamo</button>
                        <button data-page="3" class="page-indicator text-sm font-semibold py-2 px-3 rounded-lg shadow">Biktima</button>
                        <button data-page="4" class="page-indicator text-sm font-semibold py-2 px-3 rounded-lg shadow">Saksi</button>
                        <button data-page="5" class="page-indicator text-sm font-semibold py-2 px-3 rounded-lg shadow">Inireklamo</button>
                        <button data-page="6" class="page-indicator text-sm font-semibold py-2 px-3 rounded-lg shadow">Salaysay</button>
                    </div>
                    
                    <div class="bg-white p-8 rounded-xl shadow-md">
                        <form method="POST" action="blotteradmin.php" id="blotterForm" novalidate>
                            
                            <!-- #FIX: Hidden inputs to track the state of the initial checkboxes for submission -->
                            <input type="hidden" id="hidden_complainant_is_victim" name="complainant_is_victim" value="0">
                            <input type="hidden" id="hidden_no_witness" name="no_witness" value="0">
                            <input type="hidden" id="hidden_no_respondent" name="no_respondent" value="0">

                            <!-- Page 1: Pinangyarihan -->
                            <div id="Page_1">
                                <section class="mb-8">
                                    <h2 class="text-2xl font-bold text-gray-800 border-b pb-3 mb-6">Pinangyarihan</h2>
                                    <div class="grid md:grid-cols-2 gap-6">
                                        <div class="md:col-span-1">
                                            <label for="incident_date" class="block text-sm font-medium text-gray-700 mb-1">Petsa at Oras ng Insidente</label>
                                            <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                                            <input type="date" name="incident_date" id="incident_date" class ="w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 col-span-2" max="<?= date('Y-m-d'); ?>" required>
                                                <select name="incident_hour" id="incident_hour" class="w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" required>
                                                    <option value="" disabled selected hidden>HH</option>
                                                    <?php for($i = 1; $i <= 12; $i++): ?><option value="<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?>"><?= str_pad($i, 2, '0', STR_PAD_LEFT) ?></option><?php endfor; ?>
                                                </select>
                                                <select name="incident_minute" id="incident_minute" class="w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" required>
                                                    <option value="" disabled selected hidden>MM</option>
                                                    <?php for($i = 0; $i <= 59; $i++): ?><option value="<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?>"><?= str_pad($i, 2, '0', STR_PAD_LEFT) ?></option><?php endfor; ?>
                                                </select>
                                                <select name="incident_period" id="incident_period" class="w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" required>
                                                    <option value="" disabled selected hidden>AM/PM</option>    
                                                    <option value="AM">AM</option>
                                                    <option value="PM">PM</option>
                                                </select>
                                            </div>
                                             <span id="incident_date_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <input type="hidden" name="complaint_description" id="complaint_description" value="">
                                            <span id="complaint_description_error" class="error-message"></span>
                                        </div>
                                    </div>
                                    <!-- Location Map Section -->
                                    <div class="map-section mt-6">
                                        <h3 class="text-lg font-semibold text-gray-800 mb-3">Lugar ng Pinangyarihan</h3>
                                        <div id="incidentMap" class="w-full rounded-md shadow-sm">
                                            <div style="padding: 20px; text-align: center; color: #666;">
                                                Loading map... If you see this message, the map container is visible but Leaflet hasn't loaded yet.
                                            </div>
                                        </div>
                                        <button type="button" id="mapToggleBtn" class="map-toggle-btn w-full">
                                            <span id="mapToggleText">Palakihin ang Mapa </span>
                                        </button>
                                        
                                        <!-- Address Input Field -->
                                        <div class="mt-4">
                                            <label for="incident_address" class="block text-sm font-medium text-gray-700 mb-2">Tiyak na Lokasyon</label>
                                            <input type="text" id="incident_address" name="incident_address" 
                                                   placeholder="I-click o i-drag ang marker sa mapa upang makuha ang address" 
                                                   class="w-full p-3 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" 
                                                   readonly>
                                            <div class="mt-1 text-xs text-gray-500">
                                                <span>Mga koordinado: </span>
                                                <span id="mapCoordinates">Hindi pa napili</span>
                                            </div>
                                        </div>
                                        
                                        <!-- Hidden inputs to store coordinates -->
                                        <input type="hidden" id="incident_latitude" name="incident_latitude" value="">
                                        <input type="hidden" id="incident_longitude" name="incident_longitude" value="">
                                    </div>
                                </section>
                                <div class="flex justify-end pt-4 border-t">
                                    <button type="button" onclick="changePage(1)" class="px-8 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Susunod</button>
                                </div>
                            </div>

                            <!-- Page 2: Impormasyon ng Nagrereklamo -->
                            <div id="Page_2" style="display:none;">
                                <section class="mb-8">
                                    <h2 class="text-2xl font-bold text-gray-800 border-b pb-3 mb-6">Impormasyon ng Nagrereklamo</h2>
                                    <div class="grid md:grid-cols-3 gap-6 mb-4">
                                        <div>
                                            <label for="complainant_first_name" class="block text-sm font-medium text-gray-700 mb-1">Unang Pangalan</label>
                                            <input type="text" name="complainant_first_name" id="complainant_first_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*" required>
                                            <span id="complainant_first_name_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="complainant_middle_name" class="block text-sm font-medium text-gray-700 mb-1">Gitnang Pangalan</label>
                                            <input type="text" name="complainant_middle_name" id="complainant_middle_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*">
                                            <span id="complainant_middle_name_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="complainant_last_name" class="block text-sm font-medium text-gray-700 mb-1">Apelyido</label>
                                            <input type="text" name="complainant_last_name" id="complainant_last_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*" required>
                                            <span id="complainant_last_name_error" class="error-message"></span>
                                        </div>
                                    </div>
                                    <div class="grid md:grid-cols-3 gap-6">
                                        <div>
                                            <label for="complainant_age" class="block text-sm font-medium text-gray-700 mb-1">Edad</label>
                                            <select name="complainant_age" id="complainant_age" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" required>
                                                <option value="" disabled selected hidden>Pumili ng Edad</option>
                                                <?php for($i = 18; $i <= 120; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
                                            </select>
                                            <span id="complainant_age_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="complainant_gender" class="block text-sm font-medium text-gray-700 mb-1">Kasarian</label>
                                            <select name="complainant_gender" id="complainant_gender" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" required>
                                                <option value="" disabled selected hidden>Pumili ng Kasarian</option>
                                                <option value="Male">Male</option>
                                                <option value="Female">Female</option>
                                            </select>
                                            <span id="complainant_gender_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="complainant_phone" class="block text-sm font-medium text-gray-700 mb-1">Telepono</label>
                                            <input type="tel" name="complainant_phone" id="complainant_phone" placeholder="0xxx-xxx-xxxx" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="0\d{3}-\d{3}-\d{4}" maxlength="13">
                                            <span id="complainant_phone_error" class="error-message"></span>
                                        </div>
                                    </div>
                                    <div class="mt-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Tirahan</label>
                                        <div id="complainant_address_container"></div>
                                    </div>
                                </section>
                                <div class="flex justify-between items-center pt-6 border-t mt-6">
                                    <button type="button" onclick="changePage(-1)" class="px-6 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300">Bumalik</button>
                                    <button type="button" onclick="changePage(1)" class="px-8 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700">Susunod</button>
                                </div>
                            </div>

                            <!-- Page 3: Impormasyon ng Biktima -->
                            <div id="Page_3" style="display:none;">
                                <section class="mb-8">
                                    <h2 class="text-2xl font-bold text-gray-800 border-b pb-3 mb-6">Impormasyon ng Biktima</h2>
                                    <div class="grid md:grid-cols-3 gap-6 mb-4">
                                        <div>
                                            <label for="victim_first_name" class="block text-sm font-medium text-gray-700 mb-1">Unang Pangalan</label>
                                            <input type="text" name="victim_first_name" id="victim_first_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*" required>
                                            <span id="victim_first_name_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="victim_middle_name" class="block text-sm font-medium text-gray-700 mb-1">Middle Name</label>
                                            <input type="text" name="victim_middle_name" id="victim_middle_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*">
                                            <span id="victim_middle_name_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="victim_last_name" class="block text-sm font-medium text-gray-700 mb-1">Apelyido</label>
                                            <input type="text" name="victim_last_name" id="victim_last_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*" required>
                                            <span id="victim_last_name_error" class="error-message"></span>
                                        </div>
                                    </div>
                                    <div class="grid md:grid-cols-3 gap-6">
                                        <div>
                                            <label for="victim_age" class="block text-sm font-medium text-gray-700 mb-1">Edad</label>
                                            <select name="victim_age" id="victim_age" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" required>
                                                <option value="" disabled selected hidden>Pumili ng Edad</option>
                                                <?php for($i = 1; $i <= 120; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
                                            </select>
                                            <span id="victim_age_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="victim_gender" class="block text-sm font-medium text-gray-700 mb-1">Kasarian</label>
                                            <select name="victim_gender" id="victim_gender" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" required>
                                                <option value="" disabled selected hidden>Pumili ng Kasarian</option>
                                                <option value="Male">Male</option>
                                                <option value="Female">Female</option>
                                            </select>
                                            <span id="victim_gender_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="victim_phone" class="block text-sm font-medium text-gray-700 mb-1">Telepono</label>
                                            <input type="tel" name="victim_phone" id="victim_phone" placeholder="0xxx-xxx-xxxx" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="0\d{3}-\d{3}-\d{4}" maxlength="13">
                                            <span id="victim_phone_error" class="error-message"></span>
                                        </div>
                                    </div>
                                    <div class="mt-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Tirahan</label>
                                        <div id="victim_address_container"></div>
                                    </div>
                                </section>
                                <div class="flex justify-between items-center pt-6 border-t mt-6">
                                    <button type="button" onclick="changePage(-1)" class="px-6 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300">Bumalik</button>
                                    <button type="button" onclick="changePage(1)" class="px-8 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700">Susunod</button>
                                </div>
                            </div>
                            
                            <!-- Page 4: Impormasyon ng Saksi -->
                            <div id="Page_4" style="display:none;">
                                 <section class="mb-8">
                                    <h2 class="text-2xl font-bold text-gray-800 border-b pb-3 mb-6">Impormasyon ng Saksi (kung meron)</h2>
                                    <div class="grid md:grid-cols-3 gap-6 mb-4">
                                        <div><label for="witness_first_name" class="block text-sm font-medium text-gray-700 mb-1">Unang Pangalan</label><input type="text" name="witness_first_name" id="witness_first_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*"><span id="witness_first_name_error" class="error-message"></span></div>
                                        <div><label for="witness_middle_name" class="block text-sm font-medium text-gray-700 mb-1">Gitnang Pangalan</label><input type="text" name="witness_middle_name" id="witness_middle_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*"><span id="witness_middle_name_error" class="error-message"></span></div>
                                        <div><label for="witness_last_name" class="block text-sm font-medium text-gray-700 mb-1">Apelyido</label><input type="text" name="witness_last_name" id="witness_last_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*"><span id="witness_last_name_error" class="error-message"></span></div>
                                    </div>
                                    <div class="grid md:grid-cols-3 gap-6">
                                        <div>
                                            <label for="witness_age" class="block text-sm font-medium text-gray-700 mb-1">Edad</label>
                                            <select name="witness_age" id="witness_age" class="w-full p-2 border border-gray-300 rounded-md shadow-sm"><option value="" disabled selected hidden>Pumili ng Edad</option><?php for($i = 1; $i <= 120; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?></select>
                                            <span id="witness_age_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="witness_gender" class="block text-sm font-medium text-gray-700 mb-1">Kasarian</label>
                                            <select name="witness_gender" id="witness_gender" class="w-full p-2 border border-gray-300 rounded-md shadow-sm"><option value="" disabled selected hidden>Pumili ng Kasarian</option><option value="Male">Male</option><option value="Female">Female</option></select>
                                            <span id="witness_gender_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="witness_phone" class="block text-sm font-medium text-gray-700 mb-1">Telepono</label>
                                            <input type="tel" name="witness_phone" id="witness_phone" placeholder="0xxx-xxx-xxxx" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="0\d{3}-\d{3}-\d{4}" maxlength="13">
                                            <span id="witness_phone_error" class="error-message"></span>
                                        </div>
                                    </div>
                                    <div class="mt-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Tirahan</label>
                                        <div id="witness_address_container"></div>
                                    </div>
                                </section>
                                <div class="flex justify-between items-center pt-6 border-t mt-6">
                                    <button type="button" onclick="changePage(-1)" class="px-6 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300">Bumalik</button>
                                    <button type="button" onclick="changePage(1)" class="px-8 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700">Susunod</button>
                                </div>
                            </div>

                            <!-- Page 5: Impormasyon ng Inireklamo -->
                            <div id="Page_5" style="display:none;">
                                <section class="mb-8">
                                    <h2 class="text-2xl font-bold text-gray-800 border-b pb-3 mb-6">Impormasyon ng Inireklamo (kung meron)</h2>
                                    <div class="grid md:grid-cols-3 gap-6 mb-4">
                                        <div><label for="respondent_first_name" class="block text-sm font-medium text-gray-700 mb-1">Unang Pangalan</label><input type="text" name="respondent_first_name" id="respondent_first_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*"><span id="respondent_first_name_error" class="error-message"></span></div>
                                        <div><label for="respondent_middle_name" class="block text-sm font-medium text-gray-700 mb-1">Gitnang Pangalan</label><input type="text" name="respondent_middle_name" id="respondent_middle_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*"><span id="respondent_middle_name_error" class="error-message"></span></div>
                                        <div><label for="respondent_last_name" class="block text-sm font-medium text-gray-700 mb-1">Apelyido</label><input type="text" name="respondent_last_name" id="respondent_last_name" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="[a-zA-Z\sñÑ-]*"><span id="respondent_last_name_error" class="error-message"></span></div>
                                    </div>
                                    <div class="grid md:grid-cols-3 gap-6">
                                        <div>
                                            <label for="respondent_age" class="block text-sm font-medium text-gray-700 mb-1">Edad</label>
                                            <select name="respondent_age" id="respondent_age" class="w-full p-2 border border-gray-300 rounded-md shadow-sm"><option value="" disabled selected hidden>Pumili ng Edad</option><?php for($i = 1; $i <= 120; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?></select>
                                            <span id="respondent_age_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="respondent_gender" class="block text-sm font-medium text-gray-700 mb-1">Kasarian</label>
                                            <select name="respondent_gender" id="respondent_gender" class="w-full p-2 border border-gray-300 rounded-md shadow-sm"><option value="" disabled selected hidden>Pumili ng Kasarian</option><option value="Male">Male</option><option value="Female">Female</option></select>
                                            <span id="respondent_gender_error" class="error-message"></span>
                                        </div>
                                        <div>
                                            <label for="respondent_phone" class="block text-sm font-medium text-gray-700 mb-1">Telepono</label>
                                            <input type="tel" name="respondent_phone" id="respondent_phone" placeholder="0xxx-xxx-xxxx" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" pattern="0\d{3}-\d{3}-\d{4}" maxlength="13">
                                            <span id="respondent_phone_error" class="error-message"></span>
                                        </div>
                                    </div>
                                    <div class="mt-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Tirahan</label>
                                        <div id="respondent_address_container"></div>
                                    </div>
                                </section>
                                 <div class="flex justify-between items-center pt-6 border-t mt-6">
                                    <button type="button" onclick="changePage(-1)" class="px-6 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300">Bumalik</button>
                                    <button type="button" onclick="changePage(1)" class="px-8 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700">Susunod</button>
                                </div>
                            </div>

                            <!-- Page 6: Salaysay & Checkboxes -->
                            <div id="Page_6" style="display:none;">
                                <section class="mb-8">
                                    <h2 class="text-2xl font-bold text-gray-800 border-b pb-3 mb-6">Salaysay</h2>
                                    <div class="mb-6">
                                        <label for="complaint_statement" class="block text-sm font-medium text-gray-700 mb-1">Maikling Salaysay ng Pangyayari</label>
                                        <textarea name="complaint_statement" id="complaint_statement" placeholder="Isalaysay ang buong detalye ng insidente." rows="6" class="w-full p-2 border border-gray-300 rounded-md shadow-sm" required></textarea>
                                        <span id="complaint_statement_error" class="error-message"></span>
                                    </div>
                                </section>

                                <div class="bg-gray-50 p-4 rounded-lg flex items-start space-x-3 mt-8">
                                    <input type="checkbox" name="reported_by" id="reported_by" value="1" class="h-5 w-5 mt-1 text-blue-600 border-gray-300 rounded focus:ring-blue-500" required>
                                    <label for="reported_by" class="text-sm text-gray-700">Inuulat sa pamamagitan ng personal ni <strong><?php echo htmlspecialchars($google_name ?? "User"); ?></strong></label>
                                </div>
                                <div class="bg-gray-50 p-4 rounded-lg flex items-start space-x-3 mt-4">
                                    <input type="checkbox" name="is_affirmed" id="is_affirmed" value="1" class="h-5 w-5 mt-1 text-blue-600 border-gray-300 rounded focus:ring-blue-500" required>
                                    <label for="is_affirmed" class="text-sm text-gray-700">Pinapatunayan ko na ang mga detalye na nakalagay sa reklamo na ito ay totoo at tama sa abot ng aking kaalaman.</label>
                                </div>

                                <div class="flex justify-between items-center pt-6 border-t mt-6">
                                    <button type="button" onclick="changePage(-1)" class="px-6 py-2 bg-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-300">Bumalik</button>
                                    <button type="button" id="openModalBtn" class="px-8 py-3 bg-green-600 text-white font-semibold rounded-lg shadow-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">I-Check</button>
                                </div>
                            </div>

                        </form>
                    </div>
                </div> <!-- End Main Form Container -->
            </main>
        </div>
    </div>

   <!-- Review Modal -->
<div id="reviewModal" class="fixed inset-0 bg-black bg-opacity-75 hidden flex items-center justify-center z-[100] p-4 transition-opacity duration-300 opacity-0">
    <div class="bg-gray-50 p-8 rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto transform scale-95 transition-transform duration-300">
        <div class="flex justify-between items-center border-b border-gray-200 pb-4 mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Suriin ang Reklamo</h2>
            <button type="button" id="closeModalBtn" class="text-gray-400 hover:text-gray-600 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <!-- Dynamic Content Area -->
        <div id="reviewContent" class="space-y-8">
            <!-- Content will be dynamically generated here -->
        </div>

        <div class="mt-8 pt-6 border-t border-black-200">
            <h3 class="text-lg font-semibold text-black-800 mb-4">Kumpirmasyon</h3>
            <div class="space-y-3 text-sm text-black-600">
                <div class="flex items-center">
                <svg class="h-5 w-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                </svg>
                <span>
                    Inuulat sa pamamagitan ng personal ni
                    <strong><?php echo htmlspecialchars($google_name ?? "User"); ?></strong>
                </span>
                </div>

                <div class="flex items-start">
                     <svg class="h-5 w-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                    <span>Pinapatunayan ko na ang mga detalye na nakalagay sa reklamo na ito ay totoo at tama sa abot ng aking kaalaman</span>
                </div>
            </div>
        </div>

        <div class="flex justify-end space-x-4 mt-8">
            <button type="button" id="editBtn" class="px-6 py-3 bg-white text-gray-800 font-semibold rounded-lg border border-gray-300 hover:bg-gray-100 transition-colors focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2">
                Baguhin
            </button>
            <!-- #FIX: Changed to type="button" and added id="finalSubmitBtn" -->
            <button type="button" id="finalSubmitBtn" class="px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                I-Submit
            </button>
        </div>
    </div>
</div>

    <!-- Success Modal -->
    <div id="successModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100">
                    <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900">Submitted Successfully</h3>
                <div class="mt-2 px-7 py-3"><p class="text-sm text-gray-500">The blotter report has been saved.</p></div>
                <div class="items-center px-4 py-3">
                    <button id="ok-btn" class="px-4 py-2 bg-green-500 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-green-300">OK</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Custom Alert/Toast Notification -->
    <div id="customAlert" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-red-600 text-white py-3 px-6 rounded-lg shadow-xl text-lg font-semibold z-[200] opacity-0 transition-opacity duration-300 pointer-events-none">
        <span id="customAlertMessage"></span>
    </div>

    <script src="js/ml_classification.js" defer></script>
    <script src="js/sidebar.js" defer></script>
    <script>
    // This script runs before the page is rendered
    if (localStorage.getItem('sidebarState') === 'collapsed') {
        document.documentElement.classList.add('sidebar-collapsed');
    }
    </script>

<script>
        // --- Custom Alert Notification ---
        const customAlert = document.getElementById('customAlert');
        const customAlertMessage = document.getElementById('customAlertMessage');
        let alertTimeout; // To handle multiple rapid clicks

        function showCustomAlert(message) {
            // Clear any existing timeout to prevent the alert from disappearing prematurely
            clearTimeout(alertTimeout);

            customAlertMessage.textContent = message;
            customAlert.classList.remove('opacity-0'); // Fade in

            // Set a timeout to fade it out
            alertTimeout = setTimeout(() => {
                customAlert.classList.add('opacity-0');
            }, 3000); // Display for 3 seconds
        }

        // --- CLIENT-SIDE VALIDATION SCRIPT ---
        const fieldsToValidate = {
            'complainant_first_name': { required: true, lettersOnly: true, label: 'This Field' },
            'complainant_middle_name': { lettersOnly: true, label: 'This Field' },
            'complainant_last_name': { required: true, lettersOnly: true, label: 'This Field' },
            'complainant_age': { required: true, min: 18, max: 120, label: 'This Field' },
            'complainant_gender': { required: true, label: 'This Field' },
            'complainant_phone': { phone: true, label: 'This Field' },
            'complainant_region': { required: true, label: 'Region' },
            'complainant_city': { required: true, label: 'City/Municipality' },
            'complainant_barangay': { required: true, label: 'Barangay' },
            'complainant_street_address': { required: true, label: 'Street Address' },
            'victim_first_name': { required: true, lettersOnly: true, label: 'This Field' },
            'victim_middle_name': { lettersOnly: true, label: 'This Field' },
            'victim_last_name': { required: true, lettersOnly: true, label: 'This Field' },
            'victim_age': { required: true, min: 1, max: 120, label: 'This Field' },
            'victim_gender': { required: true, label: 'This Field' },
            'victim_phone': {phone: true, label: 'This Field' },
            'victim_region': { required: true, label: 'Region' },
            'victim_city': { required: true, label: 'City/Municipality' },
            'victim_barangay': { required: true, label: 'Barangay' },
            'victim_street_address': { required: true, label: 'Street Address' },
            'witness_first_name': { lettersOnly: true, label: 'This Field' },
            'witness_middle_name': { lettersOnly: true, label: 'This Field' },
            'witness_last_name': { lettersOnly: true, label: 'This Field' },
            'witness_age': { min: 1, max: 120, label: 'This Field' },
            'witness_phone': { phone: true, label: 'This Field' },
            'respondent_first_name': { lettersOnly: true, label: 'This Field' },
            'respondent_middle_name': { lettersOnly: true, label: 'This Field' },
            'respondent_last_name': { lettersOnly: true, label: 'This Field' },
            'respondent_age': { min: 1, max: 120, label: 'This Field' },
            'respondent_phone': { phone: true, label: 'This Field' }
        };

        // Add incident details to validation
        fieldsToValidate['incident_date'] = { required: true, label: 'Incident Date' };
        fieldsToValidate['incident_hour'] = { required: true, label: 'Incident Hour' };
        fieldsToValidate['incident_minute'] = { required: true, label: 'Incident Minute' };
        fieldsToValidate['incident_period'] = { required: true, label: 'This Field' };
        fieldsToValidate['complaint_description'] = { required: true, label: 'Uri ng Reklamo' };
        fieldsToValidate['incident_address'] = { required: true, label: 'This Field' };
        fieldsToValidate['complaint_statement'] = { required: true, label: 'This Field' };

        function validateAndDisplay(fieldId) {
            const rules = fieldsToValidate[fieldId];
            const field = document.getElementById(fieldId);
            // Handle the composite date/time fields by targeting a single error span
            const errorSpanId = ['incident_hour', 'incident_minute', 'incident_period'].includes(fieldId) ? 'incident_date_error' : fieldId + '_error';
            const errorSpan = document.getElementById(errorSpanId);
            
            if (!field) return true; // Field not found on page, skip validation.
            
            // NEW: If field is disabled, consider it valid
            if (field.disabled) {
                if (errorSpan) errorSpan.textContent = '';
                field.classList.remove('invalid');
                field.classList.add('valid');
                return true;
            }

            const value = field.value.trim();
            let errorMessage = '';

            if (rules) {
                // Special handling for complaint_description (hidden, auto-filled by AI)
                if (fieldId === 'complaint_description') {
                    const narrativeField = document.getElementById('complaint_statement');
                    if (narrativeField && narrativeField.value.trim() && !value) {
                        errorMessage = `Pakilagay ang Maikling Salaysay at i-click ang \"I-classify\" button.`;
                    } else if (!narrativeField || !narrativeField.value.trim()) {
                        errorMessage = '';
                    }
                } else if (rules.required && !value) {
                    errorMessage = `${rules.label} is required.`;
                } else if (value) { // Only apply other rules if there's a value
                    if (rules.lettersOnly && !/^[a-zA-Z\sñÑ-]*$/.test(value)) {
                        errorMessage = `${rules.label} must only contain letters.`;
                    }
                    if (rules.min && parseInt(value, 10) < rules.min) {
                        errorMessage = `${rules.label} must be at least ${rules.min}.`;
                    }
                    if (rules.max && parseInt(value, 10) > rules.max) {
                        errorMessage = `${rules.label} must not exceed ${rules.max}.`;
                    }
                    if (rules.phone && !/^0\d{3}-\d{3}-\d{4}$/.test(value)) {
                        errorMessage = `Invalid format. Please use 0xxx-xxx-xxxx.`;
                    }
                }
            }

            if (errorSpan) {
                errorSpan.textContent = errorMessage;
            }

            // FIXED: Simplified logic. A field is either invalid (has an error message) or it is valid.
            if (errorMessage) {
                field.classList.add('invalid');
                field.classList.remove('valid');
                return false;
            } else {
                field.classList.remove('invalid');
                field.classList.add('valid');
                return true;
            }
        }
        
        // Attach event listeners to all fields that need validation
        Object.keys(fieldsToValidate).forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field) {
                field.addEventListener('blur', () => validateAndDisplay(fieldId));
                field.addEventListener('input', () => validateAndDisplay(fieldId));
            }
        });

        // --- Phone Number Formatting ---
        const phoneInputs = document.querySelectorAll('input[type="tel"]');
        
        const formatPhoneNumber = (input) => {
            let value = input.value.replace(/\D/g, '');
            if (value.length > 11) value = value.substring(0, 11);

            let formattedValue = '';
            if (value.length > 0) formattedValue = value.substring(0, 4);
            if (value.length > 4) formattedValue += '-' + value.substring(4, 7);
            if (value.length > 7) formattedValue += '-' + value.substring(7);
            input.value = formattedValue;
        };

        phoneInputs.forEach(input => {
            input.addEventListener('input', () => formatPhoneNumber(input));
        });

        // --- Form Navigation & Logic ---
        let currentPage = 1;
        const totalPages = 6;
        const pageStatus = Array(totalPages).fill('unvisited');
        const pageIndicators = document.querySelectorAll('#pageIndicatorNav .page-indicator');

        function updateIndicators() {
            pageIndicators.forEach((indicator, index) => {
                const pageNum = index + 1;
                indicator.classList.remove('current', 'completed', 'unvisited');
                if (pageNum === currentPage) {
                    indicator.classList.add('current');
                } else if (pageStatus[index] === 'completed') {
                    indicator.classList.add('completed');
                } else {
                    indicator.classList.add('unvisited');
                }
            });
        }
        
        pageIndicators.forEach(indicator => {
            indicator.addEventListener('click', () => {
                const targetPage = parseInt(indicator.dataset.page);
                 // NEW: check if indicator is visible before proceeding
                if (indicator.style.display === 'none') {
                    return; 
                }
                
                if (pageStatus[targetPage - 1] === 'completed' || targetPage === currentPage) {
                    showPage(targetPage);
                } else if (targetPage > currentPage && validateCurrentPage()) {
                    for(let i = currentPage; i < targetPage; i++){
                         pageStatus[i - 1] = 'completed';
                    }
                    showPage(targetPage);
                }
            });
        });

        function showPage(pageNumber) {
            if(pageNumber > currentPage) {
                 pageStatus[currentPage - 1] = 'completed';
            }
            
            document.getElementById('Page_' + currentPage).style.display = 'none';
            document.getElementById('Page_' + pageNumber).style.display = 'block';
            currentPage = pageNumber;
            
            if(pageStatus[currentPage - 1] !== 'completed'){
                pageStatus[currentPage - 1] = 'current';
            }

            updateIndicators();
        }

        /**
         * =================================================================
         * MODIFICATION START: Geolocation Validation
         * =================================================================
         * This function now includes a specific check for the map on Page 1.
         */
        function validateCurrentPage() {
            const currentPageDiv = document.getElementById('Page_' + currentPage);
            const fieldsOnPage = currentPageDiv.querySelectorAll('input, select, textarea');
            let isPageValid = true;

            // Specific validation for the map on Page 1
            if (currentPage === 1) {
                const latitude = document.getElementById('incident_latitude').value;
                const longitude = document.getElementById('incident_longitude').value;

                if (!latitude || !longitude) {
                    showCustomAlert('⚠️ Paki-click ang mapa para itakda ang lokasyon ng insidente.');
                    const mapContainer = document.getElementById('incidentMap');
                    if (mapContainer) {
                        // Add a prominent red border to highlight the map as the source of the error.
                        mapContainer.style.border = '3px solid #EF4444'; 
                    }
                    return false; // Immediately stop and prevent page change.
                } else {
                    // If validation passes, ensure the map border returns to its default state.
                    const mapContainer = document.getElementById('incidentMap');
                    if (mapContainer) {
                        mapContainer.style.border = '2px solid #e74c3c'; // Revert to original style from CSS.
                    }
                }
            }
            
            // Check which optional pages are hidden
            const isComplainantVictim = document.getElementById('complainantIsVictim').checked;
            const isNoWitness = document.getElementById('noWitness').checked;
            const isNoRespondent = document.getElementById('noRespondent').checked;
            
            // If we are on a page that should be hidden, consider it valid and skip checks
            if (currentPage === 3 && isComplainantVictim) return true;
            if (currentPage === 4 && isNoWitness) return true;
            if (currentPage === 5 && isNoRespondent) return true;

            fieldsOnPage.forEach(field => {
                if (fieldsToValidate[field.id]) {
                    // Skip validation for complaint_description if we're not on the narrative page (Page 6)
                    if (field.id === 'complaint_description' && currentPage !== 6) {
                        return;
                    }
                    if (!validateAndDisplay(field.id)) {
                        isPageValid = false;
                    }
                }
            });

            const addressPrefixes = ['complainant', 'victim', 'witness', 'respondent'];
            addressPrefixes.forEach(prefix => {
                const addressContainer = document.getElementById(`${prefix}_address_container`);
                if (addressContainer && addressContainer.parentElement.closest('#Page_' + currentPage)) {
                    if (typeof validateAddress !== 'undefined' && !validateAddress(prefix)) {
                        isPageValid = false;
                    }
                }
            });

            return isPageValid;
        }
        /**
         * =================================================================
         * MODIFICATION END
         * =================================================================
         */
        
        // --- MODIFIED: changePage function to skip hidden tabs ---
        window.changePage = function(direction) {
            if (direction > 0) {
                if (!validateCurrentPage()) {
                    // Show a generic alert if the detailed alerts (like the map one) haven't already fired.
                    // Note: The specific alert inside validateCurrentPage for the map provides better UX.
                    showCustomAlert('⚠️ Please fill out all required fields correctly.');
                    return;
                }
            }

            let targetPage = currentPage;
            let found = false;

            while (!found) {
                targetPage += direction;
                if (targetPage < 1 || targetPage > totalPages) {
                    break; // Reached the end
                }
                
                const indicator = document.querySelector(`[data-page="${targetPage}"]`);
                if (indicator && indicator.style.display !== 'none') {
                    found = true;
                }
            }

            if (found) {
                showPage(targetPage);
            }
        }
        
        // --- Checkbox logic ---
        const complainantIsVictimCheckbox = document.getElementById('complainantIsVictim');
        const noWitnessCheckbox = document.getElementById('noWitness');
        const noRespondentCheckbox = document.getElementById('noRespondent');

        // 1. Complainant is Victim Logic
        function syncVictimData() {
            const isChecked = complainantIsVictimCheckbox.checked;
            const complainantFields = ['first_name', 'middle_name', 'last_name', 'age', 'gender', 'phone', 'region', 'city', 'barangay', 'postal_code', 'street_address'];
            
            complainantFields.forEach(field => {
                const complainantEl = document.getElementById(`complainant_${field}`);
                const victimEl = document.getElementById(`victim_${field}`);
                
                if (complainantEl && victimEl) {
                    if (isChecked) {
                        victimEl.value = complainantEl.value;
                        victimEl.disabled = true;
                        if (victimEl.tagName === 'SELECT') {
                            victimEl.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        validateAndDisplay(victimEl.id);
                    } else {
                        victimEl.disabled = false;
                    }
                }
            });
        }

        // #FIX: Consolidated function to hide/show all optional pages
        function updateOptionalPages() {
            const isComplainantVictim = complainantIsVictimCheckbox.checked;
            const isNoWitness = noWitnessCheckbox.checked;
            const isNoRespondent = noRespondentCheckbox.checked;

            const victimIndicator = document.querySelector('[data-page="3"]');
            const witnessIndicator = document.querySelector('[data-page="4"]');
            const respondentIndicator = document.querySelector('[data-page="5"]');

            if(victimIndicator) victimIndicator.style.display = isComplainantVictim ? 'none' : 'flex';
            if (witnessIndicator) witnessIndicator.style.display = isNoWitness ? 'none' : 'flex';
            if (respondentIndicator) respondentIndicator.style.display = isNoRespondent ? 'none' : 'flex';
        }

        function waitForLeaflet(callback, maxAttempts = 20) {
            let attempts = 0;
            const checkLeaflet = () => {
                attempts++;
                if (typeof L !== 'undefined' && L.map) {
                    console.log('Leaflet loaded successfully after', attempts, 'attempts');
                    callback();
                } else if (attempts < maxAttempts) {
                    console.log('Waiting for Leaflet... attempt', attempts);
                    setTimeout(checkLeaflet, 250);
                } else {
                    console.error('Leaflet failed to load after', maxAttempts, 'attempts');
                    addMapRetryButton();
                }
            };
            checkLeaflet();
        }

        document.addEventListener('DOMContentLoaded', () => {
            const initialOptions = document.getElementById('initialOptions');
            const mainFormContainer = document.getElementById('mainFormContainer');
            const startFormBtn = document.getElementById('startFormBtn');

            const hiddenComplainantIsVictim = document.getElementById('hidden_complainant_is_victim');
            const hiddenNoWitness = document.getElementById('hidden_no_witness');
            const hiddenNoRespondent = document.getElementById('hidden_no_respondent');

            startFormBtn.addEventListener('click', () => {
                initialOptions.style.display = 'none';
                mainFormContainer.style.display = 'block';

                updateOptionalPages();
                syncVictimData();

                pageStatus[0] = 'current';
                updateIndicators();
            
                initializePhilippineAddress('complainant', true);
                initializePhilippineAddress('victim', true);
                initializePhilippineAddress('witness', false);
                initializePhilippineAddress('respondent', false);
                
                waitForLeaflet(() => {
                    console.log('Initializing map...');
                    initializeIncidentMap();
                });
            });
            
            // #FIX: Updated change listeners to call the single update function
            complainantIsVictimCheckbox.addEventListener('change', () => {
                hiddenComplainantIsVictim.value = complainantIsVictimCheckbox.checked ? '1' : '0';
                syncVictimData();
                updateOptionalPages();
            });
            
            const complainantInputs = document.querySelectorAll('[id^="complainant_"]');
            complainantInputs.forEach(input => {
                input.addEventListener('input', () => {
                    if (complainantIsVictimCheckbox.checked) {
                        syncVictimData();
                    }
                });
            });

            noWitnessCheckbox.addEventListener('change', () => {
                hiddenNoWitness.value = noWitnessCheckbox.checked ? '1' : '0';
                updateOptionalPages();
            });

            noRespondentCheckbox.addEventListener('change', () => {
                hiddenNoRespondent.value = noRespondentCheckbox.checked ? '1' : '0';
                updateOptionalPages();
            });
        });


        // --- Review Modal Logic ---
        const openModalBtn = document.getElementById("openModalBtn");
        const reviewModal = document.getElementById("reviewModal");
        const reviewContent = document.getElementById("reviewContent");
        const editBtn = document.getElementById("editBtn");
        const closeModalBtn = document.getElementById("closeModalBtn");
        const form = document.getElementById("blotterForm");
        const modalInner = reviewModal.querySelector('div:first-child');

        function openReviewModal() {
            reviewModal.classList.remove("hidden");
            setTimeout(() => {
                reviewModal.classList.remove("opacity-0");
                modalInner.classList.remove("scale-95");
            }, 10);
        }

        function closeReviewModal() {
            reviewModal.classList.add("opacity-0");
            modalInner.classList.add("scale-95");
            setTimeout(() => {
                reviewModal.classList.add("hidden");
            }, 300); // Match transition duration
        }
        
        openModalBtn.addEventListener("click", () => {
            let isFormValid = true;
            const isComplainantVictim = complainantIsVictimCheckbox.checked;
            const isNoWitness = noWitnessCheckbox.checked;
            const isNoRespondent = noRespondentCheckbox.checked;
             
             Object.keys(fieldsToValidate).forEach(fieldId => {
                // Skip validation for fields in hidden sections
                if (isComplainantVictim && fieldId.startsWith('victim_')) return;
                if (isNoWitness && fieldId.startsWith('witness_')) return;
                if (isNoRespondent && fieldId.startsWith('respondent_')) return;

                const field = document.getElementById(fieldId);
                if (field) {
                    if (!validateAndDisplay(fieldId)) {
                        isFormValid = false;
                    }
                }
             });

             const addressPrefixes = ['complainant', 'victim', 'witness', 'respondent'];
             addressPrefixes.forEach(prefix => {
                 if (isComplainantVictim && prefix === 'victim') return;
                 if (isNoWitness && prefix === 'witness') return;
                 if (isNoRespondent && prefix === 'respondent') return;

                 const addressContainer = document.getElementById(`${prefix}_address_container`);
                 if (addressContainer) {
                     if (!validateAddress(prefix)) {
                         isFormValid = false;
                     }
                 }
             });
             
             ['reported_by', 'is_affirmed'].forEach(id => {
                 const checkbox = document.getElementById(id);
                 if (!checkbox.checked) {
                     isFormValid = false;
                     checkbox.classList.add('invalid');
                 } else {
                     checkbox.classList.remove('invalid');
                 }
             });

            if (isFormValid) {
                const formData = new FormData(form);
                let html = "";

                const buildSection = (title, fields) => {
                    let sectionHtml = '';
                    let contentHtml = '';
                    let hasContent = false;

                    fields.forEach(field => {
                        let value = '';
                        if (field.isAddress) {
                            value = getFormattedAddress(field.prefix);
                        } else {
                            if (title === 'Biktima' && isComplainantVictim) {
                                const complainantKey = field.key.replace('victim_', 'complainant_');
                                value = formData.get(complainantKey);
                            } else {
                                value = formData.get(field.key);
                            }
                        }
                        
                        if (value && value.trim() !== "") {
                            hasContent = true;
                            contentHtml += `<div class="grid grid-cols-3 gap-4 py-1"><strong class="col-span-1 text-gray-700">${field.label}:</strong> <span class="col-span-2 text-gray-900">${value}</span></div>`;
                        }
                    });

                    if (hasContent) {
                        sectionHtml = `<div class="mb-6">
                                        <h3 class="text-xl font-semibold text-gray-800 border-b pb-2 mb-4">${title}</h3>
                                        <div class="space-y-1">
                                            ${contentHtml}
                                        </div>
                                       </div>`;
                    }
                    return sectionHtml;
                };
                
                let mainInfoHtml = '<div class="mb-6"><h3 class="text-xl font-semibold text-gray-800 border-b pb-2 mb-4">Pinangyarihan</h3><div class="space-y-2">';
                const incidentDate = formData.get('incident_date');
                const incidentHour = formData.get('incident_hour');
                const incidentMinute = formData.get('incident_minute');
                const incidentPeriod = formData.get('incident_period');
                const incidentAddress = formData.get('incident_address');
                const complaintDescription = formData.get('complaint_description');
                let complaintRecommendation = formData.get('complaint_recommendation');
                // Fallback: derive recommendation from description if missing
                if ((!complaintRecommendation || !complaintRecommendation.trim()) && complaintDescription && typeof getRecommendationForCategory === 'function') {
                    const derived = getRecommendationForCategory(complaintDescription.toLowerCase());
                    complaintRecommendation = derived;
                }
                // Always sync the hidden field with what is shown in the modal 
                (function(){ const recField = document.getElementById('complaint_recommendation'); if (recField && complaintRecommendation) recField.value = complaintRecommendation; })();

                if (incidentDate) {
                    mainInfoHtml += `<div class="grid grid-cols-3 gap-4 py-1"><strong class="col-span-1 text-gray-700">Petsa at Oras:</strong> <span class="col-span-2 text-gray-900">${incidentDate} ${incidentHour}:${incidentMinute} ${incidentPeriod}</span></div>`;
                }
                if (complaintDescription) {
                    mainInfoHtml += `<div class="grid grid-cols-3 gap-4 py-1"><strong class="col-span-1 text-gray-700">Uri ng Reklamo:</strong> <span class="col-span-2 text-gray-900">${complaintDescription}</span></div>`;
                }
                if (complaintRecommendation) {
                    mainInfoHtml += `<div class=\"mt-2 p-3 rounded-md border bg-green-50 border-green-200\"><p class=\"text-sm font-semibold text-green-800 mb-1\">Recommended Barangay Action</p><p class=\"text-sm text-green-800\">${complaintRecommendation}</p></div>`;
                }
                if (incidentAddress) {
                    mainInfoHtml += `<div class="grid grid-cols-3 gap-4 py-1"><strong class="col-span-1 text-gray-700">Lugar ng Insidente:</strong> <span class="col-span-2 text-gray-900">${incidentAddress}</span></div>`;
                }
                mainInfoHtml += '</div></div>';
                html += mainInfoHtml;

                const sections = [
                    {
                        title: 'Nagrereklamo',
                        fields: [
                            { key: 'complainant_first_name', label: 'Unang Pangalan' },
                            { key: 'complainant_middle_name', label: 'Gitnang Pangalan' },
                            { key: 'complainant_last_name', label: 'Apelyido' },
                            { key: 'complainant_age', label: 'Edad' },
                            { key: 'complainant_gender', label: 'Kasarian' },
                            { key: 'complainant_phone', label: 'Telepono' },
                            { key: 'complainant_address', label: 'Tirahan', isAddress: true, prefix: 'complainant' },
                        ]
                    },
                    {
                        title: 'Biktima',
                        fields: [
                            { key: 'victim_first_name', label: 'Unang Pangalan' },
                            { key: 'victim_middle_name', label: 'Gitnang Pangalan' },
                            { key: 'victim_last_name', label: 'Apelyido' },
                            { key: 'victim_age', label: 'Edad' },
                            { key: 'victim_gender', label: 'Kasarian' },
                            { key: 'victim_phone', label: 'Telepono' },
                            { key: 'victim_address', label: 'Tirahan', isAddress: true, prefix: 'victim' },
                        ]
                    },
                    {
                        title: 'Saksi',
                        fields: [
                            { key: 'witness_first_name', label: 'Unang Pangalan' },
                            { key: 'witness_middle_name', label: 'Gitnang Pangalan' },
                            { key: 'witness_last_name', label: 'Apelyido' },
                            { key: 'witness_age', label: 'Edad' },
                            { key: 'witness_gender', label: 'Kasarian' },
                            { key: 'witness_phone', label: 'Telepono' },
                            { key: 'witness_address', label: 'Tirahan', isAddress: true, prefix: 'witness' },
                        ]
                    },
                    {
                        title: 'Inireklamo',
                        fields: [
                            { key: 'respondent_first_name', label: 'Unang Pangalan' },
                            { key: 'respondent_middle_name', label: 'Gitnang Pangalan' },
                            { key: 'respondent_last_name', label: 'Apelyido' },
                            { key: 'respondent_age', label: 'Edad' },
                            { key: 'respondent_gender', label: 'Kasarian' },
                            { key: 'respondent_phone', label: 'Telepono' },
                            { key: 'respondent_address', label: 'Tirahan', isAddress: true, prefix: 'respondent' },
                        ]
                    }
                ];

                sections.forEach(section => {
                    if (section.title === 'Biktima' && isComplainantVictim) return;
                    if (section.title === 'Saksi' && noWitnessCheckbox.checked) return;
                    if (section.title === 'Inireklamo' && noRespondentCheckbox.checked) return;
                    html += buildSection(section.title, section.fields);
                });
                
                const complaintStatement = formData.get('complaint_statement');
                if (complaintStatement && complaintStatement.trim() !== '') {
                    html += `<div class="mb-6">
                                <h3 class="text-xl font-semibold text-gray-800 border-b pb-2 mb-4">Salaysay ng Pangyayari</h3>
                                <p class="text-gray-800 bg-gray-100 p-3 rounded-md whitespace-pre-wrap">${complaintStatement}</p>
                             </div>`;
                }

                reviewContent.innerHTML = html || "<p class='text-center text-gray-500 italic'>No information provided.</p>";
                openReviewModal();
            } else {
                showCustomAlert('⚠️ Please fill out all required fields correctly.');
            }
        });

        editBtn.addEventListener("click", closeReviewModal);
        closeModalBtn.addEventListener("click", closeReviewModal);
        reviewModal.addEventListener("click", (e) => {
            if (e.target === reviewModal) {
                closeReviewModal();
            }
        });

        const finalSubmitBtn = document.getElementById('finalSubmitBtn');
        if (finalSubmitBtn) {
            finalSubmitBtn.addEventListener('click', function() {
                const form = document.getElementById('blotterForm');
                const recField = document.getElementById('complaint_recommendation');
                let recVal = recField ? recField.value.trim() : '';
                if (!recVal) {
                    const descField = document.getElementById('complaint_description');
                    const desc = descField ? descField.value.trim() : '';
                    if (desc && typeof getRecommendationForCategory === 'function') {
                        recVal = getRecommendationForCategory(desc.toLowerCase()) || '';
                        if (recField) recField.value = recVal;
                    }
                }
                if (!recVal) { showCustomAlert('Recommendation is required.'); return; }
                
                if (!form.querySelector('input[name="submit_complaint"]')) {
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'submit_complaint';
                    hiddenInput.value = 'true';
                    form.appendChild(hiddenInput);
                }
                
                form.submit();
            });
        }
        
        <?php
        if (isset($_SESSION['status'])) {
            if ($_SESSION['status'] == 'success') {
                // #FIX START: This is the corrected JavaScript block
                echo "
                const successModal = document.getElementById('successModal');
                const okBtn = document.getElementById('ok-btn');
                
                // Function to hide the modal
                function dismissSuccessModal() {
                    if (successModal) {
                        successModal.style.display = 'none';
                    }
                }

                // Show the modal
                if (successModal) {
                    successModal.style.display = 'block';
                }
    
                // When OK is clicked, just hide the modal
                if (okBtn) {
                    okBtn.onclick = function() {
                        dismissSuccessModal();
                    }
                }

                // When clicking outside the modal, just hide it
                window.onclick = function(event) {
                    if (event.target == successModal) {
                        dismissSuccessModal();
                    }
                }
                ";
                // #FIX END
            } elseif ($_SESSION['status'] == 'validation_error') {
                 echo "console.error('Server-side validation failed.');";
            } elseif (strpos($_SESSION['status'], 'error:') === 0) {
                $error_message = substr($_SESSION['status'], 6);
                $error_details = isset($_SESSION['error_details']) ? $_SESSION['error_details'] : '';
                
                echo "
                showCustomAlert('❌ Database Error: " . addslashes($error_message) . "');
                
                if ('" . addslashes($error_message) . "'.includes('Data truncation')) {
                    setTimeout(function() {
                        if (confirm('This error is usually caused by gender field size issues. Would you like to run the database fix script?')) {
                            window.open('fix_gender_issue.php', '_blank');
                        }
                    }, 2000);
                }
                ";
            }
            unset($_SESSION['status']);
            unset($_SESSION['errors']);
            unset($_SESSION['form_data']);
            unset($_SESSION['error_details']);
        }
        ?>
    
</script>

<!-- Map Integration JavaScript -->
<script>
// Global variables for map
let incidentMap;
let incidentMarker;
let isMapInitialized = false;

// Initialize map for Page 1 (Pinangyarihan)
function initializeIncidentMap() {
    console.log('initializeIncidentMap called, isMapInitialized:', isMapInitialized);
    if (isMapInitialized) return;
    
    // Check if map container exists
    const mapContainer = document.getElementById('incidentMap');
    if (!mapContainer) {
        console.error('Map container not found');
        return;
    }
    
    // Check if Leaflet is loaded
    if (typeof L === 'undefined') {
        console.error('Leaflet library not loaded, retrying in 500ms...');
        setTimeout(() => {
            initializeIncidentMap();
        }, 500);
        return;
    }
    
    console.log('Leaflet loaded, initializing map...');
    
    try {
        // Barangay San Miguel, Pasig City boundaries from geojson.io tracing
        const barangayCenter = [14.5665, 121.0888]; // Center of Barangay San Miguel
        const barangayBounds = [
            [14.5600, 121.0770], // Southwest corner
            [14.5730, 121.1000]  // Northeast corner
        ];
        
        // Accurate Barangay San Miguel polygon from geojson.io tracing
        // Coordinates converted from GeoJSON [lng, lat] to Leaflet [lat, lng] format
        const barangaySanMiguelPolygon = [
            [14.571169819335282, 121.09453306641467],
            [14.569835859220277, 121.09502635719764],
            [14.569045450356725, 121.09466356942511],
            [14.569213662778509, 121.0954186355072],
            [14.569220591346351, 121.09624450259884],
            [14.56936971499384, 121.09706116503446],
            [14.569887101836684, 121.09800160534081],
            [14.570041737469168, 121.09837317252675],
            [14.568342645009082, 121.09829643952833],
            [14.56768211240518, 121.09841203934076],
            [14.567364481862313, 121.09848590327368],
            [14.563770391241889, 121.09839692415323],
            [14.562933760684288, 121.09835541204319],
            [14.56237979473606, 121.0979500881158],
            [14.561231732539397, 121.09436553470488],
            [14.562265676067128, 121.09404882344512],
            [14.562572868662969, 121.09043211288764],
            [14.563209775539235, 121.09075012504809],
            [14.56381021391664, 121.09045387121108],
            [14.564155809453865, 121.08993553316827],
            [14.564349886930117, 121.08883900422757],
            [14.564771105515959, 121.08798480672789],
            [14.564626635732068, 121.08724970981234],
            [14.564150304998321, 121.08586268291612],
            [14.564094063637214, 121.08488817909455],
            [14.564220957215625, 121.08456435917668],
            [14.56495086022312, 121.08433882767508],
            [14.565690185759792, 121.08425659248792],
            [14.566392820502202, 121.0838540559102],
            [14.566218100359038, 121.08304852675292],
            [14.56574792113237, 121.08239915347684],
            [14.56539634604438, 121.08178071874914],
            [14.565293382993858, 121.0812396542579],
            [14.565332010017627, 121.08076059372144],
            [14.565179102207537, 121.08018298470563],
            [14.566127451935415, 121.07995694422749],
            [14.566799149412503, 121.0791752573557],
            [14.5672595254903, 121.08011325801584],
            [14.568222417490773, 121.08090580595427],
            [14.56949759072208, 121.08155656857917],
            [14.570217680181742, 121.08194418653471],
            [14.568458508612323, 121.08597255836077],
            [14.571968946474897, 121.08783309465377],
            [14.571052873761289, 121.09142218353315],
            [14.571187071253917, 121.09452366953974],
            [14.571169819335282, 121.09453306641467]  // Close polygon
        ];
        
        // Initialize map with Barangay San Miguel boundaries
        incidentMap = L.map('incidentMap', {
            maxBounds: barangayBounds,
            maxBoundsViscosity: 1.0, // Prevent panning outside bounds
            minZoom: 15, // Zoom in to barangay level
            maxZoom: 19  // Allow detailed street view
        }).setView(barangayCenter, 16);
    
    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(incidentMap);
    
    // Add Barangay San Miguel boundary polygon with red dotted border
    const barangayPolygon = L.polygon(barangaySanMiguelPolygon, {
        color: '#e60000',     // Red color matching the reference map
        weight: 4,             // Thicker border for visibility
        fillColor: '#ff0000', // Slight red tint
        fillOpacity: 0.15,    // Subtle fill - translucent red
        dashArray: '10, 15'   // Dotted/dashed line like reference map
    }).addTo(incidentMap);
    
    // Add Barangay San Miguel label
    L.marker([14.567, 121.089], {
        icon: L.divIcon({
            html: '<div style="background: rgba(231, 76, 60, 0.9); color: white; padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 14px; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.3);">SAN MIGUEL</div>',
            className: 'barangay-label',
            iconSize: [80, 30],
            iconAnchor: [40, 15]
        })
    }).addTo(incidentMap);
    
    // Add draggable marker
    incidentMarker = L.marker(barangayCenter, {
        draggable: true
    }).addTo(incidentMap);
    
    // Create custom popup
    const popupContent = `
        <div class="p-2">
            <h4 class="font-semibold text-gray-800 mb-2">Lokasyon ng Insidente</h4>
            <p class="text-sm text-gray-600 mb-2">I-drag ang marker sa tamang lokasyon sa Barangay San Miguel</p>
            <div class="text-xs text-gray-500">
                <div>Latitude: <span id="popupLat">${barangayCenter[0].toFixed(6)}</span></div>
                <div>Longitude: <span id="popupLng">${barangayCenter[1].toFixed(6)}</span></div>
            </div>
        </div>
    `;
    
    incidentMarker.bindPopup(popupContent).openPopup();
    
    // Set initial address
    getAddressFromCoordinates(barangayCenter[0], barangayCenter[1]);
    
    // Update coordinates when marker is dragged
    incidentMarker.on('dragend', function(e) {
        const lat = e.target.getLatLng().lat;
        const lng = e.target.getLatLng().lng;
        
        // Validate coordinates are within Barangay San Miguel
        if (isWithinBarangayBounds(lat, lng)) {
            updateLocationData(lat, lng);
            // Remove any error indicators
            removeErrorIndicator();
        } else {
            // Show error indicator
            showErrorIndicator();
            // Reset marker to previous valid position
            showBarangayError('Ang lokasyon ay dapat nasa loob ng Barangay San Miguel lamang. I-drag ang marker sa loob ng pulang lugar.');
            incidentMarker.setLatLng(barangayCenter);
            updateLocationData(barangayCenter[0], barangayCenter[1]);
        }
    });
    
    // Update coordinates when map is clicked
    incidentMap.on('click', function(e) {
        const lat = e.latlng.lat;
        const lng = e.latlng.lng;
        
        // Validate coordinates are within Barangay San Miguel
        if (isWithinBarangayBounds(lat, lng)) {
            // Move marker to clicked location
            incidentMarker.setLatLng([lat, lng]);
            updateLocationData(lat, lng);
            // Remove any error indicators
            removeErrorIndicator();
        } else {
            // Show error indicator
            showErrorIndicator();
            showBarangayError('Ang lokasyon ay dapat nasa loob ng Barangay San Miguel lamang. I-click sa loob ng pulang lugar.');
        }
    });
    
        isMapInitialized = true;
        console.log('Map initialized successfully!');
        
        // Setup map toggle button
        const mapToggleBtn = document.getElementById('mapToggleBtn');
        const mapToggleText = document.getElementById('mapToggleText');
        
        if (mapToggleBtn) {
            mapToggleBtn.addEventListener('click', function() {
                const isExpanded = mapContainer.classList.toggle('expanded');
                
                // Update button text
                mapToggleText.textContent = isExpanded 
                    ? 'Paliitin ang Mapa ' 
                    : 'Palakihin ang Mapa ';
                
                // Invalidate map size after transition
                setTimeout(() => {
                    if (incidentMap) {
                        incidentMap.invalidateSize();
                    }
                }, 350); // Slightly longer than CSS transition
            });
        }
        
        // Handle map container resize (for window resizing)
        const resizeObserver = new ResizeObserver(entries => {
            if (incidentMap) {
                setTimeout(() => {
                    incidentMap.invalidateSize();
                }, 100);
            }
        });
        resizeObserver.observe(mapContainer);
        
        // Clear the loading message
        const loadingMessage = mapContainer.querySelector('div[style*="Loading map"]');
        if (loadingMessage) {
            loadingMessage.remove();
        }
    } catch (error) {
        console.error('Error initializing map:', error);
        isMapInitialized = false;
        addMapRetryButton();
    }
}

// Fallback function to retry map initialization
function retryMapInitialization() {
    console.log('Retrying map initialization...');
    isMapInitialized = false;
    initializeIncidentMap();
}

// Add a manual retry button if map fails to load
function addMapRetryButton() {
    const mapContainer = document.getElementById('incidentMap');
    if (mapContainer && !isMapInitialized) {
        const retryButton = document.createElement('button');
        retryButton.innerHTML = '🔄 Retry Map Loading';
        retryButton.style.cssText = `
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #3B82F6;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            z-index: 1000;
        `;
        retryButton.onclick = retryMapInitialization;
        mapContainer.appendChild(retryButton);
    }
}

// Helper function to check if coordinates are within Barangay San Miguel bounds
function isWithinBarangayBounds(lat, lng) {
    // Accurate Barangay San Miguel polygon bounds from geojson.io tracing
    const barangaySanMiguelPolygon = [
        [14.571169819335282, 121.09453306641467],
        [14.569835859220277, 121.09502635719764],
        [14.569045450356725, 121.09466356942511],
        [14.569213662778509, 121.0954186355072],
        [14.569220591346351, 121.09624450259884],
        [14.56936971499384, 121.09706116503446],
        [14.569887101836684, 121.09800160534081],
        [14.570041737469168, 121.09837317252675],
        [14.568342645009082, 121.09829643952833],
        [14.56768211240518, 121.09841203934076],
        [14.567364481862313, 121.09848590327368],
        [14.563770391241889, 121.09839692415323],
        [14.562933760684288, 121.09835541204319],
        [14.56237979473606, 121.0979500881158],
        [14.561231732539397, 121.09436553470488],
        [14.562265676067128, 121.09404882344512],
        [14.562572868662969, 121.09043211288764],
        [14.563209775539235, 121.09075012504809],
        [14.56381021391664, 121.09045387121108],
        [14.564155809453865, 121.08993553316827],
        [14.564349886930117, 121.08883900422757],
        [14.564771105515959, 121.08798480672789],
        [14.564626635732068, 121.08724970981234],
        [14.564150304998321, 121.08586268291612],
        [14.564094063637214, 121.08488817909455],
        [14.564220957215625, 121.08456435917668],
        [14.56495086022312, 121.08433882767508],
        [14.565690185759792, 121.08425659248792],
        [14.566392820502202, 121.0838540559102],
        [14.566218100359038, 121.08304852675292],
        [14.56574792113237, 121.08239915347684],
        [14.56539634604438, 121.08178071874914],
        [14.565293382993858, 121.0812396542579],
        [14.565332010017627, 121.08076059372144],
        [14.565179102207537, 121.08018298470563],
        [14.566127451935415, 121.07995694422749],
        [14.566799149412503, 121.0791752573557],
        [14.5672595254903, 121.08011325801584],
        [14.568222417490773, 121.08090580595427],
        [14.56949759072208, 121.08155656857917],
        [14.570217680181742, 121.08194418653471],
        [14.568458508612323, 121.08597255836077],
        [14.571968946474897, 121.08783309465377],
        [14.571052873761289, 121.09142218353315],
        [14.571187071253917, 121.09452366953974],
        [14.571169819335282, 121.09453306641467]  // Close polygon
    ];
    
    // Point-in-polygon algorithm
    let inside = false;
    for (let i = 0, j = barangaySanMiguelPolygon.length - 1; i < barangaySanMiguelPolygon.length; j = i++) {
        if (((barangaySanMiguelPolygon[i][0] > lat) !== (barangaySanMiguelPolygon[j][0] > lat)) &&
            (lng < (barangaySanMiguelPolygon[j][1] - barangaySanMiguelPolygon[i][1]) * (lat - barangaySanMiguelPolygon[i][0]) / (barangaySanMiguelPolygon[j][0] - barangaySanMiguelPolygon[i][0]) + barangaySanMiguelPolygon[i][1])) {
            inside = !inside;
        }
    }
    return inside;
}

// Helper function to update location data (coordinates and address)
function updateLocationData(lat, lng) {
    // Update hidden inputs
    document.getElementById('incident_latitude').value = lat.toFixed(8);
    document.getElementById('incident_longitude').value = lng.toFixed(8);
    
    // Update coordinate display
    document.getElementById('mapCoordinates').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
    
    // Update popup content
    const popup = incidentMarker.getPopup();
    popup.setContent(`
        <div class="p-2">
            <h4 class="font-semibold text-gray-800 mb-2">Lokasyon ng Insidente</h4>
            <p class="text-sm text-gray-600 mb-2">I-drag ang marker sa tamang lokasyon sa Barangay San Miguel</p>
            <div class="text-xs text-gray-500">
                <div>Latitude: <span id="popupLat">${lat.toFixed(6)}</span></div>
                <div>Longitude: <span id="popupLng">${lng.toFixed(6)}</span></div>
            </div>
        </div>
    `);
    
    // Get address from coordinates
    getAddressFromCoordinates(lat, lng);
}

// Add rate limiting for Nominatim requests
let lastNominatimRequest = 0;
const NOMINATIM_RATE_LIMIT = 1000; // 1 second between requests

// Reverse geocoding function to get address from coordinates
async function getAddressFromCoordinates(lat, lng) {
    try {
        // Rate limiting check
        const now = Date.now();
        if (now - lastNominatimRequest < NOMINATIM_RATE_LIMIT) {
            console.log('Rate limiting: Skipping Nominatim request');
            document.getElementById('incident_address').value = `Barangay San Miguel, Pasig City, Metro Manila`;
            return;
        }
        lastNominatimRequest = now;
        
        // Show loading state
        document.getElementById('incident_address').value = 'Kumukuha ng address...';
        
        // Use a proxy server or alternative approach to avoid CORS issues
        // For now, we'll use a fallback approach with a timeout
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 5000); // 5 second timeout
        
        try {
            // Use our local proxy to avoid CORS issues
            const response = await fetch(`actions/geocoding_proxy.php?lat=${lat}&lng=${lng}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                },
                signal: controller.signal
            });
            
            clearTimeout(timeoutId);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data && data.display_name) {
                // Format the address for Barangay San Miguel
                let address = data.display_name;
                
                // Ensure it's within Barangay San Miguel, Pasig City
                if (address.includes('Pasig') || address.includes('Metro Manila')) {
                    // Clean up the address
                    address = address.replace(/, Philippines$/, '');
                    address = address.replace(/, Metro Manila, Philippines$/, ', Metro Manila');
                    
                    document.getElementById('incident_address').value = address;
                } else {
                    // If not in Pasig, show a generic Barangay San Miguel address
                    document.getElementById('incident_address').value = `Barangay San Miguel, Pasig City, Metro Manila`;
                }
            } else {
                document.getElementById('incident_address').value = `Barangay San Miguel, Pasig City, Metro Manila`;
            }
        } catch (fetchError) {
            clearTimeout(timeoutId);
            
            // If proxy fails, fall back to local geocoding
            console.warn('Geocoding proxy failed, using fallback geocoding:', fetchError.message);
            
            // Use a simple fallback based on coordinates
            const fallbackAddress = getFallbackAddress(lat, lng);
            document.getElementById('incident_address').value = fallbackAddress;
        }
        
    } catch (error) {
        console.error('Error getting address:', error);
        document.getElementById('incident_address').value = `Barangay San Miguel, Pasig City, Metro Manila`;
    }
}

// Fallback function to generate address based on coordinates
function getFallbackAddress(lat, lng) {
    // Simple fallback based on coordinate ranges within Barangay San Miguel
    const barangayCenter = [14.5764, 121.0851];
    const distance = Math.sqrt(Math.pow(lat - barangayCenter[0], 2) + Math.pow(lng - barangayCenter[1], 2));
    
    if (distance < 0.001) {
        return 'Barangay San Miguel, Pasig City, Metro Manila (Center)';
    } else if (distance < 0.003) {
        return 'Barangay San Miguel, Pasig City, Metro Manila (Near Center)';
    } else {
        return 'Barangay San Miguel, Pasig City, Metro Manila';
    }
}

// Function to validate map location
function validateMapLocation() {
    const lat = document.getElementById('incident_latitude').value;
    const lng = document.getElementById('incident_longitude').value;
    const address = document.getElementById('incident_address').value;
    
    if (!lat || !lng || !address || address === 'Kumukuha ng address...') {
        alert('Pakipili ang lokasyon sa mapa bago magpatuloy.');
        return false;
    }
    
    // Validate coordinates are within Barangay San Miguel
    if (!isWithinBarangayBounds(parseFloat(lat), parseFloat(lng))) {
        alert('Ang lokasyon ay dapat nasa loob ng Barangay San Miguel lamang.');
        return false;
    }
    
    return true;
}

// Helper function to show error indicator
function showErrorIndicator() {
    const mapContainer = document.getElementById('incidentMap');
    mapContainer.style.border = '3px solid #e74c3c';
    mapContainer.style.boxShadow = '0 0 10px rgba(231, 76, 60, 0.5)';
}

// Helper function to remove error indicator
function removeErrorIndicator() {
    const mapContainer = document.getElementById('incidentMap');
    mapContainer.style.border = '1px solid #d1d5db';
    mapContainer.style.boxShadow = 'none';
}

// Helper function to show barangay error message
function showBarangayError(message) {
    // Create or update error message
    let errorDiv = document.getElementById('barangay-error-message');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.id = 'barangay-error-message';
        errorDiv.style.cssText = `
            position: absolute;
            top: 10px;
            left: 10px;
            right: 10px;
            background: #e74c3c;
            color: white;
            padding: 10px;
            border-radius: 5px;
            font-weight: bold;
            text-align: center;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        `;
        document.getElementById('incidentMap').parentNode.appendChild(errorDiv);
    }
    
    errorDiv.textContent = message;
    errorDiv.style.display = 'block';
    
    // Auto-hide after 3 seconds
    setTimeout(() => {
        errorDiv.style.display = 'none';
    }, 3000);
}

// Modify form validation to include map location
// First, create a basic validateForm function if it doesn't exist
if (typeof validateForm === 'undefined') {
    function validateForm() {
        // Basic form validation - check if all required fields are filled
        const requiredFields = document.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('invalid');
                const errorSpan = document.getElementById(field.id + '_error');
                if (errorSpan) {
                    errorSpan.textContent = 'This field is required';
                }
            } else {
                field.classList.remove('invalid');
                field.classList.add('valid');
                const errorSpan = document.getElementById(field.id + '_error');
                if (errorSpan) {
                    errorSpan.textContent = '';
                }
            }
        });
        
        return isValid;
    }
}

const originalValidateForm = validateForm;
validateForm = function() {
    // Check if we're on page 1 and map validation is needed
    if (currentPage === 1) {
        if (!validateMapLocation()) {
            return false;
        }
    }
    
    return originalValidateForm();
};
</script>

</body>
</html>