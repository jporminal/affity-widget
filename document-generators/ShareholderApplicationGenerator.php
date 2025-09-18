<?php

require_once 'BaseDocumentGenerator.php';

class ShareholderApplicationGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 72;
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
        return "Application of Shares - {$sanitizedEntityName}";
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        $contact = $entity_data['contact'];
        $formattedCurrentDate = $this->getCurrentDateFormatted();
        
        return [
            'templateId' => $this->getTemplateId(),
            'providerClassName' => 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            'value' => 'rest_2',
            'values' => [
                'CompanyName' => $entity_data['company_name'] ?? '',
                'Shares' => $entity_data['shares'] ?? '',
                'CompanyAddress' => $entity_data['company_address'] ?? '',
                'CompanyNumber' => $entity_data['company_number'] ?? '',
                'Nationality' => $contact['UF_CRM_1744266422'] ?? '',
                'CurrentDate' => $formattedCurrentDate,
                'Currency' => $entity_data['currency'] ?? ''
            ]
        ];
    }
}
