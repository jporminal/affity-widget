<?php
require_once (__DIR__.'/crest.php');

function displayValue($value) {
	if (is_array($value)) {
		$result = '';
		foreach ($value as $item) $result .= $item.', ';
		return $result;
	} else return $value;
}

?>
<html>
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<!-- Latest compiled and minified CSS -->
	<link rel="stylesheet" href="css/app.css">
	<script
		src="https://code.jquery.com/jquery-3.6.0.js"
		integrity="sha256-H+K7U5CnXl1h5ywQfKtSj8PCmoN9aaq30gDh27Xc0jk="
		crossorigin="anonymous"></script>
    <script src="//api.bitrix24.com/api/v1/"></script>
    <script src="js/document-generator.js"></script>

	<title>Company Directors</title>
</head>
<body class="container">

<?php

// Check if we're in webhook mode or app mode
if (defined('C_REST_WEB_HOOK_URL') && !empty(C_REST_WEB_HOOK_URL)) {
    $placement_options = json_decode($_REQUEST['PLACEMENT_OPTIONS'], true);
    $company_id = $placement_options['ID'];
} else {
    if (isset($_REQUEST['PLACEMENT_OPTIONS'])) {
        $placement_options = json_decode($_REQUEST['PLACEMENT_OPTIONS'], true);
        $company_id = $placement_options['ID'];
    } else {
        echo '<div class="alert alert-warning">No placement options found. Please install the application properly or provide company_id parameter.</div>';
        exit;
    }
}

// Get company details once for all directors and shareholders
$company_response = CRest::call('crm.company.get', ['ID' => $company_id]);

// Get enumeration field mappings for list fields
$enumeration_response = CRest::call('crm.company.userfield.list', [
    'FILTER' => [
        'USER_TYPE_ID' => 'enumeration'
    ]
]);

// Build enumeration mapping
$enumeration_map = [];
if ($enumeration_response['error'] == '' && isset($enumeration_response['result'])) {
    foreach ($enumeration_response['result'] as $field) {
        $field_name = $field['FIELD_NAME'];
        $enumeration_map[$field_name] = [];
        if (isset($field['LIST']) && is_array($field['LIST'])) {
            foreach ($field['LIST'] as $option) {
                $enumeration_map[$field_name][$option['ID']] = $option['VALUE'];
            }
        }
    }
}

// Function to get enumeration values for multiple selection fields
function getEnumerationValues($field_value, $field_name, $enumeration_map) {
    if (!is_array($field_value) || !isset($enumeration_map[$field_name])) {
        return '';
    }
    
    $values = [];
    foreach ($field_value as $id) {
        if (isset($enumeration_map[$field_name][$id])) {
            $values[] = $enumeration_map[$field_name][$id];
        }
    }
    return implode(', ', $values);
}

// Function to get enumeration value for single selection fields
function getSingleEnumerationValue($field_value, $field_name, $enumeration_map) {
    if (empty($field_value) || !isset($enumeration_map[$field_name])) {
        return '';
    }
    
    if (isset($enumeration_map[$field_name][$field_value])) {
        return $enumeration_map[$field_name][$field_value];
    }
    
    return '';
}

// Function to get PEP enumeration value with default "No" if not "Yes"
function getPEPEnumerationValue($field_value, $field_name, $enumeration_map) {
    $value = getSingleEnumerationValue($field_value, $field_name, $enumeration_map);
    return ($value === 'Yes') ? 'Yes' : 'No';
}

// Function to format date to "25 SEPTEMBER 1976" format
function formatDateToLongFormat($date_string) {
    if (empty($date_string)) {
        return '';
    }
    
    $timestamp = strtotime($date_string);
    if ($timestamp === false) {
        return '';
    }
    
    $day = date('j', $timestamp);
    $month = strtoupper(date('F', $timestamp));
    $year = date('Y', $timestamp);
    
    return "{$day} {$month} {$year}";
}

$company_name = '';
$company_address = '';
$company_number = '';
$company_kyc_data = [];

