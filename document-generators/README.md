# Document Generator Architecture

This directory contains a modular document generation system that separates the logic for different document types into individual classes.

## Architecture Overview

### Base Classes
- **BaseDocumentGenerator.php** - Abstract base class that defines the interface and common functionality
- **DocumentGeneratorFactory.php** - Factory class to create document generator instances

### Document Generators
- **DirectorForm45Generator.php** - Generates Form 45 documents for directors
- **DirectorKYCGenerator.php** - Generates KYC documents for individual directors
- **ShareholderApplicationGenerator.php** - Generates Application of Shares documents
- **ShareholderKYCGenerator.php** - Generates KYC documents for shareholders (individual or company)
- **CompanyKYCGenerator.php** - Generates company-wide KYC documents with directors/shareholders table

## How to Add a New Document Generator

1. **Create a new generator class** that extends `BaseDocumentGenerator`:
```php
<?php
require_once 'BaseDocumentGenerator.php';

class MyNewDocumentGenerator extends BaseDocumentGenerator {
    
    public function getTemplateId() {
        return 75; // Your template ID
    }
    
    public function getFilename($entity_data) {
        // Return the filename for the document
        return "My Document - " . $entity_data['name'];
    }
    
    public function generateDocumentData($entity_data, $additional_data = []) {
        // Return the document data array for Bitrix24 API
        return [
            'templateId' => $this->getTemplateId(),
            'providerClassName' => 'Bitrix\\DocumentGenerator\\DataProvider\\Rest',
            'value' => 'rest_2',
            'values' => [
                // Your template fields here
            ]
        ];
    }
}
```

2. **Register the generator** in `DocumentGeneratorFactory.php`:
```php
private static $generators = [
    // ... existing generators
    'my_new_document' => 'MyNewDocumentGenerator'
];
```

3. **Use it in your JavaScript**:
```javascript
DocumentGenerator.generateDocument(
    'my_new_document',
    entityData,
    additionalData,
    companyData,
    companyKycData,
    enumerationMap,
    function(filename) {
        // Success callback
    },
    function(error) {
        // Error callback
    }
);
```

## Benefits of This Architecture

1. **Separation of Concerns** - Each document type has its own class
2. **Easy to Maintain** - Changes to one document type don't affect others
3. **Reusable** - Common functionality is in the base class
4. **Extensible** - Easy to add new document types
5. **Testable** - Each generator can be tested independently
6. **Clean Code** - Main placement.php file is much cleaner

## File Structure

```
document-generators/
├── BaseDocumentGenerator.php          # Abstract base class
├── DocumentGeneratorFactory.php       # Factory for creating generators
├── DirectorForm45Generator.php        # Director Form 45 documents
├── DirectorKYCGenerator.php           # Director KYC documents
├── ShareholderApplicationGenerator.php # Shareholder application documents
├── ShareholderKYCGenerator.php        # Shareholder KYC documents
├── CompanyKYCGenerator.php            # Company KYC documents
└── README.md                          # This file

js/
└── document-generator.js              # JavaScript helper class

api/
└── generate-document.php              # API endpoint for document generation
```

## Usage Example

Instead of having all document generation logic in one large file, you now have:

1. **Clean separation** - Each document type in its own file
2. **Consistent interface** - All generators implement the same methods
3. **Easy debugging** - Issues are isolated to specific generators
4. **Simple testing** - Each generator can be tested independently
5. **Future-proof** - Adding new document types is straightforward
