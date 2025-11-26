<?php
// 1. START SESSION
session_start();

// Enable verbose error display for local debugging (set to false in production)
$DEBUG_INCIDENT_FORM = true;

// 2. DEFENSE MECHANISM
if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit();
}

// 3. RETRIEVE MESSAGES FROM SESSION
$message = "";
$message_type = "";
$show_options_popup = false;

if (isset($_SESSION['form_success_message'])) {
    $message = $_SESSION['form_success_message'];
    $message_type = 'success';
    $show_options_popup = true;
    unset($_SESSION['form_success_message']);
}

require_once 'includes/header.php';
require_once 'includes/AuditLogger.php';

// --- PROCESS FORM DATA ONLY IF THE REQUEST METHOD IS POST ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- RETRIEVE INCIDENT TYPE AND PERFORM VALIDATION ---
    // <<< MODIFICATION: Capitalize the first letter for consistency before saving >>>
    $incident_type_raw = $_POST['incident_type'];
    $incident_type = ucfirst($incident_type_raw);
    $formIsValid = true;

    // --- START: ADDED SERVER-SIDE VALIDATION ---
    // If 'others' is selected, ensure the details field is not empty.
    if ($incident_type_raw == 'others' && empty(trim($_POST['other_incident']))) {
        $message = "Error: Mangyaring tukuyin ang detalye para sa 'Iba pa' na uri ng insidente.";
        $message_type = "error";
        $formIsValid = false;
    } 
    // NEW: Also check if the 'other_incident' field exceeds 50 characters
    elseif ($incident_type_raw == 'others' && strlen(trim($_POST['other_incident'])) > 50) {
        $message = "Error: Ang detalye para sa 'Iba pa' ay hindi dapat lumagpas sa 50 karakter.";
        $message_type = "error";
        $formIsValid = false;
    }
    // --- END: ADDED SERVER-SIDE VALIDATION ---

    if ($formIsValid) {
        // --- DATABASE CONFIGURATION ---
        $db_server = "localhost";
        $db_user = "root";
        $db_pass = "";
        $db_name = "p2";
        $conn = new mysqli($db_server, $db_user, $db_pass, $db_name);

        if ($conn->connect_error) {
            if ($DEBUG_INCIDENT_FORM) {
                $message = "DB connection failed: " . $conn->connect_error;
                $message_type = "error";
            } else {
                $message = "Error: Hindi makakonekta sa database.";
                $message_type = "error";
            }
        }

        // --- RETRIEVE AND SANITIZE FORM DATA ---
        $user_email = $_SESSION['user_email'];
        $location = $_POST['incident_address'];
        $latitude = isset($_POST['incident_latitude']) ? floatval($_POST['incident_latitude']) : 0.0;
        $longitude = isset($_POST['incident_longitude']) ? floatval($_POST['incident_longitude']) : 0.0;
        $other_incident_details = ($incident_type_raw == 'others') ? $_POST['other_incident'] : NULL;
        $incident_time = $_POST['incident_time']; 
        $is_resident = isset($_POST['is_resident']) ? 1 : 0;
        $data_privacy_consent = isset($_POST['data_privacy_consent']) ? 1 : 0;

        // --- HANDLE FILE UPLOADS ---
        $incident_proof_image = NULL;
        if (isset($_FILES['incident_proof']) && $_FILES['incident_proof']['error'] == UPLOAD_ERR_OK) {
            $incident_proof_image = file_get_contents($_FILES['incident_proof']['tmp_name']);
        }
        $front_id_image = NULL;
        if ($is_resident && isset($_FILES['front_id']) && $_FILES['front_id']['error'] == UPLOAD_ERR_OK) {
            $front_id_image = file_get_contents($_FILES['front_id']['tmp_name']);
        }
        $back_id_image = NULL;
        if ($is_resident && isset($_FILES['back_id']) && $_FILES['back_id']['error'] == UPLOAD_ERR_OK) {
            $back_id_image = file_get_contents($_FILES['back_id']['tmp_name']);
        }

        // --- PREFLIGHT: Verify table exists/accessible ---
        if (empty($message)) {
            $preflight = $conn->query("SELECT 1 FROM incident_report LIMIT 0");
            if ($preflight === false) {
                $message = $DEBUG_INCIDENT_FORM
                    ? ("DB error accessing table 'incident_report': " . $conn->error)
                    : "Error: May problema sa incident report table sa database.";
                $message_type = "error";
            }
        }

        // --- PREPARE AND BIND SQL STATEMENT ---
        $stmt = empty($message) ? $conn->prepare(
            "INSERT INTO incident_report (user_email, location, latitude, longitude, incident_type, other_incident_details, incident_time, is_resident, front_id_image, back_id_image, incident_proof_image, data_privacy_consent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        ) : false;

        if ($stmt === false) {
            // Avoid fatal error on bind if prepare failed; surface a readable message instead
            error_log('incidentform.php prepare failed: ' . $conn->error);
            $message = $DEBUG_INCIDENT_FORM
                ? ("DB prepare failed: " . $conn->error)
                : "Error: Hindi maisave ang ulat ngayon.";
            $message_type = "error";
        } else {
            $null_placeholder = NULL;
            $stmt->bind_param(
                "ssddsssibbbi",
                $user_email, $location, $latitude, $longitude, $incident_type, $other_incident_details,
                $incident_time, $is_resident, $null_placeholder, $null_placeholder, $null_placeholder, $data_privacy_consent
            );

            if ($front_id_image !== NULL) $stmt->send_long_data(8, $front_id_image);
            if ($back_id_image !== NULL) $stmt->send_long_data(9, $back_id_image);
            if ($incident_proof_image !== NULL) $stmt->send_long_data(10, $incident_proof_image);
        }

        // --- EXECUTE AND PERFORM REDIRECT-GET ---
        if ($stmt && $stmt->execute()) {
            $report_id = $conn->insert_id; // Get the newly created report ID
            $user_name = isset($_SESSION['google_name']) ? $_SESSION['google_name'] : $user_email;
            
            // Log incident report creation
            try {
                $auditLogger = new AuditLogger($db_server, $db_user, $db_pass, $db_name);
                $auditLogger->logIncidentReportCreated($user_email, $user_name, $report_id, $incident_type);
            } catch (Exception $e) {
                error_log("Failed to log incident report creation for report ID: $report_id - " . $e->getMessage());
            }
            
            $_SESSION['form_success_message'] = "Salamat, ang ulat mo ay magiging kapaki-pakinabang para sa komunidad";
            header("Location: " . htmlspecialchars($_SERVER["PHP_SELF"]));
            exit();
        } else {
            // Only access $stmt->error if $stmt exists; otherwise show generic DB error
            if (isset($stmt) && $stmt) {
                $message = $DEBUG_INCIDENT_FORM ? ("DB execute failed: " . $stmt->error) : "Error: Hindi maisave ang ulat.";
            } else {
                $message = $DEBUG_INCIDENT_FORM ? ("DB operation failed: " . $conn->error) : "Error: May problema sa database.";
            }
            $message_type = "error";
        }
        if (isset($stmt) && $stmt) { $stmt->close(); }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="tl">
<head>
 <title>Detalye ng Insidente</title>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <link rel="preconnect" href="https://fonts.googleapis.com">
 <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
 <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
 <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
 <style>
    :root {
        --primary-color: #007bff; --primary-hover-color: #0056b3; --background-color: #f8f9fa;
        --form-background: #ffffff; --text-color: #495057; --label-color: #343a40;
        --border-color: #ced4da; --border-focus-color: #80bdff; --shadow-color: rgba(0, 123, 255, 0.25);
        --success-bg: #d4edda; --success-text: #155724; --success-border: #c3e6cb;
        --error-bg: #f8d7da; --error-text: #721c24; --error-border: #f5c6cb; --placeholder-text: #6c757d;
        --logout-bg: #f8f9fa; --logout-text: #dc3545; --logout-border: #dee2e6;
        --logout-hover-bg: #dc3545; --logout-hover-text: #ffffff;
    }
    body {
        font-family: 'Poppins', sans-serif; 
        background-image: url('pics/brgybg.jpg');
        background-size: cover;
        background-position: center center;
        background-attachment: fixed;
        background-repeat: no-repeat;
        background-color: var(--background-color); 
        margin: 0; 
        padding: 40px 20px;
        color: var(--text-color); 
        display: flex; 
        justify-content: center; 
        align-items: center; 
        min-height: 100vh;
    }
    .form-container {
        background-color: var(--form-background); 
        padding: 30px 40px; 
        border-radius: 12px;
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3); 
        max-width: 600px; 
        width: 100%; 
        border-top: 5px solid var(--primary-color);
        position: relative;
    }
    .logout-button {
        position: absolute; top: 25px; right: 30px; text-decoration: none; background-color: var(--logout-bg);
        color: var(--logout-text); padding: 8px 15px; border-radius: 6px; font-size: 0.85rem;
        font-weight: 600; border: 1px solid var(--logout-border); transition: background-color 0.2s ease, color 0.2s ease;
    }
    .logout-button:hover {
        background-color: var(--logout-hover-bg); color: var(--logout-hover-text); border-color: var(--logout-hover-bg);
    }
    h1 { color: var(--label-color); text-align: center; font-weight: 600; margin-bottom: 15px; padding-top: 15px; }
    
    .user-email-display {
        text-align: center;
        margin-top: -10px;
        margin-bottom: 25px;
        font-size: 0.95rem;
        color: var(--text-color);
    }
    .user-email-display strong {
        color: var(--label-color);
        font-weight: 600;
    }

    label { display: block; margin-bottom: 8px; color: var(--label-color); font-weight: 500; font-size: 0.95rem; }
    label[for] { cursor: pointer; }
    input[type="text"], select, input[type="time"] {
        width: 100%; padding: 12px 15px; margin-bottom: 20px; border: 1px solid var(--border-color);
        border-radius: 8px; box-sizing: border-box; background-color: #fdfdff; font-family: 'Poppins', sans-serif;
        font-size: 1rem; transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    input[type="time"] { cursor: pointer; }
    input[type="time"]:invalid { color: var(--placeholder-text); }
    input[type="time"]:valid { color: var(--text-color); }
    input[type="text"]:focus, select:focus, input[type="time"]:focus {
        outline: none; border-color: var(--border-focus-color); box-shadow: 0 0 0 4px var(--shadow-color);
    }
    #incident_time {
        max-width: 200px;
    }
    .hidden { display: none; }
    .file-input-wrapper { margin-bottom: 20px; }
    .file-input-label {
        display: block; background-color: #f1f3f5; border: 1px dashed var(--border-color); border-radius: 8px;
        padding: 12px 15px; cursor: pointer; text-align: center; font-weight: 500; color: #888;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    .file-input-label:hover { background-color: #e9ecef; border-color: #adb5bd; }
    .file-input-label span { margin-left: 8px; }
    input[type="file"] { display: none; }
    .checkbox-container { display: flex; align-items: center; margin-bottom: 25px; cursor: pointer; }
    .checkbox-container label { margin: 0 0 0 12px; font-weight: 400; font-size: 0.9rem; flex: 1; cursor: pointer; }
    input[type="checkbox"] { display: none; }
    .custom-checkbox {
        width: 20px; height: 20px; border: 2px solid var(--border-color); border-radius: 4px;
        display: inline-block; position: relative; transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    input[type="checkbox"]:checked + .custom-checkbox { background-color: var(--primary-color); border-color: var(--primary-color); }
    .custom-checkbox::after {
        content: ''; position: absolute; left: 6px; top: 2px; width: 5px; height: 10px; border: solid white;
        border-width: 0 3px 3px 0; transform: rotate(45deg); opacity: 0; transition: opacity 0.2s ease;
    }
    input[type="checkbox"]:checked + .custom-checkbox::after { opacity: 1; }
    input[type="submit"] {
        width: 100%; background-image: linear-gradient(to right, #007bff, #0056b3); color: white; padding: 14px 20px;
        margin-top: 15px; border: none; border-radius: 8px; cursor: pointer; font-size: 1rem; font-weight: 600;
        letter-spacing: 0.5px; transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    input[type="submit"]:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3); }
    input[type="submit"]:disabled { background-image: none; background-color: #cccccc; cursor: not-allowed; transform: none; box-shadow: none; }
    .global-message { padding: 15px; margin-bottom: 25px; border-radius: 8px; text-align: center; font-weight: 500; font-size: 1rem; }
    .global-message.success { background-color: var(--success-bg); color: var(--success-text); border: 1px solid var(--success-border); }
    .global-message.error { background-color: var(--error-bg); color: var(--error-text); border: 1px solid var(--error-border); }
    .map-section { position: relative; z-index: 10; margin-bottom: 1.5rem; }
    #incidentMap { height: 320px; width: 100%; border-radius: 8px; border: 2px solid #e74c3c; z-index: 10; transition: height 0.3s ease; }
    #incidentMap.expanded { height: 500px; }
    #incident_address { background-color: #e9ecef; cursor: default; }
    .map-toggle-btn {
        width: 100%; margin-top: 10px; padding: 8px 16px; background-color: #e74c3c;
        color: white; border: none; border-radius: 5px; cursor: pointer;
        font-size: 14px; font-weight: 500; transition: background-color 0.2s;
    }
    .map-toggle-btn:hover { background-color: #c0392b; }
    #barangay-error-message {
        position: absolute; top: 10px; left: 10px; right: 10px; background: #e74c3c; color: white;
        padding: 10px; border-radius: 5px; font-weight: bold; text-align: center; z-index: 1000;
        box-shadow: 0 2px 10px rgba(0,0,0,0.3); display: none;
    }
    .popup-overlay {
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background-color: rgba(0, 0, 0, 0.6); display: flex;
        justify-content: center; align-items: center; z-index: 2000;
    }
    .popup-content {
        background: white; padding: 30px 40px; border-radius: 12px; text-align: center;
        box-shadow: 0 5px 25px rgba(0, 0, 0, 0.2); width: 90%; max-width: 400px;
    }
    .popup-content h2 { color: var(--label-color); margin-top: 0; font-weight: 600; }
    .popup-content p { color: var(--text-color); margin-bottom: 25px; }
    .popup-buttons { display: flex; justify-content: space-around; gap: 15px; }
    .popup-buttons button {
        flex: 1; padding: 12px 20px; border: none; border-radius: 8px; font-size: 0.95rem;
        font-weight: 600; cursor: pointer; transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .popup-buttons button:hover { transform: translateY(-2px); }
    #btn-logout { background-color: #dc3545; color: white; }
    #btn-logout:hover { background-color: #c82333; box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3); }
    #btn-another { background-color: var(--primary-color); color: white; }
    #btn-another:hover { background-color: var(--primary-hover-color); box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3); }
 </style>
</head>
<body>

 <?php if ($show_options_popup): ?>
    <div class="popup-overlay" id="successPopup">
        <div class="popup-content">
            <h2>Tagumpay!</h2>
            <p><?php echo $message; ?></p>
            <div class="popup-buttons">
                <button id="btn-logout" onclick="window.location.href='logout_resident.php'">Mag-logout</button>
                <button id="btn-another" onclick="window.location.href='<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>'">Magsumite ng Isa Pa</button>
            </div>
        </div>
    </div>
 <?php else: ?>
    <div class="form-container">
        <a href="logout_resident.php" class="logout-button">Mag-log out</a>
        <h1>Detalye ng Insidente</h1>
        <p class="user-email-display">Nag-uulat bilang: <strong><?php echo htmlspecialchars($_SESSION['user_email']); ?></strong></p>

        <?php if (!empty($message)): ?>
            <div class="global-message <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
            
            <div class="map-section">
                <label for="incident_address">Lokasyon ng Insidente (Sa loob ng San Miguel):</label>
                <div id="incidentMap"><div id="barangay-error-message"></div></div>
                <button type="button" id="mapToggleBtn" class="map-toggle-btn"><span id="mapToggleText">Palakihin ang Mapa</span></button>
                <input type="text" id="incident_address" name="incident_address" placeholder="I-click o i-drag ang marker sa mapa..." oninput="validateForm()" readonly required>
                <div style="font-size: 0.8rem; color: #6c757d; margin-top: -15px; margin-bottom: 20px;">
                    Mga koordinado: <span id="mapCoordinates">Hindi pa napipili</span>
                </div>
                <input type="hidden" id="incident_latitude" name="incident_latitude">
                <input type="hidden" id="incident_longitude" name="incident_longitude">
            </div>

            <!-- Optional Incident Proof Image -->
            <div class="file-input-wrapper">
                <label for="incident_proof">Larawan ng Insidente (Opsyonal):</label>
                <label for="incident_proof" class="file-input-label" id="incident_proof_label"><span>Mag-upload ng patunay...</span></label>
                <input type="file" id="incident_proof" name="incident_proof" accept="image/png, image/jpeg" onchange="updateFileName('incident_proof', 'incident_proof_label')">
            </div>
            
            <label for="incident_type">Uri ng Insidente:</label>
            <!-- <<< CORRECTION: Standardized the capitalization for all visible options >>> -->
            <select id="incident_type" name="incident_type" onchange="showOtherField(); validateForm();" required>
                <option value="" disabled selected>Pumili ng uri ng insidente</option>
                <option value="sunog">Sunog</option>
                <option value="baha">Baha</option>
                <option value="lindol">Lindol</option>
                <option value="brownout">Brownout / Kawalan ng Kuryente</option>
                <option value="tagas ng tubig">Tagas ng Tubig</option>
                <option value="aksidente sa sasakyan">Aksidente sa Sasakyan</option>
                <option value="harang sa kalsada">Harang sa Kalsada</option>
                <option value="others">Iba pa</option>
            </select>
            <div id="other_incident_field" class="hidden">
                <label for="other_incident">Pakitukoy:</label>
                <input type="text" id="other_incident" name="other_incident" oninput="validateOtherIncident()" maxlength="50">
                <div id="char_count" style="text-align: right; font-size: 0.8rem; color: #6c757d; margin-top: -15px; margin-bottom: 20px;">0 / 50</div>
            </div>

            <label for="incident_time">Oras ng Insidente:</label>
            <input type="time" id="incident_time" name="incident_time" oninput="validateForm()" required>

            <label class="checkbox-container">
                <input type="checkbox" id="resident_checkbox" name="is_resident" onchange="showIdUpload();">
                <span class="custom-checkbox"></span>
                <label for="resident_checkbox">Residente ng Barangay San Miguel</label>
            </label>
            <div id="resident_id_fields" class="hidden">
                <div class="file-input-wrapper">
                    <label for="front_id">Harap ng Resident ID:</label>
                    <label for="front_id" class="file-input-label" id="front_id_label"><span>Pumili ng imahe...</span></label>
                    <input type="file" id="front_id" name="front_id" accept="image/png, image/jpeg" onchange="updateFileName('front_id', 'front_id_label')">
                </div>
                <div class="file-input-wrapper">
                    <label for="back_id">Likod ng Resident ID:</label>
                    <label for="back_id" class="file-input-label" id="back_id_label"><span>Pumili ng imahe...</span></label>
                    <input type="file" id="back_id" name="back_id" accept="image/png, image/jpeg" onchange="updateFileName('back_id', 'back_id_label')">
                </div>
            </div>
            <label class="checkbox-container">
                <input type="checkbox" id="data_privacy_consent" name="data_privacy_consent" onchange="validateForm()" required>
                <span class="custom-checkbox"></span>
                <label for="data_privacy_consent">Sumasang-ayon ako na ang datos ng insidente ay tama at maaaring ipakita sa mapa para sa komunidad habang nananatiling walang pagkakakilanlan ang nag-ulat. (RA 10173)</label>
            </label>
            <input type="submit" id="submit_button" value="Isumite ang Ulat" disabled>
        </form>
    </div>
 <?php endif; ?>

 <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
 <script src="js/ml_classification.js"></script>
 <script>
    function showOtherField() {
        const incidentType = document.getElementById("incident_type").value;
        const otherFieldContainer = document.getElementById("other_incident_field");
        const otherInput = document.getElementById("other_incident");

        const isOtherSelected = (incidentType === "others");

        otherFieldContainer.style.display = isOtherSelected ? "block" : "none";
        otherInput.required = isOtherSelected;

        if (!isOtherSelected) {
            otherInput.value = '';
        }
    }

    function showIdUpload() {
        document.getElementById("resident_id_fields").style.display = document.getElementById("resident_checkbox").checked ? "block" : "none";
        validateForm();
    }

    function validateOtherIncident() {
        const otherInput = document.getElementById('other_incident');
        const charCount = document.getElementById('char_count');
        if(otherInput && charCount){
            const currentLength = otherInput.value.length;
            charCount.textContent = currentLength + ' / 50';

            if (currentLength >= 50) {
                charCount.style.color = '#e74c3c'; 
            } else {
                charCount.style.color = '#6c757d'; 
            }
        }
        validateForm();
    }

    function validateForm() {
        if (!document.getElementById('submit_button')) return; 
        
        const location = document.getElementById("incident_address").value;
        const latitude = document.getElementById("incident_latitude").value;
        const incidentType = document.getElementById("incident_type").value;
        const incidentTime = document.getElementById("incident_time").value;
        const consentCheckbox = document.getElementById("data_privacy_consent").checked;
        const isResident = document.getElementById("resident_checkbox").checked;
        const frontIdFile = document.getElementById("front_id").files.length;
        const backIdFile = document.getElementById("back_id").files.length;

        let residentFieldsValid = !isResident || (frontIdFile > 0 && backIdFile > 0);
        let otherFieldValid = true; 
        if (incidentType === 'others') {
            otherFieldValid = document.getElementById('other_incident').value.trim() !== '';
        }

        document.getElementById("submit_button").disabled = !(location && latitude && incidentType && incidentTime && consentCheckbox && residentFieldsValid && otherFieldValid);
    }

    function updateFileName(inputId, labelId) {
        const input = document.getElementById(inputId);
        const labelSpan = document.getElementById(labelId).querySelector('span');
        if (labelSpan) {
            labelSpan.textContent = input.files.length > 0 ? input.files[0].name : "Pumili ng file...";
        }
        if (inputId === 'front_id' || inputId === 'back_id') {
            validateForm();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        
        const timeInput = document.getElementById('incident_time');
        if (timeInput) {
            const now = new Date();
            const currentTime = now.toTimeString().slice(0, 5);
            timeInput.max = currentTime;
            timeInput.value = currentTime;
        }

        validateOtherIncident();

        if (document.getElementById('incidentMap')) {
            const barangayCenter = [14.5665, 121.0888];
            const barangayBounds = [[14.5600, 121.0770], [14.5730, 121.1000]];
            const barangaySanMiguelPolygon = [
                [14.5711, 121.0945], [14.5698, 121.0950], [14.5690, 121.0946], [14.5692, 121.0954],
                [14.5692, 121.0962], [14.5693, 121.0970], [14.5698, 121.0980], [14.5700, 121.0983],
                [14.5683, 121.0982], [14.5676, 121.0984], [14.5673, 121.0984], [14.5637, 121.0983],
                [14.5629, 121.0983], [14.5623, 121.0979], [14.5612, 121.0943], [14.5622, 121.0940],
                [14.5625, 121.0904], [14.5632, 121.0907], [14.5638, 121.0904], [14.5641, 121.0899],
                [14.5643, 121.0888], [14.5647, 121.0879], [14.5646, 121.0872], [14.5641, 121.0858],
                [14.5640, 121.0848], [14.5642, 121.0845], [14.5649, 121.0843], [14.5656, 121.0842],
                [14.5663, 121.0838], [14.5662, 121.0830], [14.5657, 121.0823], [14.5653, 121.0817],
                [14.5652, 121.0812], [14.5653, 121.0807], [14.5651, 121.0801], [14.5661, 121.0799],
                [14.5667, 121.0791], [14.5672, 121.0801], [14.5682, 121.0809], [14.5694, 121.0815],
                [14.5702, 121.0819], [14.5684, 121.0859], [14.5719, 121.0878], [14.5710, 121.0914],
                [14.5711, 121.0945], [14.5711, 121.0945]
            ];
            const map = L.map('incidentMap', { maxBounds: barangayBounds, minZoom: 15 }).setView(barangayCenter, 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
            const boundary = L.polygon(barangaySanMiguelPolygon, { color: '#e60000', weight: 4, fillColor: '#ff0000', fillOpacity: 0.1, dashArray: '10, 15' }).addTo(map);
            const marker = L.marker(barangayCenter, { draggable: true }).addTo(map);
            marker.bindPopup("<b>Lokasyon ng Insidente</b><br>I-drag sa tamang lugar sa loob ng San Miguel.").openPopup();
            const isWithinBoundary = (lat, lng) => {
                let inside = false;
                for (let i = 0, j = barangaySanMiguelPolygon.length - 1; i < barangaySanMiguelPolygon.length; j = i++) {
                    if (((barangaySanMiguelPolygon[i][0] > lat) !== (barangaySanMiguelPolygon[j][0] > lat)) &&
                        (lng < (barangaySanMiguelPolygon[j][1] - barangaySanMiguelPolygon[i][1]) * (lat - barangaySanMiguelPolygon[i][0]) / (barangaySanMiguelPolygon[j][0] - barangaySanMiguelPolygon[i][0]) + barangaySanMiguelPolygon[i][1])) {
                        inside = !inside;
                    }
                }
                return inside;
            };
            const showBoundaryError = (message) => {
                const errorDiv = document.getElementById('barangay-error-message');
                errorDiv.textContent = message;
                errorDiv.style.display = 'block';
                setTimeout(() => { errorDiv.style.display = 'none'; }, 4000);
            };
            let lastValidPosition = L.latLng(barangayCenter);
            let debounceTimeout;
            const updateLocationData = (lat, lng) => {
                document.getElementById('incident_latitude').value = lat.toFixed(8);
                document.getElementById('incident_longitude').value = lng.toFixed(8);
                document.getElementById('mapCoordinates').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                document.getElementById('incident_address').value = 'Kumukuha ng address...';
                clearTimeout(debounceTimeout);
                debounceTimeout = setTimeout(() => {
                    fetch(`actions/geocoding_proxy.php?lat=${lat}&lng=${lng}`)
                        .then(res => {
                            if (!res.ok) throw new Error(`Server error: ${res.statusText}`);
                            return res.json();
                        })
                        .then(data => {
                            if (data.error) throw new Error(data.error);
                            document.getElementById('incident_address').value = data.display_name || "Hindi matukoy ang address.";
                            validateForm();
                        })
                        .catch((err) => {
                            console.error("Geocoding fetch error:", err);
                            document.getElementById('incident_address').value = "Error sa pagkuha ng address.";
                            validateForm();
                        });
                }, 1000); 
            };
            const handleLocationSelect = (latlng) => {
                if (isWithinBoundary(latlng.lat, latlng.lng)) {
                    lastValidPosition = latlng;
                    marker.setLatLng(latlng);
                    updateLocationData(latlng.lat, latlng.lng);
                } else {
                    marker.setLatLng(lastValidPosition);
                    showBoundaryError('Ang lokasyon ay dapat nasa loob lamang ng Barangay San Miguel.');
                }
            };
            marker.on('dragend', (e) => handleLocationSelect(e.target.getLatLng()));
            map.on('click', (e) => handleLocationSelect(e.latlng));
            const mapToggleBtn = document.getElementById('mapToggleBtn');
            const mapContainer = document.getElementById('incidentMap');
            mapToggleBtn.addEventListener('click', () => {
                const isExpanded = mapContainer.classList.toggle('expanded');
                document.getElementById('mapToggleText').textContent = isExpanded ? 'Paliitin ang Mapa' : 'Palakihin ang Mapa';
                setTimeout(() => map.invalidateSize(), 350);
            });
        }
        validateForm();
    });
 </script>
</body>
</html>