if ($company_response['error'] == '' && isset($company_response['result'])) {
    $company_data = $company_response['result'];
    $company_name = isset($company_data['UF_CRM_1744114082']) ? $company_data['UF_CRM_1744114082'] : '';
    $company_address = isset($company_data['UF_CRM_1743769150939']) ? $company_data['UF_CRM_1743769150939'] : '';
    $company_number = isset($company_data['UF_CRM_1719502951287']) ? $company_data['UF_CRM_1719502951287'] : '';
    
    // Extract all KYC-related company fields
    $company_kyc_data = [
        'CompanyRegistrationNumber' => isset($company_data['UF_CRM_1719502951287']) ? $company_data['UF_CRM_1719502951287'] : '',
        'CountryofRegistration' => getSingleEnumerationValue(
            isset($company_data['UF_CRM_1744091834']) ? $company_data['UF_CRM_1744091834'] : '', 
            'UF_CRM_1744091834', 
            $enumeration_map
        ),
        'DateOfIncorporation' => formatDateToLongFormat(
            isset($company_data['UF_CRM_1719502829465']) ? $company_data['UF_CRM_1719502829465'] : ''
        ),
        'CompanyName' => isset($company_data['UF_CRM_1744114082']) ? $company_data['UF_CRM_1744114082'] : '',
        'RegisteredOfficeAddress' => isset($company_data['UF_CRM_1743769150939']) ? $company_data['UF_CRM_1743769150939'] : '',
        'AddressOfPricincipalPlace' => isset($company_data['UF_CRM_1744091913']) ? $company_data['UF_CRM_1744091913'] : '',
        'ReasonsForEstablishingACompany' => getEnumerationValues(
            isset($company_data['UF_CRM_1744093600']) ? $company_data['UF_CRM_1744093600'] : [], 
            'UF_CRM_1744093600', 
            $enumeration_map
        ),
        'ReasonForEstablishingOthers' => isset($company_data['UF_CRM_1744093633']) ? $company_data['UF_CRM_1744093633'] : '',
        'SourcesOfWealth' => getEnumerationValues(
            isset($company_data['UF_CRM_1744108745']) ? $company_data['UF_CRM_1744108745'] : [], 
            'UF_CRM_1744108745', 
            $enumeration_map
        ),
        'SourcesOfWealthOthers' => isset($company_data['UF_CRM_1744093747']) ? $company_data['UF_CRM_1744093747'] : '',
        'BusinessActivities' => getEnumerationValues(
            isset($company_data['UF_CRM_1744093842']) ? $company_data['UF_CRM_1744093842'] : [], 
            'UF_CRM_1744093842', 
            $enumeration_map
        ),
        'CountriesBusinessTransactingWith' => isset($company_data['UF_CRM_1744093946']) ? $company_data['UF_CRM_1744093946'] : '',
        'EstimatedAmount' => isset($company_data['UF_CRM_1746594231']) ? $company_data['UF_CRM_1746594231'] : '',
        'OperatingProducts' => isset($company_data['UF_CRM_1744093922']) ? $company_data['UF_CRM_1744093922'] : ''
    ];
}

// Prepare company data for JavaScript
$company_data_for_js = [
    'name' => $company_name,
    'address' => $company_address,
    'number' => $company_number
];

// Get directors and shareholders data (simplified for this example)
$directors_data = [];
$shareholders_data = [];

// ... (Your existing directors and shareholders fetching logic would go here)
// For brevity, I'm not including the full logic, but you would keep your existing code

?>

<script>
// Store data in JavaScript
const companyData = <?php echo json_encode($company_data_for_js); ?>;
const companyKycData = <?php echo json_encode($company_kyc_data); ?>;
const enumerationMap = <?php echo json_encode($enumeration_map); ?>;
const directorsData = <?php echo json_encode($directors_data); ?>;
const shareholdersData = <?php echo json_encode($shareholders_data); ?>;

$(document).ready(function() {
    // Director Form 45 download
    $('.download-btn').click(function() {
        const btn = $(this);
        const directorIndex = btn.data('director-index');
        const directorData = directorsData[directorIndex];
        
        if (!directorData) {
            DocumentGenerator.showAlert('Director data not found', 'danger');
            return;
        }
        
        DocumentGenerator.showLoading(btn);
        
        DocumentGenerator.generateDocument(
            'director_form45',
            directorData,
            {},
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('Document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
    
    // Director KYC download
    $('.download-director-kyc-btn').click(function() {
        const btn = $(this);
        const directorIndex = btn.data('director-index');
        const directorData = directorsData[directorIndex];
        
        if (!directorData) {
            DocumentGenerator.showAlert('Director data not found', 'danger');
            return;
        }
        
        DocumentGenerator.showLoading(btn);
        
        DocumentGenerator.generateDocument(
            'director_kyc',
            directorData,
            {},
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('Director KYC document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
    
    // Shareholder Application download
    $('.download-shareholder-btn').click(function() {
        const btn = $(this);
        const shareholderIndex = btn.data('shareholder-index');
        const shareholderData = shareholdersData[shareholderIndex];
        
        if (!shareholderData) {
            DocumentGenerator.showAlert('Shareholder data not found', 'danger');
            return;
        }
        
        DocumentGenerator.showLoading(btn);
        
        DocumentGenerator.generateDocument(
            'shareholder_application',
            shareholderData,
            {},
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('Shareholder document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
    
    // Shareholder KYC download
    $('.download-shareholder-kyc-btn').click(function() {
        const btn = $(this);
        const shareholderIndex = btn.data('shareholder-index');
        const shareholderData = shareholdersData[shareholderIndex];
        
        if (!shareholderData) {
            DocumentGenerator.showAlert('Shareholder data not found', 'danger');
            return;
        }
        
        DocumentGenerator.showLoading(btn);
        
        DocumentGenerator.generateDocument(
            'shareholder_kyc',
            shareholderData,
            {},
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('Shareholder KYC document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
    
    // Company KYC download
    $('#download-kyc-btn').click(function() {
        const btn = $(this);
        
        DocumentGenerator.showLoading(btn);
        
        // Prepare merged directors and shareholders table data
        const additionalData = {
            directors_shareholders_table: [] // Your existing merged table logic would go here
        };
        
        DocumentGenerator.generateDocument(
            'company_kyc',
            {},
            additionalData,
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('KYC document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
});
</script>

</body>
</html>
