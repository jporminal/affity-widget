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
	<!--link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css"-->
	<script
		src="https://code.jquery.com/jquery-3.6.0.js"
		integrity="sha256-H+K7U5CnXl1h5ywQfKtSj8PCmoN9aaq30gDh27Xc0jk="
		crossorigin="anonymous"></script>
    <script src="//api.bitrix24.com/api/v1/"></script>

	<title>Company Directors</title>
</head>
<body class="container">

<!-- Debug Information -->
<!-- <div class="alert alert-info" role="alert">
	<h4>Debug Information:</h4>
	<pre>
Settings file path: <?php echo __DIR__.'/settings.php'; ?>
Settings file exists: <?php echo file_exists(__DIR__.'/settings.php') ? 'YES' : 'NO'; ?>
Settings file readable: <?php echo is_readable(__DIR__.'/settings.php') ? 'YES' : 'NO'; ?>

Before including settings:
C_REST_WEB_HOOK_URL defined: <?php echo defined('C_REST_WEB_HOOK_URL') ? 'YES' : 'NO'; ?>

<?php 
// Manually include settings to debug
include_once(__DIR__.'/settings.php');
?>

After including settings:
C_REST_WEB_HOOK_URL defined: <?php echo defined('C_REST_WEB_HOOK_URL') ? 'YES' : 'NO'; ?>
C_REST_WEB_HOOK_URL value: <?php echo defined('C_REST_WEB_HOOK_URL') ? C_REST_WEB_HOOK_URL : 'NOT DEFINED'; ?>

CRest include path: <?php echo __DIR__.'/crest.php'; ?>
CRest file exists: <?php echo file_exists(__DIR__.'/crest.php') ? 'YES' : 'NO'; ?>
	</pre>
</div> -->

<!-- <div class="alert alert-success" role="alert"><pre>
	<?php
	print_r($_REQUEST);
	?>
	</pre>
</div> -->
<?php

