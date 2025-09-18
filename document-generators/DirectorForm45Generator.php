<?php

require_once 'BaseDocumentGenerator.php';

class DirectorForm45Generator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 70;
    }
    
    public function getFilename($entity_data) {
        $contact = $entity_data['contact'];
        $directorName = $contact['LAST_NAME'] ?? 'Director';
        $sanitizedDirectorName = $this->sanitizeFilename($directorName);
        return "Form 45 - {$sanitizedDirectorName}";
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        $contact = $entity_data['contact'];
        
        // Extract email and phone
        $email = $this->extractEmail($contact);
        $phone = $this->extractPhone($contact);
        
        // Format DOB
        $formattedDOB = $this->formatDateToLongFormat($contact['BIRTHDATE'] ?? '');
        
        return [
            'templateId' => $this->getTemplateId(),
            'providerClassName' => 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            'value' => 'rest_2',
            'values' => [
                'CompanyName' => $entity_data['company_name'] ?? '',
                'DirectorName' => $contact['LAST_NAME'] ?? '',
                'PassportNumber' => $contact['UF_CRM_1744268721'] ?? '',
                'DOB' => $formattedDOB,
                'Address' => $contact['UF_CRM_1744268842'] ?? '',
                'AlternateAddress' => $contact['UF_CRM_1744268851'] ?? '',
                'Nationality' => $contact['UF_CRM_1744266422'] ?? '',
                'Email' => $email,
                'PhoneNumber' => $phone
            ]
        ];
    }
}
