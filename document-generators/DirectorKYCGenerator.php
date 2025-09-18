<?php

require_once 'BaseDocumentGenerator.php';

class DirectorKYCGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 74;
    }
    
    public function getFilename($entity_data) {
        $contact = $entity_data['contact'];
        $directorName = $contact['LAST_NAME'] ?? 'Director';
        $sanitizedDirectorName = $this->sanitizeFilename($directorName);
        return "KYC Form - {$sanitizedDirectorName}";
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        $contact = $entity_data['contact'];
        $customFilename = $this->getFilename($entity_data);
        $formattedCurrentDate = $this->getCurrentDateFormatted();
        
        // Extract email and phone
        $email = $this->extractEmail($contact);
        $phone = $this->extractPhone($contact);
        
        // Format dates
        $formattedDOB = $this->formatDateToLongFormat($contact['BIRTHDATE'] ?? '');
        $formattedPassportExpiry = $this->formatDateToLongFormat($contact['UF_CRM_1744268788'] ?? '');
        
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
                'CompanyAddress' => $this->company_data['address'] ?? '',
                'CompanyNumber' => $this->company_data['number'] ?? '',
                'CurrentDate' => $formattedCurrentDate,
                'CompanyRegistrationNumber' => $this->company_kyc_data['CompanyRegistrationNumber'] ?? '',
                'CountryofRegistration' => $this->company_kyc_data['CountryofRegistration'] ?? '',
                'DateOfIncorporation' => $this->company_kyc_data['DateOfIncorporation'] ?? '',
                'RegisteredOfficeAddress' => $this->company_kyc_data['RegisteredOfficeAddress'] ?? '',
                'AddressOfPricincipalPlace' => $this->company_kyc_data['AddressOfPricincipalPlace'] ?? '',
                'ReasonsForEstablishingACompany' => $this->company_kyc_data['ReasonsForEstablishingACompany'] ?? '',
                'ReasonForEstablishingOthers' => $this->company_kyc_data['ReasonForEstablishingOthers'] ?? '',
                'SourcesOfWealth' => $this->company_kyc_data['SourcesOfWealth'] ?? '',
                'SourcesOfWealthOthers' => $this->company_kyc_data['SourcesOfWealthOthers'] ?? '',
                'BusinessActivities' => $this->company_kyc_data['BusinessActivities'] ?? '',
                'CountriesBusinessTransactingWith' => $this->company_kyc_data['CountriesBusinessTransactingWith'] ?? '',
                'EstimatedAmount' => $this->company_kyc_data['EstimatedAmount'] ?? '',
                'OperatingProducts' => $this->company_kyc_data['OperatingProducts'] ?? '',
                
                // Individual Director Information
                'PersonType' => 'Director',
                'PersonFullName' => $contact['LAST_NAME'] ?? '',
                'PersonFormerName' => $contact['UF_CRM_1746376394926'] ?? '',
                'PersonDOB' => $formattedDOB,
                'PersonPassportNumber' => $contact['UF_CRM_1744268721'] ?? '',
                'PersonPassportExpiry' => $formattedPassportExpiry,
                'PersonResidentialAddress' => $contact['UF_CRM_1744268842'] ?? '',
                'PersonNationality' => $contact['UF_CRM_1744266422'] ?? '',
                'PersonEmail' => $email,
                'PersonPhone' => $phone,
                'PersonIdentificationNumber' => $contact['UF_CRM_1744268721'] ?? '',
                'PersonNumberOfShares' => '', // Directors don't have shares
                'PersonSharePercentage' => '', // Directors don't have percentage
                'PersonShareCurrency' => '', // Directors don't have currency
                
                // PEP fields
                'PersonIsPEP' => $entity_data['pep_values']['is_pep'] ?? 'No',
                'PersonIsPEPDown' => $entity_data['pep_values']['is_pep_down'] ?? 'No',
                'PersonIsPEPFamily' => $entity_data['pep_values']['is_pep_family'] ?? 'No',
                
                // Additional PEP fields
                'FullNamePEP' => $entity_data['additional_pep_fields']['full_name_pep'] ?? 'N/A',
                'NaturePEP' => $entity_data['additional_pep_fields']['nature_pep'] ?? 'N/A',
                'CountryPeriodPEP' => $entity_data['additional_pep_fields']['country_period_pep'] ?? 'N/A',
                'FullNameImmediatePEP' => $entity_data['additional_pep_fields']['full_name_immediate_pep'] ?? 'N/A',
                'NatureRelationshipPEP' => $entity_data['additional_pep_fields']['nature_relationship_pep'] ?? 'N/A',
                'OrganizationPEP' => $entity_data['additional_pep_fields']['organization_pep'] ?? 'N/A',
                'BackgroundPEP' => $entity_data['additional_pep_fields']['background_pep'] ?? 'N/A'
            ]
        ];
    }
}
