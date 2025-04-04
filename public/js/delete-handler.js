function handleDelete({
  itemId,
  itemType,
  deleteUrl,
  redirectUrl,
  customErrorMessage,
}) {
  Swal.fire({
    title: `Delete ${itemType}?`,
    html: `<div class="delete-confirmation">
            <p>Are you sure you want to delete this ${itemType.toLowerCase()}?</p>
            <p class="warning">This action cannot be undone!</p>
           </div>`,
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#d33",
    cancelButtonColor: "#3085d6",
    confirmButtonText: "Yes, delete it!",
    cancelButtonText: "Cancel",
    allowOutsideClick: false,
    padding: "2em",
    showLoaderOnConfirm: true,
    preConfirm: async () => {
      try {
        const response = await fetch(deleteUrl, {
          method: "POST",
          headers: {
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
          },
        });

        const data = await response.json();
        if (!data.success) {
          throw new Error(
            data.message || customErrorMessage || "Failed to delete item"
          );
        }
        return data;
      } catch (error) {
        Swal.showValidationMessage(error.message);
        return false;
      }
    },
  }).then((result) => {
    if (result.isConfirmed && result.value) {
      Swal.fire({
        icon: "success",
        title: "Deleted!",
        text: `The ${itemType.toLowerCase()} has been deleted.`,
        timer: 3000,
        timerProgressBar: true,
        showConfirmButton: true,
        allowOutsideClick: false,
        padding: "2em",
      }).then(() => {
        // Set flag to suppress next alert and redirect
        sessionStorage.setItem("suppressNextAlert", "true");
        window.location.href = redirectUrl;
      });
    }
  });
}
