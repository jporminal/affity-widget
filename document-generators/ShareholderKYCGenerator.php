<?php

require_once 'BaseDocumentGenerator.php';

class ShareholderKYCGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 74;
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
        return "KYC Form - {$sanitizedEntityName}";
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        $contact = $entity_data['contact'];
        $isCompany = $entity_data['is_company'] ?? false;
        $customFilename = $this->getFilename($entity_data);
        $formattedCurrentDate = $this->getCurrentDateFormatted();
        
        // Initialize all fields
        $personType = $isCompany ? 'Shareholder (Company)' : 'Shareholder (Individual)';
        $personFullName = '';
        $personFormerName = '';
        $personDOB = '';
        $personPassportNumber = '';
        $personPassportExpiry = '';
        $personResidentialAddress = '';
        $personNationality = '';
        $personEmail = '';
        $personPhone = '';
        $personIdentificationNumber = '';
        $personIsPEP = 'No';
        $personIsPEPDown = 'No';
        $personIsPEPFamily = 'No';
        $personFormerEntityName = '';
        $personTradingName = '';
        $personIncorporationDate = '';
        $personRegisteredAddress = '';
        $personPlaceOfBusinessAddress = '';
        $personPlaceOfRegistration = '';
        $personCountriesBusiness = '';
        
        // Additional PEP fields (only for contacts)
        $fullNamePEP = 'N/A';
        $naturePEP = 'N/A';
        $countryPeriodPEP = 'N/A';
        $fullNameImmediatePEP = 'N/A';
        $natureRelationshipPEP = 'N/A';
        $organizationPEP = 'N/A';
        $backgroundPEP = 'N/A';
        
        if ($isCompany) {
            // Company shareholder
            $personFullName = $contact['TITLE'] ?? '';
            $personIdentificationNumber = $contact['UF_CRM_1719502951287'] ?? '';
            $personFormerEntityName = $contact['UF_CRM_1755348259931'] ?? '';
            $personTradingName = $contact['UF_CRM_1755167314140'] ?? '';
            $personRegisteredAddress = $contact['UF_CRM_1743769150939'] ?? '';
            $personPlaceOfBusinessAddress = $contact['UF_CRM_1744091913'] ?? '';
            $personCountriesBusiness = $contact['UF_CRM_1744093946'] ?? '';
            
            // Format incorporation date
            $personIncorporationDate = $this->formatDateToLongFormat($contact['UF_CRM_1719502829465'] ?? '');
            
            // Extract email and phone
            $personEmail = $this->extractEmail($contact);
            $personPhone = $this->extractPhone($contact);
            
            // Use server-side enumeration for place of registration
            $personPlaceOfRegistration = $entity_data['place_of_registration'] ?? '';
        } else {
            // Individual shareholder
            $personFullName = $contact['LAST_NAME'] ?? '';
            $personIdentificationNumber = $contact['UF_CRM_1744268721'] ?? '';
            $personFormerName = $contact['UF_CRM_1746376394926'] ?? '';
            $personPassportNumber = $contact['UF_CRM_1744268721'] ?? '';
            $personResidentialAddress = $contact['UF_CRM_1744268842'] ?? '';
            $personNationality = $contact['UF_CRM_1744266422'] ?? '';
            
            // Format dates
            $personDOB = $this->formatDateToLongFormat($contact['BIRTHDATE'] ?? '');
            $personPassportExpiry = $this->formatDateToLongFormat($contact['UF_CRM_1744268788'] ?? '');
            
            // Extract email and phone
            $personEmail = $this->extractEmail($contact);
            $personPhone = $this->extractPhone($contact);
            
            // Use server-side enumeration for PEP fields
            if (isset($entity_data['pep_values'])) {
                $personIsPEP = $entity_data['pep_values']['is_pep'];
                $personIsPEPDown = $entity_data['pep_values']['is_pep_down'];
                $personIsPEPFamily = $entity_data['pep_values']['is_pep_family'];
            }
            
            // Use additional PEP fields for individual shareholders
            if (isset($entity_data['additional_pep_fields'])) {
                $fullNamePEP = $entity_data['additional_pep_fields']['full_name_pep'];
                $naturePEP = $entity_data['additional_pep_fields']['nature_pep'];
                $countryPeriodPEP = $entity_data['additional_pep_fields']['country_period_pep'];
                $fullNameImmediatePEP = $entity_data['additional_pep_fields']['full_name_immediate_pep'];
                $natureRelationshipPEP = $entity_data['additional_pep_fields']['nature_relationship_pep'];
                $organizationPEP = $entity_data['additional_pep_fields']['organization_pep'];
                $backgroundPEP = $entity_data['additional_pep_fields']['background_pep'];
            }
        }
        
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
                // Company Information (same for all)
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
                
                // Individual Shareholder Information
                'PersonType' => $personType,
                'PersonFullName' => $personFullName,
                'PersonFormerName' => $personFormerName,
                'PersonDOB' => $personDOB,
                'PersonPassportNumber' => $personPassportNumber,
                'PersonPassportExpiry' => $personPassportExpiry,
                'PersonResidentialAddress' => $personResidentialAddress,
                'PersonNationality' => $personNationality,
                'PersonEmail' => $personEmail,
                'PersonPhone' => $personPhone,
                'PersonIdentificationNumber' => $personIdentificationNumber,
                'PersonNumberOfShares' => $entity_data['shares'] ?? '',
                'PersonSharePercentage' => $entity_data['percentage'] ?? '',
                'PersonShareCurrency' => $entity_data['currency'] ?? '',
                'PersonIsPEP' => $personIsPEP,
                'PersonIsPEPDown' => $personIsPEPDown,
                'PersonIsPEPFamily' => $personIsPEPFamily,
                
                // Additional PEP fields (for contacts only)
                'FullNamePEP' => $fullNamePEP,
                'NaturePEP' => $naturePEP,
                'CountryPeriodPEP' => $countryPeriodPEP,
                'FullNameImmediatePEP' => $fullNameImmediatePEP,
                'NatureRelationshipPEP' => $natureRelationshipPEP,
                'OrganizationPEP' => $organizationPEP,
                'BackgroundPEP' => $backgroundPEP,
                
                // Company-specific fields for company shareholders
                'PersonFormerEntityName' => $personFormerEntityName,
                'PersonTradingName' => $personTradingName,
                'PersonIncorporationDate' => $personIncorporationDate,
                'PersonRegisteredAddress' => $personRegisteredAddress,
                'PersonPlaceOfBusinessAddress' => $personPlaceOfBusinessAddress,
                'PersonPlaceOfRegistration' => $personPlaceOfRegistration,
                'PersonCountriesBusiness' => $personCountriesBusiness
            ]
        ];
    }
}