// Check if we're in webhook mode or app mode
if (defined('C_REST_WEB_HOOK_URL') && !empty(C_REST_WEB_HOOK_URL)) {
    // Webhook mode - use a default company ID or get from URL parameter
	$placement_options = json_decode($_REQUEST['PLACEMENT_OPTIONS'], true);
    $company_id = $placement_options['ID'];
    //$company_id = isset($_GET['company_id']) ? $_GET['company_id'] : '1';
    // echo '<div class="alert alert-info">Running in webhook mode. Company ID: ' . $company_id . '</div>';
} else {
    // App mode - get from placement options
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

// Function to format date to "25 SEPTEMBER 1976" format (reusing existing pattern)
function formatDateToLongFormat($date_string) {
    if (empty($date_string)) {
        return '';
    }
    
    $timestamp = strtotime($date_string);
    if ($timestamp === false) {
        return '';
    }
    
    $day = date('j', $timestamp); // Day without leading zeros
    $month = strtoupper(date('F', $timestamp)); // Full month name in uppercase
    $year = date('Y', $timestamp); // 4-digit year
    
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

// First, get all directors for this company using lists.element.get
$directors_response = CRest::call(
	'lists.element.get',
	[
		'IBLOCK_TYPE_ID' => 'lists',
		'IBLOCK_ID' => 38,
		'FILTER' => [
			'PROPERTY_136' => $company_id
		]
	]
);

// Get all shareholders for this company using lists.element.get
$shareholders_response = CRest::call(
	'lists.element.get',
	[
		'IBLOCK_TYPE_ID' => 'lists',
		'IBLOCK_ID' => 36,
		'FILTER' => [
			'PROPERTY_126' => $company_id
		]
	]
);

// Display KYC section - HIDDEN
?>
<!-- KYC section is temporarily hidden -->
<!--
<h3>KYC</h3>
<table class="table table-striped">
    <thead>
        <tr>
            <th>Document</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>KYC Form</td>
            <td class="text-right">
                <button type="button" class="btn btn-info btn-sm" id="download-kyc-btn">
                    <span class="btn-text">Download KYC Form</span>
                    <span class="btn-loading" style="display: none;">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        Generating...
                    </span>
                </button>
            </td>
        </tr>
    </tbody>
</table>
-->

<?php
if ($directors_response['error'] == ''):
    $directors = $directors_response['result'];
    
    if (empty($directors)) {
        echo '<div class="alert alert-warning">No directors found for this company.</div>';
    } else {
        echo '<h3>Company Directors (' . count($directors) . ' found)</h3>';
        ?>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Director Name</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
        <?php
        
        // Store all directors data for JavaScript
        $directors_data = [];
        
        // For each director, get their contact details
        foreach ($directors as $director) {
            // Extract contact ID from PROPERTY_134
            $contact_id = '';
            if (isset($director['PROPERTY_134']) && is_array($director['PROPERTY_134'])) {
                $contact_id = reset($director['PROPERTY_134']); // Get the first value
            }
            
            if (!empty($contact_id)) {
                // Get contact details
                $contact_response = CRest::call(
                    'crm.contact.get',
                    [
                        'ID' => $contact_id
                    ]
                );
                
                if ($contact_response['error'] == '' && isset($contact_response['result'])) {
                    $contact = $contact_response['result'];
                    $contact_name = isset($contact['NAME']) ? $contact['NAME'] : 'Unknown';
                    if (isset($contact['LAST_NAME']) && !empty($contact['LAST_NAME'])) {
                        $contact_name .= ' ' . $contact['LAST_NAME'];
                    }
                    
                    // Store director data for JavaScript
                    $directors_data[] = [
                        'contact_id' => $contact_id,
                        'contact' => $contact,
                        'company_name' => $company_name,
                        'pep_values' => [
                            'is_pep' => getPEPEnumerationValue($contact['UF_CRM_1746768324'] ?? '', 'UF_CRM_1746768324', $enumeration_map),
                            'is_pep_down' => getPEPEnumerationValue($contact['UF_CRM_1746768376'] ?? '', 'UF_CRM_1746768376', $enumeration_map),
                            'is_pep_family' => getPEPEnumerationValue($contact['UF_CRM_1746768424'] ?? '', 'UF_CRM_1746768424', $enumeration_map)
                        ],
                        'additional_pep_fields' => [
                            'full_name_pep' => !empty($contact['UF_CRM_1746768467']) ? $contact['UF_CRM_1746768467'] : 'N/A',
                            'nature_pep' => !empty($contact['UF_CRM_1746768491']) ? $contact['UF_CRM_1746768491'] : 'N/A',
                            'country_period_pep' => !empty($contact['UF_CRM_1747049706']) ? $contact['UF_CRM_1747049706'] : 'N/A',
                            'full_name_immediate_pep' => !empty($contact['UF_CRM_1747049724']) ? $contact['UF_CRM_1747049724'] : 'N/A',
                            'nature_relationship_pep' => !empty($contact['UF_CRM_1747049737']) ? $contact['UF_CRM_1747049737'] : 'N/A',
                            'organization_pep' => !empty($contact['UF_CRM_1747115282']) ? $contact['UF_CRM_1747115282'] : 'N/A',
                            'background_pep' => !empty($contact['UF_CRM_1747049759']) ? $contact['UF_CRM_1747049759'] : 'N/A'
                        ]
                    ];
                } else {
                    $contact_name = 'Contact not found (ID: ' . $contact_id . ')';
                }
            } else {
                $contact_name = 'No contact ID found';
            }
            ?>
            <tr>
                <td><?php echo htmlspecialchars($contact_name); ?></td>
                <td class="text-right">
                    <button type="button" class="btn btn-primary btn-sm download-btn" 
                            data-director-index="<?php echo count($directors_data) - 1; ?>">
                        <span class="btn-text">Download Form 45</span>
                        <span class="btn-loading" style="display: none;">
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            Generating...
                        </span>
                    </button>
                    <button type="button" class="btn btn-info btn-sm ms-2 download-director-kyc-btn" 
                            data-director-index="<?php echo count($directors_data) - 1; ?>">
                        <span class="btn-text">Download KYC</span>
                        <span class="btn-loading" style="display: none;">
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            Generating...
                        </span>
                    </button>
                </td>
            </tr>
            <?php
        }
        ?>
            </tbody>
        </table>
        <?php
    }
else:
?>
<div class="alert alert-danger" role="alert">
	<h4>Error occurred while fetching directors:</h4>
	<pre><?php print_r($directors_response['error']); ?></pre>
</div>
<?php endif;?>

<?php
// Display shareholders section
$shareholders_data = []; // Initialize shareholders data array
if ($shareholders_response['error'] == ''):
    $shareholders = $shareholders_response['result'];
    
    if (empty($shareholders)) {
        echo '<div class="alert alert-warning">No shareholders found for this company.</div>';
    } else {
        echo '<h3>Company Shareholders (' . count($shareholders) . ' found)</h3>';
        ?>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Shareholder Name</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
        <?php
        
        // Store all shareholders data for JavaScript
        $shareholders_data = [];
        
        // For each shareholder, get their contact or company details
        foreach ($shareholders as $shareholder) {
            // Extract contact/company ID from PROPERTY_124
            $entity_id = '';
            $is_company = false;
            $entity_name = 'Unknown'; // Initialize the name variable
            
            if (isset($shareholder['PROPERTY_124']) && is_array($shareholder['PROPERTY_124'])) {
                $raw_entity_id = reset($shareholder['PROPERTY_124']); // Get the first value
                
                // Check if it's a company (CO_ prefix) or contact (C_ prefix)
                if (strpos($raw_entity_id, 'CO_') === 0) {
                    $is_company = true;
                    $entity_id = str_replace('CO_', '', $raw_entity_id);
                } else {
                    $entity_id = str_replace('C_', '', $raw_entity_id);
                }
            }
            
            if (!empty($entity_id)) {
                if ($is_company) {
                    // Get company details
                    $entity_response = CRest::call(
                        'crm.company.get',
                        [
                            'ID' => $entity_id
                        ]
                    );
                } else {
                    // Get contact details
                    $entity_response = CRest::call(
                        'crm.contact.get',
                        [
                            'ID' => $entity_id
                        ]
                    );
                }
                
                if ($entity_response['error'] == '' && isset($entity_response['result'])) {
                    $entity = $entity_response['result'];
                    
                    if ($is_company) {
                        // For companies, use the company title
                        $entity_name = $entity['TITLE'] ?? 'Unknown Company';
                    } else {
                        // For contacts, use name and last name
                        $entity_name = isset($entity['NAME']) ? $entity['NAME'] : 'Unknown';
                        if (isset($entity['LAST_NAME']) && !empty($entity['LAST_NAME'])) {
                            $entity_name .= ' ' . $entity['LAST_NAME'];
                        }
                    }
                    
                    // Extract shares value from PROPERTY_206
                    $shares = '';
                    if (isset($shareholder['PROPERTY_206']) && is_array($shareholder['PROPERTY_206'])) {
                        $shares = reset($shareholder['PROPERTY_206']); // Get the first value from the associative array
                    } else {
                        $shares = 'N/A'; // Default value when shares data is not available
                    }
                    
                    // Extract currency value from PROPERTY_218 and map to currency code
                    $currency_code = '';
                    if (isset($shareholder['PROPERTY_218']) && is_array($shareholder['PROPERTY_218'])) {
                        $currency_id = reset($shareholder['PROPERTY_218']); // Get the first value
                        // Map currency ID to currency code
                        switch($currency_id) {
                            case '236':
                                $currency_code = 'SGD';
                                break;
                            case '238':
                                $currency_code = 'USD';
                                break;
                            case '240':
                                $currency_code = 'EURO';
                                break;
                            case '242':
                                $currency_code = 'CNY';
                                break;
                            default:
                                $currency_code = 'N/A';
                        }
                    } else {
                        $currency_code = 'N/A';
                    }
                    
                    // Extract percentage value from PROPERTY_166
                    $percentage = '';
                    if (isset($shareholder['PROPERTY_166']) && is_array($shareholder['PROPERTY_166'])) {
                        $percentage = reset($shareholder['PROPERTY_166']); // Get the first value
                    } else {
                        $percentage = ''; // Default empty when percentage is not available
                    }
                    
                    // Store shareholder data for JavaScript
                    $additional_data = [];
                    if ($is_company) {
                        // For company shareholders, add country of registration enumeration
                        $additional_data['place_of_registration'] = getSingleEnumerationValue(
                            $entity['UF_CRM_1744091834'] ?? '', 
                            'UF_CRM_1744091834', 
                            $enumeration_map
                        );
                    } else {
                        // For individual shareholders, add PEP enumeration values
                        $additional_data['pep_values'] = [
                            'is_pep' => getPEPEnumerationValue($entity['UF_CRM_1746768324'] ?? '', 'UF_CRM_1746768324', $enumeration_map),
                            'is_pep_down' => getPEPEnumerationValue($entity['UF_CRM_1746768376'] ?? '', 'UF_CRM_1746768376', $enumeration_map),
                            'is_pep_family' => getPEPEnumerationValue($entity['UF_CRM_1746768424'] ?? '', 'UF_CRM_1746768424', $enumeration_map)
                        ];
                        // Add additional PEP fields for individual shareholders
                        $additional_data['additional_pep_fields'] = [
                            'full_name_pep' => !empty($entity['UF_CRM_1746768467']) ? $entity['UF_CRM_1746768467'] : 'N/A',
                            'nature_pep' => !empty($entity['UF_CRM_1746768491']) ? $entity['UF_CRM_1746768491'] : 'N/A',
                            'country_period_pep' => !empty($entity['UF_CRM_1747049706']) ? $entity['UF_CRM_1747049706'] : 'N/A',
                            'full_name_immediate_pep' => !empty($entity['UF_CRM_1747049724']) ? $entity['UF_CRM_1747049724'] : 'N/A',
                            'nature_relationship_pep' => !empty($entity['UF_CRM_1747049737']) ? $entity['UF_CRM_1747049737'] : 'N/A',
                            'organization_pep' => !empty($entity['UF_CRM_1747115282']) ? $entity['UF_CRM_1747115282'] : 'N/A',
                            'background_pep' => !empty($entity['UF_CRM_1747049759']) ? $entity['UF_CRM_1747049759'] : 'N/A'
                        ];
                    }
                    
                    $shareholders_data[] = array_merge([
                        'contact_id' => $entity_id,
                        'contact' => $entity, // This will be either contact or company data
                        'is_company' => $is_company,
                        'company_name' => $company_name,
                        'company_address' => $company_address,
                        'company_number' => $company_number,
                        'shares' => $shares,
                        'percentage' => $percentage,
                        'currency' => $currency_code
                    ], $additional_data);
                } else {
                    $entity_name = ($is_company ? 'Company' : 'Contact') . ' not found (ID: ' . $entity_id . ')';
                }
            } else {
                $entity_name = 'No ' . ($is_company ? 'company' : 'contact') . ' ID found';
            }
            ?>
            <tr>
                <td><?php echo htmlspecialchars($entity_name); ?></td>
                <td class="text-right">
                    <button type="button" class="btn btn-success btn-sm download-shareholder-btn" 
                            data-shareholder-index="<?php echo count($shareholders_data) - 1; ?>">
                        <span class="btn-text">Download Application of Shares</span>
                        <span class="btn-loading" style="display: none;">
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            Generating...
                        </span>
                    </button>
                    <button type="button" class="btn btn-info btn-sm ms-2 download-shareholder-kyc-btn" 
                            data-shareholder-index="<?php echo count($shareholders_data) - 1; ?>">
                        <span class="btn-text">Download KYC</span>
                        <span class="btn-loading" style="display: none;">
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            Generating...
                        </span>
                    </button>
                </td>
            </tr>
            <?php
        }
        ?>
            </tbody>
        </table>
        <?php
    }
else:
?>
<div class="alert alert-danger" role="alert">
	<h4>Error occurred while fetching shareholders:</h4>
	<pre><?php print_r($shareholders_response['error']); ?></pre>
</div>
<?php endif;?>

<script>
// Store directors data in JavaScript
const directorsData = <?php echo json_encode($directors_data); ?>;
// Store shareholders data in JavaScript
const shareholdersData = <?php echo json_encode($shareholders_data); ?>;

$(document).ready(function() {
    $('.download-btn').click(function() {
        const btn = $(this);
        const directorIndex = btn.data('director-index');
        const directorData = directorsData[directorIndex];
        
        if (!directorData) {
            showAlert('Director data not found', 'danger');
            return;
        }
        
        // Show loading state
        btn.prop('disabled', true);
        btn.find('.btn-text').hide();
        btn.find('.btn-loading').show();
        
        // Prepare document generation data
        const contact = directorData.contact;
        
        // Extract email (first one if multiple)
        let email = '';
        if (contact.EMAIL && Array.isArray(contact.EMAIL) && contact.EMAIL.length > 0) {
            email = contact.EMAIL[0].VALUE || '';
        }
        
        // Extract phone (first one if multiple)
        let phone = '';
        if (contact.PHONE && Array.isArray(contact.PHONE) && contact.PHONE.length > 0) {
            phone = contact.PHONE[0].VALUE || '';
        }
        
        // Format DOB to "25 SEPTEMBER 1976" format
        let formattedDOB = '';
        if (contact.BIRTHDATE) {
            const date = new Date(contact.BIRTHDATE);
            if (!isNaN(date.getTime())) {
                const day = date.getDate();
                const month = date.toLocaleString('en-US', { month: 'long' }).toUpperCase();
                const year = date.getFullYear();
                formattedDOB = `${day} ${month} ${year}`;
            }
        }
        
        const documentData = {
            templateId: 70,
            providerClassName: 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            value: 'rest_2',
            values: {
                CompanyName: directorData.company_name || '',
                DirectorName: contact.LAST_NAME || '',
                PassportNumber: contact.UF_CRM_1744268721 || '',
                DOB: formattedDOB,
                Address: contact.UF_CRM_1744268842 || '',
                AlternateAddress: contact.UF_CRM_1744268851 || '',
                Nationality: contact.UF_CRM_1744266422 || '',
                Email: email,
                PhoneNumber: phone
            }
        };
        
        // Call Bitrix24 API directly
        BX24.callMethod('documentgenerator.document.add', documentData, function(result) {
            if (result.error()) {
                showAlert('Error generating document: ' + result.error(), 'danger');
            } else {
                const data = result.data();
                const downloadUrl = data.document.downloadUrlMachine || data.document.downloadUrl;
                
                // Create a temporary link and trigger download
                const link = document.createElement('a');
                link.href = downloadUrl;
                link.download = 'director_document.pdf';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Show success message
                showAlert('Document generated and download started!', 'success');
            }
            
            // Reset button state
            btn.prop('disabled', false);
            btn.find('.btn-text').show();
            btn.find('.btn-loading').hide();
        });
    });
    
    // Handle director KYC download button clicks
    $('.download-director-kyc-btn').click(function() {
        const btn = $(this);
        const directorIndex = btn.data('director-index');
        const directorData = directorsData[directorIndex];
        
        if (!directorData) {
            showAlert('Director data not found', 'danger');
            return;
        }
        
        // Show loading state
        btn.prop('disabled', true);
        btn.find('.btn-text').hide();
        btn.find('.btn-loading').show();
        
        // Prepare document generation data for individual director KYC
        const contact = directorData.contact;
        
        // Generate current date in format "18 September 2025"
        const currentDate = new Date();
        const day = currentDate.getDate();
        const month = currentDate.toLocaleString('en-US', { month: 'long' });
        const year = currentDate.getFullYear();
        const formattedCurrentDate = `${day} ${month} ${year}`;
        
        // Format DOB to "25 SEPTEMBER 1976" format
        let formattedDOB = '';
        if (contact.BIRTHDATE) {
            const date = new Date(contact.BIRTHDATE);
            if (!isNaN(date.getTime())) {
                const day = date.getDate();
                const month = date.toLocaleString('en-US', { month: 'long' }).toUpperCase();
                const year = date.getFullYear();
                formattedDOB = `${day} ${month} ${year}`;
            }
        }
        
        // Format passport expiry date
        let formattedPassportExpiry = '';
        if (contact.UF_CRM_1744268788) {
            const date = new Date(contact.UF_CRM_1744268788);
            if (!isNaN(date.getTime())) {
                const day = date.getDate();
                const month = date.toLocaleString('en-US', { month: 'long' }).toUpperCase();
                const year = date.getFullYear();
                formattedPassportExpiry = `${day} ${month} ${year}`;
            }
        }
        
        // Extract email (first one if multiple)
        let email = '';
        if (contact.EMAIL && Array.isArray(contact.EMAIL) && contact.EMAIL.length > 0) {
            email = contact.EMAIL[0].VALUE || '';
        }
        
        // Extract phone (first one if multiple)
        let phone = '';
        if (contact.PHONE && Array.isArray(contact.PHONE) && contact.PHONE.length > 0) {
            phone = contact.PHONE[0].VALUE || '';
        }
        
        // Generate custom filename
        const directorName = contact.LAST_NAME || 'Director';
        const sanitizedDirectorName = directorName.replace(/[^a-zA-Z0-9\s-]/g, '').replace(/\s+/g, ' ').trim();
        const customFilename = `KYC Form - ${sanitizedDirectorName}`;
        
        const documentData = {
            templateId: 74, // Use the same template ID as the original KYC
            providerClassName: 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            value: 'rest_2',
            fields: {
                Title: {
                    TYPE: 'TITLE',
                    VALUE: customFilename
                },
                Name: {
                    TYPE: 'NAME',
                    VALUE: customFilename
                }
            },
            values: {
                // Company Information (same for all)
                CompanyName: '<?php echo addslashes($company_name); ?>',
                CompanyAddress: '<?php echo addslashes($company_address); ?>',
                CompanyNumber: '<?php echo addslashes($company_number); ?>',
                CurrentDate: formattedCurrentDate,
                CompanyRegistrationNumber: '<?php echo addslashes($company_kyc_data['CompanyRegistrationNumber']); ?>',
                CountryofRegistration: '<?php echo addslashes($company_kyc_data['CountryofRegistration']); ?>',
                DateOfIncorporation: '<?php echo addslashes($company_kyc_data['DateOfIncorporation']); ?>',
                RegisteredOfficeAddress: '<?php echo addslashes($company_kyc_data['RegisteredOfficeAddress']); ?>',
                AddressOfPricincipalPlace: '<?php echo addslashes($company_kyc_data['AddressOfPricincipalPlace']); ?>',
                ReasonsForEstablishingACompany: '<?php echo addslashes($company_kyc_data['ReasonsForEstablishingACompany']); ?>',
                ReasonForEstablishingOthers: '<?php echo addslashes($company_kyc_data['ReasonForEstablishingOthers']); ?>',
                SourcesOfWealth: '<?php echo addslashes($company_kyc_data['SourcesOfWealth']); ?>',
                SourcesOfWealthOthers: '<?php echo addslashes($company_kyc_data['SourcesOfWealthOthers']); ?>',
                BusinessActivities: '<?php echo addslashes($company_kyc_data['BusinessActivities']); ?>',
                CountriesBusinessTransactingWith: '<?php echo addslashes($company_kyc_data['CountriesBusinessTransactingWith']); ?>',
                EstimatedAmount: '<?php echo addslashes($company_kyc_data['EstimatedAmount']); ?>',
                OperatingProducts: '<?php echo addslashes($company_kyc_data['OperatingProducts']); ?>',
                
                // Individual Director Information
                PersonType: 'Director',
                PersonFullName: contact.LAST_NAME || '',
                PersonFormerName: contact.UF_CRM_1746376394926 || '',
                PersonDOB: formattedDOB,
                PersonPassportNumber: contact.UF_CRM_1744268721 || '',
                PersonPassportExpiry: formattedPassportExpiry,
                PersonResidentialAddress: contact.UF_CRM_1744268842 || '',
                PersonNationality: contact.UF_CRM_1744266422 || '',
                PersonEmail: email,
                PersonPhone: phone,
                PersonIdentificationNumber: contact.UF_CRM_1744268721 || '',
                PersonNumberOfShares: '', // Directors don't have shares
                PersonSharePercentage: '', // Directors don't have percentage
                PersonShareCurrency: '', // Directors don't have currency
                // PEP fields - using server-side enumeration values
                PersonIsPEP: directorData.pep_values ? directorData.pep_values.is_pep : 'No',
                PersonIsPEPDown: directorData.pep_values ? directorData.pep_values.is_pep_down : 'No',
                PersonIsPEPFamily: directorData.pep_values ? directorData.pep_values.is_pep_family : 'No',
                // Additional PEP fields
                FullNamePEP: directorData.additional_pep_fields ? directorData.additional_pep_fields.full_name_pep : 'N/A',
                NaturePEP: directorData.additional_pep_fields ? directorData.additional_pep_fields.nature_pep : 'N/A',
                CountryPeriodPEP: directorData.additional_pep_fields ? directorData.additional_pep_fields.country_period_pep : 'N/A',
                FullNameImmediatePEP: directorData.additional_pep_fields ? directorData.additional_pep_fields.full_name_immediate_pep : 'N/A',
                NatureRelationshipPEP: directorData.additional_pep_fields ? directorData.additional_pep_fields.nature_relationship_pep : 'N/A',
                OrganizationPEP: directorData.additional_pep_fields ? directorData.additional_pep_fields.organization_pep : 'N/A',
                BackgroundPEP: directorData.additional_pep_fields ? directorData.additional_pep_fields.background_pep : 'N/A'
            }
        };
        
        // Call Bitrix24 API directly
        BX24.callMethod('documentgenerator.document.add', documentData, function(result) {
            if (result.error()) {
                showAlert('Error generating director KYC document: ' + result.error(), 'danger');
            } else {
                const data = result.data();
                const downloadUrl = data.document.downloadUrlMachine || data.document.downloadUrl;
                
                // Create a temporary link and trigger download
                const link = document.createElement('a');
                link.href = downloadUrl;
                link.download = customFilename + '.pdf';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Show success message
                showAlert('Director KYC document generated and download started!', 'success');
            }
            
            // Reset button state
            btn.prop('disabled', false);
            btn.find('.btn-text').show();
            btn.find('.btn-loading').hide();
        });
    });
    
    // Handle shareholder download button clicks
    $('.download-shareholder-btn').click(function() {
        const btn = $(this);
        const shareholderIndex = btn.data('shareholder-index');
        const shareholderData = shareholdersData[shareholderIndex];
        
        if (!shareholderData) {
            showAlert('Shareholder data not found', 'danger');
            return;
        }
        
        // Show loading state
        btn.prop('disabled', true);
        btn.find('.btn-text').hide();
        btn.find('.btn-loading').show();
        
        // Prepare document generation data for shareholders
        const contact = shareholderData.contact;
        
        // Generate current date in format "18 September 2025"
        const currentDate = new Date();
        const day = currentDate.getDate();
        const month = currentDate.toLocaleString('en-US', { month: 'long' });
        const year = currentDate.getFullYear();
        const formattedCurrentDate = `${day} ${month} ${year}`;
        
        const documentData = {
            templateId: 72,
            providerClassName: 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            value: 'rest_2',
            values: {
                CompanyName: shareholderData.company_name || '',
                Shares: shareholderData.shares || '',
                CompanyAddress: shareholderData.company_address || '',
                CompanyNumber: shareholderData.company_number || '',
                Nationality: contact.UF_CRM_1744266422 || '',
                CurrentDate: formattedCurrentDate,
                Currency: shareholderData.currency || ''
            }
        };
        
        // Call Bitrix24 API directly
        BX24.callMethod('documentgenerator.document.add', documentData, function(result) {
            if (result.error()) {
                showAlert('Error generating shareholder document: ' + result.error(), 'danger');
            } else {
                const data = result.data();
                const downloadUrl = data.document.downloadUrlMachine || data.document.downloadUrl;
                
                // Create a temporary link and trigger download
                const link = document.createElement('a');
                link.href = downloadUrl;
                link.download = 'shareholder_document.pdf';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Show success message
                showAlert('Shareholder document generated and download started!', 'success');
            }
            
            // Reset button state
            btn.prop('disabled', false);
            btn.find('.btn-text').show();
            btn.find('.btn-loading').hide();
        });
    });
    
    // Handle shareholder KYC download button clicks
    $('.download-shareholder-kyc-btn').click(function() {
        const btn = $(this);
        const shareholderIndex = btn.data('shareholder-index');
        const shareholderData = shareholdersData[shareholderIndex];
        
        if (!shareholderData) {
            showAlert('Shareholder data not found', 'danger');
            return;
        }
        
        // Show loading state
        btn.prop('disabled', true);
        btn.find('.btn-text').hide();
        btn.find('.btn-loading').show();
        
        // Prepare document generation data for individual shareholder KYC
        const contact = shareholderData.contact;
        const isCompany = shareholderData.is_company;
        
        // Generate current date in format "18 September 2025"
        const currentDate = new Date();
        const day = currentDate.getDate();
        const month = currentDate.toLocaleString('en-US', { month: 'long' });
        const year = currentDate.getFullYear();
        const formattedCurrentDate = `${day} ${month} ${year}`;
        
        // Initialize all fields
        let personType = 'Shareholder';
        let personFullName = '';
        let personFormerName = '';
        let personDOB = '';
        let personPassportNumber = '';
        let personPassportExpiry = '';
        let personResidentialAddress = '';
        let personNationality = '';
        let personEmail = '';
        let personPhone = '';
        let personIdentificationNumber = '';
        let personIsPEP = 'No';
        let personIsPEPDown = 'No';
        let personIsPEPFamily = 'No';
        let personFormerEntityName = '';
        let personTradingName = '';
        let personIncorporationDate = '';
        let personRegisteredAddress = '';
        let personPlaceOfBusinessAddress = '';
        let personPlaceOfRegistration = '';
        let personCountriesBusiness = '';
        // Additional PEP fields (only for contacts)
        let fullNamePEP = 'N/A';
        let naturePEP = 'N/A';
        let countryPeriodPEP = 'N/A';
        let fullNameImmediatePEP = 'N/A';
        let natureRelationshipPEP = 'N/A';
        let organizationPEP = 'N/A';
        let backgroundPEP = 'N/A';
        
        if (isCompany) {
            // Company shareholder
            personType = 'Shareholder (Company)';
            personFullName = contact.TITLE || '';
            personIdentificationNumber = contact.UF_CRM_1719502951287 || '';
            personFormerEntityName = contact.UF_CRM_1755348259931 || '';
            personTradingName = contact.UF_CRM_1755167314140 || '';
            personRegisteredAddress = contact.UF_CRM_1743769150939 || '';
            personPlaceOfBusinessAddress = contact.UF_CRM_1744091913 || '';
            personCountriesBusiness = contact.UF_CRM_1744093946 || '';
            
            // Format incorporation date
            if (contact.UF_CRM_1719502829465) {
                const date = new Date(contact.UF_CRM_1719502829465);
                if (!isNaN(date.getTime())) {
                    const day = date.getDate();
                    const month = date.toLocaleString('en-US', { month: 'long' }).toUpperCase();
                    const year = date.getFullYear();
                    personIncorporationDate = `${day} ${month} ${year}`;
                }
            }
            
            // Extract email (first one if multiple)
            if (contact.EMAIL && Array.isArray(contact.EMAIL) && contact.EMAIL.length > 0) {
                personEmail = contact.EMAIL[0].VALUE || '';
            }
            
            // Extract phone (first one if multiple)
            if (contact.PHONE && Array.isArray(contact.PHONE) && contact.PHONE.length > 0) {
                personPhone = contact.PHONE[0].VALUE || '';
            }
            
            // Use server-side enumeration for place of registration
            personPlaceOfRegistration = shareholderData.place_of_registration || '';
        } else {
            // Individual shareholder
            personType = 'Shareholder (Individual)';
            personFullName = contact.LAST_NAME || '';
            personIdentificationNumber = contact.UF_CRM_1744268721 || '';
            personFormerName = contact.UF_CRM_1746376394926 || '';
            personPassportNumber = contact.UF_CRM_1744268721 || '';
            personResidentialAddress = contact.UF_CRM_1744268842 || '';
            personNationality = contact.UF_CRM_1744266422 || '';
            
            // Format DOB
            if (contact.BIRTHDATE) {
                const date = new Date(contact.BIRTHDATE);
                if (!isNaN(date.getTime())) {
                    const day = date.getDate();
                    const month = date.toLocaleString('en-US', { month: 'long' }).toUpperCase();
                    const year = date.getFullYear();
                    personDOB = `${day} ${month} ${year}`;
                }
            }
            
            // Format passport expiry date
            if (contact.UF_CRM_1744268788) {
                const date = new Date(contact.UF_CRM_1744268788);
                if (!isNaN(date.getTime())) {
                    const day = date.getDate();
                    const month = date.toLocaleString('en-US', { month: 'long' }).toUpperCase();
                    const year = date.getFullYear();
                    personPassportExpiry = `${day} ${month} ${year}`;
                }
            }
            
            // Extract email (first one if multiple)
            if (contact.EMAIL && Array.isArray(contact.EMAIL) && contact.EMAIL.length > 0) {
                personEmail = contact.EMAIL[0].VALUE || '';
            }
            
            // Extract phone (first one if multiple)
            if (contact.PHONE && Array.isArray(contact.PHONE) && contact.PHONE.length > 0) {
                personPhone = contact.PHONE[0].VALUE || '';
            }
            
            // Use server-side enumeration for PEP fields
            if (shareholderData.pep_values) {
                personIsPEP = shareholderData.pep_values.is_pep;
                personIsPEPDown = shareholderData.pep_values.is_pep_down;
                personIsPEPFamily = shareholderData.pep_values.is_pep_family;
            }
            
            // Use additional PEP fields for individual shareholders
            if (shareholderData.additional_pep_fields) {
                fullNamePEP = shareholderData.additional_pep_fields.full_name_pep;
                naturePEP = shareholderData.additional_pep_fields.nature_pep;
                countryPeriodPEP = shareholderData.additional_pep_fields.country_period_pep;
                fullNameImmediatePEP = shareholderData.additional_pep_fields.full_name_immediate_pep;
                natureRelationshipPEP = shareholderData.additional_pep_fields.nature_relationship_pep;
                organizationPEP = shareholderData.additional_pep_fields.organization_pep;
                backgroundPEP = shareholderData.additional_pep_fields.background_pep;
            }
        }
        
        // Generate custom filename
        const entityName = personFullName || 'Shareholder';
        const sanitizedEntityName = entityName.replace(/[^a-zA-Z0-9\s-]/g, '').replace(/\s+/g, ' ').trim();
        const customFilename = `KYC Form - ${sanitizedEntityName}`;
        
        const documentData = {
            templateId: 74, // Use the same template ID as the original KYC
            providerClassName: 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            value: 'rest_2',
            fields: {
                Title: {
                    TYPE: 'TITLE',
                    VALUE: customFilename
                },
                Name: {
                    TYPE: 'NAME',
                    VALUE: customFilename
                }
            },
            values: {
                // Company Information (same for all)
                CompanyName: '<?php echo addslashes($company_name); ?>',
                CompanyAddress: '<?php echo addslashes($company_address); ?>',
                CompanyNumber: '<?php echo addslashes($company_number); ?>',
                CurrentDate: formattedCurrentDate,
                CompanyRegistrationNumber: '<?php echo addslashes($company_kyc_data['CompanyRegistrationNumber']); ?>',
                CountryofRegistration: '<?php echo addslashes($company_kyc_data['CountryofRegistration']); ?>',
                DateOfIncorporation: '<?php echo addslashes($company_kyc_data['DateOfIncorporation']); ?>',
                RegisteredOfficeAddress: '<?php echo addslashes($company_kyc_data['RegisteredOfficeAddress']); ?>',
                AddressOfPricincipalPlace: '<?php echo addslashes($company_kyc_data['AddressOfPricincipalPlace']); ?>',
                ReasonsForEstablishingACompany: '<?php echo addslashes($company_kyc_data['ReasonsForEstablishingACompany']); ?>',
                ReasonForEstablishingOthers: '<?php echo addslashes($company_kyc_data['ReasonForEstablishingOthers']); ?>',
                SourcesOfWealth: '<?php echo addslashes($company_kyc_data['SourcesOfWealth']); ?>',
                SourcesOfWealthOthers: '<?php echo addslashes($company_kyc_data['SourcesOfWealthOthers']); ?>',
                BusinessActivities: '<?php echo addslashes($company_kyc_data['BusinessActivities']); ?>',
                CountriesBusinessTransactingWith: '<?php echo addslashes($company_kyc_data['CountriesBusinessTransactingWith']); ?>',
                EstimatedAmount: '<?php echo addslashes($company_kyc_data['EstimatedAmount']); ?>',
                OperatingProducts: '<?php echo addslashes($company_kyc_data['OperatingProducts']); ?>',
                
                // Individual Shareholder Information
                PersonType: personType,
                PersonFullName: personFullName,
                PersonFormerName: personFormerName,
                PersonDOB: personDOB,
                PersonPassportNumber: personPassportNumber,
                PersonPassportExpiry: personPassportExpiry,
                PersonResidentialAddress: personResidentialAddress,
                PersonNationality: personNationality,
                PersonEmail: personEmail,
                PersonPhone: personPhone,
                PersonIdentificationNumber: personIdentificationNumber,
                PersonNumberOfShares: shareholderData.shares || '',
                PersonSharePercentage: shareholderData.percentage || '',
                PersonShareCurrency: shareholderData.currency || '',
                PersonIsPEP: personIsPEP,
                PersonIsPEPDown: personIsPEPDown,
                PersonIsPEPFamily: personIsPEPFamily,
                // Additional PEP fields (for contacts only)
                FullNamePEP: fullNamePEP,
                NaturePEP: naturePEP,
                CountryPeriodPEP: countryPeriodPEP,
                FullNameImmediatePEP: fullNameImmediatePEP,
                NatureRelationshipPEP: natureRelationshipPEP,
                OrganizationPEP: organizationPEP,
                BackgroundPEP: backgroundPEP,
                // Company-specific fields for company shareholders
                PersonFormerEntityName: personFormerEntityName,
                PersonTradingName: personTradingName,
                PersonIncorporationDate: personIncorporationDate,
                PersonRegisteredAddress: personRegisteredAddress,
                PersonPlaceOfBusinessAddress: personPlaceOfBusinessAddress,
                PersonPlaceOfRegistration: personPlaceOfRegistration,
                PersonCountriesBusiness: personCountriesBusiness
            }
        };
        
        // Call Bitrix24 API directly
        BX24.callMethod('documentgenerator.document.add', documentData, function(result) {
            if (result.error()) {
                showAlert('Error generating shareholder KYC document: ' + result.error(), 'danger');
            } else {
                const data = result.data();
                const downloadUrl = data.document.downloadUrlMachine || data.document.downloadUrl;
                
                // Create a temporary link and trigger download
                const link = document.createElement('a');
                link.href = downloadUrl;
                link.download = customFilename + '.pdf';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Show success message
                showAlert('Shareholder KYC document generated and download started!', 'success');
            }
            
            // Reset button state
            btn.prop('disabled', false);
            btn.find('.btn-text').show();
            btn.find('.btn-loading').hide();
        });
    });
    
    // Handle KYC download button click
    $('#download-kyc-btn').click(function() {
        const btn = $(this);
        
        // Show loading state
        btn.prop('disabled', true);
        btn.find('.btn-text').hide();
        btn.find('.btn-loading').show();
        
        // Generate current date in format "18 September 2025"
        const currentDate = new Date();
        const day = currentDate.getDate();
        const month = currentDate.toLocaleString('en-US', { month: 'long' });
        const year = currentDate.getFullYear();
        const formattedCurrentDate = `${day} ${month} ${year}`;
        
        // Generate custom filename
        const companyName = '<?php echo addslashes($company_name); ?>';
        const sanitizedCompanyName = companyName.replace(/[^a-zA-Z0-9\s-]/g, '').replace(/\s+/g, ' ').trim();
        const customFilename = sanitizedCompanyName ? `KYC Form - ${sanitizedCompanyName}` : 'KYC Form';
        
        const documentData = {
            templateId: 74, // You can update this with the correct template ID for KYC
            providerClassName: 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            value: 'rest_2',
            fields: {
                Title: {
                    TYPE: 'TITLE',
                    VALUE: customFilename
                },
                Name: {
                    TYPE: 'NAME',
                    VALUE: customFilename
                },
                DirectorsShareholdersTable: {
                    PROVIDER: 'Bitrix\\DocumentGenerator\\DataProvider\\ArrayDataProvider',
                    OPTIONS: {
                        ITEM_NAME: 'Item',
                        ITEM_PROVIDER: 'Bitrix\\DocumentGenerator\\DataProvider\\HashDataProvider'
                    }
                },
            },
            values: {
                // Original fields
                CompanyName: '<?php echo addslashes($company_name); ?>',
                CompanyAddress: '<?php echo addslashes($company_address); ?>',
                CompanyNumber: '<?php echo addslashes($company_number); ?>',
                CurrentDate: formattedCurrentDate,
                
                // New Company Information fields
                CompanyRegistrationNumber: '<?php echo addslashes($company_kyc_data['CompanyRegistrationNumber']); ?>',
                CountryofRegistration: '<?php echo addslashes($company_kyc_data['CountryofRegistration']); ?>',
                DateOfIncorporation: '<?php echo addslashes($company_kyc_data['DateOfIncorporation']); ?>',
                RegisteredOfficeAddress: '<?php echo addslashes($company_kyc_data['RegisteredOfficeAddress']); ?>',
                AddressOfPricincipalPlace: '<?php echo addslashes($company_kyc_data['AddressOfPricincipalPlace']); ?>',
                ReasonsForEstablishingACompany: '<?php echo addslashes($company_kyc_data['ReasonsForEstablishingACompany']); ?>',
                ReasonForEstablishingOthers: '<?php echo addslashes($company_kyc_data['ReasonForEstablishingOthers']); ?>',
                SourcesOfWealth: '<?php echo addslashes($company_kyc_data['SourcesOfWealth']); ?>',
                SourcesOfWealthOthers: '<?php echo addslashes($company_kyc_data['SourcesOfWealthOthers']); ?>',
                BusinessActivities: '<?php echo addslashes($company_kyc_data['BusinessActivities']); ?>',
                CountriesBusinessTransactingWith: '<?php echo addslashes($company_kyc_data['CountriesBusinessTransactingWith']); ?>',
                EstimatedAmount: '<?php echo addslashes($company_kyc_data['EstimatedAmount']); ?>',
                OperatingProducts: '<?php echo addslashes($company_kyc_data['OperatingProducts']); ?>',
                
                // Directors and Shareholders merged table
                DirectorsShareholdersTable: [
                    <?php
                    $merged_table_data = [];
                    $processed_contacts = []; // Track processed contacts to handle duplicates
                    
                    // Process Directors
                    if (!empty($directors_data)) {
                        foreach ($directors_data as $director) {
                            $contact = $director['contact'];
                            $contact_id = $director['contact_id'];
                            
                            // Extract identification number (for contacts)
                            $identification_number = $contact['UF_CRM_1744268721'] ?? '';
                            
                            // Full name for contacts
                            $full_name = $contact['LAST_NAME'] ?? '';
                            
                                                                                     // Extract additional contact fields for directors
                            $former_name = $contact['UF_CRM_1746376394926'] ?? '';
                            $dob = formatDateToLongFormat($contact['BIRTHDATE'] ?? '');
                            $passport_number = $contact['UF_CRM_1744268721'] ?? '';
                            $passport_expiry = formatDateToLongFormat($contact['UF_CRM_1744268788'] ?? '');
                            $residential_address = $contact['UF_CRM_1744268842'] ?? '';
                            $nationality = $contact['UF_CRM_1744266422'] ?? '';
                            
                            // Extract email (first one if multiple)
                            $email = '';
                            if (isset($contact['EMAIL']) && is_array($contact['EMAIL']) && !empty($contact['EMAIL'])) {
                                $email = $contact['EMAIL'][0]['VALUE'] ?? '';
                            }
                            
                            // Extract phone (first one if multiple)
                            $phone = '';
                            if (isset($contact['PHONE']) && is_array($contact['PHONE']) && !empty($contact['PHONE'])) {
                                $phone = $contact['PHONE'][0]['VALUE'] ?? '';
                            }
                            
                            // Extract PEP fields (single value lists) with default "No" if not "Yes"
                            $is_pep = getPEPEnumerationValue($contact['UF_CRM_1746768324'] ?? '', 'UF_CRM_1746768324', $enumeration_map);
                            $is_pep_down = getPEPEnumerationValue($contact['UF_CRM_1746768376'] ?? '', 'UF_CRM_1746768376', $enumeration_map);
                            $is_pep_family = getPEPEnumerationValue($contact['UF_CRM_1746768424'] ?? '', 'UF_CRM_1746768424', $enumeration_map);

                            $merged_table_data[] = [
                                'Type' => 'Director',
                                'FullName' => $full_name,
                                'NumberOfShares' => '', // Directors don't have shares
                                'SharePercentage' => '', // Directors don't have percentage
                                'ShareCurrency' => '', // Directors don't have currency
                                'IdentificationNumber' => $identification_number,
                                'ContactId' => $contact_id,
                                // Contact-specific fields
                                'FormerName' => $former_name,
                                'DOB' => $dob,
                                'PassportNumber' => $passport_number,
                                'PassportExpiry' => $passport_expiry,
                                'ResidentialAddress' => $residential_address,
                                'Nationality' => $nationality,
                                'Email' => $email,
                                'Phone' => $phone,
                                'IsPEP' => $is_pep,
                                'IsPEPDown' => $is_pep_down,
                                'IsPEPFamily' => $is_pep_family,
                                // Company-specific fields (empty for contacts)
                                'FormerEntityName' => '',
                                'TradingName' => '',
                                'IncorporationDate' => '',
                                'RegisteredAddress' => '',
                                'PlaceOfBusinessAddress' => '',
                                'PlaceOfRegistration' => '',
                                'CountriesBusiness' => ''
                            ];
                            
                            $processed_contacts[$contact_id] = 'Director';
                        }
                    }
                    
                    // Process Shareholders
                    if (!empty($shareholders_data)) {
                        foreach ($shareholders_data as $shareholder) {
                            $contact = $shareholder['contact'];
                            $contact_id = $shareholder['contact_id'];
                            
                            // Check if this contact is already processed as a director
                            $type = 'Shareholder';
                            if (isset($processed_contacts[$contact_id])) {
                                // This contact is both director and shareholder
                                // Find the existing entry and update it
                                foreach ($merged_table_data as &$existing_entry) {
                                    if ($existing_entry['ContactId'] == $contact_id) {
                                        $existing_entry['Type'] = 'Director, Shareholder';
                                        $existing_entry['NumberOfShares'] = $shareholder['shares'] ?? '';
                                        $existing_entry['SharePercentage'] = $shareholder['percentage'] ?? '';
                                        $existing_entry['ShareCurrency'] = $shareholder['currency'] ?? '';
                                        break;
                                    }
                                }
                                continue; // Skip adding a new entry
                            }
                            
                            // Initialize all fields
                            $identification_number = '';
                            $full_name = '';
                            $former_name = '';
                            $dob = '';
                            $passport_number = '';
                            $passport_expiry = '';
                            $residential_address = '';
                            $nationality = '';
                            $email = '';
                            $phone = '';
                            $is_pep = '';
                            $is_pep_down = '';
                            $is_pep_family = '';
                            $former_entity_name = '';
                            $trading_name = '';
                            $incorporation_date = '';
                            $registered_address = '';
                            $place_of_business_address = '';
                            $place_of_registration = '';
                            $countries_business = '';
                            
                            // Extract fields based on entity type
                            if ($shareholder['is_company']) {
                                // Company-specific fields
                                $identification_number = $contact['UF_CRM_1719502951287'] ?? '';
                                $full_name = $contact['TITLE'] ?? '';
                                $former_entity_name = $contact['UF_CRM_1755348259931'] ?? '';
                                $trading_name = $contact['UF_CRM_1755167314140'] ?? '';
                                $incorporation_date = formatDateToLongFormat($contact['UF_CRM_1719502829465'] ?? '');
                                $registered_address = $contact['UF_CRM_1743769150939'] ?? '';
                                $place_of_business_address = $contact['UF_CRM_1744091913'] ?? '';
                                $place_of_registration = getSingleEnumerationValue($contact['UF_CRM_1744091834'] ?? '', 'UF_CRM_1744091834', $enumeration_map);
                                $countries_business = $contact['UF_CRM_1744093946'] ?? '';
                                
                                // Extract email (first one if multiple)
                                if (isset($contact['EMAIL']) && is_array($contact['EMAIL']) && !empty($contact['EMAIL'])) {
                                    $email = $contact['EMAIL'][0]['VALUE'] ?? '';
                                }
                                
                                // Extract phone (first one if multiple)
                                if (isset($contact['PHONE']) && is_array($contact['PHONE']) && !empty($contact['PHONE'])) {
                                    $phone = $contact['PHONE'][0]['VALUE'] ?? '';
                                }
                            } else {
                                // Contact-specific fields
                                $identification_number = $contact['UF_CRM_1744268721'] ?? '';
                                $full_name = $contact['LAST_NAME'] ?? '';
                                $former_name = $contact['UF_CRM_1746376394926'] ?? '';
                                $dob = formatDateToLongFormat($contact['BIRTHDATE'] ?? '');
                                $passport_number = $contact['UF_CRM_1744268721'] ?? '';
                                $passport_expiry = formatDateToLongFormat($contact['UF_CRM_1744268788'] ?? '');
                                $residential_address = $contact['UF_CRM_1744268842'] ?? '';
                                $nationality = $contact['UF_CRM_1744266422'] ?? '';
                                
                                // Extract email (first one if multiple)
                                if (isset($contact['EMAIL']) && is_array($contact['EMAIL']) && !empty($contact['EMAIL'])) {
                                    $email = $contact['EMAIL'][0]['VALUE'] ?? '';
                                }
                                
                                // Extract phone (first one if multiple)
                                if (isset($contact['PHONE']) && is_array($contact['PHONE']) && !empty($contact['PHONE'])) {
                                    $phone = $contact['PHONE'][0]['VALUE'] ?? '';
                                }
                                
                                // Extract PEP fields (single value lists) with default "No" if not "Yes"
                                $is_pep = getPEPEnumerationValue($contact['UF_CRM_1746768324'] ?? '', 'UF_CRM_1746768324', $enumeration_map);
                                $is_pep_down = getPEPEnumerationValue($contact['UF_CRM_1746768376'] ?? '', 'UF_CRM_1746768376', $enumeration_map);
                                $is_pep_family = getPEPEnumerationValue($contact['UF_CRM_1746768424'] ?? '', 'UF_CRM_1746768424', $enumeration_map);
                            }
                            
                            $merged_table_data[] = [
                                'Type' => $type,
                                'FullName' => $full_name,
                                'NumberOfShares' => $shareholder['shares'] ?? '',
                                'SharePercentage' => $shareholder['percentage'] ?? '',
                                'ShareCurrency' => $shareholder['currency'] ?? '',
                                'IdentificationNumber' => $identification_number,
                                'ContactId' => $contact_id,
                                // Contact-specific fields
                                'FormerName' => $former_name,
                                'DOB' => $dob,
                                'PassportNumber' => $passport_number,
                                'PassportExpiry' => $passport_expiry,
                                'ResidentialAddress' => $residential_address,
                                'Nationality' => $nationality,
                                'Email' => $email,
                                'Phone' => $phone,
                                'IsPEP' => $is_pep,
                                'IsPEPDown' => $is_pep_down,
                                'IsPEPFamily' => $is_pep_family,
                                // Company-specific fields
                                'FormerEntityName' => $former_entity_name,
                                'TradingName' => $trading_name,
                                'IncorporationDate' => $incorporation_date,
                                'RegisteredAddress' => $registered_address,
                                'PlaceOfBusinessAddress' => $place_of_business_address,
                                'PlaceOfRegistration' => $place_of_registration,
                                'CountriesBusiness' => $countries_business
                            ];
                        }
                    }
                    
                    // Output the merged table data
                    foreach ($merged_table_data as $index => $row) {
                        echo ($index > 0 ? ',' : '') . '{' . "\n";
                        echo "                        Type: '" . addslashes($row['Type']) . "',\n";
                        echo "                        FullName: '" . addslashes($row['FullName']) . "',\n";
                        echo "                        NumberOfShares: '" . addslashes($row['NumberOfShares']) . "',\n";
                        echo "                        SharePercentage: '" . addslashes($row['SharePercentage']) . "',\n";
                        echo "                        ShareCurrency: '" . addslashes($row['ShareCurrency']) . "',\n";
                        echo "                        IdentificationNumber: '" . addslashes($row['IdentificationNumber']) . "',\n";
                        // Contact-specific fields
                        echo "                        FormerName: '" . addslashes($row['FormerName']) . "',\n";
                        echo "                        DOB: '" . addslashes($row['DOB']) . "',\n";
                        echo "                        PassportNumber: '" . addslashes($row['PassportNumber']) . "',\n";
                        echo "                        PassportExpiry: '" . addslashes($row['PassportExpiry']) . "',\n";
                        echo "                        ResidentialAddress: '" . addslashes($row['ResidentialAddress']) . "',\n";
                        echo "                        Nationality: '" . addslashes($row['Nationality']) . "',\n";
                        echo "                        Email: '" . addslashes($row['Email']) . "',\n";
                        echo "                        Phone: '" . addslashes($row['Phone']) . "',\n";
                        echo "                        IsPEP: '" . addslashes($row['IsPEP']) . "',\n";
                        echo "                        IsPEPDown: '" . addslashes($row['IsPEPDown']) . "',\n";
                        echo "                        IsPEPFamily: '" . addslashes($row['IsPEPFamily']) . "',\n";
                        // Company-specific fields
                        echo "                        FormerEntityName: '" . addslashes($row['FormerEntityName']) . "',\n";
                        echo "                        TradingName: '" . addslashes($row['TradingName']) . "',\n";
                        echo "                        IncorporationDate: '" . addslashes($row['IncorporationDate']) . "',\n";
                        echo "                        RegisteredAddress: '" . addslashes($row['RegisteredAddress']) . "',\n";
                        echo "                        PlaceOfBusinessAddress: '" . addslashes($row['PlaceOfBusinessAddress']) . "',\n";
                        echo "                        PlaceOfRegistration: '" . addslashes($row['PlaceOfRegistration']) . "',\n";
                        echo "                        CountriesBusiness: '" . addslashes($row['CountriesBusiness']) . "'\n";
                        echo "                    }";
                    }
                    ?>
                ],
                'DirectorsShareholdersTableType': 'DirectorsShareholdersTable.Item.Type',
                'DirectorsShareholdersTableFullName': 'DirectorsShareholdersTable.Item.FullName',
                'DirectorsShareholdersTableNumberOfShares': 'DirectorsShareholdersTable.Item.NumberOfShares',
                'DirectorsShareholdersTableSharePercentage': 'DirectorsShareholdersTable.Item.SharePercentage',
                'DirectorsShareholdersTableShareCurrency': 'DirectorsShareholdersTable.Item.ShareCurrency',
                'DirectorsShareholdersTableIdentificationNumber': 'DirectorsShareholdersTable.Item.IdentificationNumber',
                // Contact-specific field references
                'DirectorsShareholdersTableFormerName': 'DirectorsShareholdersTable.Item.FormerName',
                'DirectorsShareholdersTableDOB': 'DirectorsShareholdersTable.Item.DOB',
                'DirectorsShareholdersTablePassportNumber': 'DirectorsShareholdersTable.Item.PassportNumber',
                'DirectorsShareholdersTablePassportExpiry': 'DirectorsShareholdersTable.Item.PassportExpiry',
                'DirectorsShareholdersTableResidentialAddress': 'DirectorsShareholdersTable.Item.ResidentialAddress',
                'DirectorsShareholdersTableNationality': 'DirectorsShareholdersTable.Item.Nationality',
                'DirectorsShareholdersTableEmail': 'DirectorsShareholdersTable.Item.Email',
                'DirectorsShareholdersTablePhone': 'DirectorsShareholdersTable.Item.Phone',
                'DirectorsShareholdersTableIsPEP': 'DirectorsShareholdersTable.Item.IsPEP',
                'DirectorsShareholdersTableIsPEPDown': 'DirectorsShareholdersTable.Item.IsPEPDown',
                'DirectorsShareholdersTableIsPEPFamily': 'DirectorsShareholdersTable.Item.IsPEPFamily',
                // Company-specific field references
                'DirectorsShareholdersTableFormerEntityName': 'DirectorsShareholdersTable.Item.FormerEntityName',
                'DirectorsShareholdersTableTradingName': 'DirectorsShareholdersTable.Item.TradingName',
                'DirectorsShareholdersTableIncorporationDate': 'DirectorsShareholdersTable.Item.IncorporationDate',
                'DirectorsShareholdersTableRegisteredAddress': 'DirectorsShareholdersTable.Item.RegisteredAddress',
                'DirectorsShareholdersTablePlaceOfBusinessAddress': 'DirectorsShareholdersTable.Item.PlaceOfBusinessAddress',
                'DirectorsShareholdersTablePlaceOfRegistration': 'DirectorsShareholdersTable.Item.PlaceOfRegistration',
                'DirectorsShareholdersTableCountriesBusiness': 'DirectorsShareholdersTable.Item.CountriesBusiness'
            }
        };
        
        // Call Bitrix24 API directly
        BX24.callMethod('documentgenerator.document.add', documentData, function(result) {
            if (result.error()) {
                showAlert('Error generating KYC document: ' + result.error(), 'danger');
            } else {
                const data = result.data();
                const downloadUrl = data.document.downloadUrlMachine || data.document.downloadUrl;
                
                // Create a temporary link and trigger download
                const link = document.createElement('a');
                link.href = downloadUrl;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Show success message
                showAlert('KYC document generated and download started!', 'success');
            }
            
            // Reset button state
            btn.prop('disabled', false);
            btn.find('.btn-text').show();
            btn.find('.btn-loading').hide();
        });
    });
    
    function showAlert(message, type) {
        const alertHtml = '<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
            message +
            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
            '</div>';
        
        $('.container').prepend(alertHtml);
        
        // Auto-hide after 5 seconds and completely remove from DOM
        setTimeout(function() {
            $('.alert').first().fadeOut(400, function() {
                $(this).remove(); // Completely remove the element from DOM
            });
        }, 5000);
    }
});
</script>

</body>
</html>
