<?php

require_once 'BaseDocumentGenerator.php';

class RegisterOfNomineeDirectorGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 88;
    }
    
    public function getFilename($entity_data) {
        $contact = $entity_data['contact'];
        $directorName = $contact['LAST_NAME'] ?? 'Director';
        
        $sanitizedDirectorName = $this->sanitizeFilename($directorName);
        return "Register of Nominee Director - {$sanitizedDirectorName}";
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        $contact = $entity_data['contact'];
        $formattedCurrentDate = $this->getCurrentDateFormatted();
        
        // Get directors table data
        $directorsTable = $additional_data['directors_table'] ?? [];
        
        // Get director information
        $nomineeFullName = $contact['LAST_NAME'] ?? '';
        $nomineeAddress = $contact['UF_CRM_1744268842'] ?? '';
        $nomineeDOB = $this->formatDateToLongFormat($contact['BIRTHDATE'] ?? '');
        $nomineeNationality = $contact['UF_CRM_1744266422'] ?? '';
        $startDate = $this->formatDateToLongFormat($additional_data['start_date'] ?? '');
        
        // Get nominator information
        $nominatorFullName = $additional_data['nominator_contact']['LAST_NAME'] ?? '';
        $nominatorAddress = $additional_data['nominator_contact']['UF_CRM_1744268842'] ?? '';
        $nominatorNationality = $additional_data['nominator_contact']['UF_CRM_1744266422'] ?? '';
        $nominatorPassportNumber = $additional_data['nominator_contact']['UF_CRM_1744268721'] ?? '';
        $nominatorDOB = $this->formatDateToLongFormat($additional_data['nominator_contact']['BIRTHDATE'] ?? '');
        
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
                // Company Information
                'CompanyName' => $this->company_kyc_data['CompanyName'] ?? '',
                'UEN' => $this->company_kyc_data['CompanyRegistrationNumber'] ?? '',
                'OfficeAddress' => $this->company_kyc_data['RegisteredOfficeAddress'] ?? '',
                
                // Director Information
                'StartDate' => $startDate,
                'NomineeFullName' => $nomineeFullName,
                'NomineeAddress' => $nomineeAddress,
                'NomineeDOB' => $nomineeDOB,
                'NomineeNationality' => $nomineeNationality,
                
                // Nominator Information
                'NominatorFullName' => $nominatorFullName,
                'NominatorAddress' => $nominatorAddress,
                'NominatorNationality' => $nominatorNationality,
                'NominatorPassportNumber' => $nominatorPassportNumber,
                'NominatorDOB' => $nominatorDOB,
                
                // Directors table
                'Directors' => $directorsTable,
                
                // Field references for the Directors table
                'DirectorName' => 'Directors.Item.DirectorName',
                
                // Current date
                'CurrentDate' => $formattedCurrentDate
            ]
        ];
    }
} 