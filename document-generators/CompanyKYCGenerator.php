<?php

require_once 'BaseDocumentGenerator.php';

class CompanyKYCGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 74;
    }
    
    public function getFilename($entity_data) {
        $companyName = $this->company_data['name'] ?? 'Company';
        $sanitizedCompanyName = $this->sanitizeFilename($companyName);
        return $sanitizedCompanyName ? "KYC Form - {$sanitizedCompanyName}" : 'KYC Form';
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        $customFilename = $this->getFilename($entity_data);
        $formattedCurrentDate = $this->getCurrentDateFormatted();
        
        // Get merged directors and shareholders table data
        $directorsShareholdersTable = $additional_data['directors_shareholders_table'] ?? [];
        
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
                ],
                'DirectorsShareholdersTable' => [
                    'PROVIDER' => 'Bitrix\\DocumentGenerator\\DataProvider\\ArrayDataProvider',
                    'OPTIONS' => [
                        'ITEM_NAME' => 'Item',
                        'ITEM_PROVIDER' => 'Bitrix\\DocumentGenerator\\DataProvider\\HashDataProvider'
                    ]
                ],
            ],
            'values' => [
                // Company Information
                'CompanyName' => $this->company_data['name'] ?? '',
                'CompanyAddress' => $this->company_data['address'] ?? '',
                'CompanyNumber' => $this->company_data['number'] ?? '',
                'CurrentDate' => $formattedCurrentDate,
                
                // Company KYC fields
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
                
                // Directors and Shareholders merged table
                'DirectorsShareholdersTable' => $directorsShareholdersTable,
                
                // Field references for the table
                'DirectorsShareholdersTableType' => 'DirectorsShareholdersTable.Item.Type',
                'DirectorsShareholdersTableFullName' => 'DirectorsShareholdersTable.Item.FullName',
                'DirectorsShareholdersTableNumberOfShares' => 'DirectorsShareholdersTable.Item.NumberOfShares',
                'DirectorsShareholdersTableSharePercentage' => 'DirectorsShareholdersTable.Item.SharePercentage',
                'DirectorsShareholdersTableShareCurrency' => 'DirectorsShareholdersTable.Item.ShareCurrency',
                'DirectorsShareholdersTableIdentificationNumber' => 'DirectorsShareholdersTable.Item.IdentificationNumber',
                
                // Contact-specific field references
                'DirectorsShareholdersTableFormerName' => 'DirectorsShareholdersTable.Item.FormerName',
                'DirectorsShareholdersTableDOB' => 'DirectorsShareholdersTable.Item.DOB',
                'DirectorsShareholdersTablePassportNumber' => 'DirectorsShareholdersTable.Item.PassportNumber',
                'DirectorsShareholdersTablePassportExpiry' => 'DirectorsShareholdersTable.Item.PassportExpiry',
                'DirectorsShareholdersTableResidentialAddress' => 'DirectorsShareholdersTable.Item.ResidentialAddress',
                'DirectorsShareholdersTableNationality' => 'DirectorsShareholdersTable.Item.Nationality',
                'DirectorsShareholdersTableEmail' => 'DirectorsShareholdersTable.Item.Email',
                'DirectorsShareholdersTablePhone' => 'DirectorsShareholdersTable.Item.Phone',
                'DirectorsShareholdersTableIsPEP' => 'DirectorsShareholdersTable.Item.IsPEP',
                'DirectorsShareholdersTableIsPEPDown' => 'DirectorsShareholdersTable.Item.IsPEPDown',
                'DirectorsShareholdersTableIsPEPFamily' => 'DirectorsShareholdersTable.Item.IsPEPFamily',
                
                // Company-specific field references
                'DirectorsShareholdersTableFormerEntityName' => 'DirectorsShareholdersTable.Item.FormerEntityName',
                'DirectorsShareholdersTableTradingName' => 'DirectorsShareholdersTable.Item.TradingName',
                'DirectorsShareholdersTableIncorporationDate' => 'DirectorsShareholdersTable.Item.IncorporationDate',
                'DirectorsShareholdersTableRegisteredAddress' => 'DirectorsShareholdersTable.Item.RegisteredAddress',
                'DirectorsShareholdersTablePlaceOfBusinessAddress' => 'DirectorsShareholdersTable.Item.PlaceOfBusinessAddress',
                'DirectorsShareholdersTablePlaceOfRegistration' => 'DirectorsShareholdersTable.Item.PlaceOfRegistration',
                'DirectorsShareholdersTableCountriesBusiness' => 'DirectorsShareholdersTable.Item.CountriesBusiness'
            ]
        ];
    }
}
