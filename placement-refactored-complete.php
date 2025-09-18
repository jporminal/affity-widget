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
    <!-- NEW: Include the document generator helper -->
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
    $month = date('F', $timestamp);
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
        'OperatingProducts' => isset($company_data['UF_CRM_1744093922']) ? $company_data['UF_CRM_1744093922'] : '',
        'FinancialYearEndDate' => formatDateToLongFormat(
            isset($company_data['UF_CRM_1743776222286']) ? $company_data['UF_CRM_1743776222286'] : ''
        )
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

// Get all controllers for this company using lists.element.get
$controllers_response = CRest::call(
	'lists.element.get',
	[
		'IBLOCK_TYPE_ID' => 'lists',
		'IBLOCK_ID' => 50,
		'FILTER' => [
			'PROPERTY_180' => $company_id
		]
	]
);

// Get all secretaries for this company using lists.element.get
$secretaries_response = CRest::call(
	'lists.element.get',
	[
		'IBLOCK_TYPE_ID' => 'lists',
		'IBLOCK_ID' => 48,
		'FILTER' => [
			'PROPERTY_170' => $company_id
		]
	]
);

?>

<?php
if ($directors_response['error'] == ''):
    $directors = $directors_response['result'];
    
    if (empty($directors)) {
        echo '<div class="alert alert-warning">No directors found for this company.</div>';
    } else {
        echo '<h3>Company Directors</h3>';
        ?>
        <table class="table table-hover table-bordered">
            <thead class="table-dark">
                <tr>
                    <th style="width: 40%;">Director Name</th>
                    <th class="text-center">Actions</th>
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
                    
                    // Check if director is a nominee (PROPERTY_144 = 174)
                    $is_nominee = false;
                    if (isset($director['PROPERTY_144']) && is_array($director['PROPERTY_144'])) {
                        $nominee_value = reset($director['PROPERTY_144']);
                        $is_nominee = ($nominee_value == '174');
                    }
                    
                    // Get nominator data if this is a nominee director
                    $nominator_contact = null;
                    $start_date = '';
                    if ($is_nominee) {
                        // Extract nominator ID from PROPERTY_226
                        $nominator_id = '';
                        if (isset($director['PROPERTY_226']) && is_array($director['PROPERTY_226'])) {
                            $nominator_id = reset($director['PROPERTY_226']);
                        }
                        
                        // Get start date from PROPERTY_140
                        if (isset($director['PROPERTY_140']) && is_array($director['PROPERTY_140'])) {
                            $start_date = reset($director['PROPERTY_140']);
                        }
                        
                        if (!empty($nominator_id)) {
                            // Get nominator contact details
                            $nominator_response = CRest::call(
                                'crm.contact.get',
                                [
                                    'ID' => $nominator_id
                                ]
                            );
                            
                            if ($nominator_response['error'] == '' && isset($nominator_response['result'])) {
                                $nominator_contact = $nominator_response['result'];
                            }
                        }
                    }
                    
                    // Store director data for JavaScript
                    $directors_data[] = [
                        'contact_id' => $contact_id,
                        'contact' => $contact,
                        'company_name' => $company_name,
                        'is_nominee' => $is_nominee,
                        'nominator_contact' => $nominator_contact,
                        'start_date' => $start_date,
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
                <td class="fw-bold align-middle"><?php echo htmlspecialchars($contact_name); ?></td>
                <td class="text-center py-3">
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <button type="button" class="btn btn-primary btn-sm download-btn mt10" 
                                data-director-index="<?php echo count($directors_data) - 1; ?>">
                            <span class="btn-text">Download Form 45</span>
                            <span class="btn-loading" style="display: none;">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Generating...
                            </span>
                        </button>
                        <button type="button" class="btn btn-info btn-sm download-director-kyc-btn mt10" 
                                data-director-index="<?php echo count($directors_data) - 1; ?>">
                            <span class="btn-text">Download KYC</span>
                            <span class="btn-loading" style="display: none;">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Generating...
                            </span>
                        </button>
                        <?php if ($is_nominee): ?>
                        <button type="button" class="btn btn-warning btn-sm download-nominee-agreement-btn mt10" 
                                data-director-index="<?php echo count($directors_data) - 1; ?>">
                            <span class="btn-text">Download Nominee Agreement</span>
                            <span class="btn-loading" style="display: none;">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Generating...
                            </span>
                        </button>
                        <button type="button" class="btn btn-danger btn-sm download-rnd-btn mt10" 
                                data-director-index="<?php echo count($directors_data) - 1; ?>">
                            <span class="btn-text">Download RND</span>
                            <span class="btn-loading" style="display: none;">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Generating...
                            </span>
                        </button>
                        <?php endif; ?>
                    </div>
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
        echo '<h3>Company Shareholders</h3>';
        ?>
        <table class="table table-hover table-bordered">
            <thead class="table-dark">
                <tr>
                    <th style="width: 40%;">Shareholder Name</th>
                    <th class="text-center">Actions</th>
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
                <td class="fw-bold align-middle"><?php echo htmlspecialchars($entity_name); ?></td>
                <td class="text-center py-3">
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <button type="button" class="btn btn-success btn-sm download-shareholder-btn mt10" 
                                data-shareholder-index="<?php echo count($shareholders_data) - 1; ?>">
                            <span class="btn-text">Download Application of Shares</span>
                            <span class="btn-loading" style="display: none;">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Generating...
                            </span>
                        </button>
                        <button type="button" class="btn btn-info btn-sm download-shareholder-kyc-btn mt10" 
                                data-shareholder-index="<?php echo count($shareholders_data) - 1; ?>">
                            <span class="btn-text">Download KYC</span>
                            <span class="btn-loading" style="display: none;">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Generating...
                            </span>
                        </button>
                        <button type="button" class="btn btn-warning btn-sm download-shareholder-template-btn mt10" 
                                data-shareholder-index="<?php echo count($shareholders_data) - 1; ?>">
                            <span class="btn-text">Download Share Certificate</span>
                            <span class="btn-loading" style="display: none;">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Generating...
                            </span>
                        </button>
                    </div>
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

<?php
// Display controllers section
$controllers_data = []; // Initialize controllers data array
if ($controllers_response['error'] == ''):
    $controllers = $controllers_response['result'];
    
    if (empty($controllers)) {
        echo '<div class="alert alert-warning">No controllers found for this company.</div>';
    } else {
        echo '<h3>Company Controllers</h3>';
        ?>
        <table class="table table-hover table-bordered">
            <thead class="table-dark">
                <tr>
                    <th style="width: 40%;">Controller Name</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
        <?php
        
        // Store all controllers data for JavaScript
        $controllers_data = [];
        
        // For each controller, get their contact or company details
        foreach ($controllers as $controller) {
            // Extract contact/company ID from PROPERTY_178
            $entity_id = '';
            $is_company = false;
            $entity_name = 'Unknown'; // Initialize the name variable
            
            if (isset($controller['PROPERTY_178']) && is_array($controller['PROPERTY_178'])) {
                $raw_entity_id = reset($controller['PROPERTY_178']); // Get the first value
                
                // Check if it's a company (CO_ prefix) or contact (C_ prefix)
                if (strpos($raw_entity_id, 'CO_') === 0) {
                    $is_company = true;
                    $entity_id = str_replace('CO_', '', $raw_entity_id);
                } else {
                    $entity_id = str_replace('C_', '', $raw_entity_id);
                }
            }
            
            // Extract dates
            $date_becoming = '';
            if (isset($controller['PROPERTY_182']) && is_array($controller['PROPERTY_182'])) {
                $date_becoming = reset($controller['PROPERTY_182']);
            }
            
            $date_cessation = '';
            if (isset($controller['PROPERTY_184']) && is_array($controller['PROPERTY_184'])) {
                $date_cessation = reset($controller['PROPERTY_184']);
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
                    
                    // Store controller data for JavaScript
                    $additional_data = [];
                    if ($is_company) {
                        // For company controllers, add country of registration enumeration
                        $additional_data['place_of_registration'] = getSingleEnumerationValue(
                            $entity['UF_CRM_1744091834'] ?? '', 
                            'UF_CRM_1744091834', 
                            $enumeration_map
                        );
                    } else {
                        // For individual controllers, add PEP enumeration values
                        $additional_data['pep_values'] = [
                            'is_pep' => getPEPEnumerationValue($entity['UF_CRM_1746768324'] ?? '', 'UF_CRM_1746768324', $enumeration_map),
                            'is_pep_down' => getPEPEnumerationValue($entity['UF_CRM_1746768376'] ?? '', 'UF_CRM_1746768376', $enumeration_map),
                            'is_pep_family' => getPEPEnumerationValue($entity['UF_CRM_1746768424'] ?? '', 'UF_CRM_1746768424', $enumeration_map)
                        ];
                        // Add additional PEP fields for individual controllers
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
                    
                    $controllers_data[] = array_merge([
                        'contact_id' => $entity_id,
                        'contact' => $entity, // This will be either contact or company data
                        'is_company' => $is_company,
                        'company_name' => $company_name,
                        'company_address' => $company_address,
                        'company_number' => $company_number,
                        'date_becoming' => $date_becoming,
                        'date_cessation' => $date_cessation
                    ], $additional_data);
                } else {
                    $entity_name = ($is_company ? 'Company' : 'Contact') . ' not found (ID: ' . $entity_id . ')';
                }
            } else {
                $entity_name = 'No ' . ($is_company ? 'company' : 'contact') . ' ID found';
            }
            ?>
            <tr>
                <td class="fw-bold align-middle"><?php echo htmlspecialchars($entity_name); ?></td>
                <td class="text-center py-3">
                    <button type="button" class="btn btn-info btn-sm download-controller-rrc-btn mt10" 
                            data-controller-index="<?php echo count($controllers_data) - 1; ?>">
                        <span class="btn-text">Download RRC</span>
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
	<h4>Error occurred while fetching controllers:</h4>
	<pre><?php print_r($controllers_response['error']); ?></pre>
</div>
<?php endif;?>

<?php
// Display secretaries section
$secretaries_data = []; // Initialize secretaries data array
if ($secretaries_response['error'] == ''):
    $secretaries = $secretaries_response['result'];
    
    if (empty($secretaries)) {
        echo '<div class="alert alert-warning">No secretaries found for this company.</div>';
    } else {
        echo '<h3>Company Secretaries</h3>';
        ?>
        <table class="table table-hover table-bordered">
            <thead class="table-dark">
                <tr>
                    <th style="width: 40%;">Secretary Name</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
        <?php
        
        // Store all secretaries data for JavaScript
        $secretaries_data = [];
        
        // For each secretary, get their contact details
        foreach ($secretaries as $secretary) {
            // Extract contact ID from PROPERTY_168
            $contact_id = '';
            if (isset($secretary['PROPERTY_168']) && is_array($secretary['PROPERTY_168'])) {
                $contact_id = reset($secretary['PROPERTY_168']); // Get the first value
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
                    
                    // Store secretary data for JavaScript
                    $secretaries_data[] = [
                        'contact_id' => $contact_id,
                        'contact' => $contact,
                        'company_name' => $company_name,
                        'company_address' => $company_address,
                        'company_number' => $company_number,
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
                <td class="fw-bold align-middle"><?php echo htmlspecialchars($contact_name); ?></td>
                <td class="text-center py-3">
                    <!-- Actions will be added later -->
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
	<h4>Error occurred while fetching secretaries:</h4>
	<pre><?php print_r($secretaries_response['error']); ?></pre>
</div>
<?php endif;?>

<?php
// Other Documents section
?>
<h3>Other Documents</h3>
<table class="table table-hover table-bordered">
    <thead class="table-dark">
        <tr>
            <th style="width: 40%;">Document Name</th>
            <th class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="fw-bold align-middle">First DRIW</td>
            <td class="text-center py-3">
                <button type="button" class="btn btn-primary btn-sm download-first-driw-btn mt10">
                    <span class="btn-text">Download First DRIW</span>
                    <span class="btn-loading" style="display: none;">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        Generating...
                    </span>
                </button>
            </td>
        </tr>
        <tr>
            <td class="fw-bold align-middle">DRIW</td>
            <td class="text-center py-3">
                <button type="button" class="btn btn-success btn-sm download-driw-btn mt10">
                    <span class="btn-text">Download DRIW</span>
                    <span class="btn-loading" style="display: none;">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        Generating...
                    </span>
                </button>
            </td>
        </tr>
    </tbody>
</table>

<script>
// Store data in JavaScript
const companyData = <?php echo json_encode([
    'name' => $company_name,
    'address' => $company_address,
    'number' => $company_number
]); ?>;
const companyKycData = <?php echo json_encode($company_kyc_data); ?>;
const enumerationMap = <?php echo json_encode($enumeration_map); ?>;
const directorsData = <?php echo json_encode($directors_data); ?>;
const shareholdersData = <?php echo json_encode($shareholders_data); ?>;
const controllersData = <?php echo json_encode($controllers_data); ?>;
const secretariesData = <?php echo json_encode($secretaries_data); ?>;

$(document).ready(function() {
    // Director Form 45 download - USING NEW ARCHITECTURE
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
    
    // Director KYC download - USING NEW ARCHITECTURE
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
    
    // Shareholder Application download - USING NEW ARCHITECTURE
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
    
    // Shareholder KYC download - USING NEW ARCHITECTURE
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
    
    // Shareholder Template download - USING NEW ARCHITECTURE
    $('.download-shareholder-template-btn').click(function() {
        const btn = $(this);
        const shareholderIndex = btn.data('shareholder-index');
        const shareholderData = shareholdersData[shareholderIndex];
        
        if (!shareholderData) {
            DocumentGenerator.showAlert('Shareholder data not found', 'danger');
            return;
        }
        
        DocumentGenerator.showLoading(btn);
        
        // Prepare directors table data
        const directorsTable = directorsData.map(director => ({
            Name: director.contact.LAST_NAME || ''
        }));
        
        const additionalData = {
            directors_table: directorsTable
        };
        
        DocumentGenerator.generateDocument(
            'shareholder_template',
            shareholderData,
            additionalData,
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('Shareholder Template document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
    
    // Nominee Agreement download - USING NEW ARCHITECTURE
    $('.download-nominee-agreement-btn').click(function() {
        const btn = $(this);
        const directorIndex = btn.data('director-index');
        const directorData = directorsData[directorIndex];
        
        if (!directorData) {
            DocumentGenerator.showAlert('Director data not found', 'danger');
            return;
        }
        
        if (!directorData.is_nominee) {
            DocumentGenerator.showAlert('This director is not a nominee', 'warning');
            return;
        }
        
        DocumentGenerator.showLoading(btn);
        
        // Prepare shareholders table data
        const shareholdersTable = shareholdersData.map(shareholder => ({
            ShareholdersName: shareholder.is_company ? 
                (shareholder.contact.TITLE || '') : 
                (shareholder.contact.LAST_NAME || ''),
            ShareholderPassportNumber: shareholder.is_company ? 
                '' : // Companies don't have passport numbers
                (shareholder.contact.UF_CRM_1744268721 || '')
        }));
        
        const additionalData = {
            shareholders_table: shareholdersTable
        };
        
        DocumentGenerator.generateDocument(
            'nominee_agreement',
            directorData,
            additionalData,
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('Nominee Agreement document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
    
    // Register of Nominee Director download - USING NEW ARCHITECTURE
    $('.download-rnd-btn').click(function() {
        const btn = $(this);
        const directorIndex = btn.data('director-index');
        const directorData = directorsData[directorIndex];
        
        if (!directorData) {
            DocumentGenerator.showAlert('Director data not found', 'danger');
            return;
        }
        
        if (!directorData.is_nominee) {
            DocumentGenerator.showAlert('This director is not a nominee', 'warning');
            return;
        }
        
        if (!directorData.nominator_contact) {
            DocumentGenerator.showAlert('Nominator data not found for this director', 'warning');
            return;
        }
        
        DocumentGenerator.showLoading(btn);
        
        // Prepare directors table data
        const directorsTable = directorsData.map(director => ({
            DirectorName: director.contact.LAST_NAME || ''
        }));
        
        const additionalData = {
            directors_table: directorsTable,
            nominator_contact: directorData.nominator_contact,
            start_date: directorData.start_date
        };
        
        DocumentGenerator.generateDocument(
            'register_nominee_director',
            directorData,
            additionalData,
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('Register of Nominee Director document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
    
    // Controller RRC download - USING NEW ARCHITECTURE
    $('.download-controller-rrc-btn').click(function() {
        const btn = $(this);
        const controllerIndex = btn.data('controller-index');
        const controllerData = controllersData[controllerIndex];
        
        if (!controllerData) {
            DocumentGenerator.showAlert('Controller data not found', 'danger');
            return;
        }
        
        DocumentGenerator.showLoading(btn);
        
        DocumentGenerator.generateDocument(
            'registrable_controller',
            controllerData,
            {},
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('Registrable Controller document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
    
    // First DRIW download - USING NEW ARCHITECTURE
    $('.download-first-driw-btn').click(function() {
        const btn = $(this);
        
        DocumentGenerator.showLoading(btn);
        
        // Prepare additional data with all required data
        const additionalData = {
            directors_data: directorsData,
            shareholders_data: shareholdersData,
            secretaries_data: secretariesData,
            financial_year_end_date: companyKycData.FinancialYearEndDate || ''
        };
        
        // Use empty entity data since this is a company-level document
        const entityData = {
            financial_year_end_date: companyKycData.FinancialYearEndDate || ''
        };
        
        DocumentGenerator.generateDocument(
            'first_driw',
            entityData,
            additionalData,
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('First DRIW document generated and download started!', 'success');
                DocumentGenerator.hideLoading(btn);
            },
            function(error) {
                DocumentGenerator.showAlert(error, 'danger');
                DocumentGenerator.hideLoading(btn);
            }
        );
    });
    
    // DRIW download - USING NEW ARCHITECTURE
    $('.download-driw-btn').click(function() {
        const btn = $(this);
        
        DocumentGenerator.showLoading(btn);
        
        // Prepare additional data with directors and controllers data
        const additionalData = {
            directors_data: directorsData,
            controllers_data: controllersData
        };
        
        // Use empty entity data since this is a company-level document
        const entityData = {};
        
        DocumentGenerator.generateDocument(
            'driw',
            entityData,
            additionalData,
            companyData,
            companyKycData,
            enumerationMap,
            function(filename) {
                DocumentGenerator.showAlert('DRIW document generated and download started!', 'success');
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
