<?php

require_once 'BaseDocumentGenerator.php';

class FirstDRIWGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 86;
    }
    
    public function getFilename($entity_data) {
        $companyName = $this->company_data['name'] ?? 'Company';
        $sanitizedCompanyName = $this->sanitizeFilename($companyName);
        return "First DRIW - {$sanitizedCompanyName}";
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        // Extract directors, shareholders, and secretaries data from additional_data
        $directors_data = $additional_data['directors_data'] ?? [];
        $shareholders_data = $additional_data['shareholders_data'] ?? [];
        $secretaries_data = $additional_data['secretaries_data'] ?? [];
        
        // Build shareholders table
        $shareholders_table = [];
        foreach ($shareholders_data as $shareholder) {
            $shareholderName = '';
            if ($shareholder['is_company']) {
                $shareholderName = $shareholder['contact']['TITLE'] ?? '';
            } else {
                $shareholderName = $shareholder['contact']['LAST_NAME'] ?? '';
            }
            
            $shareholders_table[] = [
                'ShareholderName' => $shareholderName,
                'NoShares' => $shareholder['shares'] ?? '',
                'ShareCurrency' => $shareholder['currency'] ?? '',
                'ShareAmount' => $shareholder['percentage'] ?? ''
            ];
        }
        
        // Build directors table
        $directors_table = [];
        foreach ($directors_data as $director) {
            $directorName = $director['contact']['LAST_NAME'] ?? '';
            
            $directors_table[] = [
                'DirectorName' => $directorName
            ];
        }
        
        // Build CompanyDirectorsField (concatenated string)
        $directors_string_parts = [];
        foreach ($directors_data as $director) {
            $directorName = $director['contact']['LAST_NAME'] ?? '';
            $passportNo = $director['contact']['UF_CRM_1744268721'] ?? '';
            
            if (!empty($directorName)) {
                $directors_string_parts[] = $directorName . (!empty($passportNo) ? " (Passport No: {$passportNo})" : '');
            }
        }
        $company_directors_field = implode(', ', $directors_string_parts);
        
        // Build CompanySecretary field (concatenated string)
        $secretary_string_parts = [];
        foreach ($secretaries_data as $secretary) {
            $secretaryName = $secretary['contact']['LAST_NAME'] ?? '';
            $passportNo = $secretary['contact']['UF_CRM_1744268721'] ?? '';
            
            if (!empty($secretaryName)) {
                $secretary_string_parts[] = $secretaryName . (!empty($passportNo) ? " (Passport No: {$passportNo})" : '');
            }
        }
        $company_secretary = implode(', ', $secretary_string_parts);
        
        // Get current date formatted
        $formattedCurrentDate = $this->getCurrentDateFormatted();
        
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
                ],
                'Directors' => [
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
                'IncorporationDate' => $this->company_kyc_data['DateOfIncorporation'] ?? '',
                'OfficeAddress' => $this->company_kyc_data['RegisteredOfficeAddress'] ?? '',
                'FinancialYearEndDate' => $this->formatDateToLongFormat($entity_data['financial_year_end_date'] ?? ''),
                
                // Tables
                'Shareholders' => $shareholders_table,
                'Directors' => $directors_table,
                
                // Field references for shareholders table
                'ShareholderName' => 'Shareholders.Item.ShareholderName',
                'NoShares' => 'Shareholders.Item.NoShares',
                'ShareCurrency' => 'Shareholders.Item.ShareCurrency',
                'ShareAmount' => 'Shareholders.Item.ShareAmount',
                'ShareholderIndex' => 'Shareholders.INDEX',
                
                // Field references for directors table
                'DirectorName' => 'Directors.Item.DirectorName',
                
                // String fields
                'CompanyDirectors' => $company_directors_field,
                'CompanySecretary' => $company_secretary,
                'CurrentDate' => $formattedCurrentDate
            ]
        ];
    }
} 