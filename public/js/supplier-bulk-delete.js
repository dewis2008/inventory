document.addEventListener("DOMContentLoaded", function () {
  const selectAll = document.getElementById("select-all");
  const supplierCheckboxes =
    document.getElementsByClassName("supplier-checkbox");
  const bulkDeleteBtn = document.getElementById("bulk-delete");

  // Toggle all checkboxes
  selectAll.addEventListener("change", function () {
    Array.from(supplierCheckboxes).forEach((checkbox) => {
      checkbox.checked = this.checked;
    });
    updateBulkDeleteButton();
  });

  // Handle individual checkbox changes
  Array.from(supplierCheckboxes).forEach((checkbox) => {
    checkbox.addEventListener("change", function () {
      updateBulkDeleteButton();
      // Update select-all checkbox
      selectAll.checked = Array.from(supplierCheckboxes).every(
        (cb) => cb.checked
      );
    });
  });

  // Show/hide bulk delete button
  function updateBulkDeleteButton() {
    const checkedBoxes = Array.from(supplierCheckboxes).filter(
      (cb) => cb.checked
    ).length;
    bulkDeleteBtn.style.display = checkedBoxes > 0 ? "block" : "none";
  }

  // Handle bulk delete
  bulkDeleteBtn.addEventListener("click", function () {
    const selectedIds = Array.from(supplierCheckboxes)
      .filter((cb) => cb.checked)
      .map((cb) => cb.value);

    if (selectedIds.length === 0) return;

    Swal.fire({
      title: "Are you sure?",
      text: `You are about to delete ${selectedIds.length} suppliers. This cannot be undone!`,
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
      confirmButtonText: "Yes, delete them!",
    }).then((result) => {
      if (result.isConfirmed) {
        fetch("/inventory/public/suppliers/bulk-delete", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({ ids: selectedIds }),
        })
          .then((response) => response.json())
          .then((data) => {
            if (data.success) {
              Swal.fire(
                "Deleted!",
                "Selected suppliers have been deleted.",
                "success"
              ).then(() => {
                window.location.reload();
              });
            } else {
              Swal.fire(
                "Error!",
                data.message || "Failed to delete suppliers",
                "error"
              );
            }
          });
      }
    });
  });
});
