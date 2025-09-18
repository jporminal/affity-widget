<?php

require_once 'BaseDocumentGenerator.php';

class NomineeAgreementGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 82;
    }
    
    public function getFilename($entity_data) {
        $contact = $entity_data['contact'];
        $directorName = $contact['LAST_NAME'] ?? 'Director';
        
        $sanitizedDirectorName = $this->sanitizeFilename($directorName);
        return "Nominee Agreement - {$sanitizedDirectorName}";
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        $contact = $entity_data['contact'];
        $formattedCurrentDate = $this->getCurrentDateFormatted();
        
        // Get shareholders table data
        $shareholdersTable = $additional_data['shareholders_table'] ?? [];
        
        // Get director full name and NRIC number
        $fullName = $contact['LAST_NAME'] ?? '';
        $nricNumber = $contact['UF_CRM_1744268721'] ?? '';
        
        return [
            'templateId' => $this->getTemplateId(),
            'providerClassName' => 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            'value' => 'rest_2',
            'fields' => [
                'Shareholders' => [
                    'PROVIDER' => 'Bitrix\\DocumentGenerator\\DataProvider\\ArrayDataProvider',
                    'OPTIONS' => [
                        'ITEM_NAME' => 'Item',
                        'ITEM_PROVIDER' => 'Bitrix\\DocumentGenerator\\DataProvider\\HashDataProvider'
                    ]
                ]
            ],
            'values' => [
                // Company Information
                'CompanyName' => $this->company_data['name'] ?? '',
                
                // Director Information
                'FullName' => $fullName,
                'NRICNumber' => $nricNumber,
                'CurrentDate' => $formattedCurrentDate,
                
                // Shareholders table
                'Shareholders' => $shareholdersTable,
                
                // Field references for the Shareholders table
                'ShareholdersName' => 'Shareholders.Item.ShareholdersName',
                'ShareholderPassportNumber' => 'Shareholders.Item.ShareholderPassportNumber'
            ]
        ];
    }
} 