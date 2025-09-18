<?php

require_once 'BaseDocumentGenerator.php';

class RegistrableControllerGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 84;
    }
    
    public function getFilename($entity_data) {
        $contact = $entity_data['contact'];
        $isCompany = $entity_data['is_company'] ?? false;
        
        if ($isCompany) {
            $entityName = $contact['TITLE'] ?? 'Company';
        } else {
            $entityName = $contact['LAST_NAME'] ?? 'Controller';
        }
        
        $sanitizedEntityName = $this->sanitizeFilename($entityName);
        return "Registrable Controller - {$sanitizedEntityName}";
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
                $month = strtoupper($date->format('F'));
                $year = $date->format('Y');
                return "{$day} {$month} {$year}";
            }
        }
        
        // Fallback to the base method for other formats
        return $this->formatDateToLongFormat($date_string);
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        $contact = $entity_data['contact'];
        $isCompany = $entity_data['is_company'] ?? false;
        $customFilename = $this->getFilename($entity_data);
        
        // Initialize all fields
        $fullName = '';
        $residentialAddress = '';
        $nationality = '';
        $passportNumber = '';
        $dob = '';
        
        if ($isCompany) {
            // Company controller
            $fullName = $contact['TITLE'] ?? '';
            $residentialAddress = $contact['UF_CRM_1743769150939'] ?? ''; // Registered address for companies
            $nationality = $entity_data['UF_CRM_1744091834'] ?? ''; // Country of registration for companies
            $passportNumber = $contact['UF_CRM_1719502951287'] ?? ''; // UEN for companies
            $dob = $this->formatDateToLongFormat($contact['UF_CRM_1719502829465'] ?? ''); // Incorporation date for companies
        } else {
            // Individual controller
            $fullName = $contact['LAST_NAME'] ?? '';
            $residentialAddress = $contact['UF_CRM_1744268842'] ?? ''; // Residential address for individuals
            $nationality = $contact['UF_CRM_1744266422'] ?? ''; // Nationality for individuals
            $passportNumber = $contact['UF_CRM_1744268721'] ?? ''; // Passport number for individuals
            $dob = $this->formatDateToLongFormat($contact['BIRTHDATE'] ?? ''); // Date of birth for individuals
        }
        
        // Get dates from controller data using the custom date formatter
        $dateStart = $this->formatControllerDate($entity_data['date_becoming'] ?? '');
        $dateEnd = $this->formatControllerDate($entity_data['date_cessation'] ?? '');
        
        return [
            'templateId' => $this->getTemplateId(),
            'providerClassName' => 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            'value' => 'rest_2',
            'fields' => [
                'Title' => [
                    'TYPE' => 'TITLE',
                    'VALUE' => $customFilename
                ],
                'Name' => [
                    'TYPE' => 'NAME',
                    'VALUE' => $customFilename
                ]
            ],
            'values' => [
                // Company Information
                'CompanyName' => $this->company_data['name'] ?? '',
                'UEN' => $this->company_data['number'] ?? '',
                'OfficeAddress' => $this->company_data['address'] ?? '',
                
                // Controller Information
                'FullName' => $fullName,
                'DateStart' => $dateStart,
                'DateEnd' => $dateEnd,
                'ResidentialAddress' => $residentialAddress,
                'Nationality' => $nationality,
                'PassportNumber' => $passportNumber,
                'DOB' => $dob
            ]
        ];
    }
} 