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
  }).then(async (result) => {
    if (result.isConfirmed) {
      // Show processing notification
      Swal.fire({
        title: "Processing...",
        text: `Please wait while we delete the ${itemType.toLowerCase()}`,
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        willOpen: () => {
          Swal.showLoading();
        },
      });

      try {
        // Add minimum delay to ensure processing notification is visible
        const minDelay = new Promise((resolve) => setTimeout(resolve, 1000));

        const [response] = await Promise.all([
          fetch(deleteUrl, {
            method: "POST",
            headers: {
              Accept: "application/json",
              "X-Requested-With": "XMLHttpRequest",
              "Cache-Control": "no-cache, no-store, must-revalidate", // Aggressive cache prevention
              Pragma: "no-cache",
              Expires: "0",
            },
          }),
          minDelay,
        ]);

        const data = await response.json();
        if (!data.success) {
          throw new Error(
            data.message || customErrorMessage || "Failed to delete item"
          );
        }

        // Show success message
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
          // Set flag to suppress next alert
          sessionStorage.setItem("suppressNextAlert", "true");

          // Clear any cached data
          if (window.caches) {
            window.caches.keys().then((names) => {
              names.forEach((name) => {
                window.caches.delete(name);
              });
            });
          }

          // Clear browser cache for this domain
          if ("serviceWorker" in navigator) {
            navigator.serviceWorker.getRegistrations().then((registrations) => {
              registrations.forEach((registration) => {
                registration.unregister();
              });
            });
          }

          // Add a longer delay to ensure database changes are committed
          setTimeout(() => {
            // Force a hard refresh with cache busting
            const timestamp = Date.now();
            const separator = redirectUrl.includes("?") ? "&" : "?";
            const cacheBustUrl = `${redirectUrl}${separator}refresh=${timestamp}&v=${Math.random()}`;

            // Use location.replace to prevent back button issues and force refresh
            window.location.replace(cacheBustUrl);
          }, 500); // Increased delay
        });
      } catch (error) {
        // Show error message
        Swal.fire({
          icon: "error",
          title: "Error",
          text:
            error.message ||
            "An error occurred while deleting. Please try again.",
          showConfirmButton: true,
        });
      }
    }
  });
}
