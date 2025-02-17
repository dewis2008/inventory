document.addEventListener("DOMContentLoaded", function () {
  // Common elements
  const tableView = document.querySelector(".products-table-wrapper");
  const gridView = document.querySelector(".products-grid");
  const toggleSelectionBtn = document.getElementById("toggle-selection");
  const selectionToolbar = document.querySelector(".selection-toolbar");
  const selectionCount = document.querySelector(".selection-count");
  const cancelSelectionBtn = document.getElementById("cancel-selection");
  const deleteSelectedBtn = document.getElementById("delete-selected");
  const selectAll = document.getElementById("select-all");
  const toolbarSelectAll = document.getElementById("toolbar-select-all");

  let isSelectionMode = false;
  let currentView = localStorage.getItem("productsPreferredView") || "table";

  function toggleSelectionMode(animate = true) {
    isSelectionMode = !isSelectionMode;

    // Toggle selection mode for both views
    tableView?.classList.toggle("selection-mode");
    gridView?.classList.toggle("selection-mode");

    // Handle checkbox visibility for table view
    if (selectAll) {
      selectAll.style.display = isSelectionMode ? "block" : "none";
    }
    document.querySelectorAll(".product-checkbox").forEach((checkbox) => {
      checkbox.style.display = isSelectionMode ? "block" : "none";
    });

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
        requestAnimationFrame(() => (toggleSelectionBtn.style.opacity = "1"));
      }, 300);
    }

    // Reset selections when exiting
    if (!isSelectionMode) {
      resetSelections();
    }

    updateSelectionCount();
  }

  function resetSelections() {
    // Reset table selections
    if (selectAll) selectAll.checked = false;
    document.querySelectorAll(".product-checkbox").forEach((checkbox) => {
      checkbox.checked = false;
      checkbox.closest("tr")?.classList.remove("selected");
    });

    // Reset grid selections
    document.querySelectorAll(".product-card.selected").forEach((card) => {
      card.classList.remove("selected");
    });

    // Reset toolbar
    if (toolbarSelectAll) {
      toolbarSelectAll.innerHTML =
        '<i class="fas fa-check-double"></i> Select All';
    }
  }

  // Enhanced select all functionality
  function toggleAllSelections(shouldSelect) {
    const elements =
      currentView === "table"
        ? document.querySelectorAll(".products-table tbody tr")
        : document.querySelectorAll(".product-card");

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
            : "selectCardPop"
          : currentView === "table"
          ? "rowDeselectWave"
          : "deselectCardFade";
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

    if (selectAll && currentView === "table") {
      selectAll.checked = shouldSelect;
      selectAll.indeterminate = false;
    }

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

  // Replace existing table header select all handler
  selectAll?.addEventListener("change", () => {
    toggleAllSelections(selectAll.checked);
  });

  // Update toolbar select all handler
  toolbarSelectAll?.addEventListener("click", () => {
    const elements =
      currentView === "table"
        ? document.querySelectorAll(".products-table tbody tr")
        : document.querySelectorAll(".product-card");

    const totalSelected =
      currentView === "table"
        ? document.querySelectorAll("tr.selected").length
        : document.querySelectorAll(".product-card.selected").length;

    const shouldSelect = totalSelected < elements.length;
    toggleAllSelections(shouldSelect);
  });

  function updateSelectionCount() {
    const elements =
      currentView === "table"
        ? document.querySelectorAll(".products-table tbody tr")
        : document.querySelectorAll(".product-card");

    const selectedCount =
      currentView === "table"
        ? document.querySelectorAll("tr.selected").length
        : document.querySelectorAll(".product-card.selected").length;

    selectionCount.textContent = `${selectedCount} items selected`;

    // Update delete button visibility with animation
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

    // Update select all states
    if (currentView === "table" && selectAll) {
      selectAll.checked =
        selectedCount > 0 && selectedCount === elements.length;
      selectAll.indeterminate =
        selectedCount > 0 && selectedCount < elements.length;
    }

    // Update toolbar select all button text
    toolbarSelectAll.innerHTML =
      selectedCount === elements.length
        ? '<i class="fas fa-times-circle"></i> Deselect All'
        : '<i class="fas fa-check-double"></i> Select All';
  }

  // Handle toggle selection mode
  toggleSelectionBtn?.addEventListener("click", () =>
    toggleSelectionMode(true)
  );

  // Handle cancel selection with animations
  cancelSelectionBtn?.addEventListener("click", () => {
    selectionToolbar.style.animation = "toolbarSlideDown 0.3s ease forwards";

    const selectedElements =
      currentView === "table"
        ? document.querySelectorAll("tr.selected")
        : document.querySelectorAll(".product-card.selected");

    selectedElements.forEach((element, index) => {
      setTimeout(() => {
        if (currentView === "table") {
          const checkbox = element.querySelector(".product-checkbox");
          if (checkbox) {
            checkbox.checked = false;
            checkbox.style.transform = "scale(0)";
          }
          element.style.animation = "rowDeselectWave 0.3s ease forwards";
        } else {
          element.style.animation = "deselectCardFade 0.3s ease forwards";
        }

        setTimeout(() => {
          element.classList.remove("selected");
          element.style.animation = "";
          if (checkbox) checkbox.style.transform = "";
        }, 300);
      }, index * 50);
    });

    setTimeout(() => {
      selectionToolbar.style.animation = "";
      toggleSelectionMode();
    }, selectedElements.length * 50 + 300);
  });

  // Fix individual selection clicks
  document.addEventListener("click", (e) => {
    if (!isSelectionMode) return;

    const tableRow = e.target.closest("tr");
    const gridCard = e.target.closest(".product-card");
    const link = e.target.closest("a");

    // Prevent selection when clicking links or buttons
    if (link || e.target.tagName === "BUTTON") return;

    if (currentView === "table" && tableRow) {
      // Toggle selection state
      const isSelected = tableRow.classList.contains("selected");
      tableRow.classList.toggle("selected");

      // Add animation
      tableRow.style.animation = isSelected ? "rowDeselectWave" : "selectFade";
      tableRow.style.animation += " 0.3s ease forwards";
      setTimeout(() => (tableRow.style.animation = ""), 300);

      updateSelectionCount();
    } else if (currentView === "grid" && gridCard) {
      gridCard.classList.toggle("selected");
      gridCard.style.animation = gridCard.classList.contains("selected")
        ? "selectCardPop"
        : "deselectCardFade";
      gridCard.style.animation += " 0.3s ease forwards";
      setTimeout(() => (gridCard.style.animation = ""), 300);
      updateSelectionCount();
    }
  });

  // Handle bulk delete
  deleteSelectedBtn?.addEventListener("click", function () {
    const selectedIds = Array.from(
      currentView === "table"
        ? document.querySelectorAll("tr.selected")
        : document.querySelectorAll(".product-card.selected")
    )
      .map((el) => el.dataset.productId)
      .filter(Boolean);

    if (selectedIds.length === 0) return;

    Swal.fire({
      title: "Are you sure?",
      text: `You are about to delete ${selectedIds.length} products. This cannot be undone!`,
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
      confirmButtonText: "Yes, delete them!",
    }).then((result) => {
      if (result.isConfirmed) {
        fetch("/inventory/public/products/bulk-delete", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ ids: selectedIds }),
        })
          .then((response) => response.json())
          .then((data) => {
            if (data.success) {
              Swal.fire(
                "Deleted!",
                "Selected products have been deleted.",
                "success"
              ).then(() => window.location.reload());
            } else {
              Swal.fire(
                "Error!",
                data.message || "Failed to delete products",
                "error"
              );
            }
          });
      }
    });
  });

  // Update current view when view is toggled
  window.addEventListener("viewChanged", function (e) {
    currentView = e.detail.view;
    if (isSelectionMode) {
      resetSelections();
      // Don't animate when switching views
      toggleSelectionMode(false);
    }
  });

  // Add cleanup on exit
  function cleanup() {
    resetSelections();
    if (isSelectionMode) {
      toggleSelectionMode(false);
    }
  }

  // Clean up when navigating away
  window.addEventListener("beforeunload", cleanup);
});
