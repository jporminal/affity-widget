/**
 * Document Generator Helper
 * Handles document generation calls to Bitrix24 API
 */
class DocumentGenerator {
    
    /**
     * Generate a document using the specified generator type
     * @param {string} generatorType - The type of document generator
     * @param {Object} entityData - The entity data (director, shareholder, etc.)
     * @param {Object} additionalData - Any additional data needed
     * @param {Object} companyData - Company data
     * @param {Object} companyKycData - Company KYC data
     * @param {Object} enumerationMap - Enumeration mapping
     * @param {Function} onSuccess - Success callback
     * @param {Function} onError - Error callback
     */
    static generateDocument(generatorType, entityData, additionalData, companyData, companyKycData, enumerationMap, onSuccess, onError) {
        // Make AJAX call to generate document data
        $.ajax({
            url: 'api/generate-document.php',
            method: 'POST',
            data: {
                generator_type: generatorType,
                entity_data: JSON.stringify(entityData),
                additional_data: JSON.stringify(additionalData),
                company_data: JSON.stringify(companyData),
                company_kyc_data: JSON.stringify(companyKycData),
                enumeration_map: JSON.stringify(enumerationMap)
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Backend has already called Bitrix24 API and returned the download URL
                    const downloadUrl = response.downloadUrl;
                    
                    // Create a temporary link and trigger download
                    const link = document.createElement('a');
                    link.href = downloadUrl;
                    link.download = response.filename + '.pdf';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    
                    onSuccess(response.filename);
                } else {
                    onError(response.error || 'Failed to generate document');
                }
            },
            error: function(xhr, status, error) {
                onError('AJAX error: ' + error);
            }
        });
    }
    
    /**
     * Show loading state on button
     * @param {jQuery} btn - The button element
     */
    static showLoading(btn) {
        btn.prop('disabled', true);
        btn.find('.btn-text').hide();
        btn.find('.btn-loading').show();
    }
    
    /**
     * Hide loading state on button
     * @param {jQuery} btn - The button element
     */
    static hideLoading(btn) {
        btn.prop('disabled', false);
        btn.find('.btn-text').show();
        btn.find('.btn-loading').hide();
    }
    
    /**
     * Show alert message
     * @param {string} message - The message to show
     * @param {string} type - The alert type (success, danger, etc.)
     */
    static showAlert(message, type) {
        const alertHtml = '<div class="alert alert-' + type + ' alert-dismissible" role="alert">' +
            '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
            '<span aria-hidden="true">&times;</span>' +
            '</button>' +
            message +
            '</div>';
        
        $('.container').prepend(alertHtml);
        
        // Auto-hide after 5 seconds and completely remove from DOM
        setTimeout(function() {
            $('.alert').first().fadeOut(400, function() {
                $(this).remove();
            });
        }, 5000);
    }
}
