document.addEventListener("DOMContentLoaded", function () {
  const tableView = document.querySelector(".categories-table-wrapper");
  const gridView = document.querySelector(".categories-grid");
  const toggleSelectionBtn = document.getElementById("toggle-selection");
  const selectionToolbar = document.querySelector(".selection-toolbar");
  const selectionCount = document.querySelector(".selection-count");
  const cancelSelectionBtn = document.getElementById("cancel-selection");
  const deleteSelectedBtn = document.getElementById("delete-selected");
  const toolbarSelectAll = document.getElementById("toolbar-select-all");

  let isSelectionMode = false;
  let currentView = localStorage.getItem("categoriesPreferredView") || "table";

  // Copy functions from product-selection.js, replacing 'product' with 'category'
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

    // Toggle selection button with smooth animation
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

  function resetSelections() {
    document
      .querySelectorAll("tr.selected, .category-card.selected")
      .forEach((el) => {
        el.classList.remove("selected");
      });

    if (toolbarSelectAll) {
      toolbarSelectAll.innerHTML =
        '<i class="fas fa-check-double"></i> Select All';
    }
  }

  function toggleAllSelections(shouldSelect) {
    const elements =
      currentView === "table"
        ? document.querySelectorAll(".categories-table tbody tr")
        : document.querySelectorAll(".category-card");

    // Update UI first for immediate feedback
    toolbarSelectAll.innerHTML = shouldSelect
      ? '<i class="fas fa-times-circle"></i> Deselect All'
      : '<i class="fas fa-check-double"></i> Select All';

    let completedAnimations = 0;

    elements.forEach((element, index) => {
      setTimeout(() => {
        element.classList.toggle("selected", shouldSelect);
        element.style.animation = shouldSelect
          ? currentView === "table"
            ? "selectFade"
            : "cardSelectPop"
          : currentView === "table"
          ? "deselectFade"
          : "cardDeselectFade";
        element.style.animation += " 0.3s ease forwards";

        setTimeout(() => {
          element.style.animation = "";
          completedAnimations++;
          if (completedAnimations === elements.length) {
            updateSelectionCount();
          }
        }, 300);
      }, index * 30);
    });

    // Update selection count immediately for better UX
    selectionCount.textContent = `${
      shouldSelect ? elements.length : 0
    } items selected`;

    // Show/hide delete button
    if (shouldSelect) {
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

  // Add updateSelectionCount function
  function updateSelectionCount() {
    const elements =
      currentView === "table"
        ? document.querySelectorAll(".categories-table tbody tr")
        : document.querySelectorAll(".category-card");

    const selectedCount =
      currentView === "table"
        ? document.querySelectorAll("tr.selected").length
        : document.querySelectorAll(".category-card.selected").length;

    selectionCount.textContent = `${selectedCount} items selected`;

    // Update delete button visibility
    if (selectedCount > 0) {
      deleteSelectedBtn.style.display = "inline";
      deleteSelectedBtn.style.animation = "none";
      requestAnimationFrame(() => {
        deleteSelectedBtn.style.animation = "scaleIn 0.3s ease forwards";
      });
    } else {
      deleteSelectedBtn.style.animation = "scaleOut 0.3s ease forwards";
      setTimeout(() => {
        deleteSelectedBtn.style.display = "none";
      }, 300);
    }

    // Update toolbar select all button text
    toolbarSelectAll.innerHTML =
      selectedCount === elements.length
        ? '<i class="fas fa-times-circle"></i> Deselect All'
        : '<i class="fas fa-check-double"></i> Select All';
  }

  // Event Listeners
  toggleSelectionBtn?.addEventListener("click", () =>
    toggleSelectionMode(true)
  );
  toolbarSelectAll?.addEventListener("click", () => {
    const elements =
      currentView === "table"
        ? document.querySelectorAll(".categories-table tbody tr")
        : document.querySelectorAll(".category-card");

    const totalSelected = document.querySelectorAll(".selected").length;
    const shouldSelect = totalSelected < elements.length;
    toggleAllSelections(shouldSelect);
  });

  // Individual selection handler
  document.addEventListener("click", (e) => {
    if (!isSelectionMode) return;

    const tableRow = e.target.closest("tr");
    const gridCard = e.target.closest(".category-card");
    const link = e.target.closest("a");

    if (link || e.target.tagName === "BUTTON") return;

    if (currentView === "table" && tableRow) {
      // Changed to match products animation
      const isSelected = tableRow.classList.contains("selected");
      tableRow.classList.toggle("selected");
      tableRow.style.animation = isSelected
        ? "rowDeselectWave" // Changed from deselectFade
        : "selectFade";
      tableRow.style.animation += " 0.3s ease forwards";
      setTimeout(() => (tableRow.style.animation = ""), 300);
      updateSelectionCount();
    } else if (currentView === "grid" && gridCard) {
      gridCard.classList.toggle("selected");
      gridCard.style.animation = gridCard.classList.contains("selected")
        ? "cardSelectPop"
        : "cardDeselectFade";
      gridCard.style.animation += " 0.3s ease forwards";
      setTimeout(() => (gridCard.style.animation = ""), 300);
      updateSelectionCount();
    }
  });

  // Update bulk delete endpoint
  deleteSelectedBtn?.addEventListener("click", function () {
    const selectedIds = Array.from(document.querySelectorAll(".selected"))
      .map((el) => el.dataset.categoryId)
      .filter(Boolean);

    if (selectedIds.length === 0) return;

    Swal.fire({
      title: "Are you sure?",
      text: `You are about to delete ${selectedIds.length} categories. This cannot be undone!`,
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
      confirmButtonText: "Yes, delete them!",
    }).then((result) => {
      if (result.isConfirmed) {
        fetch("/inventory/public/categories/bulk-delete", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ ids: selectedIds }),
        })
          .then((response) => response.json())
          .then((data) => {
            if (data.success) {
              Swal.fire(
                "Deleted!",
                "Selected categories have been deleted.",
                "success"
              ).then(() => window.location.reload());
            } else {
              Swal.fire(
                "Error!",
                data.message || "Failed to delete categories",
                "error"
              );
            }
          });
      }
    });
  });

  // Fix cancel selection handler
  cancelSelectionBtn?.addEventListener("click", () => {
    // Prevent multiple clicks
    if (cancelSelectionBtn.disabled) return;
    cancelSelectionBtn.disabled = true;

    selectionToolbar.style.animation = "toolbarSlideDown 0.3s ease forwards";

    const selectedElements =
      currentView === "table"
        ? document.querySelectorAll("tr.selected")
        : document.querySelectorAll(".category-card.selected");

    selectedElements.forEach((element, index) => {
      setTimeout(() => {
        element.style.animation =
          currentView === "table"
            ? "rowDeselectWave 0.3s ease forwards"
            : "cardDeselectFade 0.3s ease forwards";

        setTimeout(() => {
          element.classList.remove("selected");
          element.style.animation = "";
        }, 300);
      }, index * 50);
    });

    // Show toggle button immediately
    toggleSelectionBtn.style.display = "inline";
    toggleSelectionBtn.style.opacity = "1";

    setTimeout(() => {
      selectionToolbar.style.animation = "";
      selectionToolbar.style.display = "none";
      isSelectionMode = false; // Set selection mode to false
      tableView?.classList.remove("selection-mode");
      gridView?.classList.remove("selection-mode");

      // Re-enable the cancel button
      cancelSelectionBtn.disabled = false;
    }, Math.max(selectedElements.length * 50 + 300, 300));
  });

  // Fix the view change handler to properly cleanup selection mode
  window.addEventListener("viewChanged", function (e) {
    currentView = e.detail.view;

    if (isSelectionMode) {
      // Reset selection mode state
      isSelectionMode = false;
      tableView?.classList.remove("selection-mode");
      gridView?.classList.remove("selection-mode");
      selectionToolbar.style.display = "none";
      selectionToolbar.classList.remove("active");

      // Reset selections
      document.querySelectorAll(".selected").forEach((el) => {
        el.classList.remove("selected");
      });
    }

    // Show toggle selection button
    if (toggleSelectionBtn) {
      requestAnimationFrame(() => {
        toggleSelectionBtn.style.display = "inline";
        toggleSelectionBtn.style.opacity = "1";
      });
    }
  });

  // Update view change handler
  window.addEventListener("viewChanged", function (e) {
    currentView = e.detail.view;

    if (isSelectionMode) {
      cancelSelectionBtn?.click();
    }

    // Ensure toggle selection button is visible after view change
    if (toggleSelectionBtn) {
      isSelectionMode = false; // Reset selection mode
      requestAnimationFrame(() => {
        toggleSelectionBtn.style.display = "inline";
        toggleSelectionBtn.style.opacity = "1";
      });
    }
  });
});
