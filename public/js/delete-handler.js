function handleDelete({
  itemId,
  itemType,
  deleteUrl,
  redirectUrl,
  customErrorMessage,
}) {
  Swal.fire({
    title: `🗑️ Delete ${itemType}?`,
    text: `Are you sure you want to delete this ${itemType.toLowerCase()}? This action cannot be undone.`,
    icon: "warning",
    showCancelButton: true,
    confirmButtonText: "Yes, delete it!",
    cancelButtonText: "Cancel",
    confirmButtonColor: "#dc3545",
    cancelButtonColor: "#6c757d",
    reverseButtons: true,
    allowOutsideClick: false,
    padding: "2em",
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

        let errorMessage =
          customErrorMessage ||
          `Failed to delete ${itemType.toLowerCase()}. Please try again.`;

        if (error.message && error.message.includes("JSON")) {
          errorMessage = `${itemType} was deleted successfully, but there was a display issue. Please refresh the page.`;
        }

        Swal.fire({
          icon: "error",
          title: "Delete Failed",
          text: errorMessage,
          confirmButtonText: "OK",
        });
      }
    }
  });
}
