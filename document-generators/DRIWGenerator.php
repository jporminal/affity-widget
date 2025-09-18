<?php

require_once 'BaseDocumentGenerator.php';

class DRIWGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 90;
    }
    
    public function getFilename($entity_data) {
        $companyName = $this->company_data['name'] ?? 'Company';
        $sanitizedCompanyName = $this->sanitizeFilename($companyName);
        return "DRIW - {$sanitizedCompanyName}";
    }
    
    /**
     * Format date from DD/MM/YYYY format to "25 SEPTEMBER 1976" format
     */
    private function formatControllerDate($date_string) {
        if (empty($date_string)) {
            return '';
        }
        
        // Check if it's in DD/MM/YYYY format
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $date_string, $matches)) {
            $day = $matches[1];
            $month = $matches[2];
            $year = $matches[3];
            
            // Create DateTime object from DD/MM/YYYY format
            $date = DateTime::createFromFormat('d/m/Y', $date_string);
            if ($date !== false) {
                $day = $date->format('j');
                $month = $date->format('F');
                $year = $date->format('Y');
                return "{$day} {$month} {$year}";
            }
        }
        
        // Fallback to the base method for other formats
        return $this->formatDateToLongFormat($date_string);
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        // Extract directors and controllers data from additional_data
        $directors_data = $additional_data['directors_data'] ?? [];
        $controllers_data = $additional_data['controllers_data'] ?? [];
        
        // Build directors table (simplified like FirstDRIWGenerator)
        $directors_table = [];
        foreach ($directors_data as $director) {
            $directors_table[] = [
                'DirectorName' => $director['contact']['LAST_NAME'] ?? ''
            ];
        }
        
        // Build controllers table (optimized for performance)
        $controllers_table = [];
        foreach ($controllers_data as $controller) {
            $contact = $controller['contact'];
            
            // Simplified field extraction - only get essential fields
            $controllerData = [
                'ControllerName' => $controller['is_company'] 
                    ? ($contact['TITLE'] ?? '') 
                    : ($contact['LAST_NAME'] ?? ''),
                'ControllerPassportNumber' => $controller['is_company'] 
                    ? ($contact['UF_CRM_1719502951287'] ?? '') 
                    : ($contact['UF_CRM_1744268721'] ?? ''),
                'ControllerNationality' => $controller['is_company'] 
                    ? ($controller['place_of_registration'] ?? '') 
                    : ($contact['UF_CRM_1744266422'] ?? ''),
                'ControllerAddress' => $controller['is_company'] 
                    ? ($contact['UF_CRM_1743769150939'] ?? '') 
                    : ($contact['UF_CRM_1744268842'] ?? ''),
                'ContollerDOB' => $controller['is_company'] 
                    ? $this->formatDateToLongFormat($contact['UF_CRM_1719502829465'] ?? '') 
                    : $this->formatDateToLongFormat($contact['BIRTHDATE'] ?? ''),
                'ControllerEmail' => $this->extractEmail($contact),
                'ControllerPhone' => $this->extractPhone($contact),
                'StartDate' => $this->formatControllerDate($controller['date_becoming'] ?? ''),
                'EndDate' => $this->formatControllerDate($controller['date_cessation'] ?? '')
            ];
            
            $controllers_table[] = $controllerData;
        }
        
        // Get current date formatted (cache it)
        $formattedCurrentDate = $this->getCurrentDateFormatted();
        
        return [
            'templateId' => $this->getTemplateId(),
            'providerClassName' => 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            'value' => 'rest_2',
            'fields' => [
                'Directors' => [
                    'PROVIDER' => 'Bitrix\\DocumentGenerator\\DataProvider\\ArrayDataProvider',
                    'OPTIONS' => [
                        'ITEM_NAME' => 'Item',
                        'ITEM_PROVIDER' => 'Bitrix\\DocumentGenerator\\DataProvider\\HashDataProvider'
                    ]
                ],
                'Controllers' => [
                    'PROVIDER' => 'Bitrix\\DocumentGenerator\\DataProvider\\ArrayDataProvider',
                    'OPTIONS' => [
                        'ITEM_NAME' => 'Item',
                        'ITEM_PROVIDER' => 'Bitrix\\DocumentGenerator\\DataProvider\\HashDataProvider'
                    ]
                ]
            ],
            'values' => [
                // Company main details
                'CompanyName' => $this->company_kyc_data['CompanyName'] ?? '',
                'UEN' => $this->company_kyc_data['CompanyRegistrationNumber'] ?? '',
                'CurrentDate' => $formattedCurrentDate,
                
                // Tables
                'Directors' => $directors_table,
                'Controllers' => $controllers_table,
                
                // Field references for directors table
                'DirectorName' => 'Directors.Item.DirectorName',
                
                // Field references for controllers table
                'ControllerName' => 'Controllers.Item.ControllerName',
                'ControllerPassportNumber' => 'Controllers.Item.ControllerPassportNumber',
                'ControllerNationality' => 'Controllers.Item.ControllerNationality',
                'ControllerAddress' => 'Controllers.Item.ControllerAddress',
                'ContollerDOB' => 'Controllers.Item.ContollerDOB', // Note: keeping the typo as specified
                'ControllerEmail' => 'Controllers.Item.ControllerEmail',
                'ControllerContactNumber' => 'Controllers.Item.ControllerPhone',
                'StartDate' => 'Controllers.Item.StartDate',
                'EndDate' => 'Controllers.Item.EndDate'
            ]
        ];
    }
} 