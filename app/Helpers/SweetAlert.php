<?php
class SweetAlert
{
  private static $rendered = false; // Track if already rendered in this request

  public static function render()
  {
    // Prevent multiple renders in the same request
    if (self::$rendered) {
      return "<!-- SweetAlert already rendered -->";
    }

    self::$rendered = true;
    $alert = '';

    // Add JavaScript to prevent duplicate renders
    $alert .= "
    (function() {
      // Prevent duplicate SweetAlert renders on same page
      if (window.sweetAlertRendered) {
        console.warn('SweetAlert already rendered on this page');
        return;
      }
      window.sweetAlertRendered = true;
    })();
    ";

    if (isset($_SESSION['swal_success']) && isset($_SESSION['swal_message'])) {
      $message = $_SESSION['swal_message'];
      $parts = explode('|', $message);

      if (count($parts) >= 2) {
        // Enhanced format with title and details
        $title = $parts[0];
        $text = $parts[1];
        $footer = isset($parts[2]) ? $parts[2] : '';

        $alert .= "
        Swal.fire({
          icon: 'success',
          title: '" . addslashes($title) . "',
          text: '" . addslashes($text) . "',
          timer: 5000,
          timerProgressBar: true,
          showConfirmButton: true,
          confirmButtonText: 'OK',
          allowOutsideClick: false
        });
        ";
      } else {
        // Simple format
        $alert .= self::createAlert('success', $message);
      }
      unset($_SESSION['swal_success']);
      unset($_SESSION['swal_message']);
    }

    if (isset($_SESSION['swal_error']) && isset($_SESSION['swal_message'])) {
      $message = $_SESSION['swal_message'];
      $parts = explode('|', $message);

      if (count($parts) >= 2) {
        // Enhanced format with title and details
        $title = $parts[0];
        $text = $parts[1];
        $footer = isset($parts[2]) ? $parts[2] : '';

        $alert .= "
        Swal.fire({
          icon: 'error',
          title: '" . addslashes($title) . "',
          text: '" . addslashes($text) . "',
          timer: 8000,
          timerProgressBar: true,
          showConfirmButton: true,
          confirmButtonText: 'OK',
          allowOutsideClick: true
        });
        ";
      } else {
        // Simple format
        $alert .= self::createAlert('error', $message);
      }
      unset($_SESSION['swal_error']);
      unset($_SESSION['swal_message']);
    }

    if (isset($_SESSION['swal_info']) && isset($_SESSION['swal_message'])) {
      $message = $_SESSION['swal_message'];
      $alert .= self::createAlert('info', $message);
      unset($_SESSION['swal_info']);
      unset($_SESSION['swal_message']);
    }

    return $alert;
  }

  private static function createAlert($icon, $message)
  {
    return "
            Swal.fire({
                icon: '$icon',
                title: '" . ucfirst($icon) . "',
                text: '" . addslashes($message) . "',
                timer: 8000,
                timerProgressBar: true,
                showConfirmButton: true,
                confirmButtonText: 'OK',
                allowOutsideClick: true
            });
        ";
  }
}
