function handleDelete(options) {
  const { itemId, itemType, deleteUrl, redirectUrl, customErrorMessage } =
    options;

  Swal.fire({
    title: `Delete ${itemType}?`,
    html: `<div class="delete-confirmation">
            <p>You are about to delete this ${itemType.toLowerCase()}.</p>
            <p class="warning">This action cannot be undone!</p>
           </div>`,
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#d33",
    cancelButtonColor: "#3085d6",
    confirmButtonText: "Yes, delete it!",
    cancelButtonText: "No, cancel!",
    padding: "2em",
  }).then((result) => {
    if (result.isConfirmed) {
      // Show loading state
      Swal.fire({
        title: "Processing Delete...",
        html: '<div class="loading-message">Please wait while we process your request<br><small>This may take a few moments</small></div>',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: () => {
          Swal.showLoading();
          const popup = Swal.getPopup();
          popup.style.padding = "2em";
        },
      });

      fetch(deleteUrl, {
        method: "DELETE",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
      })
        .then((response) => response.json())
        .then((data) => {
          if (data.success) {
            Swal.fire({
              title: "Deleted!",
              text: data.message || `${itemType} has been deleted.`,
              icon: "success",
              timer: 8000,
              timerProgressBar: true,
              showConfirmButton: true,
              allowOutsideClick: false,
            }).then(() => {
              window.location.href = redirectUrl;
            });
          } else {
            throw new Error(data.message || customErrorMessage);
          }
        })
        .catch((error) => {
          console.error("Error:", error);
          Swal.fire({
            title: "Error!",
            text: customErrorMessage,
            icon: "error",
            showConfirmButton: true,
            timer: 8000,
            timerProgressBar: true,
          });
        });
    }
  });
}
