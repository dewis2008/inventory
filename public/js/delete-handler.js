function handleDelete(options) {
  const { itemId, itemType, deleteUrl, redirectUrl, customErrorMessage } =
    options;

  Swal.fire({
    title: "Are you sure?",
    text: "You won't be able to revert this!",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#d33",
    cancelButtonColor: "#3085d6",
    confirmButtonText: "Yes, delete it!",
    cancelButtonText: "No, cancel!",
  }).then((result) => {
    if (result.isConfirmed) {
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
            Swal.fire(
              "Deleted!",
              data.message || `${itemType} has been deleted.`,
              "success"
            ).then(() => {
              window.location.href = redirectUrl;
            });
          } else {
            Swal.fire("Error!", data.message || customErrorMessage, "error");
          }
        })
        .catch((error) => {
          console.error("Error:", error);
          Swal.fire("Error!", customErrorMessage, "error");
        });
    }
  });
}
