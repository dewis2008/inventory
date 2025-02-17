document.addEventListener("DOMContentLoaded", function () {
  const tableView = document.querySelector(".suppliers-table-wrapper");
  const gridView = document.querySelector(".suppliers-grid");
  const toggleSelectionBtn = document.getElementById("toggle-selection");
  const selectionToolbar = document.querySelector(".selection-toolbar");
  const selectionCount = document.querySelector(".selection-count");
  const cancelSelectionBtn = document.getElementById("cancel-selection");
  const deleteSelectedBtn = document.getElementById("delete-selected");
  const toolbarSelectAll = document.getElementById("toolbar-select-all");

  let isSelectionMode = false;
  let currentView = localStorage.getItem("suppliersPreferredView") || "table";

  function toggleSelectionMode(animate = true) {
    isSelectionMode = !isSelectionMode;

    // Toggle selection mode for both views
    tableView?.classList.toggle("selection-mode");
    gridView?.classList.toggle("selection-mode");

    // Show/hide toolbar with animation
    if (selectionToolbar) {
      if (isSelectionMode) {
        selectionToolbar.style.display = "flex";
        requestAnimationFrame(() => selectionToolbar.classList.add("active"));
      } else {
        selectionToolbar.classList.remove("active");
        setTimeout(() => {
          if (!isSelectionMode) selectionToolbar.style.display = "none";
        }, 300);
      }
    }

    // Toggle selection button
    if (toggleSelectionBtn && animate) {
      toggleSelectionBtn.style.opacity = "0";
      setTimeout(() => {
        toggleSelectionBtn.style.display = isSelectionMode ? "none" : "inline";
        requestAnimationFrame(() => {
          toggleSelectionBtn.style.opacity = "1";
        });
      }, 300);
    }

    // Reset selections when exiting
    if (!isSelectionMode) {
      resetSelections();
    }

    updateSelectionCount();
  }

  function updateSelectionCount() {
    const selectedCount = document.querySelectorAll(".selected").length;
    selectionCount.textContent = `${selectedCount} items selected`;

    if (selectedCount > 0) {
      deleteSelectedBtn.style.display = "inline";
      deleteSelectedBtn.style.animation = "scaleIn 0.3s ease forwards";
    } else {
      deleteSelectedBtn.style.animation = "scaleOut 0.3s ease forwards";
      setTimeout(() => {
        if (!document.querySelector(".selected")) {
          deleteSelectedBtn.style.display = "none";
        }
      }, 300);
    }
  }

  // Handle toggle selection mode
  toggleSelectionBtn?.addEventListener("click", () => toggleSelectionMode(true));

  // Individual selection handler
  document.addEventListener("click", (e) => {
    if (!isSelectionMode) return;

    const tableRow = e.target.closest("tr");
    const gridCard = e.target.closest(".supplier-card");
    const link = e.target.closest("a");

    if (link || e.target.tagName === "BUTTON") return;

    if (currentView === "table" && tableRow) {
      tableRow.classList.toggle("selected");
      updateSelectionCount();
    } else if (currentView === "grid" && gridCard) {
      gridCard.classList.toggle("selected");
      updateSelectionCount();
    }
  });

  // Handle cancel selection
  cancelSelectionBtn?.addEventListener("click", () => {
    toggleSelectionMode(true);
  });

  // Handle bulk delete
  deleteSelectedBtn?.addEventListener("click", () => {
    const selectedIds = Array.from(document.querySelectorAll(".selected"))
      .map(el => el.dataset.supplierId)
      .filter(Boolean);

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
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ ids: selectedIds }),
        })
          .then((response) => response.json())
          .then((data) => {
            if (data.success) {
              Swal.fire(
                "Deleted!",
                "Selected suppliers have been deleted.",
                "success"
              ).then(() => window.location.reload());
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
