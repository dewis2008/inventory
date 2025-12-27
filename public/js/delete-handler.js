function handleDelete({
  itemId,
  itemType,
  deleteUrl,
  redirectUrl,
  customErrorMessage,
  isWooCommerceProduct = false,
}) {
  // For WooCommerce products, show enhanced delete dialog with two options
  if (isWooCommerceProduct) {
    handleWooCommerceDelete({
      itemId,
      itemType,
      deleteUrl,
      redirectUrl,
      customErrorMessage,
    });
    return;
  }

  // Regular delete flow for non-WooCommerce items
  Swal.fire({
    title: `Delete ${itemType}?`,
    text: `Are you sure you want to delete this ${itemType.toLowerCase()}? This action cannot be undone.`,
    icon: "warning",
    showCancelButton: true,
    confirmButtonText: "Yes, delete it!",
    cancelButtonText: "Cancel",
    reverseButtons: true,
    allowOutsideClick: false,
  }).then(async (result) => {
    if (result.isConfirmed) {
      try {
        // Use the universal processing notification system
        await processingNotification.processFormSubmission(
          null, // No form for single delete
          "delete",
          itemType.toLowerCase(),
          {
            itemName: itemType,
          },
          {
            url: deleteUrl,
            method: "POST",
          }
        );

        // Redirect after successful deletion
        processingNotification.redirectWithCacheBusting(redirectUrl);
      } catch (error) {
        console.error("Error deleting item:", error);
        // Error notification is already handled by processingNotification.processFormSubmission
        // Avoid showing a duplicate popup here.
      }
    }
  });
}

function handleWooCommerceDelete({
  itemId,
  itemType,
  deleteUrl,
  redirectUrl,
  customErrorMessage,
}) {
  Swal.fire({
    title: `Delete ${itemType} from WooCommerce?`,
    html: `
      <div style="text-align: left;">
        <p style="margin-bottom: 20px; color: #666; font-size: 15px;">Choose how you want to delete this product:</p>
        <div style="margin-bottom: 15px;">
          <label style="display: flex; align-items: flex-start; cursor: pointer; padding: 15px; border: 2px solid #e2e8f0; border-radius: 10px; background: #f8f9fa;">
            <input type="radio" name="delete_option" value="local" checked style="margin-right: 12px; margin-top: 4px;">
            <div>
              <strong style="display: block; color: #2d3748; margin-bottom: 5px; font-size: 15px;">Delete from App Only</strong>
              <small style="color: #718096; font-size: 13px;">Product will remain in your WooCommerce store</small>
            </div>
          </label>
        </div>
        <div>
          <label style="display: flex; align-items: flex-start; cursor: pointer; padding: 15px; border: 2px solid #f0ad4e; border-radius: 10px; background: #fff3cd;">
            <input type="radio" name="delete_option" value="both" style="margin-right: 12px; margin-top: 4px;">
            <div>
              <strong style="display: block; color: #856404; margin-bottom: 5px; font-size: 15px;">Delete from App AND WooCommerce Store</strong>
              <small style="color: #856404; font-size: 13px;">⚠️ Product will be permanently removed from both locations</small>
            </div>
          </label>
        </div>
      </div>
    `,
    icon: "warning",
    showCancelButton: true,
    confirmButtonText: "Next",
    cancelButtonText: "Cancel",
    reverseButtons: true,
    allowOutsideClick: false,
    customClass: {
      popup: 'swal2-wide'
    },
    preConfirm: () => {
      const selectedOption = document.querySelector('input[name="delete_option"]:checked');
      if (!selectedOption) {
        Swal.showValidationMessage('Please select a deletion option');
        return false;
      }
      return selectedOption.value;
    }
  }).then(async (result) => {
    if (result.isConfirmed) {
      const deleteOption = result.value;
      const deleteFromWoo = deleteOption === 'both';

      // Only require "DELETE" confirmation if deleting from both locations
      if (deleteFromWoo) {
        // Second confirmation with type "DELETE" for permanent deletion
        Swal.fire({
          title: 'Confirm Permanent Deletion',
          html: `
            <div style="text-align: left; margin: 20px 0;">
              <p style="margin-bottom: 15px; color: #666;">
                <strong style="color: #dc3545;">⚠️ WARNING:</strong> This will permanently delete the product from both your app and WooCommerce store!
              </p>
              <p style="margin-bottom: 10px; color: #666;">Type <strong>DELETE</strong> to confirm:</p>
              <input type="text" id="delete-confirmation" class="swal2-input" placeholder="Type DELETE" style="margin: 0; text-transform: uppercase;">
            </div>
          `,
          icon: 'error',
          showCancelButton: true,
          confirmButtonText: 'Delete',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          allowOutsideClick: false,
          confirmButtonColor: '#dc3545',
          preConfirm: () => {
            const confirmationInput = document.getElementById('delete-confirmation');
            if (confirmationInput.value.toUpperCase() !== 'DELETE') {
              Swal.showValidationMessage('You must type DELETE to confirm');
              return false;
            }
            return true;
          },
          didOpen: () => {
            // Focus on input field
            const input = document.getElementById('delete-confirmation');
            input.focus();
          }
        }).then(async (confirmResult) => {
          if (confirmResult.isConfirmed) {
            try {
              // Prepare form data with delete option
              const formData = new FormData();
              formData.append('delete_from_woocommerce', '1');

              // Use the universal processing notification system
              await processingNotification.processFormSubmission(
                null, // No form for single delete
                "delete",
                itemType.toLowerCase(),
                {
                  itemName: itemType,
                },
                {
                  url: deleteUrl,
                  method: "POST",
                  body: formData,
                }
              );

              // Redirect after successful deletion
              processingNotification.redirectWithCacheBusting(redirectUrl);
            } catch (error) {
              console.error("Error deleting item:", error);
              // Error notification is already handled by processingNotification.processFormSubmission
            }
          }
        });
      } else {
        // For local-only deletion, proceed directly without typing confirmation
        try {
          // Prepare form data with delete option
          const formData = new FormData();
          formData.append('delete_from_woocommerce', '0');

          // Use the universal processing notification system
          await processingNotification.processFormSubmission(
            null, // No form for single delete
            "delete",
            itemType.toLowerCase(),
            {
              itemName: itemType,
            },
            {
              url: deleteUrl,
              method: "POST",
              body: formData,
            }
          );

          // Redirect after successful deletion
          processingNotification.redirectWithCacheBusting(redirectUrl);
        } catch (error) {
          console.error("Error deleting item:", error);
          // Error notification is already handled by processingNotification.processFormSubmission
        }
      }
    }
  });
}
