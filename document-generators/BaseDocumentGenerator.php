<?php

abstract class BaseDocumentGenerator {
    protected $company_data;
    protected $company_kyc_data;
    protected $enumeration_map;
    
    public function __construct($company_data, $company_kyc_data, $enumeration_map) {
        $this->company_data = $company_data;
        $this->company_kyc_data = $company_kyc_data;
        $this->enumeration_map = $enumeration_map;
    }
    
    /**
     * Generate the document data for the specific template
     * @param array $entity_data - The specific entity data (director, shareholder, etc.)
     * @param array $additional_data - Any additional data needed
     * @return array - Document data ready for Bitrix24 API
     */
    abstract public function generateDocumentData($entity_data, $additional_data = []);
    
    /**
     * Get the template ID for this document type
     * @return int
     */
    abstract public function getTemplateId();
    
    /**
     * Get the filename for the generated document
     * @param array $entity_data
     * @return string
     */
    abstract public function getFilename($entity_data);
    
    /**
     * Format date to "25 SEPTEMBER 1976" format
     */
    protected function formatDateToLongFormat($date_string) {
        if (empty($date_string)) {
            return '';
        }
        
        $timestamp = strtotime($date_string);
        if ($timestamp === false) {
            return '';
        }
        
        $day = date('j', $timestamp);
        $month = date('F', $timestamp);
        $year = date('Y', $timestamp);
        
        return "{$day} {$month} {$year}";
    }
    
    /**
     * Get current date in "18 September 2025" format
     */
    protected function getCurrentDateFormatted() {
        $currentDate = new DateTime();
        $day = $currentDate->format('j');
        $month = $currentDate->format('F');
        $year = $currentDate->format('Y');
        return "{$day} {$month} {$year}";
    }
    
    /**
     * Extract first email from contact data
     */
    protected function extractEmail($contact) {
        if (isset($contact['EMAIL']) && is_array($contact['EMAIL']) && !empty($contact['EMAIL'])) {
            return $contact['EMAIL'][0]['VALUE'] ?? '';
        }
        return '';
    }
    
    /**
     * Extract first phone from contact data
     */
    protected function extractPhone($contact) {
        if (isset($contact['PHONE']) && is_array($contact['PHONE']) && !empty($contact['PHONE'])) {
            return $contact['PHONE'][0]['VALUE'] ?? '';
        }
        return '';
    }
    
    /**
     * Get PEP enumeration value with default "No" if not "Yes"
     */
    protected function getPEPEnumerationValue($field_value, $field_name) {
        if (empty($field_value) || !isset($this->enumeration_map[$field_name])) {
            return 'No';
        }
        
        if (isset($this->enumeration_map[$field_name][$field_value])) {
            return ($this->enumeration_map[$field_name][$field_value] === 'Yes') ? 'Yes' : 'No';
        }
        
        return 'No';
    }
    
    /**
     * Get single enumeration value
     */
    protected function getSingleEnumerationValue($field_value, $field_name) {
        if (empty($field_value) || !isset($this->enumeration_map[$field_name])) {
            return '';
        }
        
        if (isset($this->enumeration_map[$field_name][$field_value])) {
            return $this->enumeration_map[$field_name][$field_value];
        }
        
        return '';
    }
    
    /**
     * Sanitize filename by removing special characters
     */
    protected function sanitizeFilename($name) {
        return preg_replace('/[^a-zA-Z0-9\s-]/', '', $name);
    }
}
