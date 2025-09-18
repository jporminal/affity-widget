<?php

require_once 'BaseDocumentGenerator.php';
require_once 'DirectorForm45Generator.php';
require_once 'DirectorKYCGenerator.php';
require_once 'ShareholderApplicationGenerator.php';
require_once 'ShareholderKYCGenerator.php';
require_once 'CompanyKYCGenerator.php';
require_once 'ShareholderTemplateGenerator.php';
require_once 'NomineeAgreementGenerator.php';
require_once 'RegistrableControllerGenerator.php';
require_once 'FirstDRIWGenerator.php';
require_once 'RegisterOfNomineeDirectorGenerator.php';
require_once 'DRIWGenerator.php';

class DocumentGeneratorFactory {
    
    private static $generators = [
        'director_form45' => 'DirectorForm45Generator',
        'director_kyc' => 'DirectorKYCGenerator',
        'shareholder_application' => 'ShareholderApplicationGenerator',
        'shareholder_kyc' => 'ShareholderKYCGenerator',
        'shareholder_template' => 'ShareholderTemplateGenerator',
        'company_kyc' => 'CompanyKYCGenerator',
        'nominee_agreement' => 'NomineeAgreementGenerator',
        'registrable_controller' => 'RegistrableControllerGenerator',
        'first_driw' => 'FirstDRIWGenerator',
        'register_nominee_director' => 'RegisterOfNomineeDirectorGenerator',
        'driw' => 'DRIWGenerator'
    ];
    
    /**
     * Create a document generator instance
     * @param string $type - The type of document generator
     * @param array $company_data - Company data
     * @param array $company_kyc_data - Company KYC data
     * @param array $enumeration_map - Enumeration mapping
     * @return BaseDocumentGenerator
     * @throws Exception
     */
    public static function create($type, $company_data, $company_kyc_data, $enumeration_map) {
        if (!isset(self::$generators[$type])) {
            throw new Exception("Unknown document generator type: {$type}");
        }
        
        $generatorClass = self::$generators[$type];
        
        if (!class_exists($generatorClass)) {
            throw new Exception("Document generator class not found: {$generatorClass}");
        }
        
        return new $generatorClass($company_data, $company_kyc_data, $enumeration_map);
    }
    
    /**
     * Get all available generator types
     * @return array
     */
    public static function getAvailableTypes() {
        return array_keys(self::$generators);
    }
    
    /**
     * Register a new document generator
     * @param string $type - The type identifier
     * @param string $class - The class name
     */
    public static function register($type, $class) {
        self::$generators[$type] = $class;
    }
}
