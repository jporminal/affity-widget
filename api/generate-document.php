<?php
require_once '../crest.php';
require_once '../document-generators/DocumentGeneratorFactory.php';

header('Content-Type: application/json');

try {
    // Get POST data
    $generatorType = $_POST['generator_type'] ?? '';
    $entityData = json_decode($_POST['entity_data'] ?? '{}', true);
    $additionalData = json_decode($_POST['additional_data'] ?? '{}', true);
    $companyData = json_decode($_POST['company_data'] ?? '{}', true);
    $companyKycData = json_decode($_POST['company_kyc_data'] ?? '{}', true);
    $enumerationMap = json_decode($_POST['enumeration_map'] ?? '{}', true);
    
    if (empty($generatorType)) {
        throw new Exception('Generator type is required');
    }
    
    // Create the document generator
    $generator = DocumentGeneratorFactory::create($generatorType, $companyData, $companyKycData, $enumerationMap);
    
    // Generate document data
    $documentData = $generator->generateDocumentData($entityData, $additionalData);
    
    // Get filename
    $filename = $generator->getFilename($entityData);
    
    // Log the document data for debugging
    error_log('Document data being sent to Bitrix24: ' . json_encode($documentData, JSON_PRETTY_PRINT));
    
    // Call Bitrix24 API to generate the document using webhook
    // The REST API expects parameters to be passed as individual parameters, not as a nested object
    $result = CRest::call('documentgenerator.document.add', [
        'templateId' => $documentData['templateId'],
        'providerClassName' => $documentData['providerClassName'],
        'value' => $documentData['value'],
        'fields' => $documentData['fields'] ?? [],
        'values' => $documentData['values']
    ]);
    
    // Log the full response for debugging
    error_log('Bitrix24 API response: ' . json_encode($result, JSON_PRETTY_PRINT));
    
    if (isset($result['error'])) {
        $errorMsg = $result['error_description'] ?? $result['error'] ?? 'Unknown API error';
        throw new Exception('Bitrix24 API error: ' . $errorMsg);
    }
    
    if (!isset($result['result'])) {
        throw new Exception('Invalid response structure from Bitrix24 API: ' . json_encode($result));
    }
    
    // Handle different response structures
    if (isset($result['result']['document'])) {
        $document = $result['result']['document'];
    } elseif (isset($result['result']['downloadUrl']) || isset($result['result']['downloadUrlMachine'])) {
        $document = $result['result'];
    } else {
        throw new Exception('No document data in API response: ' . json_encode($result['result']));
    }
    
    $downloadUrl = $document['downloadUrlMachine'] ?? $document['downloadUrl'] ?? null;
    
    if (!$downloadUrl) {
        throw new Exception('No download URL received from Bitrix24 API. Document data: ' . json_encode($document));
    }
    
    // Return success response with download URL
    echo json_encode([
        'success' => true,
        'downloadUrl' => $downloadUrl,
        'filename' => $filename
    ]);
    
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
