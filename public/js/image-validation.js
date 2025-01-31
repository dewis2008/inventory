document.addEventListener("DOMContentLoaded", function () {
  const imageInput = document.querySelector('input[type="file"]');
  const allowedTypes = ["image/jpeg", "image/jpg", "image/png", "image/gif"];

  imageInput.addEventListener("change", function () {
    if (this.files && this.files[0]) {
      const file = this.files[0];
      if (!allowedTypes.includes(file.type)) {
        Swal.fire({
          icon: "error",
          title: "Invalid File Type",
          text: "File type not allowed. Allowed types: jpg, jpeg, png, gif",
        });
        this.value = ""; // Clear the input
      } else if (file.size > 5 * 1024 * 1024) {
        // 5MB in bytes
        Swal.fire({
          icon: "error",
          title: "File Too Large",
          text: "File size exceeds maximum limit of 5MB",
        });
        this.value = "";
      }
    }
  });
});
