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

    // Add JavaScript to check for suppression flag and prevent duplicates
    $alert .= "
    (function() {
      if (sessionStorage.getItem('suppressNextAlert')) {
        sessionStorage.removeItem('suppressNextAlert');
        return;
      }
      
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
          " . ($footer ? "footer: '" . addslashes($footer) . "'," : "") . "
          confirmButtonColor: '#1976d2',
          timer: 10000,
          timerProgressBar: true,
          showConfirmButton: true,
          confirmButtonText: 'OK',
          allowOutsideClick: true,
          customClass: {
            popup: 'account-deletion-success',
            title: 'text-success',
            confirmButton: 'btn btn-success'
          }
        });
        ";
      } else {
        // Simple format
        $alert .= self::createAlert('success', $message, '#1976d2');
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
          " . ($footer ? "footer: '" . addslashes($footer) . "'," : "") . "
          confirmButtonColor: '#d33',
          timer: 12000,
          timerProgressBar: true,
          showConfirmButton: true,
          confirmButtonText: 'OK',
          allowOutsideClick: true,
          customClass: {
            popup: 'account-deletion-error',
            title: 'text-danger',
            confirmButton: 'btn btn-danger'
          }
        });
        ";
      } else {
        // Simple format
        $alert .= self::createAlert('error', $message, '#d33');
      }
      unset($_SESSION['swal_error']);
      unset($_SESSION['swal_message']);
    }

    return $alert;
  }

  private static function createAlert($icon, $message, $color)
  {
    return "
            Swal.fire({
                icon: '$icon',
                title: '" . ucfirst($icon) . "',
                text: '" . addslashes($message) . "',
                confirmButtonColor: '$color',
                timer: 8000,
                timerProgressBar: true,
                showConfirmButton: true,
                confirmButtonText: 'OK',
                allowOutsideClick: true
            });
        ";
  }
}
