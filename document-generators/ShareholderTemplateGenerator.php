<?php

require_once 'BaseDocumentGenerator.php';

class ShareholderTemplateGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 76;
    }
    
    public function getFilename($entity_data) {
        $contact = $entity_data['contact'];
        $isCompany = $entity_data['is_company'] ?? false;
        
        if ($isCompany) {
            $entityName = $contact['TITLE'] ?? 'Company';
        } else {
            $entityName = $contact['LAST_NAME'] ?? 'Shareholder';
        }
        
        $sanitizedEntityName = $this->sanitizeFilename($entityName);
        return "Shareholder Template - {$sanitizedEntityName}";
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        $contact = $entity_data['contact'];
        $isCompany = $entity_data['is_company'] ?? false;
        $formattedCurrentDate = $this->getCurrentDateFormatted();
        
        // Get directors table data
        $directorsTable = $additional_data['directors_table'] ?? [];
        
        // Get full name and residential address based on entity type
        $fullName = '';
        $residentialAddress = '';
        
        if ($isCompany) {
            $fullName = $contact['TITLE'] ?? '';
            $residentialAddress = $contact['UF_CRM_1743769150939'] ?? '';  // Registered address for companies
        } else {
            $fullName = $contact['LAST_NAME'] ?? '';
            $residentialAddress = $contact['UF_CRM_1744268842'] ?? '';  // Residential address for individuals
        }
        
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
                ]
            ],
            'values' => [
                // Company Information (using existing KYC data structure)
                'CompanyName' => $this->company_data['name'] ?? '',
                'CompanyRegistrationNumber' => $this->company_kyc_data['CompanyRegistrationNumber'] ?? '',
                'RegisteredOfficeAddress' => $this->company_kyc_data['RegisteredOfficeAddress'] ?? '',
                
                // Shareholder Information
                'FullName' => $fullName,
                'ResidentialAddress' => $residentialAddress,
                'NumberOfShares' => $entity_data['shares'] ?? '',
                'CurrentDate' => $formattedCurrentDate,
                
                // Directors table
                'Directors' => $directorsTable,
                
                // Field references for the Directors table
                'DirectorsName' => 'Directors.Item.Name'
            ]
        ];
    }
}
